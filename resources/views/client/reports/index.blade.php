@extends('layouts.client')

@section('title', 'Laporan Project')

@section('content')
    @php
        $exportQuery = array_filter([
            'jenis' => $type,
            'q' => $filters['q'],
            'project_id' => $filters['project_id'],
            'vendor_id' => $filters['vendor_id'],
            'status' => $filters['status'],
            'dari' => $filters['dari'],
            'sampai' => $filters['sampai'],
        ], fn ($value) => $value !== null && $value !== '');

        $filterQuery = array_filter([
            'q' => $filters['q'],
            'project_id' => $filters['project_id'],
            'status' => $filters['status'],
            'dari' => $filters['dari'],
            'sampai' => $filters['sampai'],
        ], fn ($value) => $value !== null && $value !== '');

        $displayHeaders = match ($type) {
            'progres' => [
                'project' => 'Project',
                'vendor' => 'Vendor',
                'layanan' => 'Layanan',
                'status' => 'Status',
                'progress' => 'Progres',
                'target_selesai' => 'Target selesai',
            ],
            'terlambat' => [
                'project' => 'Project',
                'vendor' => 'Vendor',
                'layanan' => 'Layanan',
                'progress' => 'Progres',
                'target_selesai' => 'Target selesai',
                'selisih_hari' => 'Selisih hari',
                'sisa' => 'Sisa',
            ],
            'pembayaran' => [
                'project' => 'Project',
                'vendor' => 'Vendor',
                'termin' => 'Termin',
                'jumlah' => 'Jumlah',
                'dibayar' => 'Dibayar',
                'sisa' => 'Sisa',
                'jatuh_tempo' => 'Jatuh tempo',
                'status' => 'Status',
            ],
            'dokumen' => [
                'project' => 'Project',
                'vendor' => 'Vendor',
                'jenis' => 'Jenis',
                'nomor' => 'Nomor',
                'tanggal' => 'Tanggal',
                'nama_file' => 'File',
                'visibilitas' => 'Visibilitas',
            ],
            'aktivitas' => [
                'waktu' => 'Waktu',
                'jenis' => 'Jenis',
                'project' => 'Project',
                'vendor' => 'Vendor',
                'judul' => 'Aktivitas',
            ],
            default => $headers,
        };

        $dateKeys = ['target_mulai', 'target_selesai', 'jatuh_tempo', 'tanggal_bayar', 'tanggal'];
        $moneyKeys = ['nilai', 'dibayar', 'sisa', 'jumlah'];
    @endphp

    <x-page-header eyebrow="Rekap & monitoring"
                   title="Laporan Project"
                   subtitle="Rekap project milik Anda. Data mengikuti filter yang diterapkan dan selalu read-only.">
        <x-slot:actions>
            <a href="{{ route('client.reports.export', array_merge($exportQuery, ['format' => 'csv'])) }}" class="btn-secondary">
                <x-icon name="download" class="h-3.5 w-3.5" />
                Export CSV
            </a>
            <a href="{{ route('client.reports.export', array_merge($exportQuery, ['format' => 'pdf'])) }}" class="btn-primary">
                <x-icon name="document" class="h-3.5 w-3.5" />
                Export PDF
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $ledger = [
            ['label' => 'Project', 'value' => $kpi['total_project'], 'hint' => $kpi['berjalan'].' berjalan · '.$kpi['selesai'].' selesai'],
            ['label' => 'Progres rata-rata', 'value' => number_format((float) $kpi['rata_progress'], 1, ',', '.').'%', 'hint' => 'Berdasarkan update terlihat'],
            ['label' => 'Nilai termin', 'value' => $kpi['total_nilai'], 'hint' => $kpi['jumlah_termin'].' termin tercatat', 'money' => true],
            ['label' => 'Sisa pembayaran', 'value' => $kpi['sisa'], 'hint' => 'Dibayar Rp '.number_format((float) $kpi['total_dibayar'], 0, ',', '.'), 'money' => true],
        ];
    @endphp

    <x-stat-ledger :items="$ledger" />

    <section class="surface mt-6 p-4 sm:p-5">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="micro mb-2">Jenis laporan</p>
                <div class="inline-flex flex-wrap gap-1 rounded-xl bg-stone-100/70 p-1">
                    @foreach ($types as $key => $label)
                        <a href="{{ route('client.reports.index', array_merge($filterQuery, ['jenis' => $key])) }}"
                           class="rounded-lg px-3 py-1.5 text-[12px] font-medium transition {{ $type === $key ? 'bg-white text-ink-900 shadow-[0_1px_2px_rgba(28,25,23,0.06)] ring-1 ring-stone-200/70' : 'text-stone-500 hover:text-ink-900' }}"
                           @if ($type === $key) aria-current="page" @endif>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <form method="GET" action="{{ route('client.reports.index') }}" class="grid gap-3 sm:grid-cols-2 lg:w-[30rem]">
                <input type="hidden" name="jenis" value="{{ $type }}">

                <div>
                    <label for="filter-q" class="field-label">Cari</label>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-500" />
                        <input id="filter-q" type="search" name="q" value="{{ $filters['q'] }}"
                               placeholder="Project atau vendor..." class="field pl-9">
                    </div>
                </div>

                <div>
                    <label for="filter-status" class="field-label">Status</label>
                    <select id="filter-status" name="status" class="field">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                        @endforeach
                    </select>
                </div>

                <details class="sm:col-span-2" @if ($filters['project_id'] || $filters['dari'] || $filters['sampai']) open @endif>
                    <summary class="cursor-pointer text-[11px] font-semibold text-gold-700 transition hover:text-gold-900">
                        Filter lanjutan
                    </summary>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div class="sm:col-span-3">
                            <label for="filter-project" class="field-label">Project</label>
                            <select id="filter-project" name="project_id" class="field">
                                <option value="">Semua project saya</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id_project }}" @selected((int) ($filters['project_id'] ?? 0) === (int) $project->id_project)>{{ $project->nama_project }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="filter-dari" class="field-label">Dari</label>
                            <input id="filter-dari" type="date" name="dari" value="{{ $filters['dari'] }}" class="field">
                        </div>
                        <div>
                            <label for="filter-sampai" class="field-label">Sampai</label>
                            <input id="filter-sampai" type="date" name="sampai" value="{{ $filters['sampai'] }}" class="field">
                        </div>
                    </div>
                </details>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <button type="submit" class="btn-primary">Terapkan filter</button>
                    <a href="{{ route('client.reports.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </div>

        @if ($errors->any())
            <div class="mt-4">
                <x-alert type="error" :dismissible="false">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </x-alert>
            </div>
        @endif
    </section>

    <section class="surface mt-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
            <div>
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">{{ $types[$type] }}</h2>
                <p class="mt-0.5 text-[11px] text-stone-500">{{ $rows->count() }} baris sesuai filter.</p>
            </div>
            <span class="rounded-full bg-gold-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-gold-800">
                Hanya project Anda
            </span>
        </div>

        @if ($rows->isEmpty())
            <div class="p-5 sm:p-6">
                <x-empty-state title="Tidak ada data"
                               description="Ubah filter atau lihat kembali setelah Admin WO memperbarui data project."
                               class="border-0 bg-transparent py-8" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                            @foreach ($displayHeaders as $key => $label)
                                <th class="whitespace-nowrap px-4 py-3 font-medium first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($rows as $row)
                            <tr class="transition hover:bg-paper/60">
                                @foreach ($displayHeaders as $key => $label)
                                    @php $value = $row[$key] ?? ''; @endphp
                                    <td class="whitespace-nowrap px-4 py-3.5 text-stone-700 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6">
                                        @if ($value === '' || $value === null)
                                            <span class="text-stone-300">—</span>
                                        @elseif (in_array($key, $moneyKeys, true))
                                            <span class="num"><x-money :value="$value" /></span>
                                        @elseif ($key === 'progress')
                                            <span class="num">{{ number_format((float) $value, 1, ',', '.') }}%</span>
                                        @elseif (in_array($key, $dateKeys, true))
                                            <x-date :value="$value" />
                                        @elseif ($key === 'waktu')
                                            {{ \Illuminate\Support\Carbon::parse($value)->translatedFormat('d M Y H:i') }}
                                        @elseif ($key === 'status')
                                            <x-status-badge :status="$value" />
                                        @elseif ($key === 'jenis' && $type === 'aktivitas')
                                            <span class="rounded-full bg-gold-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.12em] text-gold-700">
                                                {{ \Illuminate\Support\Str::headline((string) $value) }}
                                            </span>
                                        @elseif ($key === 'visibilitas')
                                            <span class="rounded-full bg-sage-50 px-2 py-0.5 text-[10px] font-semibold text-sage-700">{{ $value }}</span>
                                        @elseif ($key === 'project')
                                            <span class="font-medium text-ink-900">{{ $value }}</span>
                                        @else
                                            {{ $value }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-progress-chart :items="$chart"
                          title="Grafik progres project"
                          description="Rata-rata progres dari update yang terlihat." />

        <x-activity-feed :items="$activity"
                         title="Aktivitas terbaru"
                         description="Maksimal 20 aktivitas dari project milik Anda." />
    </div>

    @if ($duePayments->isNotEmpty())
        <section class="surface mt-6 overflow-hidden">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Pembayaran jatuh tempo</h2>
                    <p class="mt-0.5 text-[11px] text-stone-500">Sisa termin yang perlu ditindaklanjuti.</p>
                </div>
                <span class="rounded-full bg-clay-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-clay-700">
                    Perlu perhatian
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                            <th class="px-5 py-3 font-medium sm:px-6">Project</th>
                            <th class="px-5 py-3 font-medium">Termin</th>
                            <th class="px-5 py-3 font-medium">Jatuh tempo</th>
                            <th class="px-5 py-3 pr-5 text-right font-medium sm:pr-6">Sisa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($duePayments as $payment)
                            <tr>
                                <td class="px-5 py-3.5 sm:px-6">
                                    <p class="font-medium text-ink-900">{{ $payment['project'] }}</p>
                                    <p class="text-[11px] text-stone-500">{{ $payment['vendor'] }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-stone-600">Termin {{ $payment['termin'] }}</td>
                                <td class="px-5 py-3.5 text-stone-600"><x-date :value="$payment['jatuh_tempo']" /></td>
                                <td class="num px-5 py-3.5 pr-5 text-right font-medium text-clay-700 sm:pr-6"><x-money :value="$payment['sisa']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <x-alert type="info" class="mt-6" :dismissible="false">
        Halaman ini bersifat read-only. Data mengikuti filter dan tidak ada perubahan yang disimpan.
    </x-alert>
@endsection
