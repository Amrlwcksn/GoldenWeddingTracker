@props(['items' => []])

<section {{ $attributes->merge(['class' => 'surface overflow-hidden']) }}>
    <div class="grid grid-cols-2 gap-px bg-stone-100 sm:grid-cols-4">
        @foreach ($items as $item)
            <div class="bg-white p-5 sm:p-6">
                <p class="eyebrow">{{ $item['label'] }}</p>
                <p class="num mt-3 text-xl font-semibold tracking-[-0.01em] text-ink-900 sm:text-2xl">
                    @if (! empty($item['money']))
                        <x-money :value="$item['value']" />
                    @else
                        {{ $item['value'] }}
                    @endif
                </p>
                @if (! empty($item['hint']))
                    <p class="mt-1 text-[11px] leading-relaxed text-stone-500">{{ $item['hint'] }}</p>
                @endif
            </div>
        @endforeach
    </div>
</section>
