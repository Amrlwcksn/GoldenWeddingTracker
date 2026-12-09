<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportExportRequest;
use App\Http\Requests\ReportFilterRequest;
use App\Models\BookingStatus;
use App\Models\Client;
use App\Models\PaymentStatus;
use App\Models\ProjectStatus;
use App\Models\WorkStatus;
use App\Services\MonitoringService;
use App\Services\ReportService;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    public function index(
        ReportFilterRequest $request,
        ReportService $reports,
        MonitoringService $monitoring
    ): View {
        $client = $this->client($request);
        $filters = $this->filters($request, $client);
        $type = (string) $filters['jenis'];

        // Feed aktivitas dipakai dua kali di halaman ini (tabel + sidebar).
        // Hitung sekali agar tidak menjalankan tiga query yang sama.
        $activity = $monitoring->activityFeed($filters, $client, 20);

        return view('client.reports.index', [
            'client' => $client,
            'types' => $reports->types(),
            'type' => $type,
            'filters' => $filters,
            'headers' => $reports->headers($type, true),
            'rows' => $type === 'aktivitas' ? $activity : $reports->rows($type, $filters, $client),
            'kpi' => $monitoring->clientKpi($client),
            'chart' => $monitoring->progressChart($client, 6),
            'activity' => $activity,
            'duePayments' => $monitoring->duePayments($client, 5),
            'projects' => $client->projects()->orderBy('nama_project')->get(['id_project', 'nama_project']),
            'statuses' => $this->statuses(),
        ]);
    }

    public function export(ReportExportRequest $request, ReportService $reports): Response
    {
        $client = $this->client($request);
        $filters = $this->filters($request, $client);
        $type = (string) $filters['jenis'];
        $format = (string) $request->validated('format');

        return $format === 'pdf'
            ? $reports->exportPdf($type, $filters, $client)
            : $reports->exportCsv($type, $filters, $client);
    }

    private function client(ReportFilterRequest $request): Client
    {
        $client = $request->user()?->client;

        abort_unless($client, 403);

        return $client;
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(ReportFilterRequest $request, Client $client): array
    {
        $validated = $request->validated();

        if (! empty($validated['project_id'])) {
            $project = $client->projects()->whereKey((int) $validated['project_id'])->firstOrFail();
            $this->authorize('view', $project);
        }

        return [
            'jenis' => (string) ($validated['jenis'] ?? 'progres'),
            'q' => trim((string) ($validated['q'] ?? '')),
            'project_id' => $validated['project_id'] ?? null,
            'vendor_id' => $validated['vendor_id'] ?? null,
            'status' => (string) ($validated['status'] ?? ''),
            'dari' => (string) ($validated['dari'] ?? ''),
            'sampai' => (string) ($validated['sampai'] ?? ''),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function statuses(): array
    {
        return collect()
            ->merge(BookingStatus::query()->pluck('nama_status'))
            ->merge(PaymentStatus::query()->pluck('nama_status'))
            ->merge(ProjectStatus::query()->pluck('nama_status'))
            ->merge(WorkStatus::query()->pluck('nama_status'))
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
