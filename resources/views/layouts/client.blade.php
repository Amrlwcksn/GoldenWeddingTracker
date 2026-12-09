<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('gwt.brand.name') }}</title>
    <style>html{background-color:#f7f3ec}</style>
    <link rel="preload" as="font" type="font/woff2" crossorigin
          href="{{ Vite::asset('resources/fonts/plus-jakarta-sans-latin.woff2') }}">
    <link rel="preload" as="font" type="font/woff2" crossorigin
          href="{{ Vite::asset('resources/fonts/lora-latin.woff2') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full" x-data="{ profileOpen: false }">
    @php
        $nav = [
            ['route' => 'client.dashboard', 'active' => 'client.dashboard', 'label' => 'Dashboard'],
            ['route' => 'client.payments.index', 'active' => 'client.payments.*', 'label' => 'Pembayaran'],
            ['route' => 'client.reports.index', 'active' => 'client.reports.*', 'label' => 'Laporan'],
            ['route' => 'client.profile.show', 'active' => 'client.profile.*', 'label' => 'Profil'],
        ];
        $clientName = auth()->user()->client?->nama_lengkap ?? auth()->user()->username;
        $initials = \Illuminate\Support\Str::of($clientName)->explode(' ')->take(2)->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))->implode('');
    @endphp

    <div class="min-h-full">
        <div class="h-px bg-gradient-to-r from-transparent via-gold-400/50 to-transparent"></div>
        <header class="sticky top-0 z-30 border-b border-stone-200/70 bg-paper">
            <div class="mx-auto flex h-[4.5rem] max-w-6xl items-center gap-6 px-4 sm:px-6 lg:px-8">
                @php $woLogoUrl = \App\Models\WoSetting::logoUrl(); @endphp
                <a href="{{ route('client.dashboard') }}" class="flex items-center gap-3" aria-label="{{ config('gwt.brand.name') }}">
                    @if ($woLogoUrl)
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full border border-gold-300/70 bg-white p-1">
                            <img src="{{ $woLogoUrl }}" alt="Logo {{ config('gwt.brand.name') }}" class="h-full w-full object-contain">
                        </span>
                    @else
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-gold-300/70 bg-gold-50 font-serif text-[15px] tracking-[-0.04em] text-gold-800">
                            GW
                        </span>
                    @endif
                    <span class="leading-none">
                        <span class="block font-serif text-[17px] tracking-[-0.01em] text-ink-900">{{ config('gwt.brand.name') }}</span>
                        <span class="mt-1 block text-[9px] font-semibold uppercase tracking-[0.24em] text-gold-700">Tracker</span>
                    </span>
                </a>

                <nav class="ml-2 hidden items-center gap-1 md:flex">
                    @foreach ($nav as $item)
                        <a href="{{ route($item['route']) }}"
                           class="rounded-full px-3.5 py-2 text-[13px] font-medium transition {{ request()->routeIs($item['active']) ? 'bg-white text-ink-900 shadow-[0_1px_2px_rgba(28,25,23,0.06)] ring-1 ring-stone-200/70' : 'text-stone-500 hover:text-ink-900' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="ml-auto flex items-center gap-4">
                    <div x-data="clientRealtime" x-cloak class="hidden items-center gap-1.5 rounded-full border border-stone-200/80 bg-white/60 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500 sm:flex" aria-live="polite">
                        <span class="h-1.5 w-1.5 rounded-full"
                              :class="status === 'live' ? 'bg-sage-600' : (status === 'polling' ? 'bg-gold-500' : 'bg-stone-400')"></span>
                        <span x-text="status === 'live' ? 'Live' : (status === 'polling' ? 'Polling 15 dtk' : 'Menghubungkan')"></span>
                    </div>

                    <div class="hidden text-right sm:block">
                        <p class="text-[13px] font-medium text-ink-900">{{ $clientName }}</p>
                        <p class="text-[10px] uppercase tracking-[0.14em] text-stone-500">Client</p>
                    </div>

                    <div class="relative" @click.outside="profileOpen = false">
                        <button type="button" @click="profileOpen = ! profileOpen"
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-ink-900 text-[10px] font-semibold uppercase tracking-wide text-gold-100 transition hover:bg-ink-800"
                                aria-label="Menu akun" :aria-expanded="profileOpen">
                            {{ $initials }}
                        </button>

                        <div x-cloak x-show="profileOpen" x-transition
                             class="absolute right-0 z-20 mt-2 w-60 overflow-hidden rounded-2xl border border-stone-200/80 bg-white py-1 shadow-[0_24px_50px_-28px_rgba(28,25,23,0.45)]">
                            <div class="border-b border-stone-100 px-4 py-3">
                                <p class="text-sm font-medium text-ink-900">{{ $clientName }}</p>
                                <p class="truncate text-xs text-stone-500">{{ auth()->user()->email }}</p>
                            </div>
                            <a href="{{ route('client.profile.show') }}"
                               class="flex items-center gap-2 px-4 py-2.5 text-left text-sm text-stone-600 transition hover:bg-stone-50 hover:text-ink-900">
                                <svg class="h-4 w-4 text-stone-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                                Profil saya
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-stone-600 transition hover:bg-stone-50 hover:text-rose-600">
                                    <svg class="h-4 w-4 text-stone-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                    </svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="border-t border-stone-200/60 px-4 py-2 md:hidden">
                <nav class="flex gap-1 overflow-x-auto">
                    @foreach ($nav as $item)
                        <a href="{{ route($item['route']) }}"
                           class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-medium {{ request()->routeIs($item['active']) ? 'bg-white text-ink-900 ring-1 ring-stone-200/70' : 'text-stone-500' }}">
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
            @if (session('success'))
                <x-alert type="success" class="mb-5">{{ session('success') }}</x-alert>
            @endif

            @if (session('error'))
                <x-alert type="error" class="mb-5">{{ session('error') }}</x-alert>
            @endif

            @yield('content')
        </main>

        <footer class="mx-auto max-w-6xl px-4 pb-10 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-1.5 border-t border-stone-200/70 pt-5 text-[11px] text-stone-500 sm:flex-row sm:items-center sm:justify-between">
                <span>&copy; {{ now()->year }} {{ config('gwt.brand.organizer') }}</span>
                <span class="flex items-center gap-2">
                    <span class="h-1 w-1 rounded-full bg-stone-300"></span>
                    Progres bersifat informatif
                    <span class="h-1 w-1 rounded-full bg-stone-300"></span>
                    Portal client
                </span>
            </div>
        </footer>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            const sseEnabled = @json((bool) config('gwt.realtime.sse_enabled'));

            Alpine.data('clientRealtime', () => ({
                status: 'connecting',
                source: null,
                timer: null,

                init() {
                    this.connect();
                },

                connect() {
                    if (! sseEnabled || typeof EventSource === 'undefined') {
                        this.startPolling();
                        return;
                    }

                    this.source = new EventSource(@json(route('client.events')));

                    this.source.addEventListener('state', (event) => {
                        try {
                            const payload = JSON.parse(event.data);
                            this.status = 'live';
                            this.stopPolling();
                            this.apply(payload);
                        } catch (error) {
                            console.error('Gagal parse SSE', error);
                        }
                    });

                    this.source.onerror = () => {
                        this.status = 'polling';
                        if (this.source) {
                            this.source.close();
                            this.source = null;
                        }
                        this.startPolling();
                    };
                },

                startPolling() {
                    if (this.timer) {
                        return;
                    }

                    this.poll();
                    this.timer = window.setInterval(() => this.poll(), {{ (int) config('gwt.realtime.fallback_poll_seconds', 15) * 1000 }});
                },

                stopPolling() {
                    if (this.timer) {
                        window.clearInterval(this.timer);
                        this.timer = null;
                    }
                },

                async poll() {
                    try {
                        const response = await fetch(@json(route('client.state')), { cache: 'no-store' });
                        if (! response.ok) {
                            return;
                        }
                        this.status = 'polling';
                        this.apply(await response.json());
                    } catch (error) {
                        console.error('Gagal mengambil state', error);
                    }
                },

                apply(state) {
                    if (! state || ! Array.isArray(state.projects)) {
                        return;
                    }

                    window.gwtClientState = state;
                    window.dispatchEvent(new CustomEvent('gwt:state', { detail: state }));
                },
            }));
        });
    </script>
</body>
</html>
