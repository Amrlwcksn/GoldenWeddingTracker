<?php

namespace App\Services;

use App\Enums\BookingStatusName;
use App\Enums\PaymentStatusName;
use App\Enums\ProjectStatusName;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\ProjectVendorPayment;
use App\Models\Vendor;
use App\Models\VendorProgressUpdate;
use App\Support\Lookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Data monitoring read-only: KPI, grafik, jatuh tempo, dan activity feed.
 *
 * Tidak ada penulisan data di service ini. Semua angka uang memakai bcmath.
 */
final class MonitoringService
{
    public function __construct(
        private readonly ClientProgressService $progress,
        private readonly OverdueService $overdue,
        private readonly PaymentCalculator $payments,
        private readonly ClientStateBuilder $clientState
    ) {}

    /**
     * @return array<string, int|string|float>
     */
    public function adminKpi(): array
    {
        $cancelledBookingId = Lookup::statusId('booking_statuses', BookingStatusName::Cancelled->value);

        $totalNilai = bcadd((string) (ProjectVendor::query()
            ->where('status_booking_id', '!=', $cancelledBookingId)
            ->sum('harga_kesepakatan') ?? '0'), '0', 2);

        $totalDibayar = bcadd((string) (ProjectVendorPayment::query()
            ->whereHas('projectVendor', fn (Builder $query) => $query
                ->whereNull('deleted_at')
                ->where('status_booking_id', '!=', $cancelledBookingId))
            ->sum('jumlah_dibayar') ?? '0'), '0', 2);

        $assignments = ProjectVendor::query()
            ->select(['id_project_vendor', 'status_booking_id'])
            ->with([
                'progressUpdates' => fn ($query) => $query
                    ->select(['id_update', 'project_vendor_id', 'progress_baru', 'is_visible', 'created_at'])
                    ->where('is_visible', true),
            ])
            ->where('status_booking_id', '!=', $cancelledBookingId)
            ->get();

        return [
            'clients' => Client::count(),
            'projects' => Project::count(),
            'active_projects' => Project::whereHas('status', function (Builder $query) {
                $query->whereNotIn('nama_status', [
                    ProjectStatusName::Selesai->value,
                    ProjectStatusName::Dibatalkan->value,
                ]);
            })->count(),
            'vendors' => Vendor::where('status_aktif', true)->count(),
            'assignments' => ProjectVendor::count(),
            'total_nilai' => $totalNilai,
            'total_dibayar' => $totalDibayar,
            'sisa' => bcsub($totalNilai, $totalDibayar, 2),
            'rata_progress' => $this->progress->forAssignments($assignments),
            'terlambat' => $this->overdue->count(),
        ];
    }

    /**
     * @return EloquentCollection<int, Project>
     */
    public function upcomingProjects(int $limit = 5): EloquentCollection
    {
        return Project::query()
            ->with(['client', 'status'])
            ->whereHas('status', function (Builder $query) {
                $query->whereNotIn('nama_status', [
                    ProjectStatusName::Selesai->value,
                    ProjectStatusName::Dibatalkan->value,
                ]);
            })
            ->orderBy('tanggal_acara')
            ->limit(max(1, $limit))
            ->get();
    }

    /**
     * KPI client selalu diambil dari payload aman ClientStateBuilder.
     *
     * @return array<string, int|string|float>
     */
    public function clientKpi(Client $client): array
    {
        $projects = collect($this->clientState->forClient($client)['projects']);

        $totalNilai = '0.00';
        $totalDibayar = '0.00';
        $jumlahTermin = 0;
        $terlambat = 0;

        foreach ($projects as $project) {
            $recap = $project['rekap_pembayaran'];
            $totalNilai = bcadd($totalNilai, $recap['total_nilai'], 2);
            $totalDibayar = bcadd($totalDibayar, $recap['total_dibayar'], 2);
            $jumlahTermin += (int) $recap['jumlah_termin'];
            $terlambat += collect($project['vendors'])->filter(fn (array $vendor) => $vendor['terlambat'])->count();
        }

        return [
            'total_project' => $projects->count(),
            'berjalan' => $projects->filter(fn (array $project) => $project['status'] === ProjectStatusName::Berjalan->value)->count(),
            'selesai' => $projects->filter(fn (array $project) => $project['status'] === ProjectStatusName::Selesai->value)->count(),
            'rata_progress' => round((float) $projects->avg('progress'), 2),
            'total_nilai' => $totalNilai,
            'total_dibayar' => $totalDibayar,
            'sisa' => bcsub($totalNilai, $totalDibayar, 2),
            'jumlah_termin' => $jumlahTermin,
            'terlambat' => $terlambat,
        ];
    }

