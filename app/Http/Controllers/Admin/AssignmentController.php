<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatusName;
use App\Enums\WorkStatusName;
use App\Http\Controllers\Controller;
use App\Http\Requests\AssignmentRequest;
use App\Http\Requests\ChangeBookingStatusRequest;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\VendorService;
use App\Services\AssignmentService;
use App\Services\PaymentService;
use App\Services\VendorCatalogService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function __construct(
        private readonly AssignmentService $assignments,
        private readonly VendorCatalogService $catalog,
        private readonly PaymentService $payments
    ) {}

    public function manage(Project $project, ProjectVendor $assignment): View
    {
        $this->authorize('update', [$assignment, $project]);

        $assignment = $project->projectVendors()
            ->whereKey($assignment->getKey())
            ->firstOrFail();

        $this->payments->syncStatusesForAssignment($assignment);

        $assignment->load([
            'vendor',
            'vendorService.category',
            'bookingStatus',
        ]);

        $payments = $assignment->payments()
            ->with(['status', 'document'])
            ->orderBy('termin_ke')
            ->get();

        $updates = $assignment->progressUpdates()
            ->with(['workStatus', 'creator', 'media'])
            ->orderByDesc('created_at')
            ->orderByDesc('id_update')
            ->limit(10)
            ->get();

        $documents = $assignment->documents()
            ->with('documentType')
            ->orderByDesc('created_at')
            ->get(['id_document', 'project_vendor_id', 'jenis_dokumen_id', 'nomor_dokumen', 'nama_file', 'versi']);

        $remaining = $payments
            ->mapWithKeys(fn ($payment) => [
                $payment->id_payment => $this->payments->remaining($payment),
            ])
            ->all();

        $workStatuses = collect(WorkStatusName::cases())
            ->mapWithKeys(fn (WorkStatusName $status) => [$status->value => $status->label()])
            ->all();

        return view('admin.projects.assignments.manage', [
            'project' => $project,
            'assignment' => $assignment,
            'payments' => $payments,
            'recap' => $this->payments->recap($assignment, $payments),
            'remaining' => $remaining,
            'updates' => $updates,
            'documents' => $documents,
            'workStatuses' => $workStatuses,
            'nextTerminKe' => (int) ($payments->max('termin_ke') ?? 0) + 1,
        ]);
    }

    public function create(Request $request, Project $project): View
    {
        $this->authorize('create', $project);

        return view('admin.projects.assignments.create', [
            'project' => $project,
            'services' => $this->assignableServices($request),
            'statuses' => [
                BookingStatusName::Pending->value => BookingStatusName::Pending->label(),
                BookingStatusName::Confirmed->value => BookingStatusName::Confirmed->label(),
            ],
        ]);
    }

    public function store(AssignmentRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', $project);

        $assignment = $this->assignments->create($project, $request->validated(), $request->user());

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Vendor berhasil di-assign ke project.');
    }

    public function edit(Project $project, ProjectVendor $assignment): View
    {
        $this->authorize('update', [$assignment, $project]);

        return view('admin.projects.assignments.edit', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService', 'bookingStatus']),
            'transitions' => $this->assignments->allowedTransitions($assignment),
        ]);
    }

    public function update(AssignmentRequest $request, Project $project, ProjectVendor $assignment): RedirectResponse
    {
        $this->authorize('update', [$assignment, $project]);

        $this->assignments->update($assignment, $request->validated(), $request->user());

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Data assignment berhasil diperbarui.');
    }

    public function status(ChangeBookingStatusRequest $request, Project $project, ProjectVendor $assignment): RedirectResponse
    {
        $this->authorize('update', [$assignment, $project]);

        $data = $request->validated();
        $this->assignments->changeStatus(
            $assignment,
            $data['status'],
            $request->user(),
            $data['alasan'] ?? null
        );

        $message = match ($data['status']) {
            BookingStatusName::Confirmed->value => 'Booking dikonfirmasi. Termin DP dibuat otomatis bila ada.',
            BookingStatusName::Cancelled->value => 'Booking dibatalkan. Alasan disimpan pada catatan internal.',
            BookingStatusName::Completed->value => 'Booking ditandai selesai.',
            default => 'Status booking berhasil diperbarui.',
        };

        return back()->with('success', $message);
    }

    public function destroy(Project $project, ProjectVendor $assignment): RedirectResponse
    {
        $this->authorize('delete', [$assignment, $project]);

        $this->assignments->delete($assignment, auth()->user());

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Assignment dihapus. Data dapat dipulihkan melalui tab Arsip.');
    }

    public function restore(Project $project, ProjectVendor $assignment): RedirectResponse
    {
        $this->authorize('restore', [$assignment, $project]);

        $this->assignments->restore($assignment, auth()->user());

        return redirect()
            ->route('admin.projects.show', [$project, 'arsip' => 1])
            ->with('success', 'Assignment berhasil dipulihkan.');
    }

    /**
     * @return Collection<int, VendorService>
     */
    private function assignableServices(Request $request)
    {
        $vendorId = $request->integer('vendor_id') ?: null;

        return $this->catalog->assignableServices($vendorId)->get();
    }
}
