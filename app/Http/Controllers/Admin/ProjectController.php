<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProjectStatusName;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeProjectStatusRequest;
use App\Http\Requests\ProjectRequest;
use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Services\OverdueService;
use App\Services\ProjectService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(
        private readonly ProjectService $projects,
        private readonly OverdueService $overdue
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status', '');
        $dari = (string) $request->query('dari', '');
        $sampai = (string) $request->query('sampai', '');
        $arsip = $request->boolean('arsip');

        if (! in_array($status, array_column(ProjectStatusName::cases(), 'value'), true)) {
            $status = '';
        }

        $query = Project::query()
            ->with([
                'client',
                'status',
                'projectVendors' => fn ($q) => $q->select([
                    'id_project_vendor',
                    'project_id',
                    'progress_terkini',
                    'harga_kesepakatan',
                ]),
            ])
            ->withCount('projectVendors');

        if ($arsip) {
            $query->onlyTrashed();
        }

        if (! $arsip && $status !== '') {
            $query->whereHas('status', fn ($builder) => $builder->where('nama_status', $status));
        }

        if ($dari !== '' && strtotime($dari) !== false) {
            $query->whereDate('tanggal_acara', '>=', $dari);
        }

        if ($sampai !== '' && strtotime($sampai) !== false) {
            $query->whereDate('tanggal_acara', '<=', $sampai);
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('nama_project', 'like', "%{$search}%")
                    ->orWhere('kode_project', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($client) => $client->where('nama_lengkap', 'like', "%{$search}%"));
            });
        }

        $projects = $query->orderBy('tanggal_acara')->paginate(10)->withQueryString();
        $statuses = ProjectStatus::orderBy('urutan')->get();

        return view('admin.projects.index', compact(
            'projects',
            'statuses',
            'search',
            'status',
            'dari',
            'sampai',
            'arsip'
        ));
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        return view('admin.projects.create', ['clients' => $this->activeClients()]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $this->authorize('create', Project::class);

        $project = $this->projects->create($request->validated(), $request->user());

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Project berhasil dibuat dengan status draf.');
    }

    public function show(Request $request, Project $project): View
    {
        $this->authorize('view', $project);

        $arsip = $request->boolean('arsip');

        $project->load([
            'client.user',
            'client.alamat',
            'status',
            'creator',
            'updater',
        ]);

        $assignments = $project->projectVendors()
            ->with(['vendor', 'vendorService.category', 'bookingStatus', 'payments'])
            ->when($arsip, fn ($query) => $query->onlyTrashed())
            ->orderByDesc('id_project_vendor')
            ->get();

        return view('admin.projects.show', [
            'project' => $project,
            'transitions' => $this->projects->allowedTransitions($project),
            'assignments' => $assignments,
            'arsip' => $arsip,
            'overdueIds' => $assignments
                ->reject(fn ($assignment) => $assignment->trashed())
                ->filter(fn ($assignment) => $this->overdue->isOverdue($assignment))
                ->pluck('id_project_vendor')
                ->all(),
        ]);
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        return view('admin.projects.edit', [
            'project' => $project,
            'clients' => $this->activeClients(),
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $this->projects->update($project, $request->validated(), $request->user());

        return redirect()
            ->route('admin.projects.show', $project)
            ->with('success', 'Data project berhasil diperbarui.');
    }

    public function changeStatus(ChangeProjectStatusRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);

        $data = $request->validated();
        $this->projects->changeStatus(
            $project,
            $data['status'],
            $request->user(),
            $data['alasan'] ?? null
        );

        $message = $data['status'] === ProjectStatusName::Dibatalkan->value
            ? 'Project dibatalkan. Alasan disimpan pada catatan internal.'
            : 'Status project berhasil diperbarui.';

        return back()->with('success', $message);
    }

    public function destroy(Project $project): RedirectResponse
    {
        $this->authorize('delete', $project);

        $this->projects->delete($project, auth()->user());

        return redirect()
            ->route('admin.projects.index')
            ->with('success', 'Project dihapus. Data dapat dipulihkan melalui filter Dihapus.');
    }

    public function restore(Project $project): RedirectResponse
    {
        $this->authorize('restore', $project);

        $this->projects->restore($project, auth()->user());

        return redirect()
            ->route('admin.projects.index', ['arsip' => 1])
            ->with('success', 'Project berhasil dipulihkan.');
    }

    /**
     * @return Collection<int, Client>
     */
    private function activeClients()
    {
        return Client::query()
            ->with('user')
            ->whereNull('deleted_at')
            ->orderBy('nama_lengkap')
            ->get();
    }
}
