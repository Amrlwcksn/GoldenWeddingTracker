@extends('layouts.admin')

@section('title', 'Vendor')

@section('content')
    <x-page-header title="Vendor"
                   subtitle="Kelola data vendor, kontak, layanan, dan rekening pembayaran.">
        <x-slot:actions>
            <a href="{{ route('admin.vendors.catalog') }}"
               class="btn-secondary">
                Katalog
            </a>
            <a href="{{ route('admin.vendor-categories.index') }}"
               class="btn-secondary">
                Kategori
            </a>
            <a href="{{ route('admin.vendors.create') }}"
               class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Vendor
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden surface">
        <div class="flex flex-col gap-4 border-b border-stone-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" action="{{ route('admin.vendors.index') }}" class="flex w-full max-w-md flex-col gap-2 sm:flex-row">
                <input type="hidden" name="status" value="{{ $status }}">
                <label for="cari-vendor" class="sr-only">Cari vendor</label>
                <input id="cari-vendor" type="search" name="q" value="{{ $search }}"
                       placeholder="Cari nama, kontak, atau telepon..."
                       class="field">
                <button type="submit" class="btn-secondary">
                    Cari
                </button>
            </form>

            <div class="flex flex-wrap gap-1.5" aria-label="Filter status vendor">
                @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'deleted' => 'Dihapus', 'all' => 'Semua'] as $key => $label)
                    <a href="{{ route('admin.vendors.index', ['status' => $key, 'q' => $search]) }}"
                       class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-ink-900 text-gold-100' : 'bg-stone-100 text-stone-600 hover:bg-stone-200' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($vendors->isEmpty())
            <div class="p-5">
                <x-empty-state :title="$search !== '' ? 'Vendor tidak ditemukan' : 'Belum ada vendor'"
                               :description="$search !== '' ? 'Coba kata kunci lain atau ubah filter status.' : 'Tambah vendor pertama untuk mulai menyusun katalog.'" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-[13px]">
                    <thead class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Vendor</th>
                            <th class="px-5 py-3 font-medium">Kontak</th>
                            <th class="px-5 py-3 text-center font-medium">Layanan</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($vendors as $vendor)
                            <tr class="transition hover:bg-paper/60 {{ $vendor->trashed() ? 'opacity-70' : '' }}">
                                <td class="px-5 py-3.5">
                                    <p class="font-medium text-ink-900">{{ $vendor->nama_vendor }}</p>
                                    <p class="mt-0.5 line-clamp-1 text-[11px] text-stone-500">{{ $vendor->deskripsi ?: 'Tanpa deskripsi' }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <p class="text-stone-700">{{ $vendor->nama_kontak ?: '—' }}</p>
                                    <p class="mt-0.5 text-[11px] text-stone-500">{{ $vendor->telepon ?: $vendor->email ?: 'Tanpa kontak' }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-center font-medium text-stone-700">{{ $vendor->vendor_services_count }}</td>
                                <td class="px-5 py-3.5">
                                    @if ($vendor->trashed())
                                        <span class="rounded-md bg-rose-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-rose-700">Dihapus</span>
                                    @else
                                        <x-status-badge :label="$vendor->status_aktif ? 'Aktif' : 'Nonaktif'"
                                                         :status="$vendor->status_aktif ? 'confirmed' : 'cancelled'" />
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        @if ($vendor->trashed())
                                            <form method="POST" action="{{ route('admin.vendors.restore', $vendor) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-full bg-sage-50 px-3 py-1.5 text-xs font-semibold text-sage-700 transition hover:bg-sage-100">Pulihkan</button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.vendors.show', $vendor) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gold-700 transition hover:bg-gold-50">Detail</a>
                                            <a href="{{ route('admin.vendors.edit', $vendor) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-600 transition hover:bg-stone-100">Edit</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-100 px-5 py-3">{{ $vendors->links() }}</div>
        @endif
    </div>
@endsection
