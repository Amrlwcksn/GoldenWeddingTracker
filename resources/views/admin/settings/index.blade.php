@extends('layouts.admin')

@section('title', 'Pengaturan Sistem')

@section('content')
    <x-page-header eyebrow="Konfigurasi &amp; Pemeliharaan"
                   title="Pengaturan Sistem"
                   subtitle="Kelola identitas aplikasi, rekening pembayaran, backup data, dan pemeliharaan sistem dari satu tempat." />

    @php
        $erasableItems = [
            ['label' => 'Client', 'value' => $summary['clients']],
            ['label' => 'Akun Client', 'value' => $summary['client_users']],
            ['label' => 'Project', 'value' => $summary['projects']],
            ['label' => 'Vendor', 'value' => $summary['vendors']],
            ['label' => 'Layanan Vendor', 'value' => $summary['vendor_services']],
            ['label' => 'Assignment Vendor', 'value' => $summary['assignments']],
            ['label' => 'Update Progres', 'value' => $summary['progress_updates']],
            ['label' => 'Media Progres', 'value' => $summary['media']],
            ['label' => 'Dokumen', 'value' => $summary['documents']],
            ['label' => 'Pembayaran', 'value' => $summary['payments']],
        ];

        $totalErasable = collect($erasableItems)->sum('value');
        $retentionDays = max(1, (int) config('backup.retention_days', 30));
        $preRestoreEnabled = (bool) config('backup.pre_restore', true);

        $quickLinks = [
            [
                'id' => 'logo',
                'label' => 'Identitas & Logo',
                'description' => 'Logo pada header aplikasi',
                'icon' => 'M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v13.5A1.5 1.5 0 003.75 21z',
                'accent' => 'bg-gold-50 text-gold-700',
            ],
            [
                'id' => 'rekening',
                'label' => 'Rekening WO',
                'description' => 'Tujuan transfer untuk client',
                'icon' => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z',
                'accent' => 'bg-sage-50 text-sage-700',
            ],
            [
                'id' => 'backup',
                'label' => 'Backup & Restore',
                'description' => 'Salin dan pulihkan data',
                'icon' => 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
                'accent' => 'bg-sage-50 text-sage-700',
            ],
            [
                'id' => 'reset',
                'label' => 'Reset Data',
                'description' => 'Kosongkan data transaksi',
                'icon' => 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
                'accent' => 'bg-rose-50 text-rose-700',
            ],
        ];
    @endphp

    <div class="space-y-6">
        {{-- Navigasi cepat antar bagian --}}
        <nav aria-label="Bagian pengaturan" class="grid gap-2.5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($quickLinks as $link)
                <a href="#{{ $link['id'] }}"
                   class="group flex items-start gap-3 rounded-2xl border border-stone-200/80 bg-white/70 p-4 transition hover:border-gold-300 hover:bg-white hover:shadow-[0_16px_32px_-24px_rgba(28,25,23,0.35)]">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $link['accent'] }}">
                        <svg class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $link['icon'] }}" />
                        </svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[13px] font-semibold text-ink-900">{{ $link['label'] }}</span>
                        <span class="mt-0.5 block text-[11px] leading-relaxed text-stone-500">{{ $link['description'] }}</span>
                    </span>
                    <svg class="mt-1 h-3.5 w-3.5 shrink-0 text-stone-300 transition group-hover:translate-x-0.5 group-hover:text-gold-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            @endforeach
        </nav>

        {{-- 1. IDENTITAS & LOGO WO --}}
        <section id="logo" class="surface scroll-mt-24 overflow-hidden">
            <header class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-5 py-5 sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gold-50 text-gold-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v13.5A1.5 1.5 0 003.75 21z" />
                        </svg>
                    </span>
                    <div>
                        <p class="eyebrow">Identitas Aplikasi</p>
                        <h2 class="mt-1 font-serif text-xl text-ink-900">Logo Wedding Organizer</h2>
                        <p class="mt-0.5 max-w-xl text-xs leading-relaxed text-stone-500">
                            Logo ini tampil di pojok kiri atas header halaman Admin, Portal Client, dan halaman Masuk.
                        </p>
                    </div>
                </div>
                <span class="rounded-full px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] {{ $logoUrl ? 'bg-sage-50 text-sage-700' : 'bg-stone-100 text-stone-600' }}">
                    {{ $logoUrl ? 'Logo Kustom Aktif' : 'Monogram Default (GW)' }}
                </span>
            </header>

            <div class="grid items-center gap-6 p-5 sm:p-6 lg:grid-cols-12">
                <div class="flex items-center gap-4 rounded-2xl border border-stone-200/80 bg-paper/60 p-4 lg:col-span-5">
                    @if ($logoUrl)
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-stone-200 bg-white p-1.5">
                            <img src="{{ $logoUrl }}" alt="Logo {{ config('gwt.brand.name') }}" class="h-full w-full object-contain">
                        </div>
                    @else
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl border border-gold-300/70 bg-gold-50 font-serif text-xl tracking-[-0.04em] text-gold-800">
                            GW
                        </span>
                    @endif
                    <div class="min-w-0">
                        <p class="font-serif text-base font-semibold text-ink-900">{{ config('gwt.brand.name') }}</p>
                        <p class="mt-0.5 text-xs leading-relaxed text-stone-500">
                            {{ $logoUrl ? 'Logo kustom sedang digunakan di seluruh header.' : 'Belum ada logo diunggah. Menggunakan monogram GW.' }}
                        </p>
                        @if ($logoUrl)
                            <form method="POST"
                                  action="{{ route('admin.settings.logo.destroy') }}"
                                  onsubmit="return confirm('Hapus logo WO dan kembali ke monogram default?')"
                                  class="mt-2">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline">
                                    Hapus logo &amp; pakai default
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <form method="POST"
                      action="{{ route('admin.settings.logo.update') }}"
                      enctype="multipart/form-data"
                      class="flex flex-col gap-3 rounded-2xl border border-stone-200 bg-white p-4 sm:flex-row sm:items-end lg:col-span-7">
                    @csrf
                    <div class="flex-1">
                        <label for="wo_logo" class="block text-xs font-semibold uppercase tracking-[0.12em] text-stone-600">
                            Upload Logo Baru (PNG / JPG / WebP, maks 2 MB)
                        </label>
                        <input id="wo_logo"
                               type="file"
                               name="logo"
                               accept="image/png,image/jpeg,image/webp"
                               required
                               class="mt-2 block w-full text-xs text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3.5 file:py-2 file:text-xs file:font-semibold file:text-ink-900 hover:file:bg-stone-200">
                        <p class="mt-1.5 text-[11px] text-stone-500">Gunakan gambar latar transparan agar menyatu dengan header.</p>
                        @error('logo')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-primary shrink-0">
                        Simpan Logo
                    </button>
                </form>
            </div>
        </section>

        {{-- 2. REKENING PEMBAYARAN WO --}}
        <section id="rekening" class="surface scroll-mt-24 overflow-hidden">
            <header class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-5 py-5 sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sage-50 text-sage-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </span>
                    <div>
                        <p class="eyebrow">Pembayaran Client</p>
                        <h2 class="mt-1 font-serif text-xl text-ink-900">Rekening Pembayaran WO</h2>
                        <p class="mt-0.5 max-w-xl text-xs leading-relaxed text-stone-500">
                            Rekening aktif ditampilkan kepada client saat ada tagihan transfer manual. Anda dapat menambahkan lebih dari satu rekening.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-gold-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-gold-800">
                    {{ $bankAccounts->where('is_active', true)->count() }} aktif / {{ $bankAccounts->count() }} total
                </span>
            </header>

            <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-12">
                <div class="space-y-4 lg:col-span-7">
                    @if ($bankAccounts->isEmpty())
                        <x-empty-state title="Belum ada rekening WO"
                                       description="Tambahkan minimal satu rekening bank WO menggunakan form di samping." />
                    @else
                        @foreach ($bankAccounts as $account)
                            <div class="rounded-2xl border border-stone-200/80 bg-paper/50 p-4">
                                <form method="POST"
                                      action="{{ route('admin.settings.bank-accounts.update', $account) }}"
                                      class="space-y-3">
                                    @csrf
                                    @method('PUT')

                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-stone-200/60 pb-2.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-serif text-base font-semibold text-ink-900">{{ $account->nama_bank }}</span>
                                            <span class="font-mono text-xs text-stone-600">{{ $account->nomor_rekening }}</span>
                                        </div>
                                        <span class="rounded-md px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $account->is_active ? 'bg-sage-50 text-sage-700' : 'bg-stone-100 text-stone-500' }}">
                                            {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="nama_bank_{{ $account->id_wo_bank_account }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                                Nama Bank
                                            </label>
                                            <input id="nama_bank_{{ $account->id_wo_bank_account }}"
                                                   type="text"
                                                   name="nama_bank"
                                                   value="{{ $account->nama_bank }}"
                                                   required
                                                   class="field mt-1">
                                        </div>
                                        <div>
                                            <label for="nomor_rekening_{{ $account->id_wo_bank_account }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                                Nomor Rekening
                                            </label>
                                            <input id="nomor_rekening_{{ $account->id_wo_bank_account }}"
                                                   type="text"
                                                   name="nomor_rekening"
                                                   value="{{ $account->nomor_rekening }}"
                                                   required
                                                   class="field mt-1 font-mono">
                                        </div>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="atas_nama_{{ $account->id_wo_bank_account }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                                Atas Nama
                                            </label>
                                            <input id="atas_nama_{{ $account->id_wo_bank_account }}"
                                                   type="text"
                                                   name="atas_nama"
                                                   value="{{ $account->atas_nama }}"
                                                   required
                                                   class="field mt-1">
                                        </div>
                                        <div>
                                            <label for="nomor_whatsapp_{{ $account->id_wo_bank_account }}" class="block text-[11px] font-semibold uppercase tracking-[0.1em] text-stone-600">
                                                WhatsApp Konfirmasi
                                            </label>
                                            <input id="nomor_whatsapp_{{ $account->id_wo_bank_account }}"
                                                   type="text"
                                                   name="nomor_whatsapp"
                                                   value="{{ $account->nomor_whatsapp }}"
                                                   placeholder="6281234567890"
                                                   class="field mt-1 font-mono">
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                        <div class="flex items-center gap-4">
                                            <label class="inline-flex items-center gap-2 text-xs font-medium text-ink-900">
                                                <input type="checkbox"
                                                       name="is_active"
                                                       value="1"
                                                       @checked($account->is_active)
                                                       class="h-4 w-4 rounded border-stone-300 text-gold-600 focus:ring-gold-500">
                                                Tampilkan ke client
                                            </label>
                                            <div class="flex items-center gap-1.5 text-xs text-stone-600">
                                                <label for="urutan_{{ $account->id_wo_bank_account }}">Urutan</label>
                                                <input id="urutan_{{ $account->id_wo_bank_account }}"
                                                       type="number"
                                                       name="urutan"
                                                       min="1"
                                                       value="{{ $account->urutan }}"
                                                       class="w-16 rounded-lg border border-stone-200 bg-white px-2 py-1 text-center text-xs text-ink-900">
                                            </div>
                                        </div>
                                        <button type="submit" class="btn-primary">
                                            Simpan perubahan
                                        </button>
                                    </div>
                                </form>

                                <form method="POST"
                                      action="{{ route('admin.settings.bank-accounts.destroy', $account) }}"
                                      onsubmit="return confirm('Hapus rekening {{ addslashes($account->nama_bank.' - '.$account->nomor_rekening) }}?')"
                                      class="mt-2 flex justify-end border-t border-stone-200/60 pt-2">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-semibold text-rose-700 hover:underline">
                                        Hapus rekening ini
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    @endif
                </div>

                <div class="lg:col-span-5">
                    <div class="rounded-2xl border border-stone-200 bg-white p-5">
                        <h3 class="text-sm font-semibold text-ink-900">Tambah Rekening WO Baru</h3>
                        <p class="mt-0.5 text-xs leading-relaxed text-stone-500">Tambahkan rekening bank lain jika WO menerima transfer dari beberapa bank.</p>

                        <form method="POST"
                              action="{{ route('admin.settings.bank-accounts.store') }}"
                              class="mt-4 space-y-3.5">
                            @csrf

                            <x-form.input name="nama_bank"
                                          label="Nama Bank"
                                          placeholder="Misal: BCA, Mandiri, BRI"
                                          required />

                            <x-form.input name="nomor_rekening"
                                          label="Nomor Rekening"
                                          placeholder="Contoh: 8800123456"
                                          required />

                            <x-form.input name="atas_nama"
                                          label="Atas Nama"
                                          placeholder="Contoh: PT Golden Wedding Organizer"
                                          required />

                            <x-form.input name="nomor_whatsapp"
                                          label="Nomor WhatsApp Konfirmasi"
                                          placeholder="6281234567890"
                                          hint="Opsional. Kosongkan untuk memakai nomor WhatsApp default sistem." />

                            <div class="grid gap-3 sm:grid-cols-2">
                                <x-form.input name="urutan"
                                              type="number"
                                              min="1"
                                              label="Urutan tampil"
                                              :value="old('urutan', $nextOrder)" />

                                <div class="flex items-end pb-2">
                                    <label class="inline-flex items-center gap-2 text-xs font-medium text-ink-900">
                                        <input type="checkbox"
                                               name="is_active"
                                               value="1"
                                               checked
                                               class="h-4 w-4 rounded border-stone-300 text-gold-600 focus:ring-gold-500">
                                        Langsung aktifkan
                                    </label>
                                </div>
                            </div>

                            <div class="flex justify-end border-t border-stone-100 pt-3">
                                <button type="submit" class="btn-primary w-full justify-center">
                                    Tambah Rekening WO
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3. BACKUP & RESTORE --}}
        <section id="backup" class="surface scroll-mt-24 overflow-hidden">
            <header class="flex flex-wrap items-start justify-between gap-3 border-b border-stone-100 px-5 py-5 sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sage-50 text-sage-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                        </svg>
                    </span>
                    <div>
                        <p class="eyebrow">Pemeliharaan &amp; Pemulihan</p>
                        <h2 class="mt-1 font-serif text-xl text-ink-900">Backup &amp; Restore Data</h2>
                        <p class="mt-0.5 max-w-xl text-xs leading-relaxed text-stone-500">
                            Buat salinan database dan file privat, unduh untuk arsip, atau pulihkan data dari backup yang sudah terverifikasi.
                        </p>
                    </div>
                </div>
                <span class="rounded-full bg-sage-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-sage-700">
                    Data Privat
                </span>
            </header>

            <div class="grid gap-5 p-5 sm:p-6 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <ul class="grid gap-2.5 text-xs leading-relaxed text-stone-600 sm:grid-cols-2">
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gold-600"></span>
                            Paket ZIP berisi database, dokumen, media, dan branding.
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gold-600"></span>
                            Retensi otomatis {{ $retentionDays }} hari.
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gold-600"></span>
                            Backup harian berjalan otomatis pukul 02:00 WIB.
                        </li>
                        <li class="flex items-start gap-2">
                            <span class="mt-1.5 h-1 w-1 shrink-0 rounded-full bg-gold-600"></span>
                            Restore wajib frasa <span class="font-mono font-semibold text-ink-900">RESTORE</span> dan password admin.
                        </li>
                    </ul>

                    <div class="mt-4 rounded-xl border p-3 text-[11px] leading-relaxed {{ $preRestoreEnabled ? 'border-sage-200 bg-sage-50/70 text-sage-900' : 'border-rose-200 bg-rose-50/60 text-rose-800' }}">
                        @if ($preRestoreEnabled)
                            Sistem membuat backup pengaman otomatis sebelum restore dan mencoba rollback bila proses gagal.
                        @else
                            Backup pengaman otomatis sedang <strong>dinonaktifkan</strong> oleh konfigurasi server.
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="flex h-full flex-col justify-between rounded-2xl border border-sage-200 bg-sage-50/50 p-5">
                        <div>
                            <h3 class="text-sm font-semibold text-ink-900">Buka halaman Backup &amp; Restore</h3>
                            <p class="mt-1 text-xs leading-relaxed text-stone-600">
                                Lihat daftar backup, buat backup baru, unggah ZIP, verifikasi, dan jalankan restore.
                            </p>
                        </div>
                        <a href="{{ route('admin.backups.index') }}" class="btn-primary mt-4 w-full justify-center">
                            Buka Backup &amp; Restore
                        </a>
                    </div>
                </div>
            </div>
        </section>

        {{-- 4. PEMELIHARAAN & RESET DATA --}}
        <section id="reset" class="surface scroll-mt-24 overflow-hidden">
            <header class="border-b border-stone-100 px-5 py-5 sm:px-6">
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-rose-700">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </span>
                    <div>
                        <p class="eyebrow text-rose-700">Pemeliharaan Data</p>
                        <h2 class="mt-1 font-serif text-xl text-ink-900">Ringkasan &amp; Reset Data Aplikasi</h2>
                        <p class="mt-0.5 max-w-2xl text-xs leading-relaxed text-stone-500">
                            Gunakan fitur reset hanya bila ingin mengosongkan seluruh data transaksi dan master (client, project, vendor) sambil mempertahankan akun admin, logo, dan rekening WO.
                        </p>
                    </div>
                </div>
            </header>

            <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <h3 class="text-sm font-semibold text-ink-900">Ringkasan Data Tersimpan</h3>
                    <dl class="mt-3 divide-y divide-stone-100 text-sm">
                        @foreach ($erasableItems as $item)
                            <div class="flex items-center justify-between py-2">
                                <dt class="text-stone-600">{{ $item['label'] }}</dt>
                                <dd class="num font-semibold text-ink-900">{{ number_format($item['value'], 0, ',', '.') }}</dd>
                            </div>
                        @endforeach
                        <div class="flex items-center justify-between pt-3 font-semibold">
                            <dt class="text-ink-900">Total baris data</dt>
                            <dd class="num text-rose-700">{{ number_format($totalErasable, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 rounded-xl border border-sage-200 bg-sage-50/70 p-3.5 text-xs leading-relaxed text-sage-900">
                        <p class="font-semibold">Tetap dipertahankan:</p>
                        <p class="mt-1">{{ $summary['admin_users'] }} akun Admin, Logo &amp; Rekening WO, serta seluruh data referensi sistem.</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-rose-200/80 bg-rose-50/30 p-5 lg:col-span-7"
                     x-data="{ confirmation: '' }">
                    <div class="flex items-start gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-semibold text-rose-900">Zona Berbahaya — Reset Seluruh Data</h3>
                            <p class="mt-1 text-xs leading-relaxed text-stone-600">
                                Data yang sudah dihapus bersifat <strong>permanen</strong> dan tidak dapat dikembalikan. Buat backup terlebih dahulu jika masih dibutuhkan.
                            </p>
                        </div>
                    </div>

                    <form method="POST"
                          action="{{ route('admin.settings.reset') }}"
                          class="mt-5 space-y-4"
                          @submit="if (! confirm('Yakin ingin menghapus SELURUH data tersimpan kecuali akun admin? Tindakan ini permanen dan tidak dapat dibatalkan.')) { $event.preventDefault(); }">
                        @csrf
                        @method('DELETE')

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

                        <div class="flex items-center justify-end border-t border-rose-200/60 pt-4">
                            <button type="submit"
                                    :disabled="confirmation !== @js($confirmationPhrase)"
                                    class="inline-flex items-center justify-center rounded-xl bg-rose-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50">
                                Hapus Seluruh Data (Reset)
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
@endsection
