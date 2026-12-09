@extends('layouts.client')

@section('title', 'Pembayaran')

@section('content')
    <x-page-header eyebrow="Pembayaran Acara"
                   title="Tagihan &amp; Riwayat Pembayaran"
                   subtitle="Lihat seluruh termin yang sudah lunas maupun yang masih perlu dibayar. Transfer ke rekening resmi WO lalu konfirmasi via WhatsApp.">
    </x-page-header>

    @if ($projects->isEmpty())
        <x-empty-state title="Belum ada pembayaran"
                       description="Termin pembayaran akan tampil di sini setelah Admin WO mencatatnya." />
    @else
        <div class="space-y-8">
            @foreach ($projects as $project)
                @php
                    $recap = $project['rekap_pembayaran'] ?? [];
                    $recapTotal = (float) ($recap['total_nilai'] ?? 0);
                    $recapPaid = (float) ($recap['total_dibayar'] ?? 0);
                    $recapPercent = $recapTotal > 0 ? (int) round(($recapPaid / $recapTotal) * 100) : 0;

                    $allRows = collect($project['payment_rows'] ?? []);
                    $unpaidCount = $allRows->filter(fn (array $row) => (float) ($row['sisa'] ?? 0) > 0)->count();
                    $paidCount = $allRows->count() - $unpaidCount;
                @endphp

                <section class="surface overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                        <div>
                            <p class="micro">{{ $project['kode'] }}</p>
                            <h2 class="mt-1 font-serif text-lg text-ink-900">{{ $project['nama'] }}</h2>
                        </div>
                        <a href="{{ route('client.projects.show', $project['id']) }}"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-gold-700 transition hover:text-gold-900">
                            Lihat detail acara
                            <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                        </a>
                    </div>

                    <div class="grid gap-6 p-5 sm:grid-cols-3 sm:p-6">
                        <div>
                            <p class="eyebrow">Total Nilai Termin</p>
                            <p class="num mt-2 text-xl font-semibold tracking-[-0.01em] text-ink-900">
                                <x-money :value="$recap['total_nilai'] ?? null" />
                            </p>
                            <p class="mt-1 text-xs text-stone-500">{{ (int) ($recap['jumlah_termin'] ?? 0) }} termin tercatat</p>
                        </div>
                        <div class="sm:border-l sm:border-stone-100 sm:pl-6">
                            <p class="eyebrow">Sudah Dibayar</p>
                            <p class="num mt-2 text-xl font-semibold tracking-[-0.01em] text-sage-700">
                                <x-money :value="$recap['total_dibayar'] ?? null" />
                            </p>
                            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-stone-100">
                                <div class="h-full rounded-full bg-sage-600" style="width: {{ min(100, max(0, $recapPercent)) }}%"></div>
                            </div>
                            <p class="mt-1.5 text-xs text-stone-500">{{ $recapPercent }}% lunas ({{ $paidCount }} termin selesai)</p>
                        </div>
                        <div class="sm:border-l sm:border-stone-100 sm:pl-6">
                            <p class="eyebrow">Sisa Tagihan</p>
                            <p class="num mt-2 text-xl font-semibold tracking-[-0.01em] {{ $unpaidCount > 0 ? 'text-rose-700' : 'text-sage-700' }}">
                                <x-money :value="$recap['sisa'] ?? null" />
                            </p>
                            <p class="mt-1 text-xs text-stone-500">
                                {{ $unpaidCount > 0 ? $unpaidCount.' termin menunggu pembayaran' : 'Semua termin sudah lunas' }}
                            </p>
                        </div>
                    </div>

                    @if ($unpaidCount > 0)
                        <div class="border-t border-gold-200/70 bg-gold-50/50 px-5 py-4 sm:px-6">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-gold-900">
                                Manual Transfer ke Rekening WO
                            </p>
                            @if ($woBankAccounts->isNotEmpty())
                                <div class="mt-2.5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($woBankAccounts as $bankAccount)
                                        <div class="rounded-xl border border-gold-200/80 bg-white px-3.5 py-2.5 text-xs">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-semibold text-ink-900">{{ $bankAccount->nama_bank }}</span>
                                                <span class="font-mono font-semibold text-ink-900">{{ $bankAccount->nomor_rekening }}</span>
                                            </div>
                                            <p class="mt-0.5 text-[11px] text-stone-500">a.n. {{ $bankAccount->atas_nama }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-1 text-xs text-stone-500">Hubungi Admin WO untuk detail rekening transfer.</p>
                            @endif
                        </div>
                    @endif
                </section>

                <section class="surface overflow-hidden" x-data="{ filter: 'all' }">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
                        <div>
                            <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Rincian Per Termin</h2>
                            <p class="mt-0.5 text-xs text-stone-500">Pilih tab untuk memisahkan tagihan yang belum dibayar dan yang sudah lunas.</p>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button"
                                    @click="filter = 'all'"
                                    :class="filter === 'all' ? 'bg-ink-900 text-gold-100' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
                                    class="rounded-full px-3 py-1.5 text-xs font-semibold transition">
                                Semua ({{ $allRows->count() }})
                            </button>
                            <button type="button"
                                    @click="filter = 'unpaid'"
                                    :class="filter === 'unpaid' ? 'bg-rose-700 text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
                                    class="rounded-full px-3 py-1.5 text-xs font-semibold transition">
                                Belum Lunas ({{ $unpaidCount }})
                            </button>
                            <button type="button"
                                    @click="filter = 'paid'"
                                    :class="filter === 'paid' ? 'bg-sage-700 text-white' : 'bg-stone-100 text-stone-600 hover:bg-stone-200'"
                                    class="rounded-full px-3 py-1.5 text-xs font-semibold transition">
                                Sudah Lunas ({{ $paidCount }})
                            </button>
                        </div>
                    </div>

                    <div class="divide-y divide-stone-100">
                        @foreach ($allRows as $payment)
                            @php
                                $sisa = (float) ($payment['sisa'] ?? 0);
                                $isPaid = $sisa <= 0;
                            @endphp
                            <div x-show="filter === 'all' || (filter === 'unpaid' && {{ $isPaid ? 'false' : 'true' }}) || (filter === 'paid' && {{ $isPaid ? 'true' : 'false' }})"
                                 class="p-5 transition hover:bg-paper/50 sm:px-6 {{ $isPaid ? 'bg-sage-50/20' : '' }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-md bg-stone-100 px-2 py-0.5 text-[11px] font-semibold text-ink-900">
                                                Termin {{ $payment['termin_ke'] }} dari {{ $payment['total_termin'] }}
                                            </span>
                                            <x-status-badge :status="$payment['status']" />
                                        </div>
                                        <h3 class="mt-2 font-serif text-lg text-ink-900">{{ $payment['vendor'] }}</h3>
                                        @if ($payment['layanan'])
                                            <p class="text-xs text-stone-500">{{ $payment['layanan'] }}</p>
                                        @endif
                                    </div>

                                    <div class="text-left sm:text-right">
                                        <p class="text-[11px] uppercase tracking-wide text-stone-400">
                                            {{ $isPaid ? 'Status Pembayaran' : 'Sisa Harus Dibayar' }}
                                        </p>
                                        @if ($isPaid)
                                            <p class="mt-0.5 text-sm font-semibold text-sage-700">Lunas</p>
                                        @else
                                            <p class="num mt-0.5 text-xl font-semibold text-rose-700">
                                                <x-money :value="$payment['sisa']" />
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-4 grid gap-3 rounded-xl bg-paper/70 px-4 py-3 text-xs sm:grid-cols-4">
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">Nilai Termin</p>
                                        <p class="num mt-0.5 font-semibold text-ink-900"><x-money :value="$payment['jumlah']" /></p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">Sudah Dibayar</p>
                                        <p class="num mt-0.5 font-semibold text-sage-700"><x-money :value="$payment['dibayar']" /></p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">Jatuh Tempo</p>
                                        <p class="mt-0.5 text-stone-700"><x-date :value="$payment['jatuh_tempo']" /></p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">Tanggal Bayar</p>
                                        <p class="mt-0.5 text-stone-700">
                                            @if ($payment['tanggal_bayar'])
                                                <x-date :value="$payment['tanggal_bayar']" />
                                            @else
                                                <span class="text-stone-400">Belum ada</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        @if (! $isPaid && ! empty($payment['whatsapp_url']))
                                            <a href="{{ $payment['whatsapp_url'] }}"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="inline-flex items-center gap-1.5 rounded-xl bg-sage-600 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-sage-700">
                                                Konfirmasi via WhatsApp
                                            </a>
                                        @elseif ($isPaid)
                                            <span class="text-xs font-medium text-sage-700">Pembayaran selesai</span>
                                        @endif
                                    </div>

                                    @if (! empty($payment['bukti']))
                                        <a href="{{ $payment['bukti']['url'] }}"
                                           class="inline-flex items-center gap-1.5 rounded-xl border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-gold-700 transition hover:border-gold-300 hover:text-gold-900">
                                            <x-icon name="download" class="h-3.5 w-3.5" />
                                            Unduh bukti
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endsection
