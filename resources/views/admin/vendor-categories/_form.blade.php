@php
    $isEdit = $category !== null;
@endphp

<div class="space-y-6">
    <section class="surface p-5 sm:p-6">
        <div class="mb-5 border-b border-stone-100 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Data kategori</h2>
            <p class="mt-1 text-[11px] text-stone-500">Nama kategori harus unik. Contoh: catering, dekorasi, foto.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="nama_kategori" label="Nama kategori" :value="$category?->nama_kategori" required />
            <x-form.input name="deskripsi" label="Deskripsi" :value="$category?->deskripsi" />
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ route('admin.vendor-categories.index') }}"
           class="btn-secondary">Batal</a>
        <button type="submit"
                class="btn-primary px-5">
            {{ $isEdit ? 'Simpan perubahan' : 'Simpan kategori' }}
        </button>
    </div>
</div>
