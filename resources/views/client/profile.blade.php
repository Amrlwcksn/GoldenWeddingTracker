@extends('layouts.client')

@section('title', 'Profil Saya')

@section('content')
    @php
        $initials = \Illuminate\Support\Str::of($client->nama_lengkap)
            ->explode(' ')
            ->take(2)
            ->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))
            ->implode('');
    @endphp

    <x-page-header eyebrow="Akun"
                   title="Profil Saya"
                   subtitle="Data akun dan informasi kontak client.">
        <x-slot:actions>
            <a href="{{ route('client.dashboard') }}" class="btn-secondary">
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                Kembali ke dashboard
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="surface p-6 sm:p-7">
            <div class="flex flex-wrap items-center gap-4 border-b border-stone-100 pb-6">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-ink-900 font-serif text-lg text-gold-100">
                    {{ $initials }}
                </span>
                <div class="min-w-0">
                    <h2 class="truncate font-serif text-xl leading-tight text-ink-900">{{ $client->nama_lengkap }}</h2>
                    <p class="mt-1 text-[11px] text-stone-500">Client · {{ config('gwt.brand.name') }}</p>
                </div>
                <span class="ml-auto rounded-full bg-sage-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-sage-700">
                    Aktif
                </span>
            </div>

            <h3 class="mt-6 text-[13px] font-semibold text-ink-900">Data client</h3>
            <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                <div class="flex gap-3">
                    <x-icon name="user" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Nama lengkap</dt>
                        <dd class="mt-1 text-[13px] leading-snug text-ink-900">{{ $client->nama_lengkap }}</dd>
                    </div>
                </div>

                <div class="flex gap-3">
                    <x-icon name="heart" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Nama pasangan</dt>
                        <dd class="mt-1 text-[13px] leading-snug text-ink-900">{{ $client->nama_pasangan ?: '—' }}</dd>
                    </div>
                </div>

                <div class="flex gap-3">
                    <x-icon name="mail" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Email</dt>
                        <dd class="mt-1 truncate text-[13px] leading-snug text-ink-900">{{ $client->user?->email ?: '—' }}</dd>
                    </div>
                </div>

                <div class="flex gap-3">
                    <x-icon name="phone" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Telepon</dt>
                        <dd class="mt-1 text-[13px] leading-snug text-ink-900">{{ $client->user?->telpon ?: '—' }}</dd>
                    </div>
                </div>

                <div class="flex gap-3">
                    <x-icon name="user" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Jenis kelamin</dt>
                        <dd class="mt-1 text-[13px] leading-snug text-ink-900">{{ $client->jenis_kelamin ?: '—' }}</dd>
                    </div>
                </div>

                <div class="flex gap-3">
                    <x-icon name="calendar" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                    <div class="min-w-0">
                        <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Tanggal lahir</dt>
                        <dd class="mt-1 text-[13px] leading-snug text-ink-900"><x-date :value="$client->tanggal_lahir" /></dd>
                    </div>
                </div>
            </dl>

            <div class="mt-7 border-t border-stone-100 pt-6">
                <h3 class="text-[13px] font-semibold text-ink-900">Alamat terdaftar</h3>

                @if ($client->alamat)
                    <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div class="flex gap-3 sm:col-span-2">
                            <x-icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
                            <div class="min-w-0">
                                <dt class="text-[10px] font-medium uppercase tracking-[0.14em] text-stone-500">Alamat lengkap</dt>
                                <dd class="mt-1 text-[13px] leading-relaxed text-ink-900">{{ $client->alamat->alamat_lengkap ?: '—' }}</dd>
                            </div>
                        </div>

                        <div>
                            <dt class="eyebrow">Provinsi</dt>
                            <dd class="mt-1.5 text-sm text-stone-700">{{ $client->alamat->provinsi }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Kabupaten/Kota</dt>
                            <dd class="mt-1.5 text-sm text-stone-700">{{ $client->alamat->kabupaten }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Kecamatan</dt>
                            <dd class="mt-1.5 text-sm text-stone-700">{{ $client->alamat->kecamatan }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Desa/Kelurahan</dt>
                            <dd class="mt-1.5 text-sm text-stone-700">{{ $client->alamat->desa }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Kode pos</dt>
                            <dd class="mt-1.5 text-sm text-stone-700">{{ $client->alamat->kode_pos ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Detail alamat</dt>
                            <dd class="mt-1.5 text-sm text-stone-700">{{ $client->alamat->detail_alamat ?: '—' }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-3 text-sm text-stone-500">Alamat belum tersedia.</p>
                @endif
            </div>
        </section>

        <div class="space-y-6">
            <section class="surface p-6">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Ganti password</h2>
                <p class="mt-1 text-[11px] leading-relaxed text-stone-500">
                    Gunakan password minimal 8 karakter. Password baru tidak boleh sama dengan password saat ini.
                </p>

                @if ($errors->any())
                    <x-alert type="error" class="mt-4">
                        <p class="font-semibold">Password belum berhasil diubah.</p>
                        <p class="mt-1 text-xs">Periksa kembali kolom yang ditandai.</p>
                    </x-alert>
                @endif

                <form method="POST" action="{{ route('client.profile.password.update') }}" class="mt-4 space-y-4">
                    @csrf
                    @method('PUT')

                    <x-form.input name="current_password"
                                  label="Password saat ini"
                                  type="password"
                                  required
                                  autocomplete="current-password" />

                    <x-form.input name="password"
                                  label="Password baru"
                                  type="password"
                                  required
                                  autocomplete="new-password" />

                    <x-form.input name="password_confirmation"
                                  label="Konfirmasi password baru"
                                  type="password"
                                  required
                                  autocomplete="new-password" />

                    <button type="submit" class="btn-primary w-full">Simpan password</button>
                </form>
            </section>

            <x-alert type="info" :dismissible="false">
                Data profil dikelola oleh Admin WO. Hubungi Admin WO jika ada data yang perlu diperbarui.
            </x-alert>
        </div>
    </div>
@endsection
