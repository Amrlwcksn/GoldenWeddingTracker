<?php

namespace App\Services;

use App\Enums\BookingStatusName;
use App\Enums\PaymentStatusName;
use App\Enums\ProjectStatusName;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorPayment;
use App\Models\User;
use App\Models\VendorService;
use App\Support\Lookup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Assignment vendor ke project, transisi booking, dan efek samping confirm.
 */
class AssignmentService
{
    public function __construct(
        private readonly VendorCatalogService $catalog,
        private readonly ClientStateBuilder $clientState
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Project $project, array $data, User $actor): ProjectVendor
    {
        return DB::transaction(function () use ($project, $data, $actor) {
            $service = VendorService::whereKey($data['vendor_service_id'])->firstOrFail();
            $status = BookingStatusName::tryFrom((string) ($data['status_booking'] ?? BookingStatusName::Pending->value));

            if (! $status || ! $this->isCreatableStatus($status)) {
                throw ValidationException::withMessages([
                    'status_booking' => 'Status awal assignment tidak valid.',
                ]);
            }

            $this->catalog->assertAssignable($service);
            $this->assertServiceAvailable($project, $service);

            $assignment = ProjectVendor::create([
                'project_id' => $project->id_project,
                'vendor_id' => $service->vendor_id,
                'vendor_service_id' => $service->id_vendor_service,
                'status_booking_id' => Lookup::statusId('booking_statuses', $status->value),
                'harga_kesepakatan' => $data['harga_kesepakatan'] ?? null,
                'jumlah_dp' => $data['jumlah_dp'] ?? null,
                'tanggal_booking' => $data['tanggal_booking'] ?? null,
                'tanggal_kesepakatan' => $data['tanggal_kesepakatan'] ?? null,
                'target_mulai' => $data['target_mulai'] ?? null,
                'target_selesai' => $data['target_selesai'] ?? null,
                'catatan_client' => $data['catatan_client'] ?? null,
                'catatan_internal' => $data['catatan_internal'] ?? null,
                'created_by' => $actor->id_user,
            ]);

            $this->syncConfirmationEffects($assignment, $actor);
            $this->clientState->invalidate((int) $project->client_id);

            return $assignment->refresh();
        });
    }

    /**
     * Vendor, layanan, dan status booking tidak diubah lewat form edit.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(ProjectVendor $assignment, array $data, User $actor): ProjectVendor
    {
        return DB::transaction(function () use ($assignment, $data, $actor) {
            $fresh = ProjectVendor::whereKey($assignment->id_project_vendor)
                ->lockForUpdate()
                ->firstOrFail();

            $fresh->update([
                'harga_kesepakatan' => $data['harga_kesepakatan'] ?? null,
                'jumlah_dp' => $data['jumlah_dp'] ?? null,
                'tanggal_booking' => $data['tanggal_booking'] ?? null,
                'tanggal_kesepakatan' => $data['tanggal_kesepakatan'] ?? null,
                'target_mulai' => $data['target_mulai'] ?? null,
                'target_selesai' => $data['target_selesai'] ?? null,
                'catatan_client' => $data['catatan_client'] ?? null,
                'catatan_internal' => $data['catatan_internal'] ?? null,
                'updated_by' => $actor->id_user,
            ]);

            $this->syncConfirmationEffects($fresh, $actor);
            $this->invalidateAssignmentClient($fresh);

            return $fresh->refresh();
        });
    }

    public function changeStatus(ProjectVendor $assignment, string $status, User $actor, ?string $alasan = null): ProjectVendor
    {
        return DB::transaction(function () use ($assignment, $status, $actor, $alasan) {
            $fresh = ProjectVendor::whereKey($assignment->id_project_vendor)
                ->lockForUpdate()
                ->firstOrFail();

            $candidate = BookingStatusName::tryFrom($status);

            if (! $candidate || ! array_key_exists($status, $this->allowedTransitions($fresh))) {
                throw ValidationException::withMessages([
                    'status' => 'Transisi status booking ini tidak diizinkan.',
                ]);
            }

            $update = [
                'status_booking_id' => Lookup::statusId('booking_statuses', $status),
                'updated_by' => $actor->id_user,
            ];

            if ($candidate === BookingStatusName::Confirmed) {
                $this->assertConfirmedPrice($fresh);
            }

            if ($candidate === BookingStatusName::Cancelled) {
                if (blank($alasan)) {
                    throw ValidationException::withMessages([
                        'alasan' => 'Alasan pembatalan wajib diisi.',
                    ]);
                }

                $existing = $fresh->catatan_internal ? $fresh->catatan_internal."\n\n" : '';
                $update['catatan_internal'] = $existing.'[BATAL] '.$alasan;
            }

            $fresh->update($update);

            if ($candidate === BookingStatusName::Confirmed) {
                $this->syncConfirmationEffects($fresh, $actor);
            }

            $this->invalidateAssignmentClient($fresh);

            return $fresh->refresh();
        });
    }

    /**
     * @return array<string, string>
     */
    public function allowedTransitions(ProjectVendor $assignment): array
    {
        $current = $this->currentStatus($assignment);

        $map = [
            BookingStatusName::Pending->value => [BookingStatusName::Confirmed, BookingStatusName::Cancelled],
            BookingStatusName::Confirmed->value => [BookingStatusName::Completed, BookingStatusName::Cancelled],
            BookingStatusName::Completed->value => [],
            BookingStatusName::Cancelled->value => [],
        ];

        $allowed = $map[$current?->value ?? ''] ?? [];

        return collect($allowed)
            ->mapWithKeys(fn (BookingStatusName $status) => [$status->value => $status->label()])
            ->all();
    }

