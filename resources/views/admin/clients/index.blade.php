@extends('layouts.admin')

@section('title', 'Client')

@section('content')
    <x-page-header title="Client"
                   subtitle="Kelola akun client, data diri, dan alamatnya.">
        <x-slot:actions>
            <a href="{{ route('admin.clients.create') }}"
               class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Client
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden surface">
        <div class="flex flex-col gap-4 border-b border-stone-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('admin.clients.index') }}" class="flex w-full max-w-md flex-col gap-2 sm:flex-row">
                <input type="hidden" name="status" value="{{ $status }}">
                <label for="cari-client" class="sr-only">Cari client</label>
                <div class="relative flex-1">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input id="cari-client"
                           type="search"
                           name="q"
                           value="{{ $search }}"
                           placeholder="Cari nama, email, atau telepon..."
                           class="field pl-9">
                </div>
                <button type="submit"
                        class="btn-secondary">
                    Cari
                </button>
            </form>

            <div class="flex flex-wrap gap-1.5" aria-label="Filter status client">
                @foreach (['active' => 'Aktif', 'deleted' => 'Dihapus', 'all' => 'Semua'] as $key => $label)
                    <a href="{{ route('admin.clients.index', ['status' => $key, 'q' => $search]) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-ink-900 text-gold-100' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($clients->isEmpty())
            <div class="p-5">
                <x-empty-state :title="$search !== '' ? 'Client tidak ditemukan' : 'Belum ada client'"
                               :description="$search !== '' ? 'Coba kata kunci lain atau ubah filter status.' : 'Tambah client pertama untuk mulai mengelola data client.'">
                    @if ($search !== '')
                        <x-slot:action>
                            <a href="{{ route('admin.clients.index') }}" class="text-sm font-semibold text-gold-700 hover:underline">Hapus pencarian</a>
                        </x-slot:action>
                    @endif
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-[13px]">
                    <thead class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Client</th>
                            <th class="px-5 py-3 font-medium">Akun</th>
                            <th class="px-5 py-3 font-medium">Alamat</th>
                            <th class="px-5 py-3 text-center font-medium">Project</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($clients as $item)
                            <tr class="transition hover:bg-paper/60 {{ $item->trashed() ? 'opacity-70' : '' }}">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink-900">{{ $item->nama_lengkap }}</p>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $item->nama_pasangan ? 'Pasangan: '.$item->nama_pasangan : 'Pasangan belum diisi' }}</p>
                                    @if ($item->trashed())
                                        <span class="mt-1.5 inline-flex rounded-md bg-rose-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-rose-700">Dihapus</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-stone-700">{{ $item->user?->username ?? '—' }}</p>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $item->user?->email ?? '—' }}</p>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $item->user?->telpon ?? 'Tanpa telepon' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="line-clamp-1 text-stone-600">{{ $item->alamat?->kecamatan ?? '—' }}, {{ $item->alamat?->kabupaten ?? '—' }}</p>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $item->alamat?->provinsi ?? 'Alamat belum diisi' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-center font-medium text-stone-700">{{ $item->projects_count }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($item->trashed())
                                            <form method="POST" action="{{ route('admin.clients.restore', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-full bg-sage-50 px-3 py-1.5 text-xs font-semibold text-sage-700 transition hover:bg-sage-100">
                                                    Pulihkan
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.clients.show', $item) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gold-700 transition hover:bg-gold-50">Detail</a>
                                            <a href="{{ route('admin.clients.edit', $item) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-600 transition hover:bg-stone-100">Edit</a>
                                            <form method="POST"
                                                  action="{{ route('admin.clients.destroy', $item) }}"
                                                  onsubmit="return confirm('Hapus client {{ addslashes($item->nama_lengkap) }}? Akun client akan dinonaktifkan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-100 px-5 py-3">
                {{ $clients->links() }}
            </div>
        @endif
    </div>
@endsection
