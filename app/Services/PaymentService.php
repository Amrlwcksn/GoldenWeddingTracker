<?php

namespace App\Services;

use App\Enums\PaymentStatusName;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\ProjectVendorPayment;
use App\Models\User;
use App\Support\Lookup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Termin, realisasi kumulatif, void, derivasi status, dan rekap pembayaran.
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentCalculator $calculator,
        private readonly ClientStateBuilder $clientState
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTerm(ProjectVendor $assignment, array $data, User $actor): ProjectVendorPayment
    {
        $clientId = $this->clientIdForAssignment($assignment);

        try {
            $payment = DB::transaction(function () use ($assignment, $data, $actor) {
                $fresh = ProjectVendor::whereKey($assignment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $jumlah = $this->money($data['jumlah']);
                $this->assertNonNegative($jumlah, 'jumlah');

                $payment = ProjectVendorPayment::create([
                    'project_vendor_id' => $fresh->id_project_vendor,
                    'termin_ke' => (int) $data['termin_ke'],
                    'jumlah' => $jumlah,
                    'jumlah_dibayar' => '0.00',
                    'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
                    'status_pembayaran_id' => Lookup::statusId(
                        'payment_statuses',
                        PaymentStatusName::BelumBayar->value
                    ),
                    'catatan' => $this->nullableString($data['catatan'] ?? null),
                    'created_by' => $actor->id_user,
                    'updated_by' => $actor->id_user,
                ]);

                $this->syncStatus($payment, $actor);

                return $payment;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'termin_ke' => 'Termin ke-'.(int) $data['termin_ke'].' sudah ada untuk assignment ini.',
            ]);
        }

        $this->invalidateClient($clientId);

        return $payment->refresh()->load('status');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateTerm(ProjectVendorPayment $payment, array $data, User $actor): ProjectVendorPayment
    {
        $clientId = $this->clientIdForPayment($payment);

        try {
            $payment = DB::transaction(function () use ($payment, $data, $actor) {
                $fresh = ProjectVendorPayment::whereKey($payment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $jumlah = $this->money($data['jumlah']);
                $this->assertNonNegative($jumlah, 'jumlah');

                if (bccomp((string) $fresh->jumlah_dibayar, $jumlah, 2) > 0) {
                    throw ValidationException::withMessages([
                        'jumlah' => 'Nilai termin tidak boleh lebih kecil dari realisasi yang sudah dicatat.',
                    ]);
                }

                $fresh->update([
                    'termin_ke' => (int) $data['termin_ke'],
                    'jumlah' => $jumlah,
                    'tanggal_jatuh_tempo' => $data['tanggal_jatuh_tempo'],
                    'catatan' => $this->nullableString($data['catatan'] ?? null),
                    'updated_by' => $actor->id_user,
                ]);

                $this->syncStatus($fresh, $actor);

                return $fresh;
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'termin_ke' => 'Termin ke-'.(int) $data['termin_ke'].' sudah ada untuk assignment ini.',
            ]);
        }

        $this->invalidateClient($clientId);

        return $payment->refresh()->load('status');
    }

    /**
     * `jumlah_dibayar` adalah total kumulatif realisasi, bukan tambahan.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordRealization(ProjectVendorPayment $payment, array $data, User $actor): ProjectVendorPayment
    {
        $clientId = $this->clientIdForPayment($payment);

        $payment = DB::transaction(function () use ($payment, $data, $actor) {
            $fresh = ProjectVendorPayment::whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $paid = $this->money($data['jumlah_dibayar'], 'jumlah_dibayar');
            $this->assertNonNegative($paid, 'jumlah_dibayar');

            if (bccomp($paid, (string) $fresh->jumlah, 2) > 0) {
                throw ValidationException::withMessages([
                    'jumlah_dibayar' => 'Realisasi pembayaran tidak boleh melebihi nilai termin.',
                ]);
            }

            $hasPaid = bccomp($paid, '0', 2) > 0;

            if ($hasPaid && blank($data['tanggal_bayar'] ?? null)) {
                throw ValidationException::withMessages([
                    'tanggal_bayar' => 'Tanggal bayar wajib diisi jika sudah ada realisasi.',
                ]);
            }

            if ($hasPaid && blank($data['metode'] ?? null)) {
                throw ValidationException::withMessages([
                    'metode' => 'Metode pembayaran wajib diisi jika sudah ada realisasi.',
                ]);
            }

            $documentId = $hasPaid ? ($data['document_id'] ?? null) : null;
            $this->assertDocumentBelongsTo((int) $fresh->project_vendor_id, $documentId);

            $fresh->update([
                'jumlah_dibayar' => $paid,
                'tanggal_bayar' => $hasPaid ? $data['tanggal_bayar'] : null,
                'metode' => $hasPaid ? $this->nullableString($data['metode'] ?? null) : null,
                'document_id' => $documentId,
                'catatan' => $this->nullableString($data['catatan'] ?? null),
                'updated_by' => $actor->id_user,
            ]);

            $this->syncStatus($fresh, $actor);

            return $fresh;
        });

        $this->invalidateClient($clientId);

        return $payment->refresh()->load('status');
    }

    /**
     * Void memakai soft delete. Alasan disimpan di catatan karena ERD belum
     * memiliki kolom khusus; audit mengandalkan updated_by/updated_at.
     */
    public function void(ProjectVendorPayment $payment, string $reason, User $actor): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'alasan' => 'Alasan void wajib diisi.',
            ]);
        }

        $clientId = $this->clientIdForPayment($payment);

        DB::transaction(function () use ($payment, $reason, $actor) {
            $fresh = ProjectVendorPayment::whereKey($payment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $note = trim((string) ($fresh->catatan ?? ''));
            $prefix = $note !== '' ? $note."\n" : '';

            $fresh->update([
                'catatan' => $prefix.'[VOID] '.$reason,
                'updated_by' => $actor->id_user,
            ]);

            $fresh->delete();
        });

        $this->invalidateClient($clientId);
    }

    public function syncStatus(ProjectVendorPayment $payment, ?User $actor = null): ProjectVendorPayment
    {
        $statusId = Lookup::statusId(
            'payment_statuses',
            $this->calculator->statusName($payment)
        );

        $updates = [];

        if ((int) $payment->status_pembayaran_id !== $statusId) {
            $updates['status_pembayaran_id'] = $statusId;
        }

        if ($actor !== null) {
            $updates['updated_by'] = $actor->id_user;
        }

        if ($updates !== []) {
            $payment->update($updates);
        }

        return $payment;
    }

    public function syncStatusesForAssignment(ProjectVendor $assignment): bool
    {
        $changed = false;

        foreach ($assignment->payments()->get() as $payment) {
            $before = (int) $payment->status_pembayaran_id;
            $this->syncStatus($payment);

            if ((int) $payment->status_pembayaran_id !== $before) {
                $changed = true;
            }
        }

        if ($changed) {
            $this->invalidateClient($this->clientIdForAssignment($assignment));
        }

        return $changed;
    }

    /**
     * @param  Collection<int, ProjectVendorPayment>|null  $payments
     * @return array{total_nilai: string, total_dibayar: string, sisa: string, jumlah_termin: int}
     */
    public function recap(ProjectVendor $assignment, ?Collection $payments = null): array
    {
        return $this->calculator->recap($assignment, $payments);
    }

    public function remaining(ProjectVendorPayment $payment): string
    {
        return $this->calculator->remaining($payment);
    }

    private function assertNonNegative(string $value, string $field): void
    {
        if (bccomp($value, '0', 2) < 0) {
            throw ValidationException::withMessages([
                $field => 'Nilai pembayaran tidak boleh negatif.',
            ]);
        }
    }

    private function assertDocumentBelongsTo(int $assignmentId, mixed $documentId): void
    {
        if (blank($documentId)) {
            return;
        }

        $exists = ProjectVendorDocument::where('project_vendor_id', $assignmentId)
            ->whereKey((int) $documentId)
            ->exists();

        if (! $exists) {
            throw ValidationException::withMessages([
                'document_id' => 'Dokumen bukti harus milik assignment ini dan belum diarsipkan.',
            ]);
        }
    }

    private function money(mixed $value, string $field = 'jumlah'): string
    {
        $raw = trim((string) $value);

        if (preg_match('/^\d+(\.\d{1,2})?$/', $raw) !== 1) {
            throw ValidationException::withMessages([
                $field => 'Nilai pembayaran harus berupa angka desimal dengan maksimal 2 angka di belakang koma.',
            ]);
        }

        return bcadd($raw, '0', 2);
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function clientIdForAssignment(ProjectVendor $assignment): int
    {
        return (int) ($assignment->project?->client_id ?? 0);
    }

    private function clientIdForPayment(ProjectVendorPayment $payment): int
    {
        return (int) ($payment->projectVendor?->project?->client_id ?? 0);
    }

    private function invalidateClient(int $clientId): void
    {
        if ($clientId > 0) {
            $this->clientState->invalidate($clientId);
        }
    }
}
