<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WorkStatusName;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProgressIndexRequest;
use App\Http\Requests\ProgressRequest;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\VendorProgressUpdate;
use App\Models\VendorUpdateMedia;
use App\Services\OverdueService;
use App\Services\ProgressService;
use App\Support\MediaDownloader;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgressController extends Controller
{
    public function __construct(
        private readonly ProgressService $progress,
        private readonly OverdueService $overdue,
        private readonly MediaDownloader $downloader
    ) {}

    public function index(
        ProgressIndexRequest $request,
        Project $project,
        ProjectVendor $assignment
    ): View {
        $this->authorize('viewAny', [VendorProgressUpdate::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);
        $filters = $request->validated();

        $updates = $assignment->progressUpdates()
            ->with(['workStatus', 'creator', 'media'])
            ->when(! blank($filters['dari'] ?? null), fn ($query) => $query->whereDate('created_at', '>=', $filters['dari']))
            ->when(! blank($filters['sampai'] ?? null), fn ($query) => $query->whereDate('created_at', '<=', $filters['sampai']))
            ->when(! blank($filters['status_pekerjaan'] ?? null), function ($query) use ($filters) {
                $query->whereHas('workStatus', fn ($status) => $status
                    ->where('nama_status', $filters['status_pekerjaan']));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_update')
            ->paginate(15)
            ->withQueryString();

        return view('admin.projects.progress.index', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService', 'bookingStatus']),
            'updates' => $updates,
            'statuses' => $this->statuses(),
            'filters' => $filters,
            'progressTerkini' => (float) $assignment->progress_terkini,
            'overdue' => $this->overdue->isOverdue($assignment),
        ]);
    }

    public function create(Project $project, ProjectVendor $assignment): View
    {
        $this->authorize('create', [VendorProgressUpdate::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);

        return view('admin.projects.progress.create', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService']),
            'progressLama' => (string) $assignment->progress_terkini,
            'statuses' => $this->statuses(),
            'update' => null,
        ]);
    }

    public function store(
        ProgressRequest $request,
        Project $project,
        ProjectVendor $assignment
    ): RedirectResponse {
        $this->authorize('create', [VendorProgressUpdate::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);

        $this->progress->record(
            $assignment,
            $request->validated(),
            $request->user(),
            $request->file('media') ?? []
        );

        return $this->redirectWithMediaNotice(
            $project,
            $assignment,
            'Update progres berhasil disimpan dan langsung tampil di portal client.',
            $request->input('redirect_to')
        );
    }

    public function edit(
        Project $project,
        ProjectVendor $assignment,
        VendorProgressUpdate $update
    ): View {
        $assignment = $this->scopedAssignment($project, $assignment);
        $update = $this->scopedUpdate($assignment, $update);

        $this->authorize('update', [$update, $assignment, $project]);

        return view('admin.projects.progress.edit', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService']),
            'update' => $update->load('media'),
            'progressLama' => (string) ($update->progress_lama ?? '0.00'),
            'statuses' => $this->statuses(),
            'isLatest' => $this->isLatest($assignment, $update),
        ]);
    }

    public function update(
        ProgressRequest $request,
        Project $project,
        ProjectVendor $assignment,
        VendorProgressUpdate $update
    ): RedirectResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $update = $this->scopedUpdate($assignment, $update);

        $this->authorize('update', [$update, $assignment, $project]);

        $this->progress->update(
            $update,
            $request->validated(),
            $request->user(),
            $request->file('media') ?? []
        );

        return $this->redirectWithMediaNotice(
            $project,
            $assignment,
            'Update progres berhasil diperbarui.'
        );
    }

    public function destroy(
        Project $project,
        ProjectVendor $assignment,
        VendorProgressUpdate $update
    ): RedirectResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $update = $this->scopedUpdate($assignment, $update);

        $this->authorize('delete', [$update, $assignment, $project]);

        $this->progress->delete($update, auth()->user());

        return redirect()
            ->route('admin.projects.assignments.progress.index', [$project, $assignment])
            ->with('success', 'Update progres dihapus. Riwayat dapat ditinjau melalui audit database.');
    }

    public function downloadMedia(
        Project $project,
        ProjectVendor $assignment,
        VendorProgressUpdate $update,
        VendorUpdateMedia $media
    ): StreamedResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $update = $this->scopedUpdate($assignment, $update);
        $media = $update->media()->whereKey($media->getKey())->firstOrFail();

        $this->authorize('download', $media);

        return $this->downloader->download($media);
    }

    /**
     * @return array<string, string>
     */
    private function statuses(): array
    {
        return collect(WorkStatusName::cases())
            ->mapWithKeys(fn (WorkStatusName $status) => [$status->value => $status->label()])
            ->all();
    }

    private function scopedAssignment(Project $project, ProjectVendor $assignment): ProjectVendor
    {
        return $project->projectVendors()
            ->whereKey($assignment->getKey())
            ->firstOrFail();
    }

    private function scopedUpdate(ProjectVendor $assignment, VendorProgressUpdate $update): VendorProgressUpdate
    {
        return $assignment->progressUpdates()
            ->whereKey($update->getKey())
            ->firstOrFail();
    }

    private function isLatest(ProjectVendor $assignment, VendorProgressUpdate $update): bool
    {
        $latest = $assignment->progressUpdates()
            ->orderByDesc('created_at')
            ->orderByDesc('id_update')
            ->first();

        return $latest && (int) $latest->id_update === (int) $update->id_update;
    }

    private function redirectWithMediaNotice(
        Project $project,
        ProjectVendor $assignment,
        string $message,
        ?string $redirectTo = null
    ): RedirectResponse {
        $targetRoute = $redirectTo === 'manage'
            ? 'admin.projects.assignments.manage'
            : 'admin.projects.assignments.progress.index';

        $redirect = redirect()
            ->route($targetRoute, [$project, $assignment])
            ->with('success', $message);

        if ($this->progress->mediaErrors() !== []) {
            $redirect->with('error', implode(' ', $this->progress->mediaErrors()));
        }

        return $redirect;
    }
}
