<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportExportRequest;
use App\Http\Requests\ReportFilterRequest;
use App\Models\BookingStatus;
use App\Models\PaymentStatus;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Vendor;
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
        $this->authorize('viewAny', Project::class);

        $filters = $this->filters($request);
        $type = (string) $filters['jenis'];

        return view('admin.reports.index', [
            'types' => $reports->types(),
            'type' => $type,
            'filters' => $filters,
            'headers' => $reports->headers($type),
            'rows' => $reports->rows($type, $filters),
            'kpi' => $monitoring->adminKpi(),
            'chart' => $monitoring->progressChart(null, 6),
            'activity' => $monitoring->activityFeed($filters, null, 20),
            'duePayments' => $monitoring->duePayments(null, 5),
            'projects' => Project::orderBy('nama_project')->get(['id_project', 'nama_project']),
            'vendors' => Vendor::orderBy('nama_vendor')->get(['id_vendor', 'nama_vendor']),
            'statuses' => $this->statuses(),
        ]);
    }

    public function export(ReportExportRequest $request, ReportService $reports): Response
    {
        $this->authorize('viewAny', Project::class);

        $filters = $this->filters($request);
        $type = (string) $filters['jenis'];
        $format = (string) $request->validated('format');

        return $format === 'pdf'
            ? $reports->exportPdf($type, $filters)
            : $reports->exportCsv($type, $filters);
    }

    /**
     * @return array<string, string>
     */
    private function filters(ReportFilterRequest $request): array
    {
        $validated = $request->validated();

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
