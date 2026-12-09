<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\ClientStateBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private readonly ClientStateBuilder $state) {}

    public function show(Request $request, Project $project): View
    {
        $client = $request->user()->client;

        abort_unless($client, 403);

        // Scope selalu diturunkan dari user yang login, bukan dari request.
        // Hanya kolom yang boleh dilihat client yang di-select.
        // catatan_internal sengaja tidak pernah dimuat ke response client.
        $project = $client->projects()
            ->select([
                'id_project',
                'client_id',
                'status_id',
                'kode_project',
                'nama_project',
                'jenis_acara',
                'tanggal_acara',
                'waktu_mulai',
                'waktu_selesai',
                'lokasi_acara',
                'jumlah_tamu',
                'catatan_client',
            ])
            ->with([
                'status',
                'projectVendors' => fn ($query) => $query
                    ->select([
                        'id_project_vendor',
                        'project_id',
                        'vendor_id',
                        'vendor_service_id',
                        'status_booking_id',
                        'harga_kesepakatan',
                        'jumlah_dp',
                        'tanggal_booking',
                        'tanggal_kesepakatan',
                        'target_mulai',
                        'target_selesai',
                        'catatan_client',
                    ])
                    ->orderByDesc('id_project_vendor'),
                'projectVendors.vendor' => fn ($query) => $query->select(['id_vendor', 'nama_vendor']),
                'projectVendors.vendorService' => fn ($query) => $query->select(['id_vendor_service', 'nama_layanan']),
                'projectVendors.bookingStatus' => fn ($query) => $query->select(['id_status', 'nama_status']),
            ])
            ->whereKey($project->getKey())
            ->firstOrFail();

        $this->authorize('view', $project);

        $state = $this->state->forClient($client);

        $projectState = collect($state['projects'])
            ->firstWhere('id', (int) $project->getKey()) ?? [];

        $daysToEvent = $project->tanggal_acara
            ? max(0, (int) today()->diffInDays($project->tanggal_acara->copy()->startOfDay(), false))
            : null;

        return view('client.projects.show', [
            'client' => $client,
            'project' => $project,
            'projectState' => $projectState,
            'projectProgress' => (float) ($projectState['progress'] ?? 0),
            'daysToEvent' => $daysToEvent,
            'visibleByAssignment' => collect($projectState['vendors'] ?? [])
                ->keyBy('id')
                ->all(),
        ]);
    }
}
