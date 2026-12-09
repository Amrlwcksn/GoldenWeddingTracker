@php
    $hasDocuments = count($documents) > 0;
@endphp

<section id="realisasi" class="mt-6 surface p-5 sm:p-6">
    <div class="mb-5 border-b border-stone-100 pb-4">
        <h2 class="font-serif text-lg text-ink-900">Catat realisasi pembayaran</h2>
        <p class="mt-1 text-[11px] text-stone-500">
            <strong>Jumlah dibayar</strong> adalah total kumulatif untuk termin ini, bukan tambahan dari nilai sebelumnya.
        </p>
    </div>

    <div class="mb-5 grid gap-3 rounded-xl bg-stone-50 p-4 text-sm sm:grid-cols-3">
        <div>
            <p class="eyebrow">Nilai termin</p>
            <p class="mt-1 font-semibold text-ink-900"><x-money :value="$payment->jumlah" /></p>
        </div>
        <div>
            <p class="eyebrow">Sudah dibayar</p>
            <p class="mt-1 font-semibold text-ink-900"><x-money :value="$payment->jumlah_dibayar" /></p>
        </div>
        <div>
            <p class="eyebrow">Sisa</p>
            <p class="mt-1 font-semibold text-ink-900"><x-money :value="$remaining" /></p>
        </div>
    </div>

    <form method="POST"
          action="{{ route('admin.projects.assignments.payments.realization', [$project, $assignment, $payment]) }}">
        @csrf
        @method('PATCH')

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="jumlah_dibayar"
                          type="number"
                          step="0.01"
                          min="0"
                          label="Jumlah dibayar kumulatif (IDR)"
                          :value="old('jumlah_dibayar', $payment->jumlah_dibayar)"
                          hint="Tidak boleh melebihi nilai termin."
                          :required="true" />

            <x-form.input name="tanggal_bayar"
                          type="date"
                          label="Tanggal bayar"
                          :value="old('tanggal_bayar', $payment->tanggal_bayar?->toDateString())"
                          hint="Wajib jika jumlah dibayar lebih dari 0." />

            <x-form.input name="metode"
                          label="Metode pembayaran"
                          :value="old('metode', $payment->metode)"
                          placeholder="Contoh: Transfer BCA"
                          hint="Wajib jika jumlah dibayar lebih dari 0." />

            <x-form.select name="document_id"
                           label="Dokumen bukti bayar"
                           :options="$documents"
                           placeholder="Tanpa bukti"
                           :value="old('document_id', $payment->document_id)"
                           :hint="$hasDocuments ? 'Hanya dokumen milik assignment ini yang dapat dipilih.' : 'Belum ada dokumen. Unggah bukti melalui menu Dokumen vendor.'" />

            <div class="sm:col-span-2">
                <x-form.textarea name="catatan"
                                 label="Catatan realisasi"
                                 :value="old('catatan', $payment->catatan)"
                                 :rows="3"
                                 hint="Catatan ini bersifat internal dan tidak dikirim ke portal client." />
            </div>
        </div>

        @if ($proofUrl)
            <p class="mt-4 text-xs text-stone-600">
                Bukti bayar saat ini:
                <a href="{{ $proofUrl }}" class="font-semibold text-gold-700 transition hover:text-gold-900">Unduh dokumen →</a>
            </p>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-stone-100 pt-5">
            <button type="submit" class="btn-primary">
                Simpan realisasi
            </button>
        </div>
    </form>
</section>
