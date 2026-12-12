@extends('layouts.admin')

@section('title', 'Pratinjau Restore')

@section('content')
    @php
        $formatBytes = function (int $bytes): string {
            return $bytes >= 1024 * 1024
                ? number_format($bytes / (1024 * 1024), 1, ',', '.').' MB'
                : number_format($bytes / 1024, 0, ',', '.').' KB';
        };

        $createdAt = null;

        if (! empty($preview['created_at'])) {
            try {
                $createdAt = \Illuminate\Support\Carbon::parse($preview['created_at']);
            } catch (\Throwable) {
                $createdAt = null;
            }
        }

        $fileCounts = collect($preview['files'] ?? [])
            ->filter(fn ($value) => is_numeric($value))
            ->map(fn ($value) => (int) $value);
    @endphp

    <x-page-header eyebrow="Pemulihan Data"
                   title="Pratinjau Restore"
                   subtitle="Periksa identitas dan integritas file sebelum menimpa database serta file privat aplikasi." />

    <div class="grid gap-6 lg:grid-cols-12">
        <section class="surface p-5 sm:p-6 lg:col-span-7">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 pb-4">
                <div class="min-w-0">
                    <p class="eyebrow">{{ $source === 'upload' ? 'File dari komputer' : 'Backup server' }}</p>
                    <h2 class="mt-1 break-all font-mono text-sm font-semibold text-ink-900">{{ $label }}</h2>
                    @if ($source === 'upload' && $label !== $preview['name'])
                        <p class="mt-1 break-all text-[11px] text-stone-500">Disimpan sebagai {{ $preview['name'] }}</p>
                    @endif
                </div>
                <span class="rounded-full bg-sage-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-sage-700">
                    Checksum valid
                </span>
            </div>

            <dl class="mt-5 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">Jenis paket</dt>
                    <dd class="mt-1 font-medium text-ink-900">{{ strtoupper($preview['type']) }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">Ukuran file</dt>
                    <dd class="num mt-1 font-medium text-ink-900">{{ $formatBytes($preview['size']) }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">Dibuat</dt>
                    <dd class="mt-1 text-ink-900">
                        {{ $createdAt ? $createdAt->translatedFormat('d M Y H:i') : 'Tidak tercatat (backup SQL lama)' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">Database</dt>
                    <dd class="mt-1 text-ink-900">
                        {{ $preview['database']['name'] ?? 'Database saat ini' }}
                        @if (! empty($preview['database']['server_version']))
                            <span class="text-xs text-stone-500">(MySQL {{ $preview['database']['server_version'] }})</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">Jumlah tabel</dt>
                    <dd class="num mt-1 text-ink-900">{{ $preview['tables'] ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">Checksum database</dt>
                    <dd class="mt-1 break-all font-mono text-[11px] text-stone-600">{{ substr($preview['sha256'], 0, 20) }}…</dd>
                </div>
            </dl>

            @if ($preview['type'] === 'zip')
                <div class="mt-5 rounded-2xl border border-stone-200 bg-paper/50 p-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">File privat dalam paket</p>
                    <div class="mt-2.5 grid grid-cols-3 gap-3 text-center">
                        @foreach (['documents' => 'Dokumen', 'media' => 'Media', 'branding' => 'Branding'] as $key => $labelGroup)
                            <div class="rounded-xl bg-white p-3 ring-1 ring-stone-200/70">
                                <p class="num text-lg font-semibold text-ink-900">{{ number_format((int) ($fileCounts[$key] ?? 0), 0, ',', '.') }}</p>
                                <p class="mt-0.5 text-[10px] uppercase tracking-wide text-stone-500">{{ $labelGroup }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="mt-5 rounded-2xl border border-stone-200 bg-paper/50 p-4 text-xs leading-relaxed text-stone-600">
                    Paket SQL lama hanya memulihkan database. File privat (dokumen, media, branding) pada server tidak diubah.
                </div>
            @endif
        </section>

        <section class="surface border-rose-200/80 bg-rose-50/20 p-5 sm:p-6 lg:col-span-5"
                 x-data="{ confirmation: '', submitting: false }">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-[15px] font-semibold text-rose-900">Restore akan menimpa data saat ini</h2>
                    <p class="mt-1 text-xs leading-relaxed text-stone-600">
                        Database dan file privat akan diganti dengan isi backup. Aplikasi masuk maintenance mode selama proses.
                    </p>
                </div>
            </div>

            <div class="mt-4 rounded-xl border p-3 text-[11px] leading-relaxed {{ $preRestoreEnabled ? 'border-sage-200 bg-sage-50/70 text-sage-900' : 'border-rose-200 bg-white text-rose-800' }}">
                @if ($preRestoreEnabled)
                    Backup pengaman otomatis dibuat sebelum restore. Jika proses gagal, sistem mencoba rollback otomatis.
                @else
                    Backup pengaman otomatis <strong>dinonaktifkan</strong> oleh konfigurasi. Restore yang gagal tidak dapat di-rollback otomatis.
                @endif
            </div>

            <p class="mt-3 text-[11px] leading-relaxed text-stone-500">
                File <span class="font-mono text-ink-900">.env</span> tidak termasuk backup. Pastikan
                <span class="font-mono text-ink-900">APP_KEY</span> dan konfigurasi server tujuan sama agar data
                terenkripsi tetap dapat dibaca.
            </p>

            <form method="POST" action="{{ route('admin.backups.restore') }}" class="mt-5 space-y-4" x-on:submit="submitting = true">
                @csrf

                <input type="hidden" name="source" value="{{ $source }}">
                @if ($source === 'server')
                    <input type="hidden" name="file" value="{{ $reference }}">
                @else
                    <input type="hidden" name="token" value="{{ $reference }}">
                @endif

                <div>
                    <label for="confirmation" class="block text-xs font-semibold uppercase tracking-[0.12em] text-stone-600">
                        Ketik <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-rose-800">{{ $confirmationPhrase }}</span> untuk konfirmasi
                    </label>
                    <input id="confirmation"
                           name="confirmation"
                           type="text"
                           x-model.trim="confirmation"
                           value="{{ old('confirmation') }}"
                           autocomplete="off"
                           placeholder="{{ $confirmationPhrase }}"
                           class="mt-2 block w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-stone-400 focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-200">
                    @error('confirmation')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="current_password" class="block text-xs font-semibold uppercase tracking-[0.12em] text-stone-600">
                        Password Admin Saat Ini
                    </label>
                    <input id="current_password"
                           name="current_password"
                           type="password"
                           autocomplete="current-password"
                           placeholder="Masukkan password Anda untuk verifikasi"
                           class="mt-2 block w-full rounded-xl border border-stone-200 bg-white px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-stone-400 focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-200">
                    @error('current_password')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                @if ($errors->has('source') || $errors->has('file') || $errors->has('token'))
                    <p class="text-xs text-rose-600">{{ $errors->first('source') ?: $errors->first('file') ?: $errors->first('token') }}</p>
                @endif

                <div class="border-t border-rose-200/60 pt-4">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        @if ($source === 'upload')
                            <button type="submit"
                                    form="cancel-upload"
                                    class="btn-secondary"
                                    onclick="return confirm('Batalkan upload dan hapus file sementara ini?')">
                                Batal
                            </button>
                        @else
                            <a href="{{ route('admin.backups.index') }}" class="btn-secondary">Batal</a>
                        @endif
                        <button type="submit"
                                :disabled="confirmation !== @js($confirmationPhrase) || submitting"
                                class="inline-flex items-center justify-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50">
                            <span x-show="! submitting">Mulai Restore</span>
                            <span x-show="submitting">Memproses…</span>
                        </button>
                    </div>

                    <p x-cloak x-show="submitting" class="mt-3 text-[11px] leading-relaxed text-rose-800">
                        Backup pengaman sedang dibuat, lalu database dan file privat dipulihkan. Jangan tutup atau muat ulang halaman ini.
                    </p>
                </div>
            </form>

            @if ($source === 'upload')
                <form id="cancel-upload"
                      method="POST"
                      action="{{ route('admin.backups.incoming.destroy', ['token' => $reference]) }}"
                      class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </section>
    </div>
@endsection
