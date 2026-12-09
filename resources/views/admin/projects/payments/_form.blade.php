@php
    $isEdit = $payment !== null;
@endphp

<section class="surface p-5 sm:p-6">
    <div class="mb-5 border-b border-stone-100 pb-4">
        <h2 class="font-serif text-lg text-ink-900">{{ $isEdit ? 'Edit termin' : 'Termin baru' }}</h2>
        <p class="mt-1 text-[11px] text-stone-500">
            Project: <strong>{{ $project->nama_project }}</strong> · Vendor: <strong>{{ $assignment->vendor?->nama_vendor ?? '—' }}</strong>.
        </p>
    </div>

    @if ($isEdit)
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-stone-50 p-4">
            <div>
                <p class="eyebrow">Status pembayaran</p>
                <div class="mt-1.5"><x-status-badge :status="$payment->status?->nama_status" /></div>
            </div>
            <div class="text-right text-xs text-stone-600">
                <p>Dibayar <span class="font-semibold text-ink-900"><x-money :value="$payment->jumlah_dibayar" /></span></p>
                <p class="mt-0.5">Sisa <span class="font-semibold text-ink-900"><x-money :value="$remaining" /></span></p>
            </div>
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <x-form.input name="termin_ke"
                      type="number"
                      label="Termin ke"
                      min="1"
                      max="999"
                      :value="old('termin_ke', $payment?->termin_ke ?? $nextTerm)"
                      :required="true" />

        <x-form.input name="jumlah"
                      type="number"
                      step="0.01"
                      min="0"
                      label="Nilai termin (IDR)"
                      :value="old('jumlah', $payment?->jumlah)"
                      hint="Nilai yang seharusnya dibayar pada termin ini."
                      :required="true" />

        <x-form.input name="tanggal_jatuh_tempo"
                      type="date"
                      label="Tanggal jatuh tempo"
                      :value="old('tanggal_jatuh_tempo', $payment?->tanggal_jatuh_tempo?->toDateString())"
                      :required="true" />

        <div class="sm:col-span-2">
            <x-form.textarea name="catatan"
                             label="Catatan termin"
                             :value="old('catatan', $payment?->catatan)"
                             :rows="3"
                             hint="Catatan ini bersifat internal dan tidak dikirim ke portal client." />
        </div>
    </div>

    <x-alert type="info" class="mt-5" :dismissible="false">
        Status pembayaran dihitung otomatis dari realisasi dan tanggal jatuh tempo. Admin tidak dapat memilih status secara manual.
    </x-alert>

    <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-stone-100 pt-5">
        <button type="submit" class="btn-primary">
            {{ $isEdit ? 'Simpan termin' : 'Buat termin' }}
        </button>
        <a href="{{ route('admin.projects.assignments.payments.index', [$project, $assignment]) }}"
           class="btn-secondary">
            Batal
        </a>
    </div>
</section>
