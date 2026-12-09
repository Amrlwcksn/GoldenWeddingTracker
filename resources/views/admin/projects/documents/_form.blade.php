@php
    $isEdit = $document !== null;
@endphp

<section class="surface p-5 sm:p-6">
    <div class="mb-5 border-b border-stone-100 pb-4">
        <h2 class="font-serif text-lg text-ink-900">{{ $isEdit ? 'Edit metadata dokumen' : 'Detail dokumen' }}</h2>
        <p class="mt-1 text-[11px] text-stone-500">
            Project: <strong>{{ $project->nama_project }}</strong> · Vendor: <strong>{{ $assignment->vendor?->nama_vendor ?? '—' }}</strong>.
        </p>
    </div>

    @if ($isEdit)
        <div class="mb-5 rounded-xl bg-stone-50 p-4 text-sm">
            <p class="font-medium text-ink-900">{{ $document->nama_file }}</p>
            <p class="mt-1 text-[11px] text-stone-500">
                {{ $document->documentType?->nama_jenis ?? '—' }}
                @if ($document->nomor_dokumen) · {{ $document->nomor_dokumen }} @endif
                · versi {{ (int) $document->versi }}
            </p>
            <p class="mt-2 text-xs leading-relaxed text-stone-500">
                Jenis, nomor, versi, dan file tidak dapat diubah agar riwayat versi tetap valid.
            </p>
            <a href="{{ $downloadUrl }}" class="mt-3 inline-block text-xs font-semibold text-gold-700 transition hover:text-gold-900">
                Unduh file →
            </a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.select name="jenis_dokumen_id"
                           label="Jenis dokumen"
                           :options="$types"
                           placeholder="Pilih jenis"
                           :value="old('jenis_dokumen_id')"
                           :required="true" />
            <x-form.input name="nomor_dokumen"
                          label="Nomor dokumen"
                          :value="old('nomor_dokumen')"
                          placeholder="Contoh: INV/2026/001"
                          hint="Jika nomor sama pada vendor dan jenis yang sama, versi baru dibuat otomatis." />
            <x-form.input name="tanggal_dokumen"
                          type="date"
                          label="Tanggal dokumen"
                          :value="old('tanggal_dokumen')" />
            <div class="sm:col-span-2">
                <x-form.textarea name="keterangan"
                                 label="Keterangan"
                                 :value="old('keterangan')"
                                 :rows="3"
                                 hint="Keterangan ini ditampilkan ke client bila dokumen visible." />
            </div>
            <div class="sm:col-span-2">
                <label class="flex items-start gap-2.5 text-sm text-stone-700">
                    <input type="hidden" name="is_visible_to_client" value="0">
                    <input type="checkbox" name="is_visible_to_client" value="1"
                           @checked(old('is_visible_to_client', true))
                           class="mt-0.5 h-4 w-4 rounded border-stone-300 text-gold-600 focus:ring-gold-500/20">
                    <span>
                        Tampilkan ke client
                        <span class="mt-0.5 block text-[11px] text-stone-500">Matikan untuk dokumen internal.</span>
                    </span>
                </label>
            </div>
            <div class="sm:col-span-2">
                <label for="file" class="block text-sm font-medium text-stone-700">File dokumen <span class="text-rose-600">*</span></label>
                <input id="file" name="file" type="file" accept=".pdf,.jpg,.jpeg,.png"
                       class="mt-1.5 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-ink-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-gold-100 hover:file:bg-ink-800">
                @error('file')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-[11px] text-stone-500">PDF, JPG, JPEG, atau PNG · maksimal 10 MB.</p>
            </div>
        </div>
    @endif

    @if ($isEdit)
        <div class="grid gap-5 sm:grid-cols-2">
            <x-form.input name="tanggal_dokumen"
                          type="date"
                          label="Tanggal dokumen"
                          :value="old('tanggal_dokumen', $document->tanggal_dokumen?->toDateString())" />
            <div class="sm:col-span-2">
                <x-form.textarea name="keterangan"
                                 label="Keterangan"
                                 :value="old('keterangan', $document->keterangan)"
                                 :rows="3"
                                 hint="Keterangan ini ditampilkan ke client bila dokumen visible." />
            </div>
            <div class="sm:col-span-2">
                <label class="flex items-start gap-2.5 text-sm text-stone-700">
                    <input type="hidden" name="is_visible_to_client" value="0">
                    <input type="checkbox" name="is_visible_to_client" value="1"
                           @checked(old('is_visible_to_client', $document->is_visible_to_client))
                           class="mt-0.5 h-4 w-4 rounded border-stone-300 text-gold-600 focus:ring-gold-500/20">
                    <span>
                        Tampilkan ke client
                        <span class="mt-0.5 block text-[11px] text-stone-500">Matikan untuk dokumen internal.</span>
                    </span>
                </label>
            </div>
        </div>
    @endif

    <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-stone-100 pt-5">
        <button type="submit" class="btn-primary">
            {{ $isEdit ? 'Simpan perubahan' : 'Unggah dokumen' }}
        </button>
        <a href="{{ route('admin.projects.assignments.documents.index', [$project, $assignment]) }}"
           class="btn-secondary">
            Batal
        </a>
    </div>
</section>
