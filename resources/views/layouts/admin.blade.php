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
<body class="h-full" x-data="{ sidebarOpen: false, profileOpen: false }">
    @php
        $adminName = auth()->user()->username;
        $adminInitials = \Illuminate\Support\Str::of($adminName)->explode(' ')->take(2)->map(fn ($part) => \Illuminate\Support\Str::substr($part, 0, 1))->implode('');
        $menu = [
            ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z'],
            ['route' => 'admin.reports.index', 'active' => 'admin.reports.*', 'label' => 'Laporan', 'icon' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z'],
            ['route' => 'admin.settings.index', 'active' => ['admin.settings.*', 'admin.backups.*'], 'label' => 'Pengaturan', 'icon' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
        ];
        $modules = [
            ['route' => 'admin.clients.index', 'active' => 'admin.clients.*', 'label' => 'Client', 'icon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z'],
            ['route' => 'admin.projects.index', 'active' => 'admin.projects.*', 'label' => 'Project', 'icon' => 'M20.25 14.15v4.073a2.25 2.25 0 01-1.591 2.153l-6 1.818a2.25 2.25 0 01-1.318 0l-6-1.818A2.25 2.25 0 013.75 18.22V14.15M12 12.75l9.75-4.5L12 3.75 2.25 8.25 12 12.75zm0 0v9'],
            ['route' => 'admin.vendors.index', 'active' => 'admin.vendors.*', 'label' => 'Vendor', 'icon' => 'M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.016a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72L4.318 3.44A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72m-13.5 8.65h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .415.336.75.75.75z'],
        ];
    @endphp

    <div class="min-h-full lg:pl-64">
        <div x-cloak x-show="sidebarOpen" x-transition.opacity
             class="fixed inset-0 z-30 bg-ink-950/50 lg:hidden"
             @click="sidebarOpen = false"></div>

        <aside :class="sidebarOpen ? 'translate-x-0' : ''"
               class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full transform flex-col border-r border-white/5 bg-ink-900 text-stone-300 transition-transform duration-200 lg:translate-x-0">
            <div class="flex h-[4.5rem] items-center gap-3 border-b border-white/[0.06] px-5">
                @php $woLogoUrl = \App\Models\WoSetting::logoUrl(); @endphp
                <a href="{{ route('admin.dashboard') }}" aria-label="{{ config('gwt.brand.name') }}">
                    @if ($woLogoUrl)
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full border border-gold-400/30 bg-white p-1">
                            <img src="{{ $woLogoUrl }}" alt="Logo {{ config('gwt.brand.name') }}" class="h-full w-full object-contain">
                        </span>
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-gold-400/30 bg-white/5 font-serif text-[13px] tracking-[-0.04em] text-gold-200">
                            GW
                        </span>
                    @endif
                </a>
                <div class="leading-tight">
                    <p class="font-serif text-[15px] text-white">{{ config('gwt.brand.name') }}</p>
                    <p class="mt-0.5 text-[9px] font-semibold uppercase tracking-[0.22em] text-gold-300/80">Admin WO</p>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-5">
                <p class="px-3 pb-2 text-[9px] font-semibold uppercase tracking-[0.2em] text-stone-400">Menu</p>
                <div class="space-y-0.5">
                    @foreach ($menu as $item)
                        @php $active = request()->routeIs(...(array) $item['active']); @endphp
                        <a href="{{ route($item['route']) }}"
                           @click="sidebarOpen = false"
                           class="relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-medium transition {{ $active ? 'bg-white/[0.07] text-white' : 'text-stone-400 hover:bg-white/[0.04] hover:text-white' }}">
                            @if ($active)
                                <span class="absolute left-0 top-2 h-[calc(100%-1rem)] w-0.5 rounded-full bg-gold-400"></span>
                            @endif
                            <svg class="h-4 w-4 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>

                <p class="px-3 pb-2 pt-6 text-[9px] font-semibold uppercase tracking-[0.2em] text-stone-400">Modul</p>
                <div class="space-y-0.5">
                    @foreach ($modules as $item)
                        @php $active = request()->routeIs(...(array) $item['active']); @endphp
                        <a href="{{ route($item['route']) }}"
                           @click="sidebarOpen = false"
                           class="relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-medium transition {{ $active ? 'bg-white/[0.07] text-white' : 'text-stone-400 hover:bg-white/[0.04] hover:text-white' }}">
                            @if ($active)
                                <span class="absolute left-0 top-2 h-[calc(100%-1rem)] w-0.5 rounded-full bg-gold-400"></span>
                            @endif
                            <svg class="h-4 w-4 opacity-80" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                            </svg>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>

                @if (request()->routeIs('admin.vendors.*', 'admin.vendor-categories.*'))
                    <div class="ml-11 mt-1 space-y-0.5">
                        <a href="{{ route('admin.vendors.catalog') }}"
                           class="block rounded-lg px-3 py-1.5 text-xs transition {{ request()->routeIs('admin.vendors.catalog') ? 'bg-white/[0.07] text-gold-200' : 'text-stone-400 hover:bg-white/[0.04] hover:text-white' }}">
                            Katalog vendor
                        </a>
                        <a href="{{ route('admin.vendor-categories.index') }}"
                           class="block rounded-lg px-3 py-1.5 text-xs transition {{ request()->routeIs('admin.vendor-categories.*') ? 'bg-white/[0.07] text-gold-200' : 'text-stone-400 hover:bg-white/[0.04] hover:text-white' }}">
                            Kategori
                        </a>
                    </div>
                @endif
            </nav>

            <div class="border-t border-white/[0.06] p-4">
                <div class="flex items-center gap-3 rounded-xl bg-white/[0.04] px-3 py-2.5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gold-500/15 text-[10px] font-semibold uppercase text-gold-200">
                        {{ $adminInitials }}
                    </div>
                    <div class="min-w-0 flex-1 leading-tight">
                        <p class="truncate text-[13px] font-medium text-white">{{ $adminName }}</p>
                        <p class="truncate text-[9.5px] tracking-tight text-stone-400" title="{{ auth()->user()->email }}">{{ auth()->user()->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-1.5 text-stone-400 transition hover:bg-white/[0.06] hover:text-white" aria-label="Keluar">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <div class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-20 flex h-[4.5rem] items-center gap-3 border-b border-stone-200/70 bg-paper px-4 sm:px-6 lg:px-8">
                <button type="button" @click="sidebarOpen = true"
                        class="-ml-1 rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100 lg:hidden"
                        aria-label="Buka menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div class="flex min-w-0 items-center gap-2 text-xs text-stone-500">
                    <span class="hidden sm:inline">Admin</span>
                    <svg class="hidden h-3 w-3 sm:inline" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                    <span class="truncate font-medium text-ink-900">@yield('title', 'Dashboard')</span>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <span class="hidden text-[11px] text-stone-500 md:inline">{{ now()->translatedFormat('l, j F Y') }}</span>
                    <span class="hidden h-4 w-px bg-stone-200 md:inline"></span>
                    <span class="flex items-center gap-1.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-500">
                        <span class="h-1.5 w-1.5 rounded-full bg-sage-600"></span>
                        Sistem aktif
                    </span>

                    <div class="relative" @click.outside="profileOpen = false">
                        <button type="button" @click="profileOpen = ! profileOpen"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-ink-900 text-[10px] font-semibold uppercase tracking-wide text-gold-100 transition hover:bg-ink-800"
                                aria-label="Menu akun" :aria-expanded="profileOpen">
                            {{ $adminInitials }}
                        </button>

                        <div x-cloak x-show="profileOpen" x-transition
                             class="absolute right-0 z-20 mt-2 w-56 overflow-hidden rounded-2xl border border-stone-200/80 bg-white py-1 shadow-[0_24px_50px_-28px_rgba(28,25,23,0.45)]">
                            <div class="border-b border-stone-100 px-4 py-3">
                                <p class="text-sm font-medium text-ink-900">{{ $adminName }}</p>
                                <p class="truncate text-xs text-stone-500">{{ auth()->user()->email }}</p>
                                <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-gold-700">Admin WO</p>
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-stone-600 transition hover:bg-stone-50 hover:text-rose-600">
                                    <svg class="h-4 w-4 text-stone-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                                    </svg>
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
                @if (session('success'))
                    <x-alert type="success" class="mb-5">{{ session('success') }}</x-alert>
                @endif

                @if (session('error'))
                    <x-alert type="error" class="mb-5">{{ session('error') }}</x-alert>
                @endif

                @yield('content')
            </main>

            <footer class="mx-auto w-full max-w-6xl border-t border-stone-200/70 px-4 py-4 text-[11px] text-stone-500 sm:px-6 lg:px-8">
                &copy; {{ now()->year }} {{ config('gwt.brand.organizer') }} — {{ config('gwt.brand.name') }}
            </footer>
        </div>
    </div>

    {{-- Prefetch halaman admin saat link di-hover. Browser yang mengelola cache
         dan koneksi, jadi tidak ada JavaScript tambahan yang perlu dimuat. --}}
    <script type="speculationrules">
    {
        "prefetch": [
            {
                "source": "document",
                "where": {
                    "and": [
                        { "href_matches": "/admin/*" },
                        { "not": { "href_matches": "/admin/*export*" } },
                        { "not": { "href_matches": "/admin/*download*" } },
                        { "not": { "href_matches": "/logout" } }
                    ]
                },
                "eagerness": "moderate"
            }
        ]
    }
    </script>
</body>
</html>
