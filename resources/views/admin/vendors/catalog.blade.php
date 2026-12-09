@extends('layouts.admin')

@section('title', 'Katalog Vendor')

@section('content')
    <x-page-header title="Katalog Vendor"
                   subtitle="Vendor aktif dan layanan yang siap di-assign ke project. Data rekening tidak ditampilkan di sini.">
        <x-slot:actions>
            <a href="{{ route('admin.vendors.index') }}"
               class="btn-secondary">
                Kelola vendor
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden surface">
        <form method="GET" action="{{ route('admin.vendors.catalog') }}"
              class="grid gap-3 border-b border-stone-100 p-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="katalog-cari" class="sr-only">Cari vendor</label>
                <input id="katalog-cari" type="search" name="q" value="{{ $search }}"
                       placeholder="Cari nama atau deskripsi vendor..."
                       class="field">
            </div>
            <div>
                <label for="katalog-kategori" class="sr-only">Kategori</label>
                <select id="katalog-kategori" name="kategori"
                        class="field">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id_kategori_vendor }}" @selected((string) $kategori === (string) $category->id_kategori_vendor)>
                            {{ $category->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-3">
                <button type="submit" class="btn-primary">
                    Terapkan
                </button>
                <a href="{{ route('admin.vendors.catalog') }}" class="btn-secondary">
                    Reset
                </a>
            </div>
        </form>

        @if ($vendors->isEmpty())
            <div class="p-5">
                <x-empty-state title="Vendor tidak ditemukan"
                               description="Ubah filter atau tambahkan vendor aktif terlebih dahulu." />
            </div>
        @else
            <div class="grid gap-4 p-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($vendors as $vendor)
                    <article class="flex flex-col rounded-[18px] border border-stone-200 bg-white p-5 transition hover:border-gold-300 hover:shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h2 class="truncate font-serif text-lg text-ink-900">{{ $vendor->nama_vendor }}</h2>
                                <p class="mt-0.5 text-[11px] text-stone-500">{{ $vendor->nama_kontak ?: 'Tanpa kontak' }}</p>
                            </div>
                            <span class="shrink-0 rounded-md bg-sage-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-sage-700">Aktif</span>
                        </div>

                        <p class="mt-3 line-clamp-2 text-xs leading-relaxed text-stone-500">
                            {{ $vendor->deskripsi ?: 'Belum ada deskripsi vendor.' }}
                        </p>

                        <div class="mt-4 flex-1 border-t border-stone-100 pt-4">
                            <p class="mb-2 text-[11px] font-semibold uppercase tracking-wide text-stone-500">Layanan aktif</p>
                            @if ($vendor->vendorServices->isEmpty())
                                <p class="text-xs text-stone-400">Belum ada layanan aktif.</p>
                            @else
                                <ul class="space-y-2">
                                    @foreach ($vendor->vendorServices as $service)
                                        <li class="flex items-start justify-between gap-2 text-xs">
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium text-ink-900">{{ $service->nama_layanan }}</span>
                                                <span class="text-stone-500">{{ $service->category?->nama_kategori ?? '—' }} · {{ $service->satuan ?: 'tanpa satuan' }}</span>
                                            </span>
                                            <span class="shrink-0 font-semibold text-gold-700"><x-money :value="$service->harga_dasar" /></span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        <a href="{{ route('admin.vendors.show', $vendor) }}"
                           class="mt-4 text-xs font-semibold text-gold-700 hover:underline">Lihat detail →</a>
                    </article>
                @endforeach
            </div>

            <div class="border-t border-stone-100 px-5 py-3">{{ $vendors->links() }}</div>
        @endif
    </div>
@endsection
