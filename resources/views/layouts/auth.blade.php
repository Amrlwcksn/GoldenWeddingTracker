<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — {{ config('gwt.brand.name') }}</title>
    <style>html{background-color:#f7f3ec}</style>
    <link rel="preload" as="font" type="font/woff2" crossorigin
          href="{{ Vite::asset('resources/fonts/plus-jakarta-sans-latin.woff2') }}">
    <link rel="preload" as="font" type="font/woff2" crossorigin
          href="{{ Vite::asset('resources/fonts/lora-latin.woff2') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-paper">
    <div class="flex min-h-full">
        <aside class="relative hidden w-[48%] flex-col justify-between overflow-hidden bg-ink-900 p-12 text-stone-300 lg:flex">
            <div class="pointer-events-none absolute -right-32 -top-32 h-[28rem] w-[28rem] rounded-full bg-gold-500/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-24 h-[26rem] w-[26rem] rounded-full bg-gold-400/[0.07] blur-3xl"></div>
            <div class="pointer-events-none absolute left-1/2 top-24 h-[34rem] w-[34rem] -translate-x-1/2 rounded-t-full border border-white/[0.06]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute left-1/2 top-36 h-[30rem] w-[30rem] -translate-x-1/2 rounded-t-full border border-white/[0.04]" aria-hidden="true"></div>

            <div class="relative flex items-center gap-3">
                @php $woLogoUrl = \App\Models\WoSetting::logoUrl(); @endphp
                @if ($woLogoUrl)
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full border border-gold-400/30 bg-white p-1">
                        <img src="{{ $woLogoUrl }}" alt="Logo {{ config('gwt.brand.name') }}" class="h-full w-full object-contain">
                    </span>
                @else
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold-400/30 bg-white/5 font-serif text-[15px] tracking-[-0.04em] text-gold-200">
                        GW
                    </span>
                @endif
                <span class="leading-none">
                    <span class="block font-serif text-[17px] tracking-[-0.01em] text-white">{{ config('gwt.brand.name') }}</span>
                    <span class="mt-1 block text-[9px] font-semibold uppercase tracking-[0.24em] text-gold-300/80">Tracker</span>
                </span>
            </div>

            <div class="relative max-w-md">
                <p class="flex items-center gap-2 text-[10px] font-semibold uppercase tracking-[0.22em] text-gold-300">
                    <span class="h-px w-6 bg-gold-400/60"></span>
                    Transparansi tiga pihak
                </p>
                <h1 class="mt-6 font-serif text-[2.75rem] leading-[1.06] tracking-[-0.02em] text-white">
                    Hari besar dimulai dari rencana yang tenang.
                </h1>
                <p class="mt-5 max-w-sm text-[13px] leading-7 text-stone-400">
                    Pantau progres vendor, dokumen kontrak, dan status pembayaran dalam satu portal yang rapi —
                    tanpa perlu bertanya lewat chat.
                </p>
                <div class="mt-9 flex items-center gap-6 text-[11px] text-stone-400">
                    <span class="flex items-center gap-2">
                        <svg class="h-3.5 w-3.5 text-gold-400/80" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7.5 3v6c0 4.5-3 7.5-7.5 9-4.5-1.5-7.5-4.5-7.5-9V6L12 3z" />
                        </svg>
                        Data terproteksi
                    </span>
                    <span class="flex items-center gap-2">
                        <svg class="h-3.5 w-3.5 text-gold-400/80" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25s-7.5-4.5-7.5-10.5A4.5 4.5 0 0112 6.75a4.5 4.5 0 017.5 3c0 6-7.5 10.5-7.5 10.5z" />
                        </svg>
                        Dirancang untuk client
                    </span>
                </div>
            </div>

            <div class="relative flex items-center gap-3 text-[11px] text-stone-400">
                <span>&copy; {{ now()->year }} {{ config('gwt.brand.organizer') }}</span>
                <span class="h-1 w-1 rounded-full bg-stone-700"></span>
                <span>Portal internal &amp; client</span>
            </div>
        </aside>

        <main class="flex w-full flex-col justify-center px-6 py-12 sm:px-10 lg:w-[52%]">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-10 flex items-center justify-between lg:hidden">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold-300/70 bg-gold-50 font-serif text-[15px] tracking-[-0.04em] text-gold-800">
                            GW
                        </span>
                        <span class="leading-none">
                            <span class="block font-serif text-[17px] tracking-[-0.01em] text-ink-900">{{ config('gwt.brand.name') }}</span>
                            <span class="mt-1 block text-[9px] font-semibold uppercase tracking-[0.24em] text-gold-700">Tracker</span>
                        </span>
                    </div>
                    <span class="text-[10px] uppercase tracking-[0.18em] text-stone-500">Portal</span>
                </div>

                @yield('content')
            </div>
        </main>
    </div>
</body>
</html>
