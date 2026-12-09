@props(['items' => [], 'title' => 'Aktivitas Terbaru', 'description' => null])

@php
    $labels = [
        'progres' => 'Progres',
        'dokumen' => 'Dokumen',
        'pembayaran' => 'Pembayaran',
    ];
    $icons = [
        'progres' => 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z',
        'dokumen' => 'M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z',
        'pembayaran' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
    ];
@endphp

<section {{ $attributes->merge(['class' => 'surface p-5 sm:p-6']) }}>
    <div class="flex items-baseline justify-between gap-3">
        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">{{ $title }}</h2>
        <span class="text-[11px] text-stone-500">{{ count($items) }} aktivitas</span>
    </div>
    @if ($description)
        <p class="mt-1 text-xs leading-relaxed text-stone-500">{{ $description }}</p>
    @endif

    @if (count($items) === 0)
        <div class="mt-4">
            <x-empty-state title="Belum ada aktivitas"
                           description="Update progres, dokumen, dan pembayaran akan tampil di sini."
                           class="border-0 bg-transparent py-8" />
        </div>
    @else
        <ol class="mt-5 space-y-0">
            @foreach ($items as $activity)
                @php
                    $jenis = (string) ($activity['jenis'] ?? 'progres');
                    $waktu = ! empty($activity['waktu'])
                        ? \Illuminate\Support\Carbon::parse($activity['waktu'])->translatedFormat('d M Y H:i')
                        : '—';
                    $last = $loop->last;
                @endphp
                <li class="relative flex gap-3.5 pb-5 last:pb-0">
                    @unless ($last)
                        <span class="absolute left-[15px] top-9 h-[calc(100%-1.5rem)] w-px bg-stone-200/80"></span>
                    @endunless
                    <span class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-stone-200/80 bg-paper text-stone-500">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$jenis] ?? $icons['progres'] }}" />
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1 pt-0.5">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <span class="text-[10px] font-semibold uppercase tracking-[0.14em] text-gold-700">{{ $labels[$jenis] ?? $jenis }}</span>
                            <span class="text-[11px] text-stone-300">·</span>
                            <time class="text-[11px] text-stone-500">{{ $waktu }}</time>
                            @if (! empty($activity['tersembunyi']))
                                <span class="rounded-full bg-clay-50 px-1.5 py-0.5 text-[10px] font-medium text-clay-700">Internal</span>
                            @endif
                        </div>
                        <p class="mt-1 text-[13px] font-medium leading-snug text-ink-900">{{ $activity['judul'] }}</p>
                        @if (! empty($activity['deskripsi']))
                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-stone-500">{{ $activity['deskripsi'] }}</p>
                        @endif
                        <p class="mt-1.5 text-[11px] text-stone-500">
                            {{ $activity['project'] }}
                            @if (! empty($activity['vendor']))
                                · {{ $activity['vendor'] }}
                            @endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</section>
