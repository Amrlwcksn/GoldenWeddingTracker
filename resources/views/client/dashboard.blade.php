@extends('layouts.client')

@section('title', 'Dashboard')

@section('content')
    @php
        $firstName = \Illuminate\Support\Str::of($client->nama_lengkap)->explode(' ')->first();
        $progress = (float) ($nextState['progress'] ?? 0);
        $nextVendors = collect($nextState['vendors'] ?? []);
        $ledger = [
            ['label' => 'Kesiapan Acara', 'value' => number_format((float) $kpi['rata_progress'], 1, ',', '.').'%', 'hint' => 'Rata-rata progres seluruh vendor'],
            ['label' => 'Vendor Terlibat', 'value' => $vendorCount.' vendor', 'hint' => $kpi['terlambat'] > 0 ? $kpi['terlambat'].' vendor terlambat' : 'Semua vendor sesuai jadwal'],
            ['label' => 'Sisa Tagihan', 'value' => $kpi['sisa'], 'hint' => $kpi['jumlah_termin'].' termin pembayaran', 'money' => true],
            ['label' => 'Status Acara', 'value' => $daysToEvent !== null ? ($daysToEvent > 0 ? $daysToEvent.' hari lagi' : ($nextProject?->tanggal_acara?->isToday() ? 'Hari ini' : 'Berlangsung')) : '—', 'hint' => $nextProject?->status?->nama_status ? 'Status: '.ucfirst($nextProject->status->nama_status) : '—'],
        ];
    @endphp

    <header class="mb-7 animate-fade">
        <p class="eyebrow">{{ now()->translatedFormat('l, j F Y') }}</p>
        <h1 class="display mt-2 text-[2rem] leading-[1.1] sm:text-[2.5rem]">Halo, {{ $firstName }}</h1>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-stone-600">
            Pantau jadwal acara, progres persiapan setiap vendor, dan tagihan pembayaran Anda di satu halaman ini.
        </p>
    </header>

    @if (! $nextProject)
        <x-empty-state title="Belum ada acara terdaftar"
                       description="Acara Anda akan otomatis tampil di sini setelah tim Wedding Organizer membuatnya." />
    @else
        {{-- LANGKAH 1: ACARA & TAGIHAN BERIKUTNYA --}}
        <div class="grid gap-5 lg:grid-cols-[1.45fr_1fr]">
            <section class="surface-ink animate-rise flex flex-col justify-between p-6 sm:p-8">
                <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-gold-500/[0.12] blur-3xl"></div>

                <div>
                    <div class="relative flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-gold-300">Acara Utama Anda</p>
                            <h2 class="mt-2 font-serif text-[1.85rem] leading-tight text-white sm:text-[2.25rem]">{{ $nextProject->nama_project }}</h2>
                        </div>
                        <span class="rounded-full border border-white/15 px-3 py-1 font-mono text-[11px] text-stone-300">{{ $nextProject->kode_project }}</span>
                    </div>

                    <div class="relative mt-6 grid gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-white/10 bg-white/[0.04] px-4 py-3">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400">Tanggal Acara</p>
                            <p class="mt-1 font-serif text-xl text-gold-100">
                                @if ($nextProject->tanggal_acara)
                                    <x-date :value="$nextProject->tanggal_acara" format="j F Y" />
                                @else
                                    Menyusul
                                @endif
                            </p>
                        </div>
                        <div class="rounded-xl border border-white/10 bg-white/[0.04] px-4 py-3">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400">Lokasi Acara</p>
                            <p class="mt-1 line-clamp-2 text-sm font-medium text-stone-200">
                                {{ $nextProject->lokasi_acara ?: 'Lokasi belum ditentukan' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="relative mt-7">
                    <div class="flex items-baseline justify-between text-xs text-stone-300">
                        <span>Total Kesiapan Persiapan</span>
                        <span class="num text-sm font-semibold text-gold-200">{{ number_format($progress, 1, ',', '.') }}%</span>
                    </div>
                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-white/10">
                        <div class="h-full rounded-full bg-gradient-to-r from-gold-400 to-gold-200" style="width: {{ min(100, max(0, $progress)) }}%"></div>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-white/10 pt-4">
                        <span class="text-xs text-stone-400">
                            {{ $vendorCount }} vendor · {{ $nextProject->jumlah_tamu ? number_format($nextProject->jumlah_tamu, 0, ',', '.').' tamu' : 'Jumlah tamu menyusul' }}
                        </span>
                        <a href="{{ route('client.projects.show', $nextProject) }}"
                           class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-4 py-2 text-xs font-semibold text-gold-100 transition hover:bg-white/20">
                            Detail Acara &amp; Dokumen
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                </div>
            </section>

            {{-- KARTU TAGIHAN & TOMBOL BAYAR --}}
            <aside class="surface flex flex-col justify-between p-6 sm:p-7" x-data="{ showPay: false }">
                @if ($nextPayment)
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <p class="eyebrow">Tagihan Perlu Dibayar</p>
                            <x-status-badge :status="$nextPayment['status']" />
                        </div>

                        <p class="num mt-4 text-[2rem] font-semibold tracking-[-0.02em] text-ink-900">
                            <x-money :value="$nextPayment['sisa']" />
                        </p>
                        <p class="mt-1 text-xs text-stone-600">
                            {{ $nextPayment['vendor'] }} · Termin {{ $nextPayment['termin_ke'] }} dari {{ $nextPayment['total_termin'] }}
                        </p>

                        @if ($nextPayment['jatuh_tempo'])
                            <div class="mt-4 flex items-center gap-2 rounded-lg bg-clay-50 px-3 py-2 text-xs font-medium text-clay-700">
                                <x-icon name="clock" class="h-4 w-4 shrink-0" />
                                Batas bayar: <x-date :value="$nextPayment['jatuh_tempo']" />
                            </div>
                        @endif

                        <div class="mt-5">
                            <button type="button"
                                    @click="showPay = ! showPay"
                                    class="btn-primary w-full justify-center">
                                <span x-text="showPay ? 'Tutup detail pembayaran' : 'Bayar Sekarang'">Bayar Sekarang</span>
                            </button>

                            <div x-show="showPay" x-cloak x-transition
                                 class="mt-3 rounded-xl border border-gold-200/80 bg-paper/80 p-4 text-xs">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gold-800">
                                    Manual Transfer Bank (Rekening WO)
                                </p>

                                @if ($woBankAccounts->isEmpty())
                                    <p class="mt-2 text-stone-500">Hubungi Admin WO untuk detail rekening transfer.</p>
                                @else
                                    <div class="mt-2.5 space-y-2">
                                        @foreach ($woBankAccounts as $bankAccount)
                                            <div class="rounded-lg border border-stone-200/70 bg-white px-3 py-2 text-stone-700">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-semibold text-ink-900">{{ $bankAccount->nama_bank }}</span>
                                                    <span class="font-mono font-semibold text-ink-900">{{ $bankAccount->nomor_rekening }}</span>
                                                </div>
                                                <p class="mt-0.5 text-[11px] text-stone-500">a.n. {{ $bankAccount->atas_nama }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if (! empty($nextPaymentWhatsappUrl))
                                    <a href="{{ $nextPaymentWhatsappUrl }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-sage-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-sage-700">
                                        Kirim Bukti via WhatsApp
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 border-t border-stone-100 pt-4">
                        <div class="flex items-baseline justify-between text-xs text-stone-500">
                            <span>Total sudah dibayar</span>
                            <span class="num font-semibold text-ink-900">{{ $paidPercent }}%</span>
                        </div>
                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-100">
                            <div class="h-full rounded-full bg-sage-600" style="width: {{ min(100, max(0, $paidPercent)) }}%"></div>
                        </div>
                        <a href="{{ route('client.payments.index') }}"
                           class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-gold-700 transition hover:text-gold-900">
                            Lihat seluruh riwayat pembayaran
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                @else
                    <div>
                        <p class="eyebrow">Status Pembayaran</p>
                        <p class="mt-4 font-serif text-[1.7rem] text-ink-900">Semua Lunas</p>
                        <p class="mt-1 text-xs leading-relaxed text-stone-500">Tidak ada tagihan yang perlu dibayar saat ini.</p>
                    </div>
                    <div class="mt-6 border-t border-stone-100 pt-4">
                        <a href="{{ route('client.payments.index') }}"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-gold-700 transition hover:text-gold-900">
                            Lihat seluruh riwayat pembayaran
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>
                @endif
            </aside>
        </div>

        {{-- LANGKAH 2: RINGKASAN CEPAT --}}
        <x-stat-ledger :items="$ledger" class="mt-5 animate-fade" />

        {{-- LANGKAH 3: DAFTAR VENDOR & PROGRES LANGSUNG BISA DIKLIK --}}
        <section class="surface mt-7 overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Progres vendor</h2>
                    <p class="mt-0.5 text-xs text-stone-500">Klik vendor untuk melihat foto perkembangan terbaru atau mengunduh dokumen.</p>
                </div>
                <a href="{{ route('client.projects.show', $nextProject) }}" class="text-xs font-semibold text-gold-700 hover:underline">
                    Lihat detail acara →
                </a>
            </div>

            @if ($nextVendors->isEmpty())
                <div class="p-5">
                    <x-empty-state title="Belum ada vendor"
                                   description="Daftar vendor yang menangani acara Anda akan tampil di sini." />
                </div>
            @else
                <div class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($nextVendors as $vendor)
                        <article class="flex flex-col justify-between rounded-2xl border border-stone-200 bg-white p-4 transition hover:border-gold-300 hover:shadow-sm">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h3 class="truncate font-serif text-base font-semibold text-ink-900">{{ $vendor['vendor'] }}</h3>
                                        <p class="truncate text-xs text-stone-500">{{ $vendor['layanan'] }}</p>
                                    </div>
                                    <x-status-badge :status="$vendor['booking_status']" />
                                </div>

                                <div class="mt-4">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-stone-500">Progres</span>
                                        <span class="num font-semibold text-gold-800">{{ number_format((float) $vendor['progress'], 1, ',', '.') }}%</span>
                                    </div>
                                    <div class="mt-1.5">
                                        <x-progress-bar :value="$vendor['progress']" label="Progres" size="sm" :show-label="false" />
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between gap-3 border-t border-stone-100 pt-3 text-xs">
                                <a href="{{ route('client.projects.assignments.progress', [$nextProject, $vendor['id']]) }}"
                                   class="font-semibold text-gold-700 hover:text-gold-900 hover:underline">
                                    Progres &amp; Foto →
                                </a>
                                <a href="{{ route('client.projects.assignments.documents', [$nextProject, $vendor['id']]) }}"
                                   class="font-semibold text-stone-600 hover:text-ink-900 hover:underline">
                                    Dokumen ({{ count($vendor['dokumen'] ?? []) }})
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- LANGKAH 4: KABAR TERBARU --}}
        @if ($activity->isNotEmpty())
            <div class="mt-7">
                <x-activity-feed :items="$activity"
                                 title="Kabar terbaru"
                                 description="Catatan perkembangan terkini dari tim WO dan vendor." />
            </div>
        @endif

        @if ($projects->count() > 1)
            <section class="mt-7">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Semua Acara Anda</h2>
                        <p class="mt-1 text-xs leading-relaxed text-stone-500">Pilih acara untuk melihat detail lengkapnya.</p>
                    </div>
                    <span class="rounded-full bg-stone-100 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-stone-600">{{ $projects->count() }} acara</span>
                </div>

                <div class="mt-4 grid gap-4 md:grid-cols-2">
                    @foreach ($projects as $project)
                        @php $state = $progressByProject[$project->id_project] ?? null; @endphp
                        <a href="{{ route('client.projects.show', $project) }}"
                           class="surface group flex flex-col p-5 transition hover:-translate-y-0.5 hover:border-gold-300 sm:p-6">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-mono text-[10px] uppercase tracking-wide text-stone-500">{{ $project->kode_project }}</p>
                                    <h3 class="mt-1 truncate font-serif text-xl text-ink-900">{{ $project->nama_project }}</h3>
                                </div>
                                <x-status-badge :status="$project->status?->nama_status" />
                            </div>
                            <div class="mt-4">
                                <x-progress-bar :value="$state['progress'] ?? 0" label="Progres" size="sm" :show-label="false" />
                                <p class="num mt-1.5 text-right text-[11px] font-semibold text-gold-800">{{ number_format((float) ($state['progress'] ?? 0), 1, ',', '.') }}%</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endif
@endsection
