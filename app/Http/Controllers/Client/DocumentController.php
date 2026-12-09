<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\ProjectVendorDocument;
use App\Services\ClientStateBuilder;
use App\Support\DocumentDownloader;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    public function __construct(
        private readonly ClientStateBuilder $state,
        private readonly DocumentDownloader $downloader
    ) {}

    public function index(
        Request $request,
        Project $project,
        ProjectVendor $assignment
    ): View {
        $client = $request->user()->client;

        abort_unless($client, 403);

        $ownedProject = $client->projects()
            ->whereKey($project->getKey())
            ->firstOrFail();

        $this->authorize('view', $ownedProject);

        $ownedAssignment = $ownedProject->projectVendors()
            ->whereKey($assignment->getKey())
            ->firstOrFail();

        $state = $this->state->forClient($client);

        $projectState = collect($state['projects'])
            ->firstWhere('id', (int) $ownedProject->id_project) ?? [];

        $vendorState = collect($projectState['vendors'] ?? [])
            ->firstWhere('id', (int) $ownedAssignment->id_project_vendor);

        abort_unless($vendorState, 404);

        return view('client.projects.documents.index', [
            'client' => $client,
            'project' => $ownedProject,
            'assignment' => $ownedAssignment->load(['vendor', 'vendorService', 'bookingStatus']),
            'documents' => $vendorState['dokumen'] ?? [],
        ]);
    }

    public function download(Request $request, ProjectVendorDocument $document): StreamedResponse
    {
        abort_unless($request->user()->client, 403);

        $this->authorize('download', $document);

        return $this->downloader->download($document);
    }
}
