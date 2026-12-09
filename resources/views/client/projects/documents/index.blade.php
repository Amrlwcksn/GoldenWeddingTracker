@extends('layouts.client')

@section('title', 'Dokumen Vendor')

@section('content')
    @php
        $formatSize = fn ($bytes) => $bytes >= 1024 * 1024
            ? number_format($bytes / (1024 * 1024), 1, ',', '.').' MB'
            : number_format($bytes / 1024, 0, ',', '.').' KB';
    @endphp

    <nav class="mb-4 flex flex-wrap items-center gap-2 text-xs text-stone-500">
        <a href="{{ route('client.dashboard') }}" class="font-medium text-gold-700 transition hover:text-gold-900">Dashboard</a>
        <span class="text-stone-300">/</span>
        <a href="{{ route('client.projects.show', $project) }}" class="font-medium text-gold-700 transition hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="text-stone-300">/</span>
        <span>Dokumen</span>
    </nav>

    <x-page-header :title="'Dokumen '.$assignment->vendor?->nama_vendor"
                   :subtitle="$assignment->vendorService?->nama_layanan ?? 'Kontrak dan bukti terkait layanan ini'"
                   eyebrow="Dokumen vendor">
        <x-slot:actions>
            <x-status-badge :status="$assignment->bookingStatus?->nama_status" />
        </x-slot:actions>
    </x-page-header>

    <section class="surface overflow-hidden">
        <div class="border-b border-stone-100 px-5 py-4 sm:px-6">
            <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Daftar dokumen</h2>
            <p class="mt-0.5 text-[11px] text-stone-500">
                Hanya dokumen yang dibagikan Admin WO yang tampil di sini. Versi terbaru ditandai khusus.
            </p>
        </div>

        @if (empty($documents))
            <div class="p-5 sm:p-6">
                <x-empty-state title="Belum ada dokumen"
                               description="Admin WO belum membagikan dokumen untuk vendor ini."
                               class="border-0 bg-transparent py-8" />
            </div>
        @else
            <div class="divide-y divide-stone-100/80">
                @foreach ($documents as $document)
                    <article class="flex flex-wrap items-start justify-between gap-4 px-5 py-4 transition hover:bg-paper/60 sm:px-6">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-[13px] font-medium text-ink-900">{{ $document['jenis'] ?? 'Dokumen' }}</h3>
                                @if ($document['nomor'] ?? null)
                                    <span class="font-mono text-[11px] text-stone-500">{{ $document['nomor'] }}</span>
                                @endif
                                <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-semibold text-stone-600">
                                    v{{ (int) ($document['versi'] ?? 1) }}
                                </span>
                                @if ($document['is_latest'] ?? false)
                                    <span class="rounded-full bg-sage-50 px-2 py-0.5 text-[10px] font-semibold text-sage-700">Terbaru</span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-[13px] text-stone-700">{{ $document['nama_file'] ?? '—' }}</p>
                            <p class="mt-0.5 text-[11px] text-stone-500">
                                <x-date :value="$document['tanggal'] ?? null" /> · {{ $formatSize((int) ($document['ukuran_file'] ?? 0)) }}
                            </p>
                            @if ($document['keterangan'] ?? null)
                                <p class="mt-2 whitespace-pre-line text-[11px] leading-relaxed text-stone-600">{{ $document['keterangan'] }}</p>
                            @endif
                        </div>
                        <a href="{{ $document['url'] }}" class="btn-secondary !px-3 !py-1.5 !text-[11px]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            Unduh
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <x-alert type="info" class="mt-5" :dismissible="false">
        Tautan unduh hanya berlaku sebentar dan dapat diakses selama Anda masuk sebagai client project ini.
        Halaman ini bersifat read-only.
    </x-alert>
@endsection
