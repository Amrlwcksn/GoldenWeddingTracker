<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClientRequest;
use App\Models\Client;
use App\Services\ClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function __construct(private readonly ClientService $clients) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Client::class);

        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status', 'active');

        if (! in_array($status, ['active', 'deleted', 'all'], true)) {
            $status = 'active';
        }

        $query = Client::query()
            ->with(['user', 'alamat'])
            ->withCount('projects');

        if ($status === 'deleted') {
            $query->onlyTrashed();
        } elseif ($status === 'all') {
            $query->withTrashed();
        }

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nama_pasangan', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('username', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('telpon', 'like', "%{$search}%");
                    });
            });
        }

        $clients = $query->orderByDesc('id_client')->paginate(10)->withQueryString();

        return view('admin.clients.index', compact('clients', 'search', 'status'));
    }

    public function create(): View
    {
        $this->authorize('create', Client::class);

        return view('admin.clients.create');
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        $this->authorize('create', Client::class);

        $client = $this->clients->create($request->validated());

        return redirect()
            ->route('admin.clients.show', $client)
            ->with('success', 'Client berhasil dibuat. Berikan password sementara kepada client.');
    }

    public function show(Client $client): View
    {
        $this->authorize('view', $client);

        $client->load(['user', 'alamat'])->loadCount('projects');

        $projects = $client->projects()
            ->with('status')
            ->orderByDesc('tanggal_acara')
            ->get();

        return view('admin.clients.show', compact('client', 'projects'));
    }

    public function edit(Client $client): View
    {
        $this->authorize('update', $client);

        $client->load(['user', 'alamat']);

        return view('admin.clients.edit', compact('client'));
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $this->authorize('update', $client);

        $this->clients->update($client, $request->validated());

        return redirect()
            ->route('admin.clients.show', $client)
            ->with('success', 'Data client berhasil diperbarui.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->authorize('delete', $client);

        $this->clients->delete($client);

        return redirect()
            ->route('admin.clients.index')
            ->with('success', 'Client dihapus. Akun client dinonaktifkan dan data dapat dipulihkan.');
    }

    public function restore(Client $client): RedirectResponse
    {
        $this->authorize('restore', $client);

        $this->clients->restore($client);

        return redirect()
            ->route('admin.clients.index', ['status' => 'deleted'])
            ->with('success', 'Client berhasil dipulihkan dan akun kembali aktif.');
    }
}
