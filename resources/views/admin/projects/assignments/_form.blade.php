@php
    $isEdit = $assignment !== null;
    $numberValue = fn ($value) => is_numeric($value) ? number_format((float) $value, 2, '.', '') : $value;
    $serviceOptions = $isEdit
        ? []
        : $services
            ->mapWithKeys(fn ($service) => [
                $service->id_vendor_service => $service->vendor->nama_vendor.' — '.$service->nama_layanan,
            ])
            ->all();
@endphp

<section class="surface p-5 sm:p-6">
    <div class="mb-5 border-b border-stone-100 pb-4">
        <h2 class="font-serif text-lg text-ink-900">{{ $isEdit ? 'Detail assignment' : 'Pilih vendor dan layanan' }}</h2>
        <p class="mt-1 text-[11px] text-stone-500">
            Project: <strong>{{ $project->nama_project }}</strong> ({{ $project->kode_project }}).
        </p>
    </div>

    @if (! $isEdit)
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.select name="vendor_service_id"
                           label="Vendor dan layanan"
                           :options="$serviceOptions"
                           placeholder="Pilih layanan"
                           :value="old('vendor_service_id')"
                           hint="Hanya layanan aktif dari vendor aktif yang dapat dipilih."
                           required />

            <x-form.select name="status_booking"
                           label="Status booking awal"
                           :options="$statuses"
                           :value="old('status_booking', 'pending')"
                           hint="Status confirmed memerlukan harga kesepakatan."
                           required />
        </div>
    @else
        <div class="rounded-xl border border-stone-200/80 bg-paper px-4 py-3.5 text-sm">
            <p class="font-medium text-ink-900">{{ $assignment->vendor?->nama_vendor ?? '—' }}</p>
            <p class="mt-0.5 text-xs text-stone-600">{{ $assignment->vendorService?->nama_layanan ?? '—' }}</p>
            <p class="mt-2 text-[11px] text-stone-500">
                Vendor dan layanan tidak diubah saat edit untuk menjaga histori assignment.
                Status saat ini: <strong>{{ $assignment->bookingStatus?->nama_status }}</strong>.
            </p>
        </div>
    @endif

    <div class="mt-6 grid gap-5 sm:grid-cols-2">
        <x-form.input name="harga_kesepakatan"
                      label="Harga kesepakatan (IDR)"
                      type="number" min="0" step="0.01"
                      :value="$numberValue(old('harga_kesepakatan', $assignment?->harga_kesepakatan))"
                      hint="Gunakan angka tanpa titik ribuan." />

        <x-form.input name="jumlah_dp"
                      label="Jumlah DP (IDR)"
                      type="number" min="0" step="0.01"
                      :value="$numberValue(old('jumlah_dp', $assignment?->jumlah_dp))"
                      hint="Tidak boleh melebihi harga kesepakatan." />

        <x-form.input name="tanggal_booking" label="Tanggal booking" type="date"
                      :value="old('tanggal_booking', $assignment?->tanggal_booking?->format('Y-m-d'))" />

        <x-form.input name="tanggal_kesepakatan" label="Tanggal kesepakatan" type="date"
                      :value="old('tanggal_kesepakatan', $assignment?->tanggal_kesepakatan?->format('Y-m-d'))"
                      hint="Diisi otomatis saat booking dikonfirmasi bila masih kosong." />

        <x-form.input name="target_mulai" label="Target mulai" type="date"
                      :value="old('target_mulai', $assignment?->target_mulai?->format('Y-m-d'))" />

        <x-form.input name="target_selesai" label="Target selesai" type="date"
                      :value="old('target_selesai', $assignment?->target_selesai?->format('Y-m-d'))"
                      hint="Dasar deteksi keterlambatan." />
    </div>

    <div class="mt-6 grid gap-5 sm:grid-cols-2">
        <x-form.textarea name="catatan_client"
                         label="Catatan untuk client"
                         :value="old('catatan_client', $assignment?->catatan_client)"
                         :rows="4"
                         hint="Tampil di portal client." />

        <x-form.textarea name="catatan_internal"
                         label="Catatan internal"
                         :value="old('catatan_internal', $assignment?->catatan_internal)"
                         :rows="4"
                         hint="Hanya untuk Admin WO; tidak pernah tampil di portal client." />
    </div>
</section>

<div class="mt-6 flex flex-wrap items-center justify-end gap-3">
    <a href="{{ route('admin.projects.show', $project) }}"
       class="btn-secondary">
        Batal
    </a>
    <button type="submit"
            class="btn-primary px-5">
        {{ $isEdit ? 'Simpan perubahan' : 'Simpan assignment' }}
    </button>
</div>
