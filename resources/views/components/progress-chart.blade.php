@props(['items' => [], 'title' => 'Grafik Progres', 'description' => null, 'unit' => 'project'])

<section {{ $attributes->merge(['class' => 'surface p-5 sm:p-6']) }}>
    <div class="flex items-baseline justify-between gap-3">
        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">{{ $title }}</h2>
        <span class="text-[11px] text-stone-500">{{ count($items) }} {{ $unit }}</span>
    </div>
    @if ($description)
        <p class="mt-1 text-xs leading-relaxed text-stone-500">{{ $description }}</p>
    @endif

    @if (empty($items) || count($items) === 0)
        <div class="mt-4">
            <x-empty-state title="Belum ada data progres"
                           description="Grafik akan tampil setelah project dan update progres tersedia."
                           class="border-0 bg-transparent py-8" />
        </div>
    @else
        <div class="mt-6 space-y-5">
            @foreach ($items as $item)
                @php
                    $value = max(0, min(100, (float) ($item['progress'] ?? 0)));
                @endphp
                <div>
                    <div class="mb-2 flex items-baseline justify-between gap-3">
                        <span class="truncate text-[13px] text-stone-600">{{ $item['nama'] }}</span>
                        <span class="num shrink-0 text-[11px] font-semibold text-gold-800">{{ number_format($value, 1, ',', '.') }}%</span>
                    </div>
                    <div class="h-1 overflow-hidden rounded-full bg-stone-100" role="img" aria-label="Progres {{ $item['nama'] }} {{ number_format($value, 1, ',', '.') }} persen">
                        <div class="h-full rounded-full bg-gold-500" style="width: {{ $value }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
