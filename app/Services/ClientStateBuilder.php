<?php

namespace App\Services;

use App\Models\Client;
use App\Support\DocumentDownloadUrl;
use Illuminate\Support\Facades\Cache;

/**
 * Susun satu payload aman untuk halaman client, /client/state, dan SSE.
 *
 * Payload ini tidak pernah memuat catatan_internal, path_file,
 * progress_terkini mentah, maupun data client lain.
 */
final class ClientStateBuilder
{
    public function __construct(
        private readonly ClientProgressService $progress,
        private readonly OverdueService $overdue,
        private readonly DocumentDownloadUrl $documents,
        private readonly PaymentCalculator $paymentCalculator
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forClient(Client $client): array
    {
        $ttl = max(1, (int) config('gwt.realtime.cache_seconds', 2));

        return Cache::remember("client:state:{$client->id_client}", now()->addSeconds($ttl), function () use ($client) {
            return $this->build($client);
        });
    }

    public function invalidate(int $clientId): void
    {
        Cache::forget("client:state:{$clientId}");
    }

    /**
     * @return array<string, mixed>
     */
    private function build(Client $client): array
    {
        $limit = max(1, (int) config('gwt.realtime.update_limit', 20));

        $projects = $client->projects()
            ->select([
                'id_project',
                'client_id',
                'status_id',
                'kode_project',
                'nama_project',
                'jenis_acara',
                'tanggal_acara',
                'lokasi_acara',
                'catatan_client',
            ])
            ->with([
                'status' => fn ($query) => $query->select(['id_status', 'nama_status']),
                'projectVendors' => fn ($query) => $query
                    ->select([
                        'id_project_vendor',
                        'project_id',
                        'vendor_id',
                        'vendor_service_id',
                        'status_booking_id',
                        'harga_kesepakatan',
                        'target_mulai',
                        'target_selesai',
                        'catatan_client',
                    ])
                    ->orderByDesc('id_project_vendor'),
                'projectVendors.vendor' => fn ($query) => $query->select(['id_vendor', 'nama_vendor']),
                'projectVendors.vendorService' => fn ($query) => $query->select(['id_vendor_service', 'nama_layanan']),
                'projectVendors.bookingStatus' => fn ($query) => $query->select(['id_status', 'nama_status']),
                'projectVendors.documents' => fn ($query) => $query
                    ->select([
                        'id_document',
                        'project_vendor_id',
                        'jenis_dokumen_id',
                        'nomor_dokumen',
                        'tanggal_dokumen',
                        'nama_file',
                        'tipe_file',
                        'ukuran_file',
                        'keterangan',
                        'versi',
                        'is_latest',
                        'created_at',
                    ])
                    ->where('is_visible_to_client', true)
                    ->with([
                        'documentType' => fn ($type) => $type->select(['id_jenis_dokumen', 'nama_jenis']),
                    ])
                    ->orderByDesc('created_at')
                    ->orderByDesc('id_document'),
                'projectVendors.progressUpdates' => fn ($query) => $query
                    ->select([
                        'id_update',
                        'project_vendor_id',
                        'judul_update',
                        'deskripsi',
                        'progress_baru',
                        'status_pekerjaan_id',
                        'is_visible',
                        'created_at',
                    ])
                    ->where('is_visible', true)
                    ->with([
                        'workStatus' => fn ($status) => $status->select(['id_status', 'nama_status']),
                        'media' => fn ($media) => $media
                            ->select([
                                'id_media',
                                'update_id',
                                'nama_file',
                                'tipe_file',
                                'ukuran_file',
                                'keterangan',
                                'created_at',
                            ])
                            ->orderBy('created_at'),
                    ])
                    ->orderByDesc('created_at')
                    ->orderByDesc('id_update'),
                'projectVendors.payments' => fn ($query) => $query
                    ->select([
                        'id_payment',
                        'project_vendor_id',
                        'termin_ke',
                        'jumlah',
                        'jumlah_dibayar',
                        'tanggal_jatuh_tempo',
                        'tanggal_bayar',
                        'metode',
                        'document_id',
                        'created_at',
                    ])
                    ->with([
                        'document' => fn ($document) => $document->select([
                            'id_document',
                            'project_vendor_id',
                            'nama_file',
                            'tipe_file',
                            'is_visible_to_client',
                        ]),
                    ])
                    ->orderBy('termin_ke'),
            ])
            ->orderByDesc('tanggal_acara')
            ->get();

        $projectStates = $projects->map(function ($project) use ($limit) {
            $assignments = $project->projectVendors;

            $recaps = $assignments->mapWithKeys(fn ($assignment) => [
                (int) $assignment->id_project_vendor => $this->paymentCalculator->recap(
                    $assignment,
                    $assignment->payments
                ),
            ]);

            $vendors = $assignments->map(function ($assignment) use ($limit, $recaps) {
                $updates = $this->progress->visibleUpdates($assignment->progressUpdates, $limit);
                $visibleProgress = $this->progress->fromUpdates($assignment->progressUpdates);
                $recap = $recaps[(int) $assignment->id_project_vendor];

                return [
                    'id' => (int) $assignment->id_project_vendor,
                    'vendor' => $assignment->vendor?->nama_vendor ?? '—',
                    'layanan' => $assignment->vendorService?->nama_layanan ?? '—',
                    'booking_status' => $assignment->bookingStatus?->nama_status,
                    'target_mulai' => $assignment->target_mulai?->toDateString(),
                    'target_selesai' => $assignment->target_selesai?->toDateString(),
                    'catatan_client' => $assignment->catatan_client,
                    'progress' => $visibleProgress,
                    'dokumen' => $assignment->documents->map(function ($document) {
                        return [
                            'id' => (int) $document->id_document,
                            'jenis' => $document->documentType?->nama_jenis,
                            'nomor' => $document->nomor_dokumen,
                            'tanggal' => $document->tanggal_dokumen?->toDateString(),
                            'nama_file' => $document->nama_file,
                            'tipe_file' => $document->tipe_file,
                            'ukuran_file' => (int) $document->ukuran_file,
                            'keterangan' => $document->keterangan,
                            'versi' => (int) $document->versi,
                            'is_latest' => (bool) $document->is_latest,
                            'url' => $this->documents->client($document),
                        ];
                    })->values()->all(),
                    'pembayaran' => $assignment->payments->map(function ($payment) {
                        $document = $payment->document;
                        $proofVisible = $document && $document->is_visible_to_client;

                        return [
                            'id' => (int) $payment->id_payment,
                            'termin_ke' => (int) $payment->termin_ke,
                            'jumlah' => (string) $payment->jumlah,
                            'dibayar' => (string) $payment->jumlah_dibayar,
                            'sisa' => $this->paymentCalculator->remaining($payment),
                            'jatuh_tempo' => $payment->tanggal_jatuh_tempo?->toDateString(),
                            'tanggal_bayar' => $payment->tanggal_bayar?->toDateString(),
                            'metode' => $payment->metode,
                            'status' => $this->paymentCalculator->statusName($payment),
                            'bukti' => $proofVisible ? [
                                'nama_file' => $document->nama_file,
                                'tipe_file' => $document->tipe_file,
                                'url' => $this->documents->client($document),
                            ] : null,
                        ];
                    })->values()->all(),
                    'rekap_pembayaran' => $recap,
                    'terlambat' => $this->overdue->isOverdue($assignment, $visibleProgress),
                    'updates' => $updates->map(function ($update) {
                        return [
                            'id' => (int) $update->id_update,
                            'judul' => $update->judul_update,
                            'deskripsi' => $update->deskripsi,
                            'progress' => round((float) $update->progress_baru, 2),
                            'status_pekerjaan' => $update->workStatus?->nama_status,
                            'waktu' => $update->created_at?->toIso8601String(),
                            'media' => $update->media->map(fn ($media) => [
                                'id' => (int) $media->id_media,
                                'nama_file' => $media->nama_file,
                                'tipe_file' => $media->tipe_file,
                                'ukuran_file' => (int) $media->ukuran_file,
                                'keterangan' => $media->keterangan,
                                'url' => route('client.progress.media.download', $media),
                            ])->values()->all(),
                        ];
                    })->values()->all(),
                ];
            })->values()->all();

            $projectRecap = $recaps->reduce(function (array $carry, array $recap): array {
                $carry['total_nilai'] = bcadd($carry['total_nilai'], $recap['total_nilai'], 2);
                $carry['total_dibayar'] = bcadd($carry['total_dibayar'], $recap['total_dibayar'], 2);
                $carry['jumlah_termin'] += $recap['jumlah_termin'];

                return $carry;
            }, [
                'total_nilai' => '0.00',
                'total_dibayar' => '0.00',
                'sisa' => '0.00',
                'jumlah_termin' => 0,
            ]);

            $projectRecap['sisa'] = bcsub($projectRecap['total_nilai'], $projectRecap['total_dibayar'], 2);

            return [
                'id' => (int) $project->id_project,
                'kode' => $project->kode_project,
                'nama' => $project->nama_project,
                'jenis_acara' => $project->jenis_acara,
                'status' => $project->status?->nama_status,
                'tanggal_acara' => $project->tanggal_acara?->toDateString(),
                'lokasi_acara' => $project->lokasi_acara,
                'catatan_client' => $project->catatan_client,
                'progress' => $this->progress->forAssignments($assignments),
                'rekap_pembayaran' => $projectRecap,
                'vendors' => $vendors,
            ];
        })->values()->all();

        return [
            'generated_at' => now()->toIso8601String(),
            'projects' => $projectStates,
            'kpis' => [
                'total_project' => count($projectStates),
                'berjalan' => collect($projectStates)->filter(fn ($project) => $project['status'] === 'berjalan')->count(),
                'selesai' => collect($projectStates)->filter(fn ($project) => $project['status'] === 'selesai')->count(),
                'rata_progress' => round((float) collect($projectStates)->avg('progress'), 2),
            ],
        ];
    }
}
