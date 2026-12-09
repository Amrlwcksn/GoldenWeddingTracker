@extends('layouts.admin')

@section('title', 'Pembayaran Vendor')

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 transition hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Pembayaran {{ $assignment->vendor?->nama_vendor ?? 'vendor' }}</span>
    </nav>

    <x-page-header :title="'Pembayaran '.$assignment->vendor?->nama_vendor"
                   :subtitle="$assignment->vendorService?->nama_layanan ?? 'Termin dan realisasi pembayaran vendor'">
        <x-slot:actions>
            <a href="{{ route('admin.projects.show', $project) }}"
               class="btn-secondary">
                Kembali
            </a>
            <a href="{{ route('admin.projects.assignments.payments.create', [$project, $assignment]) }}"
               class="btn-primary">
                Tambah termin
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mt-5">
            <p class="font-semibold">Perubahan pembayaran belum berhasil.</p>
            <p class="mt-1 text-xs">Periksa kembali kolom yang ditandai.</p>
        </x-alert>
    @endif

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="surface p-4">
            <p class="eyebrow">Total nilai</p>
            <p class="mt-1.5 text-lg font-semibold text-ink-900"><x-money :value="$recap['total_nilai']" /></p>
            <p class="mt-0.5 text-[11px] text-stone-500">Harga kesepakatan</p>
        </div>
        <div class="rounded-[18px] border border-sage-100 bg-sage-50/50 p-4">
            <p class="eyebrow !text-sage-700">Total dibayar</p>
            <p class="mt-1.5 text-lg font-semibold text-sage-700"><x-money :value="$recap['total_dibayar']" /></p>
            <p class="mt-0.5 text-[11px] text-sage-700/80">Realisasi kumulatif</p>
        </div>
        <div class="rounded-[18px] border border-gold-200 bg-gold-50/50 p-4">
            <p class="eyebrow !text-gold-800">Sisa</p>
            <p class="mt-1.5 text-lg font-semibold text-gold-900"><x-money :value="$recap['sisa']" /></p>
            <p class="mt-0.5 text-[11px] text-gold-700/80">Belum dibayar</p>
        </div>
        <div class="surface p-4">
            <p class="eyebrow">Jumlah termin</p>
            <p class="mt-1.5 text-lg font-semibold text-ink-900">{{ (int) $recap['jumlah_termin'] }}</p>
            <p class="mt-0.5 text-[11px] text-stone-500">Termin aktif</p>
        </div>
    </section>

    <section class="mt-6 overflow-hidden surface">
        @if ($payments->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada termin"
                               description="Buat termin DP atau pelunasan untuk mulai mencatat realisasi pembayaran vendor.">
                    <x-slot:action>
                        <a href="{{ route('admin.projects.assignments.payments.create', [$project, $assignment]) }}"
                           class="btn-primary">
                            Tambah termin
                        </a>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-[13px]">
                    <thead class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Termin</th>
                            <th class="px-5 py-3 font-medium">Jatuh tempo</th>
                            <th class="px-5 py-3 text-right font-medium">Nilai</th>
                            <th class="px-5 py-3 text-right font-medium">Dibayar</th>
                            <th class="px-5 py-3 text-right font-medium">Sisa</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium">Bukti</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($payments as $payment)
                            <tr class="align-top">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink-900">Termin {{ (int) $payment->termin_ke }}</p>
                                    @if ($payment->catatan)
                                        <p class="mt-1 max-w-xs whitespace-pre-line text-xs leading-relaxed text-stone-500">{{ $payment->catatan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs text-stone-600">
                                    <x-date :value="$payment->tanggal_jatuh_tempo" />
                                    @if ($payment->tanggal_bayar)
                                        <p class="mt-1 text-[11px] text-stone-500">Bayar <x-date :value="$payment->tanggal_bayar" /></p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right font-medium text-ink-900"><x-money :value="$payment->jumlah" /></td>
                                <td class="px-5 py-3.5 text-right text-sage-700"><x-money :value="$payment->jumlah_dibayar" /></td>
                                <td class="px-5 py-3.5 text-right text-stone-700">
                                    <x-money :value="$remaining[$payment->id_payment]" />
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-status-badge :status="$payment->status?->nama_status" />
                                    @if ($payment->metode)
                                        <p class="mt-1 text-[11px] text-stone-500">{{ $payment->metode }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs">
                                    @if (isset($proofUrls[$payment->id_payment]))
                                        <a href="{{ $proofUrls[$payment->id_payment] }}"
                                           class="font-semibold text-gold-700 transition hover:text-gold-900">
                                            {{ $payment->document?->nama_file ?? 'Unduh bukti' }}
                                        </a>
                                    @else
                                        <span class="text-stone-400">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('admin.projects.assignments.payments.edit', [$project, $assignment, $payment]) }}"
                                       class="text-xs font-semibold text-gold-700 transition hover:text-gold-900">
                                        Edit / realisasi
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