    /**
     * @return Collection<int, array{id: int, nama: string, progress: float}>
     */
    public function progressChart(?Client $client = null, int $limit = 6): Collection
    {
        $limit = max(1, $limit);

        if ($client) {
            return collect($this->clientState->forClient($client)['projects'])
                ->sortByDesc('progress')
                ->take($limit)
                ->map(fn (array $project) => [
                    'id' => (int) $project['id'],
                    'nama' => (string) $project['nama'],
                    'progress' => (float) $project['progress'],
                ])
                ->values();
        }

        return Project::query()
            ->with('projectVendors.progressUpdates')
            ->orderByDesc('tanggal_acara')
            ->limit($limit)
            ->get()
            ->map(fn (Project $project) => [
                'id' => (int) $project->id_project,
                'nama' => (string) $project->nama_project,
                'progress' => $this->progress->forAssignments($project->projectVendors),
            ])
            ->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function duePayments(?Client $client = null, int $limit = 5): Collection
    {
        $statusId = Lookup::statusId('payment_statuses', PaymentStatusName::JatuhTempo->value);

        return $this->paymentQuery([], $client)
            ->where('status_pembayaran_id', $statusId)
            ->whereDate('tanggal_jatuh_tempo', '<=', today()->toDateString())
            ->orderBy('tanggal_jatuh_tempo')
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (ProjectVendorPayment $payment) => [
                'id' => (int) $payment->id_payment,
                'project' => $payment->projectVendor?->project?->nama_project ?? '—',
                'kode' => $payment->projectVendor?->project?->kode_project ?? '—',
                'vendor' => $payment->projectVendor?->vendor?->nama_vendor ?? '—',
                'termin' => (int) $payment->termin_ke,
                'jatuh_tempo' => $payment->tanggal_jatuh_tempo?->toDateString(),
                'jumlah' => (string) $payment->jumlah,
                'dibayar' => (string) $payment->jumlah_dibayar,
                'sisa' => $this->payments->remaining($payment),
                'status' => $this->payments->statusName($payment),
            ])
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return EloquentCollection<int, ProjectVendor>
     */
    public function assignments(array $filters, ?Client $client = null): EloquentCollection
    {
        $query = ProjectVendor::query()
            ->with([
                'project' => fn ($builder) => $builder->select(['id_project', 'client_id', 'kode_project', 'nama_project', 'status_id']),
                'project.status' => fn ($builder) => $builder->select(['id_status', 'nama_status']),
                'project.client' => fn ($builder) => $builder->select(['id_client', 'nama_lengkap']),
                'vendor' => fn ($builder) => $builder->select(['id_vendor', 'nama_vendor']),
                'vendorService' => fn ($builder) => $builder->select(['id_vendor_service', 'nama_layanan']),
                'bookingStatus' => fn ($builder) => $builder->select(['id_status', 'nama_status']),
                'progressUpdates',
                'payments',
            ]);

        $this->scopeAssignment($query, $filters, $client);

        return $query->orderBy('target_selesai')->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return EloquentCollection<int, ProjectVendor>
     */
    public function overdueAssignments(array $filters, ?Client $client = null): EloquentCollection
    {
        return $this->assignments($filters, $client)
            ->filter(fn (ProjectVendor $assignment) => $this->overdue->isOverdue(
                $assignment,
                $this->progress->fromUpdates($assignment->progressUpdates)
            ))
            ->sortBy(fn (ProjectVendor $assignment) => $assignment->target_selesai?->timestamp ?? 0)
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paymentQuery(array $filters, ?Client $client = null): Builder
    {
        $query = ProjectVendorPayment::query()
            ->with([
                'projectVendor' => fn ($builder) => $builder->select([
                    'id_project_vendor', 'project_id', 'vendor_id', 'vendor_service_id', 'harga_kesepakatan',
                ]),
                'projectVendor.project' => fn ($builder) => $builder->select([
                    'id_project', 'client_id', 'kode_project', 'nama_project', 'status_id',
                ]),
                'projectVendor.project.client' => fn ($builder) => $builder->select(['id_client', 'nama_lengkap']),
                'projectVendor.vendor' => fn ($builder) => $builder->select(['id_vendor', 'nama_vendor']),
                'projectVendor.vendorService' => fn ($builder) => $builder->select(['id_vendor_service', 'nama_layanan']),
                'status' => fn ($builder) => $builder->select(['id_status', 'nama_status']),
            ]);

        $this->scopeThroughAssignment($query, $filters, $client);

        if (($filters['status'] ?? null) !== null && ($filters['status'] ?? '') !== '') {
            $query->whereHas('status', fn (Builder $builder) => $builder
                ->where('nama_status', (string) $filters['status']));
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return EloquentCollection<int, ProjectVendorPayment>
     */
    public function payments(array $filters, ?Client $client = null): EloquentCollection
    {
        return $this->paymentQuery($filters, $client)
            ->orderBy('tanggal_jatuh_tempo')
            ->orderBy('termin_ke')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function documentQuery(array $filters, ?Client $client = null): Builder
    {
        $query = ProjectVendorDocument::query()
            ->where('is_latest', true)
            ->with([
                'projectVendor' => fn ($builder) => $builder->select([
                    'id_project_vendor', 'project_id', 'vendor_id', 'vendor_service_id',
                ]),
                'projectVendor.project' => fn ($builder) => $builder->select([
                    'id_project', 'client_id', 'kode_project', 'nama_project', 'status_id',
                ]),
                'projectVendor.project.client' => fn ($builder) => $builder->select(['id_client', 'nama_lengkap']),
                'projectVendor.vendor' => fn ($builder) => $builder->select(['id_vendor', 'nama_vendor']),
                'documentType' => fn ($builder) => $builder->select(['id_jenis_dokumen', 'nama_jenis']),
            ]);

        if ($client) {
            $query->where('is_visible_to_client', true);
        }

        $this->scopeThroughAssignment($query, $filters, $client);

        $status = (string) ($filters['status'] ?? '');
        if ($status === 'terlihat') {
            $query->where('is_visible_to_client', true);
        } elseif ($status === 'internal') {
            $query->where('is_visible_to_client', false);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return EloquentCollection<int, ProjectVendorDocument>
     */
    public function documents(array $filters, ?Client $client = null): EloquentCollection
    {
        return $this->documentQuery($filters, $client)
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Activity feed diturunkan dari data transaksi, bukan tabel baru.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function activityFeed(array $filters, ?Client $client = null, int $limit = 20): Collection
    {
        $limit = max(1, $limit);
        $activities = collect();

        $updateQuery = VendorProgressUpdate::query()
            ->with([
                'projectVendor' => fn ($builder) => $builder->select([
                    'id_project_vendor', 'project_id', 'vendor_id', 'vendor_service_id',
                ]),
                'projectVendor.project' => fn ($builder) => $builder->select([
                    'id_project', 'client_id', 'kode_project', 'nama_project',
                ]),
                'projectVendor.project.client' => fn ($builder) => $builder->select(['id_client', 'nama_lengkap']),
                'projectVendor.vendor' => fn ($builder) => $builder->select(['id_vendor', 'nama_vendor']),
            ]);

        if ($client) {
            $updateQuery->where('is_visible', true);
        }

        $this->scopeThroughAssignment($updateQuery, $filters, $client);

        if (($filters['status'] ?? null) !== null && ($filters['status'] ?? '') !== '') {
            $updateQuery->whereHas('workStatus', fn (Builder $builder) => $builder
                ->where('nama_status', (string) $filters['status']));
        }

        $updateQuery->orderByDesc('created_at')->limit($limit)->get()->each(function (VendorProgressUpdate $update) use ($activities) {
            $activities->push([
                'jenis' => 'progres',
                'waktu' => $update->created_at,
                'project' => $update->projectVendor?->project?->nama_project ?? '—',
                'client' => $update->projectVendor?->project?->client?->nama_lengkap ?? '—',
                'vendor' => $update->projectVendor?->vendor?->nama_vendor ?? '—',
                'judul' => 'Update progres: '.$update->judul_update,
                'deskripsi' => (string) $update->deskripsi,
                'tersembunyi' => ! $update->is_visible,
            ]);
        });

        $this->documentQuery($filters, $client)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->each(function (ProjectVendorDocument $document) use ($activities) {
                $activities->push([
                    'jenis' => 'dokumen',
                    'waktu' => $document->created_at,
                    'project' => $document->projectVendor?->project?->nama_project ?? '—',
                    'client' => $document->projectVendor?->project?->client?->nama_lengkap ?? '—',
                    'vendor' => $document->projectVendor?->vendor?->nama_vendor ?? '—',
                    'judul' => 'Dokumen: '.($document->documentType?->nama_jenis ?? 'Dokumen'),
                    'deskripsi' => trim(($document->nomor_dokumen ? $document->nomor_dokumen.' — ' : '')
                        .(string) $document->keterangan),
                    'tersembunyi' => ! $document->is_visible_to_client,
                ]);
            });

        $this->paymentQuery($filters, $client)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->each(function (ProjectVendorPayment $payment) use ($activities) {
                $activities->push([
                    'jenis' => 'pembayaran',
                    'waktu' => $payment->created_at,
                    'project' => $payment->projectVendor?->project?->nama_project ?? '—',
                    'client' => $payment->projectVendor?->project?->client?->nama_lengkap ?? '—',
                    'vendor' => $payment->projectVendor?->vendor?->nama_vendor ?? '—',
                    'judul' => 'Termin '.(int) $payment->termin_ke.' dicatat',
                    'deskripsi' => 'Status '.$this->payments->statusName($payment).' · sisa '.$this->payments->remaining($payment),
                    'tersembunyi' => false,
                ]);
            });

        return $activities
            ->sortByDesc(fn (array $activity) => $activity['waktu']?->getTimestamp() ?? 0)
            ->take($limit)
            ->values()
            ->map(function (array $activity): array {
                $activity['waktu'] = $activity['waktu']?->toIso8601String();

                return $activity;
            });
    }

    /**
     * @param  Builder<ProjectVendor>  $query
     * @param  array<string, mixed>  $filters
     */
    private function scopeAssignment(Builder $query, array $filters, ?Client $client): void
    {
        if ($client) {
            $query->whereHas('project', fn (Builder $builder) => $builder
                ->where('client_id', $client->id_client));
        }

        if (! empty($filters['project_id'])) {
            $query->where('project_id', (int) $filters['project_id']);
        }

        if (! empty($filters['vendor_id'])) {
            $query->where('vendor_id', (int) $filters['vendor_id']);
        }

        if (($filters['status'] ?? null) !== null && ($filters['status'] ?? '') !== '') {
            $query->whereHas('bookingStatus', fn (Builder $builder) => $builder
                ->where('nama_status', (string) $filters['status']));
        }

        $this->scopeDates($query, $filters, 'created_at');
        $this->scopeSearch($query, $filters);
    }

    /**
     * @param  Builder<ProjectVendorPayment|ProjectVendorDocument|VendorProgressUpdate>  $query
     * @param  array<string, mixed>  $filters
     */
    private function scopeThroughAssignment(Builder $query, array $filters, ?Client $client): void
    {
        if ($client) {
            $query->whereHas('projectVendor.project', fn (Builder $builder) => $builder
                ->where('client_id', $client->id_client));
        }

        if (! empty($filters['project_id'])) {
            $query->whereHas('projectVendor', fn (Builder $builder) => $builder
                ->where('project_id', (int) $filters['project_id']));
        }

        if (! empty($filters['vendor_id'])) {
            $query->whereHas('projectVendor', fn (Builder $builder) => $builder
                ->where('vendor_id', (int) $filters['vendor_id']));
        }

        $this->scopeDates($query, $filters, 'created_at');

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder->whereHas('projectVendor.project', fn (Builder $nested) => $nested
                    ->where('nama_project', 'like', "%{$search}%")
                    ->orWhere('kode_project', 'like', "%{$search}%"))
                    ->orWhereHas('projectVendor.vendor', fn (Builder $nested) => $nested
                        ->where('nama_vendor', 'like', "%{$search}%"));
            });
        }
    }

    /**
     * @param  Builder<ProjectVendor|ProjectVendorPayment|ProjectVendorDocument|VendorProgressUpdate>  $query
     * @param  array<string, mixed>  $filters
     */
    private function scopeDates(Builder $query, array $filters, string $column): void
    {
        if (! empty($filters['dari'])) {
            $query->whereDate($column, '>=', (string) $filters['dari']);
        }

        if (! empty($filters['sampai'])) {
            $query->whereDate($column, '<=', (string) $filters['sampai']);
        }
    }

    /**
     * @param  Builder<ProjectVendor>  $query
     * @param  array<string, mixed>  $filters
     */
    private function scopeSearch(Builder $query, array $filters): void
    {
        $search = trim((string) ($filters['q'] ?? ''));

        if ($search === '') {
            return;
        }

        $query->where(function (Builder $builder) use ($search) {
            $builder->whereHas('project', fn (Builder $nested) => $nested
                ->where('nama_project', 'like', "%{$search}%")
                ->orWhere('kode_project', 'like', "%{$search}%"))
                ->orWhereHas('project.client', fn (Builder $nested) => $nested
                    ->where('nama_lengkap', 'like', "%{$search}%"))
                ->orWhereHas('vendor', fn (Builder $nested) => $nested
                    ->where('nama_vendor', 'like', "%{$search}%"))
                ->orWhereHas('vendorService', fn (Builder $nested) => $nested
                    ->where('nama_layanan', 'like', "%{$search}%"));
        });
    }
}
