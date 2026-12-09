@extends('layouts.admin')

@section('title', 'Laporan & Monitoring')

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

        $tabQuery = array_filter([
            'q' => $filters['q'],
            'project_id' => $filters['project_id'],
            'vendor_id' => $filters['vendor_id'],
            'status' => $filters['status'],
            'dari' => $filters['dari'],
            'sampai' => $filters['sampai'],
        ], fn ($value) => $value !== null && $value !== '');
    @endphp

    <x-page-header eyebrow="Rekap & monitoring"
                   title="Laporan & Monitoring"
                   subtitle="Rekap seluruh project, vendor, progres, dan pembayaran. Export mengikuti filter aktif.">
        <x-slot:actions>
            <a href="{{ route('admin.reports.export', array_merge($exportQuery, ['format' => 'csv'])) }}" class="btn-secondary">Export CSV</a>
            <a href="{{ route('admin.reports.export', array_merge($exportQuery, ['format' => 'pdf'])) }}" class="btn-primary">Export PDF</a>
        </x-slot:actions>
    </x-page-header>

    <section class="surface overflow-hidden">
        <div class="grid grid-cols-2 gap-px bg-stone-100 lg:grid-cols-4">
            @php
                $cards = [
                    ['label' => 'Project aktif', 'value' => $kpi['active_projects'].' / '.$kpi['projects'], 'hint' => 'Project aktif dari seluruh project'],
                    ['label' => 'Nilai termin', 'value' => $kpi['total_nilai'], 'hint' => 'Total harga kesepakatan', 'money' => true],
                    ['label' => 'Sudah dibayar', 'value' => $kpi['total_dibayar'], 'hint' => 'Realisasi seluruh termin', 'money' => true],
                    ['label' => 'Sisa pembayaran', 'value' => $kpi['sisa'], 'hint' => 'Nilai dikurangi realisasi', 'money' => true],
                ];
            @endphp
            @foreach ($cards as $card)
                <div class="bg-white p-5 sm:p-6">
                    <p class="eyebrow">{{ $card['label'] }}</p>
                    <p class="num mt-3 text-xl font-semibold tracking-[-0.01em] text-ink-900 sm:text-2xl">
                        @if (! empty($card['money']))
                            <x-money :value="$card['value']" />
                        @else
                            {{ $card['value'] }}
                        @endif
                    </p>
                    <p class="mt-1 text-[11px] leading-relaxed text-stone-500">{{ $card['hint'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    <section class="surface mt-4 overflow-hidden">
        <div class="border-b border-stone-100 px-5 py-4 sm:px-6">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Filter laporan</h2>
                    <p class="mt-0.5 text-[11px] text-stone-500">Pilih jenis laporan, lalu persempit data berdasarkan project, vendor, status, atau tanggal.</p>
                </div>
                <div class="inline-flex flex-wrap gap-1 rounded-xl bg-stone-100/70 p-1">
                    @foreach ($types as $key => $label)
                        <a href="{{ route('admin.reports.index', array_merge($tabQuery, ['jenis' => $key])) }}"
                           class="rounded-lg px-3 py-1.5 text-[12px] font-medium transition {{ $type === $key ? 'bg-white text-ink-900 shadow-[0_1px_2px_rgba(28,25,23,0.06)] ring-1 ring-stone-200/70' : 'text-stone-500 hover:text-ink-900' }}"
                           @if ($type === $key) aria-current="page" @endif>
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
        <form method="GET" action="{{ route('admin.reports.index') }}" class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6 lg:grid-cols-4">
            <input type="hidden" name="jenis" value="{{ $type }}">

            <div class="sm:col-span-2">
                <label for="filter-q" class="field-label">Cari</label>
                <input id="filter-q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Project, kode, vendor..." class="field">
            </div>

            <div>
                <label for="filter-project" class="field-label">Project</label>
                <select id="filter-project" name="project_id" class="field">
                    <option value="">Semua project</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id_project }}" @selected((int) ($filters['project_id'] ?? 0) === (int) $project->id_project)>{{ $project->nama_project }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-vendor" class="field-label">Vendor</label>
                <select id="filter-vendor" name="vendor_id" class="field">
                    <option value="">Semua vendor</option>
                    @foreach ($vendors as $vendor)
                        <option value="{{ $vendor->id_vendor }}" @selected((int) ($filters['vendor_id'] ?? 0) === (int) $vendor->id_vendor)>{{ $vendor->nama_vendor }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filter-status" class="field-label">Status</label>
                <select id="filter-status" name="status" class="field">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                    @endforeach
                    <option value="terlihat" @selected($filters['status'] === 'terlihat')>Dokumen terlihat</option>
                    <option value="internal" @selected($filters['status'] === 'internal')>Dokumen internal</option>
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

            <div class="flex items-end gap-2 sm:col-span-2">
                <button type="submit" class="btn-primary">Terapkan filter</button>
                <a href="{{ route('admin.reports.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>

        @if ($errors->any())
            <div class="px-5 pb-5 sm:px-6">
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
            <span class="rounded-full bg-stone-100 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-stone-600">Read-only</span>
        </div>

        @if ($rows->isEmpty())
            <div class="p-5 sm:p-6">
                <x-empty-state title="Tidak ada data" description="Ubah filter atau tambahkan data melalui modul terkait." class="border-0 bg-transparent py-8" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                            @foreach ($headers as $label)
                                <th class="whitespace-nowrap px-4 py-3 font-medium first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($rows as $row)
                            <tr class="transition hover:bg-paper/60">
                                @foreach ($headers as $key => $label)
                                    @php $value = $row[$key] ?? ''; @endphp
                                    <td class="whitespace-nowrap px-4 py-3.5 text-stone-700 first:pl-5 last:pr-5 sm:first:pl-6 sm:last:pr-6">
                                        @if (in_array($key, ['nilai', 'dibayar', 'sisa', 'jumlah'], true) && $value !== '')
                                            <span class="num"><x-money :value="$value" /></span>
                                        @elseif ($key === 'progress' && $value !== '')
                                            <span class="num">{{ number_format((float) $value, 1, ',', '.') }}%</span>
                                        @elseif ($key === 'status' && $value !== '' && $value !== '—')
                                            <x-status-badge :status="$value" />
                                        @elseif ($key === 'terlambat')
                                            <x-status-badge :status="$value === 'Ya' ? 'terlambat' : null" :label="$value === 'Ya' ? 'Ya' : 'Tidak'" />
                                        @elseif ($key === 'visibilitas')
                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $value === 'Internal' ? 'bg-clay-50 text-clay-700' : 'bg-sage-50 text-sage-700' }}">{{ $value }}</span>
                                        @else
                                            {{ $value !== '' ? $value : '—' }}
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
        <x-progress-chart :items="$chart" title="Grafik progres project" description="Rata-rata progres terlihat dari project terbaru." />
        <x-activity-feed :items="$activity" title="Aktivitas terbaru" description="Maksimal 20 aktivitas dari data transaksi." />
    </div>

    @if ($duePayments->isNotEmpty())
        <section class="surface mt-6 overflow-hidden">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Pembayaran jatuh tempo</h2>
                    <p class="mt-0.5 text-xs text-stone-500">Termin dengan status jatuh tempo dan tanggal jatuh tempo terlewat.</p>
                </div>
                <span class="rounded-full bg-clay-50 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-clay-700">{{ $duePayments->count() }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                            <th class="px-5 py-3 font-medium sm:px-6">Project / Vendor</th>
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
@endsection
