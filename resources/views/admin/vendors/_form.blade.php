@php
    $isEdit = $vendor !== null;
@endphp

<div class="space-y-6">
    <section class="surface p-5 sm:p-6">
        <div class="mb-5 border-b border-stone-100 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Data vendor</h2>
            <p class="mt-1 text-[11px] text-stone-500">Nama vendor wajib diisi. Data kontak bersifat opsional.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="nama_vendor" label="Nama vendor" :value="$vendor?->nama_vendor" required />

            <x-form.input name="nama_kontak" label="Nama kontak" :value="$vendor?->nama_kontak" />

            <x-form.input name="email" label="Email" type="email" :value="$vendor?->email" />

            <x-form.input name="telepon" label="Telepon" :value="$vendor?->telepon" />
        </div>

        <div class="mt-5 space-y-5">
            <x-form.textarea name="alamat" label="Alamat" :value="$vendor?->alamat" :rows="2" />
            <x-form.textarea name="deskripsi" label="Deskripsi" :value="$vendor?->deskripsi" :rows="3"
                             hint="Ringkasan layanan atau keunggulan vendor." />
        </div>
    </section>

    <section class="rounded-[18px] border border-gold-200 bg-gold-50/40 p-5 sm:p-6">
        <div class="mb-5 border-b border-gold-200/70 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Data pembayaran</h2>
            <p class="mt-1 text-xs text-gold-800/80">
                Informasi rekening dan NPWP hanya terlihat oleh Admin WO dan tidak ditampilkan di portal client.
            </p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="nama_bank" label="Nama bank" :value="$vendor?->nama_bank" />
            <x-form.input name="nomor_rekening" label="Nomor rekening" :value="$vendor?->nomor_rekening" />
            <x-form.input name="atas_nama" label="Atas nama" :value="$vendor?->atas_nama" />
            <x-form.input name="npwp" label="NPWP" :value="$vendor?->npwp" />
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $isEdit ? route('admin.vendors.show', $vendor) : route('admin.vendors.index') }}"
           class="btn-secondary">
            Batal
        </a>
        <button type="submit"
                class="btn-primary px-5">
            {{ $isEdit ? 'Simpan perubahan' : 'Simpan vendor' }}
        </button>
    </div>
</div>
