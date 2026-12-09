@extends('layouts.client')

@section('title', $project->nama_project)

@section('content')
    <nav class="mb-5 flex items-center gap-2 text-[11px] text-stone-500">
        <a href="{{ route('client.dashboard') }}" class="font-medium text-gold-700 transition hover:text-gold-900">Dashboard</a>
        <x-icon name="chevron-right" class="h-3 w-3" />
        <span class="text-stone-600">{{ $project->kode_project }}</span>
    </nav>

    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">Detail project</p>
            <h1 class="display mt-2 text-[2rem] leading-[1.08] sm:text-[2.6rem]">{{ $project->nama_project }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2 text-[13px] text-stone-500">
                <span class="flex items-center gap-1.5">
                    <x-icon name="calendar" class="h-4 w-4 text-gold-600" />
                    <x-date :value="$project->tanggal_acara" />
                </span>
                <span class="flex items-center gap-1.5">
                    <x-icon name="map-pin" class="h-4 w-4 text-gold-600" />
                    {{ $project->lokasi_acara ?: 'Lokasi belum ditentukan' }}
                </span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <x-status-badge :status="$project->status?->nama_status" class="text-xs" />
        </div>
    </div>

    <section class="surface mt-6 p-5 sm:p-6"
             x-data="{
                 progress: {{ (float) $projectProgress }},
                 init() {
                     window.addEventListener('gwt:state', (event) => {
                         const project = event.detail.projects.find((item) => item.id === {{ (int) $project->id_project }});
                         if (project) { this.progress = project.progress; }
                     });
                 }
             }">
        <div class="grid gap-6 sm:grid-cols-[1fr_auto] sm:items-center">
            <div>
                <div class="mb-2 flex items-baseline justify-between gap-3 text-[11px] font-medium text-stone-500">
                    <span>Total kesiapan acara</span>
                    <span class="num font-semibold text-ink-900"
                          x-text="Number(progress).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%'">
                        {{ number_format((float) $projectProgress, 1, ',', '.') }}%
                    </span>
                </div>
                <div class="h-1.5 w-full overflow-hidden rounded-full bg-stone-200/70">
                    <div class="h-full rounded-full bg-gold-500 transition-[width] duration-500"
                         :style="`width: ${progress}%`"
                         style="width: {{ min(100, max(0, (float) $projectProgress)) }}%"></div>
                </div>
            </div>

            <div class="flex items-center gap-7 border-t border-stone-100 pt-5 sm:border-l sm:border-t-0 sm:pl-7 sm:pt-0">
                <div>
                    <p class="micro">Vendor</p>
                    <p class="num mt-1 text-lg font-semibold text-ink-900">{{ $project->projectVendors->count() }}</p>
                </div>
                <div>
                    <p class="micro">Tamu</p>
                    <p class="num mt-1 text-lg font-semibold text-ink-900">
                        {{ $project->jumlah_tamu ? number_format($project->jumlah_tamu, 0, ',', '.') : '—' }}
                    </p>
                </div>
                <div>
                    <p class="micro">Hari lagi</p>
                    <p class="num mt-1 text-lg font-semibold text-ink-900">
                        @if ($daysToEvent === null)
                            —
                        @elseif ($daysToEvent > 0)
                            {{ $daysToEvent }}
                        @elseif ($project->tanggal_acara?->isToday())
                            Hari ini
                        @else
                            Lewat
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="surface p-5 sm:p-6 lg:col-span-1">
            <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Informasi acara</h2>

            <dl class="mt-5 space-y-4 text-[13px]">
                <div class="flex gap-3">
                    <x-icon name="calendar" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div>
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Tanggal acara</dt>
                        <dd class="mt-1 font-medium text-ink-900"><x-date :value="$project->tanggal_acara" /></dd>
                    </div>
                </div>
                <div class="flex gap-3">
                    <x-icon name="clock" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div>
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Waktu</dt>
                        <dd class="mt-1 text-stone-700">
                            @if ($project->waktu_mulai)
                                {{ \Illuminate\Support\Carbon::parse($project->waktu_mulai)->format('H:i') }}
                                @if ($project->waktu_selesai)
                                    – {{ \Illuminate\Support\Carbon::parse($project->waktu_selesai)->format('H:i') }}
                                @endif
                                WIB
                            @else
                                Belum ditentukan
                            @endif
                        </dd>
                    </div>
                </div>
                <div class="flex gap-3">
                    <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div>
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Lokasi</dt>
                        <dd class="mt-1 leading-relaxed text-stone-700">{{ $project->lokasi_acara ?: 'Belum ditentukan' }}</dd>
                    </div>
                </div>
                <div class="flex gap-3">
                    <x-icon name="users" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div>
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Jumlah tamu</dt>
                        <dd class="mt-1 text-stone-700">
                            {{ $project->jumlah_tamu ? number_format($project->jumlah_tamu, 0, ',', '.').' tamu' : 'Belum ditentukan' }}
                        </dd>
                    </div>
                </div>
            </dl>

            @if ($project->catatan_client)
                <div class="mt-6 rounded-xl bg-gold-50/70 p-4">
                    <p class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-gold-800">
                        <x-icon name="sparkle" class="h-3.5 w-3.5" />
                        Catatan untuk Anda
                    </p>
                    <p class="mt-2 whitespace-pre-line text-[12px] leading-relaxed text-gold-900">{{ $project->catatan_client }}</p>
                </div>
            @endif
        </section>

        <section class="surface overflow-hidden lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Vendor terlibat</h2>
                    <p class="mt-0.5 text-[11px] text-stone-500">Ringkasan vendor yang ditugaskan pada project ini.</p>
                </div>
                <span class="rounded-full bg-stone-100 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-600">
                    {{ $project->projectVendors->count() }} vendor
                </span>
            </div>

            @if ($project->projectVendors->isEmpty())
                <div class="p-5 sm:p-6">
                    <x-empty-state title="Belum ada vendor"
                                   description="Admin WO belum menugaskan vendor untuk project ini."
                                   class="border-0 bg-transparent py-8" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[860px] text-left text-[13px]">
                        <thead>
                            <tr class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                                <th class="px-5 py-3 font-medium sm:px-6">Vendor / Layanan</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">Progres</th>
                                <th class="px-4 py-3 font-medium">Target</th>
                                <th class="px-4 py-3 pr-5 text-right font-medium sm:pr-6">Nilai / DP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100/80">
                            @foreach ($project->projectVendors as $assignment)
                                @php $vendorState = $visibleByAssignment[$assignment->id_project_vendor] ?? null; @endphp
                                <tr class="align-top transition hover:bg-paper/60">
                                    <td class="px-5 py-4 sm:px-6">
                                        <a href="{{ route('client.projects.assignments.progress', [$project, $assignment]) }}"
                                           class="font-medium text-ink-900 transition hover:text-gold-700">
                                            {{ $assignment->vendor?->nama_vendor ?? '—' }}
                                        </a>
                                        <p class="mt-0.5 text-[11px] text-stone-500">{{ $assignment->vendorService?->nama_layanan ?? '—' }}</p>
                                        @if ($assignment->catatan_client)
                                            <p class="mt-1 text-[11px] leading-relaxed text-gold-800">{{ $assignment->catatan_client }}</p>
                                        @endif
                                        <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-[11px] font-semibold">
                                            <a href="{{ route('client.projects.assignments.progress', [$project, $assignment]) }}" class="text-gold-700 hover:text-gold-900">Timeline</a>
                                            <a href="{{ route('client.projects.assignments.documents', [$project, $assignment]) }}" class="text-gold-700 hover:text-gold-900">Dokumen</a>
                                            <a href="{{ route('client.payments.index') }}" class="text-gold-700 hover:text-gold-900">Pembayaran</a>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <x-status-badge :status="$assignment->bookingStatus?->nama_status" />
                                        <p class="mt-1.5 text-[10px] text-stone-500">Booking <x-date :value="$assignment->tanggal_booking" /></p>
                                    </td>
                                    <td class="px-4 py-4">
                                        <x-progress-bar :value="$vendorState['progress'] ?? 0"
                                                         label="Visible"
                                                         size="sm"
                                                         :show-label="false" />
                                        <p class="num mt-1.5 text-[11px] font-semibold text-gold-800">
                                            {{ number_format((float) ($vendorState['progress'] ?? 0), 1, ',', '.') }}%
                                        </p>
                                    </td>
                                    <td class="px-4 py-4 text-[11px] text-stone-600">
                                        <p>Mulai <x-date :value="$assignment->target_mulai" /></p>
                                        <p class="mt-0.5">Selesai <x-date :value="$assignment->target_selesai" /></p>
                                    </td>
                                    <td class="px-4 py-4 pr-5 text-right sm:pr-6">
                                        <p class="num font-medium text-ink-900"><x-money :value="$assignment->harga_kesepakatan" /></p>
                                        <p class="num text-[11px] text-stone-500">DP <x-money :value="$assignment->jumlah_dp" /></p>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <x-alert type="info" class="mt-6" :dismissible="false">
        Halaman ini bersifat read-only. Untuk perubahan data acara atau vendor, silakan hubungi Admin WO.
    </x-alert>
@endsection
