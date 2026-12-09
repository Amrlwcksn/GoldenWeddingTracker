@props(['type' => 'info', 'dismissible' => true])

@php
    $styles = [
        'success' => 'border-sage-100 bg-sage-50 text-sage-700',
        'error' => 'border-rose-200/70 bg-rose-50/60 text-rose-900',
        'warning' => 'border-clay-200 bg-clay-50/70 text-clay-700',
        'info' => 'border-stone-200/80 bg-white/60 text-stone-600',
    ];

    $icons = [
        'success' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'error' => 'M12 9v3.75m0 3.75h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'warning' => 'M12 9v3.75m0 3.75h.008v.008H12v-.008zM10.34 3.94l-8.4 14.55A1.5 1.5 0 003.24 21h17.52a1.5 1.5 0 001.3-2.51l-8.4-14.55a1.5 1.5 0 00-2.6 0z',
        'info' => 'M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z',
    ];
@endphp

<div @if ($dismissible) x-data="{ show: true }" x-show="show" x-transition @endif
     {{ $attributes->merge(['class' => 'flex items-start gap-2.5 rounded-xl border px-4 py-3 text-[13px] leading-relaxed ' . ($styles[$type] ?? $styles['info'])]) }}
     role="alert">
    <svg class="mt-0.5 h-4 w-4 shrink-0 opacity-70" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$type] ?? $icons['info'] }}" />
    </svg>

    <div class="flex-1">{{ $slot }}</div>

    @if ($dismissible)
        <button type="button" @click="show = false" class="shrink-0 rounded-md p-1 opacity-60 transition hover:bg-black/5 hover:opacity-100" aria-label="Tutup">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    @endif
</div>
