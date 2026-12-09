@extends('layouts.admin')

@section('title', 'Project')

@section('content')
    <x-page-header title="Project"
                   subtitle="Filter project berdasarkan status, tanggal acara, atau kata kunci.">
        <x-slot:actions>
            <a href="{{ route('admin.projects.create') }}"
               class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Project
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden surface">
        <div class="flex flex-col gap-4 border-b border-stone-100 p-4">
            <form method="GET" action="{{ route('admin.projects.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                @if ($arsip)
                    <input type="hidden" name="arsip" value="1">
                @endif

                <div class="sm:col-span-2">
                    <label for="cari-project" class="sr-only">Cari project</label>
                    <input id="cari-project"
                           type="search"
                           name="q"
                           value="{{ $search }}"
                           placeholder="Cari nama, kode, atau client..."
                           class="field">
                </div>

                <div>
                    <label for="filter-status" class="sr-only">Status</label>
                    <select id="filter-status"
                            name="status"
                            class="field">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $item)
                            <option value="{{ $item->nama_status }}" @selected($status === $item->nama_status)>{{ \App\Enums\ProjectStatusName::tryFrom($item->nama_status)?->label() ?? $item->nama_status }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filter-dari" class="sr-only">Tanggal dari</label>
                    <input id="filter-dari" type="date" name="dari" value="{{ $dari }}"
                           class="field">
                </div>

                <div>
                    <label for="filter-sampai" class="sr-only">Tanggal sampai</label>
                    <input id="filter-sampai" type="date" name="sampai" value="{{ $sampai }}"
                           class="field">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 sm:col-span-2 lg:col-span-5">
                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary">
                            Terapkan filter
                        </button>
                        <a href="{{ route('admin.projects.index') }}" class="btn-secondary">
                            Reset
                        </a>
                    </div>

                    <div class="flex flex-wrap gap-1.5" aria-label="Filter arsip">
                        <a href="{{ route('admin.projects.index', ['q' => $search, 'status' => $status, 'dari' => $dari, 'sampai' => $sampai]) }}"
                           class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ ! $arsip ? 'bg-ink-900 text-gold-100' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                            Aktif
                        </a>
                        <a href="{{ route('admin.projects.index', ['arsip' => 1, 'q' => $search]) }}"
                           class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $arsip ? 'bg-ink-900 text-gold-100' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                            Arsip
                        </a>
                    </div>
                </div>
            </form>
        </div>

        @if ($projects->isEmpty())
            <div class="p-5">
                <x-empty-state :title="$arsip ? 'Belum ada project terarsip' : 'Project tidak ditemukan'"
                               :description="$arsip ? 'Project yang dihapus akan tampil di sini.' : 'Ubah filter atau tambahkan project baru.'" />
            </div>
        @else
            <div class="grid gap-4 p-4 sm:grid-cols-2">
                @foreach ($projects as $item)
                    @php
                        $vendorCount = (int) $item->project_vendors_count;
                        $avgProgress = $vendorCount > 0
                            ? round((float) $item->projectVendors->avg('progress_terkini'), 1)
                            : 0.0;
                        $totalAgreed = (float) $item->projectVendors->sum('harga_kesepakatan');
                    @endphp
                    <article class="flex flex-col rounded-[18px] border border-stone-200 bg-white p-5 transition hover:border-gold-300 hover:shadow-sm {{ $item->trashed() ? 'opacity-70' : '' }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-mono text-[10px] font-semibold uppercase tracking-wider text-stone-400">
                                    {{ $item->kode_project }}
                                    @if ($item->jenis_acara)
                                        · {{ $item->jenis_acara }}
                                    @endif
                                </p>
                                <h2 class="mt-1 truncate font-serif text-lg text-ink-900">{{ $item->nama_project }}</h2>
                            </div>
                            <x-status-badge :status="$item->status?->nama_status" />
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-paper/70 px-3.5 py-2.5 text-xs">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">Client</p>
                                <p class="mt-0.5 truncate font-semibold text-ink-900">{{ $item->client?->nama_lengkap ?? '—' }}</p>
                                <p class="truncate text-[11px] text-stone-500">{{ $item->client?->telepon ?: 'Tanpa telepon' }}</p>
                            </div>
                            <div class="border-l border-stone-200/70 pl-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">Tanggal Acara</p>
                                <p class="mt-0.5 font-semibold text-ink-900"><x-date :value="$item->tanggal_acara" /></p>
                                <p class="truncate text-[11px] text-stone-500">{{ $item->lokasi_acara ?: 'Lokasi belum ditentukan' }}</p>
                            </div>
                        </div>

                        <div class="mt-4 space-y-2 border-t border-stone-100 pt-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-stone-500">
                                    <strong class="num text-ink-900">{{ $vendorCount }}</strong> vendor terlibat
                                    @if ($totalAgreed > 0)
                                        · <span class="num font-medium text-ink-900"><x-money :value="$totalAgreed" /></span>
                                    @endif
                                </span>
                                <span class="num font-semibold text-gold-800">{{ number_format($avgProgress, 1, ',', '.') }}%</span>
                            </div>
                            <x-progress-bar :value="$avgProgress" label="Rata-rata" size="sm" :show-label="false" />
                        </div>

                        <div class="mt-4 flex items-center justify-between gap-3 border-t border-stone-100 pt-4">
                            @if ($item->trashed())
                                <form method="POST" action="{{ route('admin.projects.restore', $item) }}" class="w-full">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-secondary w-full">
                                        Pulihkan project
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('admin.projects.show', $item) }}" class="btn-primary flex-1 justify-center text-center">
                                    Buka detail &amp; sub-project
                                </a>
                                <a href="{{ route('admin.projects.edit', $item) }}" class="btn-secondary">
                                    Edit
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="border-t border-stone-100 px-5 py-3">
                {{ $projects->links() }}
            </div>
        @endif
    </div>
@endsection
