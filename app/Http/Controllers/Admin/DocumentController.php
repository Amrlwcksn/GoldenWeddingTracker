<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentIndexRequest;
use App\Http\Requests\DocumentUpdateRequest;
use App\Http\Requests\DocumentUploadRequest;
use App\Models\DocumentType;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Services\DocumentService;
use App\Support\DocumentDownloader;
use App\Support\DocumentDownloadUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        private readonly DocumentService $documents,
        private readonly DocumentDownloader $downloader,
        private readonly DocumentDownloadUrl $urls
    ) {}

    public function index(
        DocumentIndexRequest $request,
        Project $project,
        ProjectVendor $assignment
    ): View {
        $this->authorize('viewAny', [ProjectVendorDocument::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);
        $filters = $request->validated();
        $arsip = $request->boolean('arsip');

        $query = $assignment->documents();

        if ($arsip) {
            $query->onlyTrashed();
        }

        $documents = $query
            ->with(['documentType', 'uploader'])
            ->when(! blank($filters['jenis_dokumen_id'] ?? null), fn ($q) => $q
                ->where('jenis_dokumen_id', $filters['jenis_dokumen_id']))
            ->when(! blank($filters['dari'] ?? null), fn ($q) => $q
                ->whereDate('tanggal_dokumen', '>=', $filters['dari']))
            ->when(! blank($filters['sampai'] ?? null), fn ($q) => $q
                ->whereDate('tanggal_dokumen', '<=', $filters['sampai']))
            ->when($request->boolean('latest'), fn ($q) => $q->where('is_latest', true))
            ->orderByDesc('created_at')
            ->orderByDesc('id_document')
            ->paginate(15)
            ->withQueryString();

        $downloadUrls = $arsip
            ? []
            : $documents->getCollection()
                ->mapWithKeys(fn ($document) => [
                    $document->id_document => $this->urls->admin($project, $assignment, $document),
                ])
                ->all();

        return view('admin.projects.documents.index', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService']),
            'documents' => $documents,
            'downloadUrls' => $downloadUrls,
            'types' => $this->types(),
            'filters' => $filters,
            'arsip' => $arsip,
        ]);
    }

    public function create(Project $project, ProjectVendor $assignment): View
    {
        $this->authorize('create', [ProjectVendorDocument::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);

        return view('admin.projects.documents.create', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService']),
            'types' => $this->types(),
        ]);
    }

    public function store(
        DocumentUploadRequest $request,
        Project $project,
        ProjectVendor $assignment
    ): RedirectResponse {
        $this->authorize('create', [ProjectVendorDocument::class, $project, $assignment]);

        $assignment = $this->scopedAssignment($project, $assignment);

        $this->documents->upload(
            $assignment,
            $request->validated(),
            $request->user(),
            $request->file('file')
        );

        return redirect()
            ->route('admin.projects.assignments.documents.index', [$project, $assignment])
            ->with('success', 'Dokumen berhasil diunggah dan versi terbaru diperbarui.');
    }

    public function edit(
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorDocument $document
    ): View {
        $assignment = $this->scopedAssignment($project, $assignment);
        $document = $this->scopedDocument($assignment, $document);

        $this->authorize('update', [$document, $project, $assignment]);

        return view('admin.projects.documents.edit', [
            'project' => $project,
            'assignment' => $assignment->load(['vendor', 'vendorService']),
            'document' => $document->load('documentType'),
            'downloadUrl' => $this->urls->admin($project, $assignment, $document),
        ]);
    }

    public function update(
        DocumentUpdateRequest $request,
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorDocument $document
    ): RedirectResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $document = $this->scopedDocument($assignment, $document);

        $this->authorize('update', [$document, $project, $assignment]);

        $this->documents->updateMetadata($document, $request->validated());

        return redirect()
            ->route('admin.projects.assignments.documents.index', [$project, $assignment])
            ->with('success', 'Metadata dokumen berhasil diperbarui.');
    }

    public function destroy(
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorDocument $document
    ): RedirectResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $document = $this->scopedDocument($assignment, $document);

        $this->authorize('delete', [$document, $project, $assignment]);

        $this->documents->archive($document);

        return redirect()
            ->route('admin.projects.assignments.documents.index', [$project, $assignment])
            ->with('success', 'Dokumen diarsipkan. Versi lama tetap tersimpan.');
    }

    public function restore(
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorDocument $document
    ): RedirectResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $document = $assignment->documents()->onlyTrashed()
            ->whereKey($document->getKey())
            ->firstOrFail();

        $this->authorize('restore', [$document, $project, $assignment]);

        $this->documents->restore($document);

        return redirect()
            ->route('admin.projects.assignments.documents.index', [$project, $assignment])
            ->with('success', 'Dokumen berhasil dipulihkan.');
    }

    public function download(
        Project $project,
        ProjectVendor $assignment,
        ProjectVendorDocument $document
    ): StreamedResponse {
        $assignment = $this->scopedAssignment($project, $assignment);
        $document = $this->scopedDocument($assignment, $document);

        $this->authorize('download', $document);

        return $this->downloader->download($document);
    }

    /**
     * @return array<int, string>
     */
    private function types(): array
    {
        return DocumentType::orderBy('id_jenis_dokumen')
            ->pluck('nama_jenis', 'id_jenis_dokumen')
            ->all();
    }

    private function scopedAssignment(Project $project, ProjectVendor $assignment): ProjectVendor
    {
        return $project->projectVendors()
            ->whereKey($assignment->getKey())
            ->firstOrFail();
    }

    private function scopedDocument(
        ProjectVendor $assignment,
        ProjectVendorDocument $document
    ): ProjectVendorDocument {
        return $assignment->documents()
            ->whereKey($document->getKey())
            ->firstOrFail();
    }
}
