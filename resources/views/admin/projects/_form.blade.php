@php
    $isEdit = $project !== null;
    $clientOptions = $clients->mapWithKeys(fn ($item) => [
        $item->id_client => $item->nama_lengkap.' — '.$item->user?->username,
    ])->all();
@endphp

<div class="space-y-6">
    <section class="surface p-5 sm:p-6">
        <div class="mb-5 border-b border-stone-100 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Data project</h2>
            <p class="mt-1 text-[11px] text-stone-500">
                Kode project dibuat otomatis dan status awal selalu <strong>draf</strong>.
                Satu client hanya boleh memiliki satu project aktif.
            </p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.select name="client_id"
                           label="Client"
                           :options="$clientOptions"
                           placeholder="Pilih client"
                           :value="$project?->client_id"
                           required />

            <x-form.input name="nama_project"
                          label="Nama project"
                          :value="$project?->nama_project"
                          required />

            <x-form.input name="jenis_acara"
                          label="Jenis acara"
                          :value="$project?->jenis_acara"
                          hint="Contoh: Pernikahan, Tunangan, Siraman" />

            <x-form.input name="tanggal_acara"
                          label="Tanggal acara"
                          type="date"
                          :value="$project?->tanggal_acara?->format('Y-m-d')"
                          required />

            <x-form.input name="waktu_mulai"
                          label="Waktu mulai"
                          type="time"
                          :value="$project?->waktu_mulai ? \Illuminate\Support\Carbon::parse($project->waktu_mulai)->format('H:i') : null" />

            <x-form.input name="waktu_selesai"
                          label="Waktu selesai"
                          type="time"
                          :value="$project?->waktu_selesai ? \Illuminate\Support\Carbon::parse($project->waktu_selesai)->format('H:i') : null" />
        </div>

        <div class="mt-5">
            <x-form.textarea name="lokasi_acara"
                             label="Lokasi acara"
                             :value="$project?->lokasi_acara"
                             :rows="2"
                             hint="Venue atau alamat lengkap acara." />
        </div>

        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <x-form.input name="jumlah_tamu"
                          label="Jumlah tamu"
                          type="number"
                          min="1"
                          :value="$project?->jumlah_tamu" />

            <x-form.input name="budget"
                          label="Budget (IDR)"
                          type="number"
                          min="0"
                          step="0.01"
                          :value="$project?->budget !== null ? number_format((float) $project->budget, 2, '.', '') : null"
                          hint="Gunakan angka tanpa titik ribuan." />
        </div>
    </section>

    <section class="surface p-5 sm:p-6">
        <div class="mb-5 border-b border-stone-100 pb-4">
            <h2 class="font-serif text-lg text-ink-900">Catatan</h2>
            <p class="mt-1 text-[11px] text-stone-500">
                Catatan internal hanya untuk Admin WO. Catatan untuk client tampil di portal client.
            </p>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.textarea name="catatan_internal"
                             label="Catatan internal"
                             :value="$project?->catatan_internal"
                             :rows="4"
                             hint="Tidak akan pernah ditampilkan ke client." />

            <x-form.textarea name="catatan_client"
                             label="Catatan untuk client"
                             :value="$project?->catatan_client"
                             :rows="4"
                             hint="Akan ditampilkan pada halaman detail project client." />
        </div>
    </section>

    <div class="flex flex-wrap items-center justify-end gap-3">
        <a href="{{ $isEdit ? route('admin.projects.show', $project) : route('admin.projects.index') }}"
           class="btn-secondary">
            Batal
        </a>
        <button type="submit"
                class="btn-primary px-5">
            {{ $isEdit ? 'Simpan perubahan' : 'Simpan project' }}
        </button>
    </div>
</div>
