@props(['value' => null])

<span {{ $attributes }}>
    @if (is_null($value))
        <span class="text-stone-400">—</span>
    @else
        Rp {{ number_format((float) $value, 0, ',', '.') }}
    @endif
</span>
