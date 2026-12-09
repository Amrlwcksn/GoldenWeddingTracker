@props(['value' => null, 'format' => 'd M Y'])

@if ($value)
    {{ \Illuminate\Support\Carbon::parse($value)->translatedFormat($format) }}
@else
    <span class="text-stone-400">—</span>
@endif
