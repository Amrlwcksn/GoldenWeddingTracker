@extends('layouts.client')

@section('title', 'Progres '.$vendorState['vendor'])

@section('content')
    <nav class="mb-4 flex flex-wrap items-center gap-2 text-xs text-stone-500">
        <a href="{{ route('client.dashboard') }}" class="font-medium text-gold-700 transition hover:text-gold-900">Dashboard</a>
        <span class="text-stone-300">/</span>
        <a href="{{ route('client.projects.show', $project) }}" class="font-medium text-gold-700 transition hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="text-stone-300">/</span>
        <span>Progres vendor</span>
    </nav>

    <x-page-header :title="'Progres '.$vendorState['vendor']"
                   :subtitle="$vendorState['layanan']"
                   eyebrow="Timeline vendor">
        <x-slot:actions>
            <x-status-badge :status="$vendorState['booking_status']" />
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="surface p-5 sm:p-6 lg:col-span-2">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Timeline progres</h2>
                @if ($vendorState['terlambat'])
                    <x-status-badge status="terlambat" label="Melewati target" />
                @endif
            </div>

            <div class="mt-4">
                <div x-data="{
                    progress: {{ (float) $vendorState['progress'] }},
                    init() {
                        window.addEventListener('gwt:state', (event) => {
                            const vendor = event.detail.projects
                                .flatMap((project) => project.vendors)
                                .find((item) => item.id === {{ (int) $assignment->id_project_vendor }});
                            if (vendor) { this.progress = vendor.progress; }
                        });
                    }
                }">
                    <div class="mb-2 flex items-baseline justify-between text-[11px] font-medium text-stone-500">
                        <span>Progres terlihat</span>
                        <span class="num font-semibold text-ink-900" x-text="Number(progress).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%'">
                            {{ number_format((float) $vendorState['progress'], 1, ',', '.') }}%
                        </span>
                    </div>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-stone-200/70">
                        <div class="h-full rounded-full bg-gold-500 transition-[width] duration-500"
                             :style="`width: ${progress}%`"
                             style="width: {{ max(0, min(100, (float) $vendorState['progress'])) }}%"></div>
                    </div>
                </div>
            </div>

            @if ($vendorState['updates'] === [])
                <div class="mt-6">
                    <x-empty-state title="Belum ada update visible"
                                   description="Admin WO belum membagikan update progres untuk vendor ini."
                                   class="border-0 bg-transparent py-8" />
                </div>
            @else
                <ol class="mt-6 space-y-5 border-l border-stone-200 pl-5">
                    @foreach ($vendorState['updates'] as $update)
                        <li class="relative">
                            <span class="absolute -left-[1.6rem] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-gold-500 ring-1 ring-gold-300"></span>
                            <article class="surface-flat p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-[13px] font-medium text-ink-900">{{ $update['judul'] }}</h3>
                                        <p class="mt-1 text-[11px] text-stone-500">
                                            <x-date :value="$update['waktu']" format="d F Y H:i" />
                                        </p>
                                    </div>
                                    <span class="num rounded-full bg-gold-50 px-2.5 py-1 text-[11px] font-semibold text-gold-800">
                                        {{ number_format((float) $update['progress'], 1, ',', '.') }}%
                                    </span>
                                </div>

                                @if ($update['deskripsi'])
                                    <p class="mt-3 whitespace-pre-line text-[13px] leading-relaxed text-stone-700">{{ $update['deskripsi'] }}</p>
                                @endif

                                @if ($update['media'] !== [])
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        @foreach ($update['media'] as $media)
                                            <a href="{{ $media['url'] }}"
                                               class="inline-flex items-center gap-1 rounded-lg border border-stone-200 px-2.5 py-1.5 text-[11px] font-medium text-gold-700 transition hover:bg-gold-50">
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                </svg>
                                                {{ $media['nama_file'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </article>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <aside class="space-y-6">
            <section class="surface p-5 sm:p-6">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Informasi vendor</h2>
                <dl class="mt-5 space-y-4 text-sm">
                    <div>
                        <dt class="eyebrow">Vendor</dt>
                        <dd class="mt-1 font-medium text-ink-900">{{ $vendorState['vendor'] }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Layanan</dt>
                        <dd class="mt-1 text-stone-700">{{ $vendorState['layanan'] }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Target mulai</dt>
                        <dd class="mt-1 text-stone-700"><x-date :value="$vendorState['target_mulai']" /></dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Target selesai</dt>
                        <dd class="mt-1 text-stone-700"><x-date :value="$vendorState['target_selesai']" /></dd>
                    </div>
                </dl>
                @if ($vendorState['catatan_client'])
                    <div class="mt-4 rounded-xl border border-gold-200/70 bg-gold-50/60 p-3">
                        <p class="micro text-gold-800">Catatan untuk Anda</p>
                        <p class="mt-1 whitespace-pre-line text-[11px] leading-relaxed text-gold-900">{{ $vendorState['catatan_client'] }}</p>
                    </div>
                @endif
            </section>

            <x-alert type="info" :dismissible="false">
                Halaman ini read-only. Untuk pertanyaan atau perubahan, silakan hubungi Admin WO.
            </x-alert>
        </aside>
    </div>
@endsection
