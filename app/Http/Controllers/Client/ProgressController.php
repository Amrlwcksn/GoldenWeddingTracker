<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectVendor;
use App\Models\VendorUpdateMedia;
use App\Services\ClientStateBuilder;
use App\Support\MediaDownloader;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProgressController extends Controller
{
    public function __construct(
        private readonly ClientStateBuilder $state,
        private readonly MediaDownloader $downloader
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

        return view('client.projects.assignments.progress', [
            'client' => $client,
            'project' => $ownedProject,
            'assignment' => $ownedAssignment->load(['vendor', 'vendorService', 'bookingStatus']),
            'projectState' => $projectState,
            'vendorState' => $vendorState,
        ]);
    }

    public function downloadMedia(Request $request, VendorUpdateMedia $media): StreamedResponse
    {
        $client = $request->user()->client;

        abort_unless($client, 403);

        $this->authorize('download', $media);

        return $this->downloader->download($media);
    }
}
