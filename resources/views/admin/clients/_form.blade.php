@php
    $isEdit = $client !== null;
    $user = $client?->user;
    $alamat = $client?->alamat;
@endphp

<div class="space-y-6">
    <section class="surface p-5 sm:p-6">
        <div class="mb-5 border-b border-stone-100 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Akun client</h2>
            <p class="mt-1 text-[11px] text-stone-500">Akun digunakan client untuk masuk ke portal. Satu akun hanya terhubung ke satu client.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="username"
                          label="Username"
                          :value="$user?->username"
                          required
                          autocomplete="username" />

            <x-form.input name="email"
                          label="Email"
                          type="email"
                          :value="$user?->email"
                          required
                          autocomplete="email" />

            <x-form.input name="telpon"
                          label="Nomor telepon"
                          type="tel"
                          :value="$user?->telpon"
                          hint="Opsional, contoh: 081234567890"
                          autocomplete="tel" />

            <x-form.input name="password"
                          label="Password"
                          type="password"
                          :required="! $isEdit"
                          :hint="$isEdit ? 'Kosongkan jika password tidak diubah.' : 'Password sementara minimal 8 karakter.'"
                          autocomplete="new-password" />

            <x-form.input name="password_confirmation"
                          label="Konfirmasi password"
                          type="password"
                          :required="! $isEdit"
                          :hint="$isEdit ? 'Isi kembali jika mengganti password.' : 'Ulangi password sementara.'"
                          autocomplete="new-password" />
        </div>
    </section>

    <section class="surface p-5 sm:p-6">
        <div class="mb-5 border-b border-stone-100 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Data client</h2>
            <p class="mt-1 text-[11px] text-stone-500">Identitas mempelai yang terhubung dengan project.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="nama_lengkap"
                          label="Nama lengkap"
                          :value="$client?->nama_lengkap"
                          required />

            <x-form.input name="nama_pasangan"
                          label="Nama pasangan"
                          :value="$client?->nama_pasangan" />

            <x-form.select name="jenis_kelamin"
                           label="Jenis kelamin"
                           :options="['Laki-laki' => 'Laki-laki', 'Perempuan' => 'Perempuan']"
                           placeholder="Pilih jenis kelamin"
                           :value="$client?->jenis_kelamin" />

            <x-form.input name="tanggal_lahir"
                          label="Tanggal lahir"
                          type="date"
                          :value="$client?->tanggal_lahir?->format('Y-m-d')" />
        </div>
    </section>

    <section class="surface p-5 sm:p-6">
        <div class="mb-5 border-b border-stone-100 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Alamat</h2>
            <p class="mt-1 text-[11px] text-stone-500">Provinsi hingga desa wajib diisi sesuai data wilayah.</p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <x-form.input name="alamat.negara"
                          label="Negara"
                          :value="$alamat?->negara ?? 'Indonesia'"
                          required />

            <x-form.input name="alamat.provinsi"
                          label="Provinsi"
                          :value="$alamat?->provinsi"
                          required />

            <x-form.input name="alamat.kabupaten"
                          label="Kabupaten/Kota"
                          :value="$alamat?->kabupaten"
                          required />

            <x-form.input name="alamat.kecamatan"
                          label="Kecamatan"
                          :value="$alamat?->kecamatan"
                          required />

            <x-form.input name="alamat.desa"
                          label="Desa/Kelurahan"
                          :value="$alamat?->desa"
                          required />

            <x-form.input name="alamat.kode_pos"
                          label="Kode pos"
                          :value="$alamat?->kode_pos" />

            <x-form.input name="alamat.jalan"
                          label="Nama jalan"
                          :value="$alamat?->jalan" />

            <x-form.input name="alamat.dusun"
                          label="Dusun"
                          :value="$alamat?->dusun" />

            <div class="grid grid-cols-2 gap-4">
                <x-form.input name="alamat.rt" label="RT" :value="$alamat?->rt" />
                <x-form.input name="alamat.rw" label="RW" :value="$alamat?->rw" />
            </div>
        </div>

        <div class="mt-5">
            <x-form.textarea name="alamat.detail_alamat"
                             label="Detail alamat"
                             :value="$alamat?->detail_alamat"
                             hint="Opsional: nomor rumah, patokan, atau keterangan lain." />
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $isEdit ? route('admin.clients.show', $client) : route('admin.clients.index') }}"
           class="btn-secondary">
            Batal
        </a>
        <button type="submit"
                class="btn-primary px-5">
            {{ $isEdit ? 'Simpan perubahan' : 'Simpan client' }}
        </button>
    </div>
</div>
