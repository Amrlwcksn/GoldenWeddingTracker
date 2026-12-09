@php
    $isEdit = $service !== null;
@endphp

<div class="space-y-6">
    <section class="surface p-5 sm:p-6">
        <div class="mb-5 border-b border-stone-100 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Data layanan</h2>
            <p class="mt-1 text-[11px] text-stone-500">
                Vendor: <strong>{{ $vendor->nama_vendor }}</strong>. Satu vendor boleh memiliki beberapa layanan dalam kategori yang sama.
            </p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.select name="kategori_vendor_id"
                           label="Kategori"
                           :options="$categories->mapWithKeys(fn ($item) => [$item->id_kategori_vendor => $item->nama_kategori])->all()"
                           placeholder="Pilih kategori"
                           :value="$service?->kategori_vendor_id"
                           required />

            <x-form.input name="nama_layanan" label="Nama layanan" :value="$service?->nama_layanan"
                          hint="Contoh: Paket Catering Gold" required />

            <x-form.input name="harga_dasar" label="Harga dasar (IDR)" type="number" min="0" step="0.01"
                          :value="$service?->harga_dasar !== null ? number_format((float) $service->harga_dasar, 2, '.', '') : null"
                          hint="Gunakan angka tanpa titik ribuan." />

            <x-form.input name="satuan" label="Satuan" :value="$service?->satuan"
                          hint="Contoh: per pax, per paket, per hari" />
        </div>

        <div class="mt-5">
            <x-form.textarea name="deskripsi_layanan" label="Deskripsi layanan"
                             :value="$service?->deskripsi_layanan" :rows="3" />
        </div>

        @if ($isEdit)
            <div class="mt-5">
                <x-form.select name="is_active" label="Status layanan"
                               :options="[1 => 'Aktif', 0 => 'Nonaktif']"
                               :value="$service->is_active ? 1 : 0"
                               hint="Layanan nonaktif tidak dapat di-assign ke project." />
            </div>
        @endif
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('admin.vendors.services.index', $vendor) }}"
           class="btn-secondary">
            Batal
        </a>
        <button type="submit"
                class="btn-primary px-5">
            {{ $isEdit ? 'Simpan perubahan' : 'Simpan layanan' }}
        </button>
    </div>
</div>
