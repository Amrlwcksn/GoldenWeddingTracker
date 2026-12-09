@php
    $isEdit = $update !== null;
    $numberValue = fn ($value) => is_numeric($value) ? number_format((float) $value, 2, '.', '') : $value;
    $currentStatus = old('status_pekerjaan', $update?->workStatus?->nama_status ?? 'belum_mulai');
@endphp

<section class="surface p-5 sm:p-6">
    <div class="mb-5 border-b border-stone-100 pb-4">
        <h2 class="font-serif text-lg text-ink-900">{{ $isEdit ? 'Edit update progres' : 'Catat update progres' }}</h2>
        <p class="mt-1 text-[11px] text-stone-500">
            Project: <strong>{{ $project->nama_project }}</strong> ·
            Vendor: <strong>{{ $assignment->vendor?->nama_vendor ?? '—' }}</strong> —
            {{ $assignment->vendorService?->nama_layanan ?? '—' }}
        </p>
    </div>

    <div class="mb-6 rounded-xl border border-stone-200/80 bg-paper px-4 py-3 text-sm">
        <span class="eyebrow">Progress lama</span>
        <span class="ml-2 font-semibold text-ink-900">{{ number_format((float) $progressLama, 2, ',', '.') }}%</span>
        <p class="mt-1 text-[11px] text-stone-500">Nilai ini diisi otomatis dari cache progres assignment.</p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <x-form.input name="judul_update"
                      label="Judul update"
                      :value="old('judul_update', $update?->judul_update)"
                      placeholder="Contoh: Pemasangan dekorasi tahap awal"
                      required />

        <x-form.select name="status_pekerjaan"
                       label="Status pekerjaan"
                       :options="$statuses"
                       :value="$currentStatus"
                       required />

        <x-form.input name="progress_baru"
                      label="Progress baru (%)"
                      type="number" min="0" max="100" step="0.01"
                      :value="$numberValue(old('progress_baru', $update?->progress_baru ?? $progressLama))"
                      hint="0–100. Penurunan hanya boleh dengan status revisi dan alasan."
                      required />

        <x-form.select name="is_visible"
                       label="Visibilitas ke client"
                       :options="[1 => 'Tampilkan ke client', 0 => 'Sembunyikan dari client']"
                       :value="old('is_visible', $update?->is_visible ? 1 : 0)"
                       hint="Update visible langsung tampil di portal client." />
    </div>

    <div class="mt-6">
        <x-form.textarea name="deskripsi"
                         label="Deskripsi"
                         :value="old('deskripsi', $update?->deskripsi)"
                         :rows="4"
                         hint="Opsional. Ditampilkan ke client bila update visible." />
    </div>

    <div class="mt-6">
        <x-form.textarea name="catatan_internal"
                         label="Catatan internal / alasan"
                         :value="old('catatan_internal', $update?->catatan_internal)"
                         :rows="3"
                         hint="Wajib saat update disembunyikan atau progres menurun. Tidak pernah ditampilkan ke client." />
    </div>

    <div class="mt-6 space-y-1.5">
        <label for="media" class="block text-sm font-medium text-stone-700">
            Media dokumentasi
        </label>
        <input id="media"
               name="media[]"
               type="file"
               multiple
               accept=".jpg,.jpeg,.png,.webp,.mp4,image/jpeg,image/png,image/webp,video/mp4"
               class="field file:mr-3 file:rounded-full file:border-0 file:bg-ink-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-gold-100">
        @error('media')
            <p class="text-xs text-rose-600">{{ $message }}</p>
        @else
            <p class="text-[11px] text-stone-500">Maksimal 10 file; JPG, PNG, WebP, atau MP4; maksimal 20 MB per file.</p>
        @enderror
    </div>

    @if ($isEdit && $update->media->isNotEmpty())
        <div class="mt-6 border-t border-stone-100 pt-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Media sudah terupload</p>
            <ul class="mt-3 space-y-2">
                @foreach ($update->media as $media)
                    <li class="flex items-center justify-between gap-3 rounded-lg bg-stone-50 px-3 py-2 text-xs">
                        <span class="truncate text-stone-700">{{ $media->nama_file }}</span>
                        <a href="{{ route('admin.projects.assignments.progress.media.download', [$project, $assignment, $update, $media]) }}"
                           class="shrink-0 font-semibold text-gold-700 transition hover:text-gold-900">
                            Unduh
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-2 text-[11px] text-stone-500">Menambah file pada form ini akan menambah media, bukan mengganti yang lama.</p>
        </div>
    @endif

    @if ($isEdit && ! $isLatest)
        <x-alert type="warning" class="mt-6" :dismissible="false">
            Update ini bukan yang terbaru. Nilai progres tidak dapat diubah; judul, deskripsi,
            status, visibilitas, catatan, dan media tambahan masih dapat diperbarui.
        </x-alert>
    @endif
</section>

<div class="mt-6 flex flex-wrap items-center justify-end gap-3">
    <a href="{{ route('admin.projects.assignments.progress.index', [$project, $assignment]) }}"
       class="btn-secondary">
        Batal
    </a>
    <button type="submit"
            class="btn-primary px-5">
        {{ $isEdit ? 'Simpan perubahan' : 'Simpan update progres' }}
    </button>
</div>
