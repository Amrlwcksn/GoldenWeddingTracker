@extends('layouts.admin')

@section('title', 'Timeline Progres')

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Progres {{ $assignment->vendor?->nama_vendor ?? 'vendor' }}</span>
    </nav>

    <x-page-header :title="'Progres '.$assignment->vendor?->nama_vendor"
                   :subtitle="$assignment->vendorService?->nama_layanan ?? 'Timeline update vendor'">
        <x-slot:actions>
            <a href="{{ route('admin.projects.assignments.progress.create', [$project, $assignment]) }}"
               class="btn-primary">
                Tambah update
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="surface p-5 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Riwayat update</h2>
                    <p class="mt-0.5 text-[11px] text-stone-500">Diurutkan dari update terbaru.</p>
                </div>
                @if ($overdue)
                    <x-status-badge status="terlambat" label="Vendor terlambat" />
                @endif
            </div>

            @if ($updates->isEmpty())
                <div class="mt-5">
                    <x-empty-state title="Belum ada update progres"
                                   description="Catat update pertama agar client dapat melihat progres vendor." />
                </div>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($updates as $update)
                        <article class="rounded-[18px] border border-stone-200 p-4 transition hover:border-gold-300">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-semibold text-ink-900">{{ $update->judul_update }}</h3>
                                        <x-status-badge :status="$update->workStatus?->nama_status" />
                                        @if (! $update->is_visible)
                                            <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600">Tersembunyi</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-[11px] text-stone-500">
                                        <x-date :value="$update->created_at" format="d F Y H:i" />
                                        · oleh {{ $update->creator?->username ?? '—' }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-lg font-semibold text-ink-900">{{ number_format((float) $update->progress_baru, 2, ',', '.') }}%</p>
                                    <p class="text-[11px] text-stone-500">dari {{ number_format((float) $update->progress_lama, 2, ',', '.') }}%</p>
                                </div>
                            </div>

                            @if ($update->deskripsi)
                                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-stone-700">{{ $update->deskripsi }}</p>
                            @endif

                            @if ($update->catatan_internal)
                                <div class="mt-3 rounded-xl border border-clay-200 bg-clay-50/70 px-3 py-2.5">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-clay-700">Catatan internal</p>
                                    <p class="mt-1 whitespace-pre-line text-xs leading-relaxed text-clay-700">{{ $update->catatan_internal }}</p>
                                </div>
                            @endif

                            @if ($update->media->isNotEmpty())
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($update->media as $media)
                                        <a href="{{ route('admin.projects.assignments.progress.media.download', [$project, $assignment, $update, $media]) }}"
                                           class="rounded-lg border border-stone-200 px-2.5 py-1.5 text-xs font-medium text-gold-700 transition hover:bg-gold-50">
                                            {{ $media->nama_file }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center gap-4 border-t border-stone-100 pt-3 text-xs font-semibold">
                                <a href="{{ route('admin.projects.assignments.progress.edit', [$project, $assignment, $update]) }}"
                                   class="text-gold-700 transition hover:text-gold-900">Edit</a>
                                <form method="POST"
                                      action="{{ route('admin.projects.assignments.progress.destroy', [$project, $assignment, $update]) }}"
                                      onsubmit="return confirm('Hapus update {{ addslashes($update->judul_update) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-700 transition hover:text-rose-900">Hapus</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-6">{{ $updates->links() }}</div>
            @endif
        </section>

        <aside class="space-y-6">
            <section class="surface p-5">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Filter riwayat</h2>
                <form method="GET" class="mt-4 space-y-4">
                    <div>
                        <label for="dari" class="field-label">Dari tanggal</label>
                        <input id="dari" name="dari" type="date" value="{{ $filters['dari'] ?? '' }}"
                               class="field mt-1.5">
                    </div>
                    <div>
                        <label for="sampai" class="field-label">Sampai tanggal</label>
                        <input id="sampai" name="sampai" type="date" value="{{ $filters['sampai'] ?? '' }}"
                               class="field mt-1.5">
                    </div>
                    <div>
                        <label for="status_pekerjaan" class="field-label">Status pekerjaan</label>
                        <select id="status_pekerjaan" name="status_pekerjaan"
                                class="field mt-1.5">
                            <option value="">Semua status</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status_pekerjaan'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary !px-4 !py-2">Terapkan</button>
                        <a href="{{ route('admin.projects.assignments.progress.index', [$project, $assignment]) }}"
                           class="btn-secondary !px-4 !py-2">Reset</a>
                    </div>
                </form>
            </section>

            <section class="surface p-5">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Ringkasan</h2>
                <div class="mt-4">
                    <x-progress-bar :value="$progressTerkini" label="Progress terkini (internal)" />
                </div>
                <p class="mt-4 text-xs leading-relaxed text-stone-500">
                    Nilai di atas adalah cache internal. Portal client menghitung progres dari
                    update <strong>visible</strong> terakhir, sehingga update tersembunyi tidak bocor.
                </p>
            </section>
        </aside>
    </div>
@endsection
