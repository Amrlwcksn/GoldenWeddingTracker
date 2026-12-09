@extends('layouts.admin')

@section('title', 'Layanan '.$vendor->nama_vendor)

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.vendors.index') }}" class="font-medium text-gold-700 transition hover:text-gold-800">Vendor</a>
        <span class="mx-2 text-stone-300">/</span>
        <span class="text-stone-600">{{ $vendor->nama_vendor }}</span>
    </nav>

    <x-page-header title="Layanan {{ $vendor->nama_vendor }}"
                   subtitle="Kelola paket, harga dasar, dan satuan layanan.">
        <x-slot:actions>
            <a href="{{ route('admin.vendors.services.create', $vendor) }}"
               class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Layanan
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden surface">
        <div class="flex flex-wrap gap-1.5 border-b border-stone-100 p-4" aria-label="Filter status layanan">
            @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'deleted' => 'Dihapus', 'all' => 'Semua'] as $key => $label)
                <a href="{{ route('admin.vendors.services.index', [$vendor, 'status' => $key]) }}"
                   class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-ink-900 text-gold-100' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if ($services->isEmpty())
            <div class="p-5">
                <x-empty-state title="Belum ada layanan" description="Tambahkan layanan untuk vendor ini." />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-[13px]">
                    <thead class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Layanan</th>
                            <th class="px-5 py-3 font-medium">Kategori</th>
                            <th class="px-5 py-3 text-right font-medium">Harga dasar</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($services as $service)
                            <tr class="transition hover:bg-paper/60 {{ $service->trashed() ? 'opacity-70' : '' }}">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink-900">{{ $service->nama_layanan }}</p>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $service->satuan ?: 'Tanpa satuan' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-stone-600">{{ $service->category?->nama_kategori ?? '—' }}</td>
                                <td class="px-5 py-3.5 text-right font-medium text-stone-700"><x-money :value="$service->harga_dasar" /></td>
                                <td class="px-5 py-3.5">
                                    @if ($service->trashed())
                                        <span class="rounded-md bg-rose-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-rose-700">Dihapus</span>
                                    @else
                                        <x-status-badge :label="$service->is_active ? 'Aktif' : 'Nonaktif'"
                                                         :status="$service->is_active ? 'confirmed' : 'cancelled'" />
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($service->trashed())
                                            <form method="POST" action="{{ route('admin.vendors.services.restore', [$vendor, $service]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-full bg-sage-50 px-3 py-1.5 text-xs font-semibold text-sage-700 transition hover:bg-sage-100">Pulihkan</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.vendors.services.status', [$vendor, $service]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="aktif" value="{{ $service->is_active ? 0 : 1 }}">
                                                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold transition {{ $service->is_active ? 'text-clay-700 hover:bg-clay-50' : 'text-sage-700 hover:bg-sage-50' }}">
                                                    {{ $service->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.vendors.services.edit', [$vendor, $service]) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-600 transition hover:bg-stone-100">Edit</a>
                                            <form method="POST" action="{{ route('admin.vendors.services.destroy', [$vendor, $service]) }}"
                                                  onsubmit="return confirm('Hapus layanan {{ addslashes($service->nama_layanan) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-100 px-5 py-3">{{ $services->links() }}</div>
        @endif
    </div>
@endsection
