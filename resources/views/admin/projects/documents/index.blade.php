@extends('layouts.admin')

@section('title', 'Dokumen Vendor')

@section('content')
    @php
        $formatSize = fn ($bytes) => $bytes >= 1024 * 1024
            ? number_format($bytes / (1024 * 1024), 1, ',', '.').' MB'
            : number_format($bytes / 1024, 0, ',', '.').' KB';
    @endphp

    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 transition hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Dokumen {{ $assignment->vendor?->nama_vendor ?? 'vendor' }}</span>
    </nav>

    <x-page-header :title="'Dokumen '.$assignment->vendor?->nama_vendor"
                   :subtitle="$assignment->vendorService?->nama_layanan ?? 'Riwayat kontrak, invoice, dan bukti'">
        <x-slot:actions>
            <a href="{{ route('admin.projects.assignments.documents.index', [$project, $assignment, 'arsip' => $arsip ? 0 : 1]) }}"
               class="btn-secondary">
                {{ $arsip ? 'Lihat dokumen aktif' : 'Lihat arsip' }}
            </a>
            @unless ($arsip)
                <a href="{{ route('admin.projects.assignments.documents.create', [$project, $assignment]) }}"
                   class="btn-primary">
                    Unggah dokumen
                </a>
            @endunless
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="surface lg:col-span-2">
            @if ($documents->isEmpty())
                <div class="p-5">
                    <x-empty-state :title="$arsip ? 'Tidak ada dokumen diarsipkan' : 'Belum ada dokumen'"
                                   :description="$arsip ? 'Dokumen yang diarsipkan tetap tersimpan dan dapat dipulihkan.' : 'Unggah kontrak, invoice, atau bukti transfer pertama untuk assignment ini.'" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-[13px]">
                        <thead class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                            <tr>
                                <th class="px-5 py-3 font-medium">Dokumen</th>
                                <th class="px-5 py-3 font-medium">Versi</th>
                                <th class="px-5 py-3 font-medium">Visibilitas</th>
                                <th class="px-5 py-3 text-right font-medium">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100/80">
                            @foreach ($documents as $document)
                                <tr class="align-top">
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-ink-900">{{ $document->documentType?->nama_jenis ?? 'Dokumen' }}
                                            @if ($document->nomor_dokumen)
                                                <span class="font-normal text-stone-500">· {{ $document->nomor_dokumen }}</span>
                                            @endif
                                        </p>
                                        <p class="mt-1 text-[11px] text-stone-500">{{ $document->nama_file }} · {{ $formatSize((int) $document->ukuran_file) }}</p>
                                        <p class="mt-0.5 text-[11px] text-stone-500">
                                            <x-date :value="$document->tanggal_dokumen" /> · oleh {{ $document->uploader?->username ?? '—' }}
                                        </p>
                                        @if ($document->keterangan)
                                            <p class="mt-1 text-xs leading-relaxed text-stone-600">{{ $document->keterangan }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        <span class="rounded-full bg-stone-100 px-2.5 py-1 font-semibold text-stone-700">v{{ (int) $document->versi }}</span>
                                        @if ($document->is_latest && ! $arsip)
                                            <span class="ml-1 rounded-full bg-sage-50 px-2.5 py-1 font-semibold text-sage-700">Terbaru</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-xs">
                                        @if ($document->is_visible_to_client)
                                            <span class="rounded-full bg-gold-50 px-2.5 py-1 font-semibold text-gold-800">Terlihat client</span>
                                        @else
                                            <span class="rounded-full bg-stone-100 px-2.5 py-1 font-semibold text-stone-700">Internal</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        @if ($arsip)
                                            <form method="POST" action="{{ route('admin.projects.assignments.documents.restore', [$project, $assignment, $document]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-xs font-semibold text-sage-700 transition hover:text-sage-700">Pulihkan</button>
                                            </form>
                                        @else
                                            <div class="flex flex-col items-end gap-2 text-xs font-semibold">
                                                @if (isset($downloadUrls[$document->id_document]))
                                                    <a href="{{ $downloadUrls[$document->id_document] }}" class="text-gold-700 transition hover:text-gold-900">Unduh</a>
                                                @endif
                                                <a href="{{ route('admin.projects.assignments.documents.edit', [$project, $assignment, $document]) }}"
                                                   class="text-gold-700 transition hover:text-gold-900">Edit metadata</a>
                                                <form method="POST"
                                                      action="{{ route('admin.projects.assignments.documents.destroy', [$project, $assignment, $document]) }}"
                                                      onsubmit="return confirm('Arsipkan dokumen {{ addslashes($document->nama_file) }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-700 transition hover:text-rose-900">Arsipkan</button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-stone-100 px-5 py-4">{{ $documents->links() }}</div>
            @endif
        </section>

        <aside>
            <section class="surface p-5">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Filter dokumen</h2>
                <form method="GET" class="mt-4 space-y-4">
                    <input type="hidden" name="arsip" value="{{ $arsip ? 1 : 0 }}">
                    <div>
                        <label for="jenis_dokumen_id" class="field-label">Jenis dokumen</label>
                        <select id="jenis_dokumen_id" name="jenis_dokumen_id"
                                class="field mt-1.5">
                            <option value="">Semua jenis</option>
                            @foreach ($types as $id => $label)
                                <option value="{{ $id }}" @selected((string) ($filters['jenis_dokumen_id'] ?? '') === (string) $id)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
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
                    <label class="flex items-center gap-2 text-sm text-stone-700">
                        <input type="checkbox" name="latest" value="1" @checked(filter_var($filters['latest'] ?? false, FILTER_VALIDATE_BOOLEAN))
                               class="h-4 w-4 rounded border-stone-300 text-gold-600 focus:ring-gold-500/20">
                        Hanya versi terbaru
                    </label>
                    <div class="flex gap-2">
                        <button type="submit" class="btn-primary !px-4 !py-2">Terapkan</button>
                        <a href="{{ route('admin.projects.assignments.documents.index', [$project, $assignment, 'arsip' => $arsip ? 1 : 0]) }}"
                           class="btn-secondary !px-4 !py-2">Reset</a>
                    </div>
                </form>
            </section>

            <section class="mt-6 rounded-[18px] border border-gold-200/70 bg-gold-50/60 p-5">
                <h2 class="text-sm font-semibold text-gold-900">Catatan versi</h2>
                <p class="mt-2 text-xs leading-relaxed text-gold-800">
                    Versi baru dibuat otomatis jika nomor dokumen sama pada vendor dan jenis yang sama.
                    Versi lama tetap tersimpan dan ditandai <strong>bukan terbaru</strong>.
                </p>
            </section>
        </aside>
    </div>
@endsection
