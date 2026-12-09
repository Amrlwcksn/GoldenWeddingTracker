@props([
    'name',
    'label' => null,
    'options' => [],
    'placeholder' => null,
    'value' => null,
    'hint' => null,
    'required' => false,
])

@php
    $error = $errors->first($name);
    $selectId = $attributes->get('id', \Illuminate\Support\Str::of($name)->replace(['.', '[', ']'], '-')->slug()->value());
    $selected = old($name, $value);

    $fieldName = $name;
    if (! str_contains($name, '[') && str_contains($name, '.')) {
        $segments = explode('.', $name);
        $fieldName = array_shift($segments);
        foreach ($segments as $segment) {
            $fieldName .= '['.$segment.']';
        }
    }
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $selectId }}" class="field-label">
            {{ $label }}
            @if ($required)
                <span class="text-rose-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <select id="{{ $selectId }}"
            name="{{ $fieldName }}"
            @if ($required) required @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $selectId }}-error" @endif
            {{ $attributes->except('id')->merge(['class' => 'block w-full rounded-xl border bg-white px-3.5 py-2.5 text-sm text-ink-900 outline-none transition focus:ring-4 '.($error ? 'border-rose-300 focus:border-rose-400 focus:ring-rose-500/10' : 'border-stone-300/80 focus:border-gold-400 focus:ring-gold-500/10')]) }}>
        @if ($placeholder)
            <option value="" @selected(blank($selected))>{{ $placeholder }}</option>
        @endif

        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>

    @if ($error)
        <p id="{{ $selectId }}-error" class="flex items-start gap-1 text-xs text-rose-600">
            <svg class="mt-px h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>{{ $error }}</span>
        </p>
    @elseif ($hint)
        <p class="text-xs text-stone-500">{{ $hint }}</p>
    @endif
</div>
