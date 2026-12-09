@extends('layouts.admin')

@section('title', 'Kategori Vendor')

@section('content')
    <x-page-header title="Kategori Vendor" subtitle="Master kategori untuk mengelompokkan layanan vendor.">
        <x-slot:actions>
            <a href="{{ route('admin.vendors.index') }}"
               class="btn-secondary">Vendor</a>
            <a href="{{ route('admin.vendor-categories.create') }}"
               class="btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Tambah Kategori
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden surface">
        <form method="GET" action="{{ route('admin.vendor-categories.index') }}"
              class="flex flex-col gap-2 border-b border-stone-100 p-4 sm:flex-row">
            <label for="cari-kategori" class="sr-only">Cari kategori</label>
            <input id="cari-kategori" type="search" name="q" value="{{ $search }}"
                   placeholder="Cari nama atau deskripsi kategori..."
                   class="field">
            <button type="submit" class="btn-secondary">Cari</button>
        </form>

        @if ($categories->isEmpty())
            <div class="p-5">
                <x-empty-state :title="$search !== '' ? 'Kategori tidak ditemukan' : 'Belum ada kategori'"
                               :description="$search !== '' ? 'Coba kata kunci lain.' : 'Tambahkan kategori pertama untuk mengelompokkan layanan.'" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-[13px]">
                    <thead class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Kategori</th>
                            <th class="px-5 py-3 font-medium">Deskripsi</th>
                            <th class="px-5 py-3 text-center font-medium">Layanan</th>
                            <th class="px-5 py-3 text-right font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100/80">
                        @foreach ($categories as $category)
                            <tr class="transition hover:bg-paper/60">
                                <td class="px-5 py-3.5 font-medium text-ink-900">{{ $category->nama_kategori }}</td>
                                <td class="px-5 py-3.5 text-stone-600">{{ $category->deskripsi ?: '—' }}</td>
                                <td class="px-5 py-3.5 text-center font-medium text-stone-700">{{ $category->vendor_services_count }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.vendor-categories.edit', $category) }}" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-stone-600 transition hover:bg-stone-100">Edit</a>
                                        <form method="POST" action="{{ route('admin.vendor-categories.destroy', $category) }}"
                                              onsubmit="return confirm('Hapus kategori {{ addslashes($category->nama_kategori) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="border-t border-stone-100 px-5 py-3">{{ $categories->links() }}</div>
        @endif
    </div>
@endsection
