@props(['status' => null, 'label' => null])

@php
    $value = is_string($status) ? $status : $status?->nama_status;

    $labels = [
        'draft' => 'Draf',
        'planning' => 'Perencanaan',
        'berjalan' => 'Berjalan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'pending' => 'Menunggu',
        'confirmed' => 'Terkonfirmasi',
        'cancelled' => 'Dibatalkan',
        'completed' => 'Selesai',
        'belum_mulai' => 'Belum Mulai',
        'proses' => 'Proses',
        'revisi' => 'Revisi',
        'belum_bayar' => 'Belum Bayar',
        'sebagian' => 'Sebagian',
        'lunas' => 'Lunas',
        'jatuh_tempo' => 'Jatuh Tempo',
        'terlambat' => 'Terlambat',
    ];

    $colors = [
        'selesai' => 'bg-sage-50 text-sage-700',
        'lunas' => 'bg-sage-50 text-sage-700',
        'completed' => 'bg-sage-50 text-sage-700',
        'confirmed' => 'bg-sage-50 text-sage-700',
        'proses' => 'bg-clay-50 text-clay-700',
        'sebagian' => 'bg-clay-50 text-clay-700',
        'jatuh_tempo' => 'bg-clay-50 text-clay-700',
        'berjalan' => 'bg-clay-50 text-clay-700',
        'revisi' => 'bg-clay-50 text-clay-700',
        'terlambat' => 'bg-rose-50 text-rose-700',
        'cancelled' => 'bg-rose-50 text-rose-700',
        'dibatalkan' => 'bg-rose-50 text-rose-700',
        'belum_bayar' => 'bg-rose-50 text-rose-700',
        'pending' => 'bg-stone-100 text-stone-600',
        'draft' => 'bg-stone-100 text-stone-600',
        'belum_mulai' => 'bg-stone-100 text-stone-600',
        'planning' => 'bg-stone-100 text-stone-600',
    ];

    $text = $label ?? ($labels[$value] ?? \Illuminate\Support\Str::headline((string) $value));
    $color = $colors[$value] ?? 'bg-stone-100 text-stone-600';
@endphp

@if ($value)
    <span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-medium {$color}"]) }}>
        <span class="h-1 w-1 rounded-full bg-current opacity-60"></span>
        {{ $text }}
    </span>
@endif
