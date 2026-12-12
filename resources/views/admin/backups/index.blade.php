@extends('layouts.admin')

@section('title', 'Backup & Restore')

@section('content')
    @php
        $formatBytes = function (int $bytes): string {
            return $bytes >= 1024 * 1024
                ? number_format($bytes / (1024 * 1024), 1, ',', '.').' MB'
                : number_format($bytes / 1024, 0, ',', '.').' KB';
        };
    @endphp

    <x-page-header eyebrow="Pemeliharaan &amp; Pemulihan"
                   title="Backup &amp; Restore"
                   subtitle="Buat salinan lengkap database dan file privat, unduh ke komputer, atau pulihkan data dari paket backup yang sudah terverifikasi.">
        <x-slot:actions>
            <a href="{{ route('admin.settings.index') }}" class="btn-secondary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                </svg>
                Kembali ke Pengaturan
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="surface p-6">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sage-50 text-sage-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-[15px] font-semibold text-ink-900">Buat Backup Baru</h2>
                    <p class="mt-1 text-xs leading-relaxed text-stone-500">
                        Paket ZIP berisi <span class="font-medium text-ink-900">database.sql</span>, manifest, dan folder
                        <span class="font-medium text-ink-900">documents</span>, <span class="font-medium text-ink-900">media</span>,
                        serta <span class="font-medium text-ink-900">branding</span>.
                    </p>
                </div>
            </div>

            <ul class="mt-4 space-y-2 text-xs text-stone-600">
                <li class="flex items-start gap-2">
                    <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gold-600"></span>
                    Proses berjalan sinkron. Backup besar bisa memakan waktu beberapa menit.
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gold-600"></span>
                    Retensi otomatis: backup lebih lama dari {{ $retentionDays }} hari dibersihkan.
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gold-600"></span>
                    File tersimpan privat di server dan hanya bisa diunduh admin.
                </li>
            </ul>

            <form method="POST" action="{{ route('admin.backups.store') }}" class="mt-5 border-t border-stone-100 pt-4">
                @csrf
                <button type="submit" class="btn-primary w-full justify-center">
                    Buat Backup Sekarang
                </button>
                <p class="mt-2 text-center text-[11px] text-stone-500">
                    Scheduler juga menjalankan backup otomatis setiap hari pukul 02:00 Asia/Jakarta.
                </p>
            </form>
        </section>

        <section class="surface p-6">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-clay-50 text-clay-700">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                </span>
                <div>
                    <h2 class="text-[15px] font-semibold text-ink-900">Restore dari File Komputer</h2>
                    <p class="mt-1 text-xs leading-relaxed text-stone-500">
                        Unggah file <span class="font-mono text-[11px] text-ink-900">gwt-backup-*.zip</span> yang pernah
                        diunduh dari aplikasi ini. Sistem akan memeriksa struktur, checksum, dan keamanan ZIP sebelum menampilkan pratinjau.
                    </p>
                </div>
            </div>

            <form method="POST"
                  action="{{ route('admin.backups.upload') }}"
                  enctype="multipart/form-data"
                  class="mt-5 space-y-3 rounded-2xl border border-stone-200 bg-paper/50 p-4">
                @csrf
                <div>
                    <label for="backup" class="block text-xs font-semibold uppercase tracking-[0.12em] text-stone-600">
                        File ZIP Backup (maks {{ $maxUploadMb }} MB)
                    </label>
                    <input id="backup"
                           type="file"
                           name="backup"
                           accept=".zip,application/zip"
                           required
                           class="mt-2 block w-full text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-ink-900 hover:file:bg-stone-200">
                    @error('backup')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-secondary w-full justify-center">
                    Unggah &amp; Pratinjau
                </button>

                <p class="text-[11px] leading-relaxed text-stone-500">
                    File yang lebih besar dari batas unggah gunakan restore via CLI:
                    <code class="rounded bg-stone-100 px-1 py-0.5 font-mono text-[10px] text-ink-900">php artisan gwt:db:restore NAMA_FILE.zip --force</code>
                </p>
            </form>
        </section>
    </div>

    <section class="surface mt-6 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
            <div>
                <h2 class="text-[15px] font-semibold text-ink-900">Backup di Server</h2>
                <p class="mt-0.5 text-[11px] text-stone-500">
                    {{ count($backups) }} file tersedia. Restore selalu membuat backup pengaman terlebih dahulu.
                </p>
            </div>
            <span class="rounded-full bg-stone-100 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.12em] text-stone-600">
                Privat
            </span>
        </div>

        @if (empty($backups))
            <div class="p-5 sm:p-6">
                <x-empty-state title="Belum ada backup"
                               description="Buat backup pertama menggunakan tombol di atas. Backup harian juga dijalankan scheduler."
                               class="border-0 bg-transparent py-8" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-left text-[13px]">
                    <thead>
                        <tr class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                            <th class="px-5 py-3 font-medium sm:px-6">Nama File</th>
                            <th class="px-4 py-3 font-medium">Dibuat</th>
                            <th class="px-4 py-3 font-medium">Ukuran</th>
                            <th class="px-4 py-3 font-medium">Integritas</th>
                            <th class="px-4 py-3 pr-5 text-right font-medium sm:pr-6">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($backups as $backup)
                            <tr class="transition hover:bg-paper/60">
                                <td class="px-5 py-3.5 sm:px-6">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[12px] text-ink-900">{{ $backup['name'] }}</span>
                                        @if ($backup['is_pre_restore'])
                                            <span class="rounded-full bg-clay-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-clay-700">Pra-restore</span>
                                        @endif
                                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-stone-600">{{ strtoupper($backup['type']) }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-stone-600">
                                    {{ $backup['modified_at']->translatedFormat('d M Y H:i') }}
                                </td>
                                <td class="num px-4 py-3.5 text-stone-600">{{ $formatBytes($backup['size']) }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($backup['has_checksum'])
                                        <span class="rounded-full bg-sage-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-sage-700">Checksum tersedia</span>
                                    @else
                                        <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-stone-500">Tanpa sidecar</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 pr-5 sm:pr-6">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('admin.backups.download', ['file' => $backup['name']]) }}"
                                           class="text-xs font-semibold text-stone-600 hover:text-ink-900 hover:underline">
                                            Unduh
                                        </a>

                                        <form method="POST" action="{{ route('admin.backups.verify', ['file' => $backup['name']]) }}">
                                            @csrf
                                            <button type="submit" class="text-xs font-semibold text-stone-600 hover:text-ink-900 hover:underline">
                                                Verifikasi
                                            </button>
                                        </form>

                                        <a href="{{ route('admin.backups.restore.preview', ['file' => $backup['name']]) }}"
                                           class="rounded-lg bg-clay-50 px-2.5 py-1 text-xs font-semibold text-clay-700 transition hover:bg-clay-100">
                                            Restore
                                        </a>

                                        <form method="POST"
                                              action="{{ route('admin.backups.destroy', ['file' => $backup['name']]) }}"
                                              onsubmit="return confirm('Hapus backup {{ addslashes($backup['name']) }}? File tidak dapat dikembalikan.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="surface mt-6 p-5 sm:p-6">
        <h2 class="text-[15px] font-semibold text-ink-900">Catatan keamanan</h2>
        <ul class="mt-3 grid gap-2 text-xs leading-relaxed text-stone-600 sm:grid-cols-2">
            <li class="flex items-start gap-2">
                <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-stone-400"></span>
                File backup memuat data pribadi dan hash password. Bagikan hanya ke tim internal lewat jalur aman.
            </li>
            <li class="flex items-start gap-2">
                <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-stone-400"></span>
                Restore menimpa database dan file privat. Konfirmasi memakai frasa
                <span class="font-mono font-semibold text-ink-900">RESTORE</span> dan password admin.
            </li>
            <li class="flex items-start gap-2">
                <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-stone-400"></span>
                File ZIP divalidasi terhadap path traversal, symlink, dan checksum sebelum diekstrak.
            </li>
            <li class="flex items-start gap-2">
                <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-stone-400"></span>
                Untuk database sangat besar, gunakan CLI agar tidak terkena batas waktu web server.
            </li>
        </ul>
    </section>
@endsection
