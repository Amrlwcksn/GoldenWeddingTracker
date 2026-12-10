<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Models\ProjectVendorPayment;
use App\Models\Vendor;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Susun laporan read-only dan export CSV/PDF.
 *
 * Baris laporan sudah dibatasi oleh scope client bila diakses client, sehingga
 * tidak ada catatan internal, path file, atau data client lain yang ikut keluar.
 */
final class ReportService
{
    public const TYPES = [
        'progres' => 'Progres Project',
        'terlambat' => 'Vendor Terlambat',
        'pembayaran' => 'Rekap Pembayaran',
        'dokumen' => 'Kelengkapan Dokumen',
        'aktivitas' => 'Aktivitas Project',
    ];

    public function __construct(
        private readonly MonitoringService $monitoring,
        private readonly ClientProgressService $progress,
        private readonly OverdueService $overdue,
        private readonly PaymentCalculator $payments
    ) {}

    /**
     * @return array<string, string>
     */
    public function types(): array
    {
        return self::TYPES;
    }

    public function label(string $type): string
    {
        return self::TYPES[$type] ?? self::TYPES['progres'];
    }

    /**
     * @return array<string, string>
     */
    public function headers(string $type, bool $clientView = false): array
    {
        $identity = $clientView
            ? []
            : ['client' => 'Client'];

        return match ($type) {
            'terlambat' => array_merge([
                'project' => 'Project',
                'kode' => 'Kode',
            ], $identity, [
                'vendor' => 'Vendor',
                'layanan' => 'Layanan',
                'status' => 'Status Booking',
                'progress' => 'Progres Visible',
                'target_mulai' => 'Target Mulai',
                'target_selesai' => 'Target Selesai',
                'selisih_hari' => 'Selisih Hari',
                'nilai' => 'Nilai',
                'dibayar' => 'Dibayar',
                'sisa' => 'Sisa',
            ]),
            'pembayaran' => array_merge([
                'project' => 'Project',
                'kode' => 'Kode',
            ], $identity, [
                'vendor' => 'Vendor',
                'termin' => 'Termin',
                'jumlah' => 'Nilai Termin',
                'dibayar' => 'Dibayar',
                'sisa' => 'Sisa',
                'jatuh_tempo' => 'Jatuh Tempo',
                'tanggal_bayar' => 'Tanggal Bayar',
                'metode' => 'Metode',
                'status' => 'Status',
            ]),
            'dokumen' => array_merge([
                'project' => 'Project',
                'kode' => 'Kode',
            ], $identity, [
                'vendor' => 'Vendor',
                'jenis' => 'Jenis',
                'nomor' => 'Nomor',
                'tanggal' => 'Tanggal Dokumen',
                'nama_file' => 'Nama File',
                'versi' => 'Versi',
                'visibilitas' => 'Visibilitas',
                'keterangan' => 'Keterangan',
            ]),
            'aktivitas' => array_merge([
                'waktu' => 'Waktu',
            ], $identity, [
                'jenis' => 'Jenis',
                'project' => 'Project',
                'vendor' => 'Vendor',
                'judul' => 'Aktivitas',
                'deskripsi' => 'Ringkasan',
            ]),
            default => array_merge([
                'project' => 'Project',
                'kode' => 'Kode',
            ], $identity, [
                'vendor' => 'Vendor',
                'layanan' => 'Layanan',
                'status' => 'Status Booking',
                'progress' => 'Progres Visible',
                'target_mulai' => 'Target Mulai',
                'target_selesai' => 'Target Selesai',
                'nilai' => 'Nilai',
                'dibayar' => 'Dibayar',
                'sisa' => 'Sisa',
                'terlambat' => 'Terlambat',
            ]),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(string $type, array $filters, ?Client $client = null): Collection
    {
        return match ($type) {
            'terlambat' => $this->progressRows($filters, $client, true),
            'pembayaran' => $this->paymentRows($filters, $client),
            'dokumen' => $this->documentRows($filters, $client),
            'aktivitas' => $this->monitoring->activityFeed($filters, $client),
            default => $this->progressRows($filters, $client, false),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(string $type, array $filters, ?Client $client = null): StreamedResponse
    {
        $headers = $this->headers($type, $client !== null);
        $rows = $this->rows($type, $filters, $client);

        return response()->stream(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w+');

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_values($headers));

            foreach ($rows as $row) {
                $line = [];
                foreach (array_keys($headers) as $key) {
                    $line[] = $this->csvCell($row[$key] ?? '');
                }
                fputcsv($handle, $line);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$this->filename($type, 'csv').'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportPdf(string $type, array $filters, ?Client $client = null): Response
    {
        $headers = $this->headers($type, $client !== null);
        $rows = $this->rows($type, $filters, $client)
            ->map(function (array $row) use ($headers): array {
                $line = [];
                foreach (array_keys($headers) as $key) {
                    $line[] = (string) ($row[$key] ?? '');
                }

                return $line;
            })
            ->all();

        return Pdf::loadView('reports.pdf', [
            'title' => $this->label($type),
            'headers' => array_values($headers),
            'rows' => $rows,
            'filterSummary' => $this->filterSummary($filters, $client),
            'generatedAt' => now()->translatedFormat('d F Y H:i'),
        ])
            ->setPaper('a4', 'landscape')
            ->stream($this->filename($type, 'pdf'));
    }

    private function filename(string $type, string $extension): string
    {
        return 'laporan-'.$type.'-'.now()->format('Ymd-His').'.'.$extension;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, string>
     */
    private function filterSummary(array $filters, ?Client $client): array
    {
        $summary = [];

        if (! empty($filters['project_id'])) {
            $summary[] = 'Project: '.(Project::whereKey((int) $filters['project_id'])->value('nama_project') ?? '—');
        }

        if (! empty($filters['vendor_id'])) {
            $summary[] = 'Vendor: '.(Vendor::whereKey((int) $filters['vendor_id'])->value('nama_vendor') ?? '—');
        }

        if (($filters['status'] ?? null) !== null && ($filters['status'] ?? '') !== '') {
            $summary[] = 'Status: '.(string) $filters['status'];
        }

        if (! empty($filters['dari'])) {
            $summary[] = 'Dari: '.(string) $filters['dari'];
        }

        if (! empty($filters['sampai'])) {
            $summary[] = 'Sampai: '.(string) $filters['sampai'];
        }

        if (trim((string) ($filters['q'] ?? '')) !== '') {
            $summary[] = 'Cari: '.(string) $filters['q'];
        }

        if ($client) {
            $summary[] = 'Scope: project milik '.$client->nama_lengkap;
        }

        return $summary;
    }

    private function csvCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function progressRows(array $filters, ?Client $client, bool $onlyOverdue): Collection
    {
        $assignments = $onlyOverdue
            ? $this->monitoring->overdueAssignments($filters, $client)
            : $this->monitoring->assignments($filters, $client);

        return $assignments->map(function (ProjectVendor $assignment) use ($client): array {
            $visibleProgress = $this->progress->fromUpdates($assignment->progressUpdates);
            $recap = $this->payments->recap($assignment, $assignment->payments);
            $overdue = $this->overdue->isOverdue($assignment, $visibleProgress);

            $row = [
                'project' => $assignment->project?->nama_project ?? '—',
                'kode' => $assignment->project?->kode_project ?? '—',
            ];

            if (! $client) {
                $row['client'] = $assignment->project?->client?->nama_lengkap ?? '—';
            }

            return array_merge($row, [
                'vendor' => $assignment->vendor?->nama_vendor ?? '—',
                'layanan' => $assignment->vendorService?->nama_layanan ?? '—',
                'status' => $assignment->bookingStatus?->nama_status ?? '—',
                'progress' => number_format($visibleProgress, 2, '.', ''),
                'target_mulai' => $assignment->target_mulai?->toDateString() ?? '',
                'target_selesai' => $assignment->target_selesai?->toDateString() ?? '',
                'selisih_hari' => $overdue && $assignment->target_selesai
                    ? (string) $assignment->target_selesai->diffInDays(today())
                    : '0',
                'nilai' => $recap['total_nilai'],
                'dibayar' => $recap['total_dibayar'],
                'sisa' => $recap['sisa'],
                'terlambat' => $overdue ? 'Ya' : 'Tidak',
            ]);
        })->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function paymentRows(array $filters, ?Client $client): Collection
    {
        return $this->monitoring->payments($filters, $client)->map(function (ProjectVendorPayment $payment) use ($client): array {
            $row = [
                'project' => $payment->projectVendor?->project?->nama_project ?? '—',
                'kode' => $payment->projectVendor?->project?->kode_project ?? '—',
            ];

            if (! $client) {
                $row['client'] = $payment->projectVendor?->project?->client?->nama_lengkap ?? '—';
            }

            return array_merge($row, [
                'vendor' => $payment->projectVendor?->vendor?->nama_vendor ?? '—',
                'termin' => (string) (int) $payment->termin_ke,
                'jumlah' => (string) $payment->jumlah,
                'dibayar' => (string) $payment->jumlah_dibayar,
                'sisa' => $this->payments->remaining($payment),
                'jatuh_tempo' => $payment->tanggal_jatuh_tempo?->toDateString() ?? '',
                'tanggal_bayar' => $payment->tanggal_bayar?->toDateString() ?? '',
                'metode' => (string) ($payment->metode ?? ''),
                'status' => $this->payments->statusName($payment),
            ]);
        })->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function documentRows(array $filters, ?Client $client): Collection
    {
        return $this->monitoring->documents($filters, $client)->map(function (ProjectVendorDocument $document) use ($client): array {
            $row = [
                'project' => $document->projectVendor?->project?->nama_project ?? '—',
                'kode' => $document->projectVendor?->project?->kode_project ?? '—',
            ];

            if (! $client) {
                $row['client'] = $document->projectVendor?->project?->client?->nama_lengkap ?? '—';
            }

            return array_merge($row, [
                'vendor' => $document->projectVendor?->vendor?->nama_vendor ?? '—',
                'jenis' => $document->documentType?->nama_jenis ?? '—',
                'nomor' => (string) ($document->nomor_dokumen ?? ''),
                'tanggal' => $document->tanggal_dokumen?->toDateString() ?? '',
                'nama_file' => (string) $document->nama_file,
                'versi' => (string) (int) $document->versi,
                'visibilitas' => $document->is_visible_to_client ? 'Terlihat' : 'Internal',
                'keterangan' => (string) ($document->keterangan ?? ''),
            ]);
        })->values();
    }
}