    public function delete(ProjectVendor $assignment, User $actor): void
    {
        DB::transaction(function () use ($assignment, $actor) {
            $fresh = ProjectVendor::whereKey($assignment->id_project_vendor)
                ->lockForUpdate()
                ->firstOrFail();

            $fresh->update(['updated_by' => $actor->id_user]);
            $fresh->delete();
            $this->invalidateAssignmentClient($fresh);
        });
    }

    public function restore(ProjectVendor $assignment, User $actor): void
    {
        DB::transaction(function () use ($assignment, $actor) {
            $fresh = ProjectVendor::withTrashed()
                ->whereKey($assignment->id_project_vendor)
                ->lockForUpdate()
                ->firstOrFail();

            $activeDuplicate = ProjectVendor::query()
                ->where('project_id', $fresh->project_id)
                ->where('vendor_service_id', $fresh->vendor_service_id)
                ->whereKeyNot($fresh->id_project_vendor)
                ->exists();

            if ($activeDuplicate) {
                throw ValidationException::withMessages([
                    'assignment' => 'Layanan ini sudah dipakai assignment aktif lain pada project ini.',
                ]);
            }

            $fresh->update(['updated_by' => $actor->id_user]);
            $fresh->restore();
            $this->invalidateAssignmentClient($fresh);
        });
    }

    private function invalidateAssignmentClient(ProjectVendor $assignment): void
    {
        $clientId = $assignment->project()->value('client_id');
        if ($clientId) {
            $this->clientState->invalidate((int) $clientId);
        }
    }

    private function isCreatableStatus(BookingStatusName $status): bool
    {
        return in_array($status, [BookingStatusName::Pending, BookingStatusName::Confirmed], true);
    }

    /**
     * Constraint unik ERD juga mencakup baris yang dihapus lunak, sehingga
     * assignment lama harus dipulihkan, bukan dibuat ulang.
     */
    private function assertServiceAvailable(Project $project, VendorService $service): void
    {
        $duplicate = ProjectVendor::withTrashed()
            ->where('project_id', $project->id_project)
            ->where('vendor_service_id', $service->id_vendor_service)
            ->first();

        if (! $duplicate) {
            return;
        }

        $message = $duplicate->trashed()
            ? 'Assignment untuk layanan ini ada di arsip. Pulihkan assignment tersebut.'
            : 'Layanan ini sudah di-assign ke project yang sama.';

        throw ValidationException::withMessages(['vendor_service_id' => $message]);
    }

    /**
     * Efek samping status confirmed: tanggal kesepakatan, termin DP, dan
     * project draft naik ke planning.
     */
    private function syncConfirmationEffects(ProjectVendor $assignment, User $actor): void
    {
        if ($this->currentStatus($assignment) !== BookingStatusName::Confirmed) {
            return;
        }

        $this->assertConfirmedPrice($assignment);

        $update = [];

        if (blank($assignment->tanggal_kesepakatan)) {
            $update['tanggal_kesepakatan'] = now()->toDateString();
        }

        if ($update !== []) {
            $update['updated_by'] = $actor->id_user;
            $assignment->update($update);
        }

        if (bccomp((string) ($assignment->jumlah_dp ?? '0'), '0', 2) > 0) {
            $this->ensureDpTerm($assignment, $actor);
        }

        $project = $assignment->project;

        if ($project && $this->projectStatus($project) === ProjectStatusName::Draft) {
            $project->update([
                'status_id' => Lookup::statusId('project_statuses', ProjectStatusName::Planning->value),
                'updated_by' => $actor->id_user,
            ]);
        }
    }

    private function ensureDpTerm(ProjectVendor $assignment, User $actor): void
    {
        $term = ProjectVendorPayment::withTrashed()->firstOrNew([
            'project_vendor_id' => $assignment->id_project_vendor,
            'termin_ke' => 1,
        ]);

        if ($term->exists && ! $term->trashed()) {
            return;
        }

        if ($term->trashed()) {
            $term->restore();
        }

        $term->fill([
            'jumlah' => $assignment->jumlah_dp,
            'jumlah_dibayar' => '0',
            'status_pembayaran_id' => Lookup::statusId('payment_statuses', PaymentStatusName::BelumBayar->value),
            'catatan' => 'Termin DP otomatis dari booking vendor.',
            'created_by' => $term->created_by ?: $actor->id_user,
            'updated_by' => $actor->id_user,
        ]);
        $term->save();
    }

    private function assertConfirmedPrice(ProjectVendor $assignment): void
    {
        if (blank($assignment->harga_kesepakatan)) {
            throw ValidationException::withMessages([
                'harga_kesepakatan' => 'Harga kesepakatan wajib diisi saat status confirmed.',
            ]);
        }

        $price = (string) $assignment->harga_kesepakatan;
        $dp = (string) ($assignment->jumlah_dp ?? '0');

        if (bccomp($dp, $price, 2) > 0) {
            throw ValidationException::withMessages([
                'jumlah_dp' => 'Jumlah DP tidak boleh melebihi harga kesepakatan.',
            ]);
        }
    }

    private function currentStatus(ProjectVendor $assignment): ?BookingStatusName
    {
        $name = Lookup::statusName('booking_statuses', (int) $assignment->status_booking_id);

        return BookingStatusName::tryFrom((string) $name);
    }

    private function projectStatus(Project $project): ?ProjectStatusName
    {
        $name = Lookup::statusName('project_statuses', (int) $project->status_id);

        return ProjectStatusName::tryFrom((string) $name);
    }
}
