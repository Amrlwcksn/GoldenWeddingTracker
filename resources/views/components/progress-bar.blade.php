@props(['value' => 0, 'label' => 'Progres', 'showLabel' => true, 'size' => 'md'])

@php
    $percent = max(0, min(100, (float) $value));
    $height = $size === 'sm' ? 'h-1' : 'h-1.5';
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if ($showLabel)
        <div class="mb-2 flex items-baseline justify-between gap-3 text-[11px] font-medium text-stone-500">
            <span class="truncate">{{ $label }}</span>
            <span class="num shrink-0 font-semibold text-ink-900">{{ number_format($percent, 1, ',', '.') }}%</span>
        </div>
    @endif

    <div class="{{ $height }} w-full overflow-hidden rounded-full bg-stone-200/70">
        <div class="h-full rounded-full bg-gold-500 transition-[width] duration-500"
             style="width: {{ $percent }}%"></div>
    </div>
</div>
