<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MonitoringService;
use App\Services\OverdueService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly MonitoringService $monitoring,
        private readonly OverdueService $overdue
    ) {}

    public function index(): View
    {
        $kpi = $this->monitoring->adminKpi();

        $stats = [
            'clients' => $kpi['clients'],
            'projects' => $kpi['projects'],
            'active_projects' => $kpi['active_projects'],
            'vendors' => $kpi['vendors'],
            'assignments' => $kpi['assignments'],
            'total_nilai' => $kpi['total_nilai'],
            'total_dibayar' => $kpi['total_dibayar'],
            'sisa' => $kpi['sisa'],
        ];

        // Rata-rata memakai progres visible agar konsisten dengan modul lain.
        $averageProgress = (float) $kpi['rata_progress'];

        $upcomingProjects = $this->monitoring->upcomingProjects(5);

        $overdue = $this->overdue->assignments(5);
        $overdueAssignments = (int) $kpi['terlambat'];

        $chart = $this->monitoring->progressChart(null, 6);
        $activity = $this->monitoring->activityFeed([], null, 10);
        $duePayments = $this->monitoring->duePayments(null, 5);

        return view('admin.dashboard', compact(
            'kpi',
            'stats',
            'averageProgress',
            'upcomingProjects',
            'overdueAssignments',
            'overdue',
            'chart',
            'activity',
            'duePayments'
        ));
    }
}
