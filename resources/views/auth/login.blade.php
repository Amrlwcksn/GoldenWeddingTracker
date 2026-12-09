@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')
    <div>
        <p class="eyebrow">Selamat datang</p>
        <h2 class="display mt-3 text-[2rem] leading-tight">Masuk ke portal</h2>
        <p class="mt-2.5 text-sm leading-relaxed text-stone-500">
            Gunakan email atau username yang diberikan Admin WO untuk mengakses dashboard.
        </p>
    </div>

    <div class="mt-6 flex items-start gap-2.5 rounded-xl border border-gold-200/70 bg-gold-50/60 px-4 py-3 text-[11px] leading-relaxed text-gold-900">
        <svg class="mt-0.5 h-3.5 w-3.5 shrink-0 text-gold-600" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l1.7 4.8L18.5 9.5l-4.8 1.7L12 16l-1.7-4.8L5.5 9.5l4.8-1.7L12 3zM18 15l.9 2.1L21 18l-2.1.9L18 21l-.9-2.1L15 18l2.1-.9L18 15z" />
        </svg>
        <span>
            <strong class="font-semibold">Portal aman.</strong> Setiap akun hanya melihat data project miliknya sendiri.
        </span>
    </div>

    @if ($errors->any())
        <div class="mt-5 flex items-start gap-2.5 rounded-xl border border-rose-200/70 bg-rose-50/60 px-4 py-3 text-[13px] leading-relaxed text-rose-900" role="alert">
            <svg class="mt-0.5 h-4 w-4 shrink-0 opacity-70" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="login" class="field-label">Email atau username</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                   autocomplete="username" placeholder="nama@email.com atau username"
                   class="field @error('login') border-rose-300 @enderror">
        </div>

        <div x-data="{ show: false }">
            <div class="flex items-center justify-between">
                <label for="password" class="field-label mb-0">Password</label>
                <button type="button" @click="show = ! show"
                        class="inline-flex items-center gap-1 text-[11px] font-medium text-gold-700 transition hover:text-gold-900">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.964-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span x-text="show ? 'Sembunyikan' : 'Tampilkan'">Tampilkan</span>
                </button>
            </div>

            <input id="password" name="password" :type="show ? 'text' : 'password'" required
                   autocomplete="current-password" placeholder="••••••••"
                   class="field mt-1.5 @error('password') border-rose-300 @enderror">
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-stone-500">
            <span>Sesi berakhir otomatis setelah 60 menit.</span>
            <span class="font-medium text-stone-600">5 percobaan / 15 menit</span>
        </div>

        <button type="submit" class="btn-primary w-full py-3">
            Masuk
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
            </svg>
        </button>
    </form>

    <!-- @if (app()->isLocal())
        <div class="mt-8 rounded-xl border border-stone-200/70 bg-white/60 p-4">
            <p class="micro text-stone-500">Akun demo lokal</p>
            <dl class="mt-2.5 space-y-1.5 text-[11px]">
                <div class="flex items-baseline justify-between gap-3">
                    <dt class="text-stone-500">Admin</dt>
                    <dd class="truncate font-mono text-ink-900">admin@goldenwedding.id</dd>
                </div>
                <div class="flex items-baseline justify-between gap-3">
                    <dt class="text-stone-500">Password</dt>
                    <dd class="font-mono text-ink-900">password</dd>
                </div>
            </dl>
        </div>
    @endif -->
@endsection
