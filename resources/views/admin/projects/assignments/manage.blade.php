@extends('layouts.admin')

@section('title', 'Kelola Progres & Pembayaran — '.($assignment->vendor?->nama_vendor ?? 'Vendor'))

@section('content')
    <x-page-header eyebrow="{{ $project->kode_project }} · {{ $project->nama_project }}"
                   title="{{ $assignment->vendor?->nama_vendor ?? 'Vendor' }}"
                   subtitle="{{ $assignment->vendorService?->nama_layanan ?? '—' }} · Update progres dan realisasi pembayaran dalam satu halaman.">
        <x-slot:actions>
            <a href="{{ route('admin.projects.show', $project) }}" class="btn-secondary">Kembali ke project</a>
            <a href="{{ route('admin.projects.assignments.documents.index', [$project, $assignment]) }}" class="btn-secondary">Dokumen</a>
            <a href="{{ route('admin.projects.assignments.edit', [$project, $assignment]) }}" class="btn-secondary">Edit assignment</a>
        </x-slot:actions>
    </x-page-header>

    <section class="surface mb-6 overflow-hidden">
        <div class="grid grid-cols-2 gap-px bg-stone-100 lg:grid-cols-4">
            <div class="bg-white p-5">
                <p class="eyebrow">Status & Progres</p>
                <div class="mt-2 flex items-center gap-2">
                    <x-status-badge :status="$assignment->bookingStatus?->nama_status" />
                    <span class="num text-sm font-semibold text-gold-800">{{ number_format((float) $assignment->progress_terkini, 1, ',', '.') }}%</span>
                </div>
                <div class="mt-3">
                    <x-progress-bar :value="$assignment->progress_terkini" label="Internal" size="sm" :show-label="false" />
                </div>
            </div>
            <div class="bg-white p-5">
                <p class="eyebrow">Nilai Kesepakatan</p>
                <p class="num mt-2 text-lg font-semibold text-ink-900"><x-money :value="$recap['total_nilai']" /></p>
                <p class="mt-1 text-[11px] text-stone-500">{{ $recap['jumlah_termin'] }} termin tercatat</p>
            </div>
            <div class="bg-white p-5">
                <p class="eyebrow">Sudah Dibayar</p>
                <p class="num mt-2 text-lg font-semibold text-sage-700"><x-money :value="$recap['total_dibayar']" /></p>
                <p class="mt-1 text-[11px] text-stone-500">Realisasi kumulatif</p>
            </div>
            <div class="bg-white p-5">
                <p class="eyebrow">Sisa Pembayaran</p>
                <p class="num mt-2 text-lg font-semibold text-ink-900"><x-money :value="$recap['sisa']" /></p>
                <p class="mt-1 text-[11px] text-stone-500">Status dihitung otomatis oleh sistem</p>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- KOLOM KIRI: UPDATE PROGRES --}}
        <div class="space-y-6 lg:col-span-6">
            <section class="surface p-6">
                <div class="flex items-start justify-between gap-3 border-b border-stone-100 pb-4">
                    <div>
                        <p class="eyebrow">Progres Vendor</p>
                        <h2 class="mt-1 font-serif text-xl text-ink-900">Update Status Progres</h2>
                        <p class="mt-0.5 text-xs text-stone-500">
                            Progres saat ini <strong class="num text-ink-900">{{ number_format((float) $assignment->progress_terkini, 1, ',', '.') }}%</strong>. Update visible langsung tampil ke client.
                        </p>
                    </div>
                    <a href="{{ route('admin.projects.assignments.progress.index', [$project, $assignment]) }}"
                       class="shrink-0 text-xs font-semibold text-gold-700 hover:underline">
                        Semua timeline →
                    </a>
                </div>

                <form method="POST"
                      action="{{ route('admin.projects.assignments.progress.store', [$project, $assignment]) }}"
                      enctype="multipart/form-data"
                      class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_to" value="manage">

                    <x-form.input name="judul_update"
                                  label="Judul update"
                                  placeholder="Misal: Fitting tahap akhir selesai"
                                  required />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.input name="progress_baru"
                                      type="number"
                                      step="0.01"
                                      min="0"
                                      max="100"
                                      label="Progres baru (%)"
                                      :value="old('progress_baru', $assignment->progress_terkini)"
                                      required />

                        <x-form.select name="status_pekerjaan"
                                       label="Status pekerjaan"
                                       :options="$workStatuses"
                                       :value="old('status_pekerjaan', 'proses')"
                                       required />
                    </div>

                    <x-form.textarea name="deskripsi"
                                     label="Deskripsi untuk client"
                                     :rows="2"
                                     placeholder="Ringkasan pekerjaan yang dapat dibaca client (opsional)" />

                    <div class="flex items-center gap-2">
                        <input id="is_visible_manage"
                               type="checkbox"
                               name="is_visible"
                               value="1"
                               @checked(old('is_visible', true))
                               class="h-4 w-4 rounded border-stone-300 text-gold-600 focus:ring-gold-500">
                        <label for="is_visible_manage" class="text-xs font-medium text-ink-900">
                            Tampilkan update ini di portal client
                        </label>
                    </div>

                    <x-form.textarea name="catatan_internal"
                                     label="Catatan internal (admin only)"
                                     :rows="2"
                                     hint="Wajib diisi jika progres menurun (revisi) atau update disembunyikan dari client." />

                    <div>
                        <label for="media_manage" class="block text-xs font-semibold uppercase tracking-[0.12em] text-stone-600">
                            Lampiran media (opsional, maks 10 file)
                        </label>
                        <input id="media_manage"
                               type="file"
                               name="media[]"
                               multiple
                               accept="image/jpeg,image/png,image/webp,video/mp4"
                               class="mt-1.5 block w-full text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-ink-900 hover:file:bg-stone-200">
                        @error('media')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                        @error('media.*')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end border-t border-stone-100 pt-4">
                        <button type="submit" class="btn-primary">
                            Simpan update progres
                        </button>
                    </div>
                </form>
            </section>

            <section class="surface overflow-hidden">
                <div class="border-b border-stone-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-ink-900">Riwayat progres terbaru</h3>
                </div>
                @if ($updates->isEmpty())
                    <p class="p-5 text-xs text-stone-500">Belum ada update progres untuk vendor ini.</p>
                @else
                    <ul class="divide-y divide-stone-100">
                        @foreach ($updates as $update)
                            <li class="px-5 py-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-ink-900">{{ $update->judul_update }}</p>
                                            <x-status-badge :status="$update->workStatus?->nama_status" />
                                            @if (! $update->is_visible)
                                                <span class="rounded bg-stone-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-stone-600">Internal</span>
                                            @endif
                                        </div>
                                        @if ($update->deskripsi)
                                            <p class="mt-1 text-xs text-stone-600">{{ $update->deskripsi }}</p>
                                        @endif
                                        <p class="mt-1 text-[11px] text-stone-400">
                                            <x-date :value="$update->created_at" format="d M Y H:i" /> · {{ $update->creator?->username ?? 'Admin' }}
                                        </p>
                                    </div>
                                    <div class="shrink-0 text-right">
                                        <span class="num text-sm font-semibold text-gold-800">{{ number_format((float) $update->progress_baru, 1, ',', '.') }}%</span>
                                        <a href="{{ route('admin.projects.assignments.progress.edit', [$project, $assignment, $update]) }}"
                                           class="mt-1 block text-[11px] font-semibold text-gold-700 hover:underline">Edit</a>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- KOLOM KANAN: UPDATE PEMBAYARAN PER TERMIN --}}
        <div class="space-y-6 lg:col-span-6">
            <section class="surface p-6">
                <div class="flex items-start justify-between gap-3 border-b border-stone-100 pb-4">
                    <div>
                        <p class="eyebrow">Pembayaran Vendor</p>
                        <h2 class="mt-1 font-serif text-xl text-ink-900">Update Realisasi Pembayaran</h2>
                        <p class="mt-0.5 text-xs text-stone-500">
                            Setiap termin memiliki tombol simpan sendiri. Status (<span class="font-medium">lunas / sebagian / jatuh tempo / belum bayar</span>) dihitung sistem.
                        </p>
                    </div>
                    <a href="{{ route('admin.projects.assignments.payments.index', [$project, $assignment]) }}"
                       class="shrink-0 text-xs font-semibold text-gold-700 hover:underline">
                        Detail termin →
                    </a>
                </div>

                @if ($payments->isEmpty())
                    <div class="mt-4">
                        <x-empty-state title="Belum ada termin pembayaran"
                                       description="Tambahkan termin pembayaran di bawah untuk mulai mencatat realisasi." />
                    </div>
                @else
                    <div class="mt-5 space-y-4">
                        @foreach ($payments as $payment)
                            @php
                                $paymentStatus = $payment->status?->nama_status;
                                $paymentRemaining = $remaining[$payment->id_payment] ?? '0.00';
                            @endphp
                            <div class="rounded-2xl border border-stone-200/80 bg-paper/50 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-200/60 pb-3">
                                    <div>
                                        <p class="text-sm font-semibold text-ink-900">Termin {{ $payment->termin_ke }}</p>
                                        <p class="text-[11px] text-stone-500">
                                            Target: <span class="num font-medium text-ink-900"><x-money :value="$payment->jumlah" /></span>
                                            · Sisa: <span class="num font-medium text-ink-900"><x-money :value="$paymentRemaining" /></span>
                                            @if ($payment->tanggal_jatuh_tempo)
                                                · Tempo <x-date :value="$payment->tanggal_jatuh_tempo" />
                                            @endif
                                        </p>
                                    </div>
                                    <x-status-badge :status="$paymentStatus" />
                                </div>

                                <form method="POST"
                                      action="{{ route('admin.projects.assignments.payments.realization', [$project, $assignment, $payment]) }}"
                                      class="mt-3 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="redirect_to" value="manage">

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="jumlah_dibayar_{{ $payment->id_payment }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                                Total dibayar (Rp)
                                            </label>
                                            <input id="jumlah_dibayar_{{ $payment->id_payment }}"
                                                   type="number"
                                                   name="jumlah_dibayar"
                                                   step="0.01"
                                                   min="0"
                                                   max="{{ $payment->jumlah }}"
                                                   value="{{ $payment->jumlah_dibayar }}"
                                                   required
                                                   class="field mt-1">
                                        </div>
                                        <div>
                                            <label for="tanggal_bayar_{{ $payment->id_payment }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                                Tanggal bayar
                                            </label>
                                            <input id="tanggal_bayar_{{ $payment->id_payment }}"
                                                   type="date"
                                                   name="tanggal_bayar"
                                                   value="{{ $payment->tanggal_bayar?->toDateString() ?? now()->toDateString() }}"
                                                   class="field mt-1">
                                        </div>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="metode_{{ $payment->id_payment }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                                Metode pembayaran
                                            </label>
                                            <input id="metode_{{ $payment->id_payment }}"
                                                   type="text"
                                                   name="metode"
                                                   value="{{ $payment->metode ?: 'Transfer Bank' }}"
                                                   placeholder="Transfer Bank / Tunai"
                                                   class="field mt-1">
                                        </div>
                                        <div>
                                            <label for="document_id_{{ $payment->id_payment }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                                Bukti bayar (opsional)
                                            </label>
                                            <select id="document_id_{{ $payment->id_payment }}" name="document_id" class="field mt-1">
                                                <option value="">Tanpa dokumen</option>
                                                @foreach ($documents as $doc)
                                                    <option value="{{ $doc->id_document }}" @selected((int) $payment->document_id === (int) $doc->id_document)>
                                                        {{ $doc->documentType?->nama_jenis ?? 'dokumen' }} — {{ $doc->nama_file }} (v{{ $doc->versi }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="catatan_{{ $payment->id_payment }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                            Catatan (opsional)
                                        </label>
                                        <input id="catatan_{{ $payment->id_payment }}"
                                               type="text"
                                               name="catatan"
                                               value="{{ $payment->catatan }}"
                                               placeholder="Referensi transfer / keterangan"
                                               class="field mt-1">
                                    </div>

                                    <div class="flex items-center justify-between pt-1">
                                        <a href="{{ route('admin.projects.assignments.payments.edit', [$project, $assignment, $payment]) }}"
                                           class="text-[11px] font-semibold text-stone-500 hover:text-ink-900">
                                            Edit detail termin →
                                        </a>
                                        <button type="submit" class="btn-primary">
                                            Simpan pembayaran
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="surface p-6">
                <h3 class="text-sm font-semibold text-ink-900">Tambah termin baru</h3>
                <form method="POST"
                      action="{{ route('admin.projects.assignments.payments.store', [$project, $assignment]) }}"
                      class="mt-4 space-y-3">
                    @csrf
                    <input type="hidden" name="redirect_to" value="manage">

                    <div class="grid gap-3 sm:grid-cols-3">
                        <x-form.input name="termin_ke"
                                      type="number"
                                      min="1"
                                      label="Termin ke-"
                                      :value="$nextTerminKe"
                                      required />
                        <x-form.input name="jumlah"
                                      type="number"
                                      step="0.01"
                                      min="0"
                                      label="Nilai termin (Rp)"
                                      required />
                        <x-form.input name="tanggal_jatuh_tempo"
                                      type="date"
                                      label="Jatuh tempo" />
                    </div>

                    <input type="hidden" name="jumlah_dibayar" value="0">

                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-secondary">
                            Tambah termin
                        </button>
                    </div>
                </form>
            </section>
        </div>
    </div>
@endsection
