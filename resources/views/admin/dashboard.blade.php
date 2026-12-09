@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    @php
        $ledger = [
            ['label' => 'Client', 'value' => number_format($stats['clients'], 0, ',', '.'), 'hint' => 'Akun client terdaftar'],
            ['label' => 'Project Aktif', 'value' => number_format($stats['active_projects'], 0, ',', '.'), 'hint' => 'Dari '.$stats['projects'].' project'],
            ['label' => 'Vendor Aktif', 'value' => number_format($stats['vendors'], 0, ',', '.'), 'hint' => 'Siap di-assign'],
            ['label' => 'Assignment', 'value' => number_format($stats['assignments'], 0, ',', '.'), 'hint' => 'Vendor pada project'],
        ];
        $moneyCards = [
            ['label' => 'Nilai assignment', 'value' => $stats['total_nilai'], 'hint' => 'Harga kesepakatan aktif (di luar dibatalkan)'],
            ['label' => 'Sudah dibayar', 'value' => $stats['total_dibayar'], 'hint' => 'Realisasi seluruh termin'],
            ['label' => 'Sisa pembayaran', 'value' => $stats['sisa'], 'hint' => 'Nilai dikurangi realisasi'],
        ];
    @endphp

    <x-page-header eyebrow="{{ now()->translatedFormat('l, j F Y') }}"
                   title="Dashboard operasional"
                   subtitle="Ringkasan project, vendor, dan pembayaran yang perlu perhatian hari ini.">
        <x-slot:actions>
            <a href="{{ route('admin.reports.index') }}" class="btn-primary">
                Buka laporan
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                </svg>
            </a>
            <span class="inline-flex items-center gap-2 rounded-full border border-stone-200/80 bg-white/60 px-3 py-2 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">
                <span class="h-1.5 w-1.5 rounded-full bg-sage-600"></span>
                Sistem aktif
            </span>
        </x-slot:actions>
    </x-page-header>

    <section class="surface overflow-hidden">
        <div class="grid grid-cols-2 gap-px bg-stone-100 sm:grid-cols-4">
            @foreach ($ledger as $item)
                <div class="bg-white p-5 sm:p-6">
                    <p class="eyebrow">{{ $item['label'] }}</p>
                    <p class="num mt-3 text-xl font-semibold tracking-[-0.01em] text-ink-900 sm:text-2xl">{{ $item['value'] }}</p>
                    <p class="mt-1 text-[11px] leading-relaxed text-stone-500">{{ $item['hint'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="surface mt-4 overflow-hidden">
        <div class="grid grid-cols-1 gap-px bg-stone-100 sm:grid-cols-3">
            @foreach ($moneyCards as $item)
                <div class="bg-white p-5 sm:p-6">
                    <p class="eyebrow">{{ $item['label'] }}</p>
                    <p class="num mt-3 text-xl font-semibold tracking-[-0.01em] text-ink-900 sm:text-2xl"><x-money :value="$item['value']" /></p>
                    <p class="mt-1 text-[11px] leading-relaxed text-stone-500">{{ $item['hint'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.55fr_1fr]">
        <div class="min-w-0 space-y-6">
            <section class="surface overflow-hidden">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Project mendatang</h2>
                        <p class="mt-0.5 text-xs text-stone-500">Diurutkan dari tanggal acara terdekat.</p>
                    </div>
                    <span class="rounded-full bg-stone-100 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-stone-600">{{ $upcomingProjects->count() }} project</span>
                </div>

                @if ($upcomingProjects->isEmpty())
                    <div class="p-5 sm:p-6">
                        <x-empty-state title="Belum ada project aktif"
                                       description="Project akan tampil di sini setelah Admin WO membuatnya melalui modul project."
                                       class="border-0 bg-transparent py-8" />
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[640px] text-left text-[13px]">
                            <thead>
                                <tr class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                                    <th class="px-5 py-3 font-medium sm:px-6">Project</th>
                                    <th class="px-4 py-3 font-medium">Client</th>
                                    <th class="px-4 py-3 font-medium">Tanggal</th>
                                    <th class="px-4 py-3 pr-5 font-medium sm:pr-6">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100/80">
                                @foreach ($upcomingProjects as $project)
                                    <tr class="transition hover:bg-paper/60">
                                        <td class="px-5 py-4 sm:px-6">
                                            <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-ink-900 hover:text-gold-700 hover:underline">
                                                {{ $project->nama_project }}
                                            </a>
                                            <p class="mt-0.5 font-mono text-[10px] uppercase tracking-wide text-stone-500">{{ $project->kode_project }}</p>
                                        </td>
                                        <td class="px-4 py-4 text-stone-600">{{ $project->client?->nama_lengkap ?? '—' }}</td>
                                        <td class="px-4 py-4 text-stone-600"><x-date :value="$project->tanggal_acara" /></td>
                                        <td class="px-4 py-4 pr-5 sm:pr-6"><x-status-badge :status="$project->status?->nama_status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <x-progress-chart :items="$chart"
                              title="Grafik progres project"
                              description="Rata-rata progres terlihat dari project terbaru." />

            <x-activity-feed :items="$activity"
                             title="Aktivitas terbaru"
                             description="10 aktivitas terkini dari data transaksi." />
        </div>

        <aside class="min-w-0 space-y-6">
            <section class="surface p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Progres vendor</h2>
                        <p class="mt-0.5 text-xs text-stone-500">Berdasarkan update yang terlihat.</p>
                    </div>
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-paper text-gold-700">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" />
                        </svg>
                    </span>
                </div>

                <p class="num mt-5 text-[2rem] font-semibold tracking-[-0.02em] text-ink-900">{{ number_format($averageProgress, 1, ',', '.') }}%</p>
                <p class="text-[11px] text-stone-500">Rata-rata keseluruhan</p>
                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-stone-100">
                    <div class="h-full rounded-full bg-gold-500" style="width: {{ min(100, max(0, $averageProgress)) }}%"></div>
                </div>

                <div class="mt-5 flex items-baseline justify-between gap-3 text-[11px] text-stone-500">
                    <span>Dibayar ke vendor</span>
                    <span class="num font-semibold text-ink-900"><x-money :value="$stats['total_dibayar']" /></span>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100">
                    <div class="h-full rounded-full bg-sage-600" style="width: {{ (float) $stats['total_nilai'] > 0 ? min(100, round(((float) $stats['total_dibayar'] / (float) $stats['total_nilai']) * 100)) : 0 }}%"></div>
                </div>
                <p class="mt-1 text-[11px] text-stone-500">dari <x-money :value="$stats['total_nilai']" /> nilai vendor</p>

                <dl class="mt-5 grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-stone-100">
                    <div class="bg-white p-3 text-center">
                        <dt class="micro">Assignment</dt>
                        <dd class="num mt-1.5 text-lg font-semibold text-ink-900">{{ $stats['assignments'] }}</dd>
                    </div>
                    <div class="bg-white p-3 text-center">
                        <dt class="micro">Terlambat</dt>
                        <dd class="num mt-1.5 text-lg font-semibold {{ $overdueAssignments > 0 ? 'text-clay-700' : 'text-ink-900' }}">{{ $overdueAssignments }}</dd>
                    </div>
                </dl>
            </section>

            <section class="surface overflow-hidden">
                <div class="flex items-start justify-between gap-3 border-b border-stone-100 px-5 py-4">
                    <div>
                        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Pembayaran jatuh tempo</h2>
                        <p class="mt-0.5 text-xs text-stone-500">Termin yang perlu ditindaklanjuti.</p>
                    </div>
                    <span class="rounded-full bg-clay-50 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-clay-700">{{ $duePayments->count() }}</span>
                </div>
                @if ($duePayments->isEmpty())
                    <p class="px-5 py-6 text-center text-xs text-stone-500">Tidak ada termin jatuh tempo.</p>
                @else
                    <ul class="divide-y divide-stone-100/80">
                        @foreach ($duePayments as $payment)
                            <li class="px-5 py-4">
                                <div class="flex items-baseline justify-between gap-3">
                                    <p class="text-[13px] font-medium text-ink-900">{{ $payment['project'] }} · Termin {{ $payment['termin'] }}</p>
                                    <p class="num text-[13px] font-semibold text-ink-900"><x-money :value="$payment['sisa']" /></p>
                                </div>
                                <p class="mt-0.5 text-[11px] text-stone-500">{{ $payment['vendor'] }}</p>
                                <p class="mt-2 flex items-center gap-1.5 text-[11px] font-medium text-clay-700">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <x-date :value="$payment['jatuh_tempo']" />
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            @if ($overdue->isNotEmpty())
                <section class="surface overflow-hidden">
                    <div class="flex items-start justify-between gap-3 border-b border-stone-100 px-5 py-4">
                        <div>
                            <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Vendor terlambat</h2>
                            <p class="mt-0.5 text-xs text-stone-500">Target selesai terlewat dan progres belum 100%.</p>
                        </div>
                        <span class="rounded-full bg-rose-50 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-rose-700">{{ $overdue->count() }}</span>
                    </div>
                    <ul class="divide-y divide-stone-100/80">
                        @foreach ($overdue as $assignment)
                            <li class="px-5 py-3.5">
                                <a href="{{ route('admin.projects.assignments.progress.index', [$assignment->project, $assignment]) }}"
                                   class="text-[13px] font-medium text-ink-900 transition hover:text-gold-700">
                                    {{ $assignment->vendor?->nama_vendor ?? '—' }} — {{ $assignment->vendorService?->nama_layanan ?? '—' }}
                                </a>
                                <p class="mt-0.5 text-[11px] text-stone-500">
                                    {{ $assignment->project?->kode_project }} · target
                                    <x-date :value="$assignment->target_selesai" /> ·
                                    {{ number_format((float) $assignment->progress_terkini, 1, ',', '.') }}%
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($overdueAssignments > 0)
                <x-alert type="warning" :dismissible="false">
                    <p class="font-semibold">{{ $overdueAssignments }} assignment melewati target selesai.</p>
                    <p class="mt-1 text-xs">Buka modul assignment untuk menindaklanjuti vendor terkait.</p>
                </x-alert>
            @else
                <x-alert type="success" :dismissible="false">
                    <p class="font-semibold">Tidak ada vendor terlambat.</p>
                    <p class="mt-1 text-xs">Semua assignment berjalan sesuai target.</p>
                </x-alert>
            @endif

            <section class="surface p-5 sm:p-6">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Akses cepat</h2>
                <p class="mt-1 text-xs leading-relaxed text-stone-500">
                    Semua modul operasional sudah aktif. Gunakan laporan untuk rekap dan export sesuai filter.
                </p>
                <div class="mt-4 flex flex-wrap items-center gap-2 text-[11px] text-stone-500">
                    <span class="rounded-full bg-sage-50 px-2.5 py-1 font-semibold text-sage-700">E01–E09</span>
                    <a href="{{ route('admin.reports.index') }}" class="font-semibold text-gold-700 transition hover:text-gold-900">Lihat laporan →</a>
                </div>
            </section>
        </aside>
    </div>
@endsection
