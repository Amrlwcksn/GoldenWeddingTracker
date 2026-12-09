<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentRealizationRequest;
use App\Http\Requests\PaymentTermRequest;
use App\Http\Requests\PaymentVoidRequest;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorPayment;
use App\Services\PaymentService;
use App\Support\DocumentDownloadUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly DocumentDownloadUrl $urls
    ) {}

    public function index(Project $project, ProjectVendor $assignment): View
    {
        $this->authorize('viewAny', [ProjectVendorPayment::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);
        $this->payments->syncStatusesForAssignment($assignment);

        $payments = $assignment->payments()
            ->with(['status', 'document', 'creator'])
            ->orderBy('termin_ke')
            ->get();

        $proofUrls = $payments
            ->filter(fn (ProjectVendorPayment $payment) => $payment->document !== null)
            ->mapWithKeys(fn (ProjectVendorPayment $payment) => [
                $payment->id_payment => $this->urls->admin($project, $assignment, $payment->document),
            ])
            ->all();

        $remaining = $payments
            ->mapWithKeys(fn (ProjectVendorPayment $payment) => [
                $payment->id_payment => $this->payments->remaining($payment),
            ])
            ->all();

        return view('admin.projects.payments.index', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService']),
            'payments' => $payments,
            'recap' => $this->payments->recap($assignment, $payments),
            'proofUrls' => $proofUrls,
            'remaining' => $remaining,
        ]);
    }

    public function create(Project $project, ProjectVendor $assignment): View
    {
        $this->authorize('create', [ProjectVendorPayment::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);
        $nextTerm = (int) ProjectVendorPayment::withTrashed()
            ->where('project_vendor_id', $assignment->id_project_vendor)
            ->max('termin_ke') + 1;

        return view('admin.projects.payments.create', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService']),
            'nextTerm' => $nextTerm,
        ]);
    }

    public function store(
        PaymentTermRequest $request,
        Project $project,
        ProjectVendor $assignment
    ): RedirectResponse {
        $this->authorize('create', [ProjectVendorPayment::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);

        $this->payments->createTerm($assignment, $request->validated(), $request->user());

        $targetRoute = $request->input('redirect_to') === 'manage'
            ? 'admin.projects.assignments.manage'
            : 'admin.projects.assignments.payments.index';

        return redirect()
            ->route($targetRoute, [$project, $assignment])
            ->with('success', 'Termin pembayaran berhasil dibuat.');
    }

    public function edit(
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorPayment $payment
    ): View {
        $assignment = $this->scopedAssignment($project, $assignment);
        $payment = $this->scopedPayment($assignment, $payment);

        $this->authorize('update', [$payment, $project, $assignment]);

        $this->payments->syncStatusesForAssignment($assignment);

        $payment->load(['status', 'document']);

        return view('admin.projects.payments.edit', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService']),
            'payment' => $payment,
            'documents' => $this->documentOptions($assignment),
            'proofUrl' => $payment->document
                ? $this->urls->admin($project, $assignment, $payment->document)
                : null,
            'remaining' => $this->payments->remaining($payment),
        ]);
    }

    public function update(
        PaymentTermRequest $request,
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorPayment $payment
    ): RedirectResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $payment = $this->scopedPayment($assignment, $payment);

        $this->authorize('update', [$payment, $project, $assignment]);

        $this->payments->updateTerm($payment, $request->validated(), $request->user());

        return redirect()
            ->route('admin.projects.assignments.payments.index', [$project, $assignment])
            ->with('success', 'Termin pembayaran berhasil diperbarui.');
    }

    public function updateRealization(
        PaymentRealizationRequest $request,
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorPayment $payment
    ): RedirectResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $payment = $this->scopedPayment($assignment, $payment);

        $this->authorize('update', [$payment, $project, $assignment]);

        $this->payments->recordRealization($payment, $request->validated(), $request->user());

        $targetRoute = $request->input('redirect_to') === 'manage'
            ? 'admin.projects.assignments.manage'
            : 'admin.projects.assignments.payments.index';

        return redirect()
            ->route($targetRoute, [$project, $assignment])
            ->with('success', 'Realisasi pembayaran berhasil dicatat.');
    }

    public function destroy(
        PaymentVoidRequest $request,
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorPayment $payment
    ): RedirectResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $payment = $this->scopedPayment($assignment, $payment);

        $this->authorize('delete', [$payment, $project, $assignment]);

        $this->payments->void($payment, (string) $request->validated('alasan'), $request->user());

        return redirect()
            ->route('admin.projects.assignments.payments.index', [$project, $assignment])
            ->with('success', 'Termin pembayaran di-void. Alasan tersimpan di catatan audit.');
    }

    /**
     * @return array<int, string>
     */
    private function documentOptions(ProjectVendor $assignment): array
    {
        return $assignment->documents()
            ->with('documentType')
            ->orderByDesc('created_at')
            ->get()
            ->mapWithKeys(fn ($document) => [
                $document->id_document => trim(
                    ($document->documentType?->nama_jenis ?? 'Dokumen').' · '.$document->nama_file
                ),
            ])
            ->all();
    }

    private function scopedAssignment(Project $project, ProjectVendor $assignment): ProjectVendor
    {
        return $project->projectVendors()
            ->whereKey($assignment->getKey())
            ->firstOrFail();
    }

    private function scopedPayment(
        ProjectVendor $assignment,
        ProjectVendorPayment $payment
    ): ProjectVendorPayment {
        return $assignment->payments()
            ->whereKey($payment->getKey())
            ->firstOrFail();
    }
}
