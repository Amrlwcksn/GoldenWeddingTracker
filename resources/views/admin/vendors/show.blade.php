@extends('layouts.admin')

@section('title', 'Detail Vendor')

@section('content')
    <x-page-header :title="$vendor->nama_vendor" subtitle="Detail vendor dan layanan yang ditawarkan.">
        <x-slot:actions>
            <a href="{{ route('admin.vendors.index') }}"
               class="btn-secondary">Kembali</a>
            <a href="{{ route('admin.vendors.edit', $vendor) }}"
               class="btn-secondary">Edit vendor</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="surface p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                    <div>
                        <h2 class="font-serif text-lg text-ink-900">Profil vendor</h2>
                        <p class="mt-1 text-[11px] text-stone-500">Vendor tidak memiliki akun login.</p>
                    </div>
                    @unless ($vendor->trashed())
                        <x-status-badge :label="$vendor->status_aktif ? 'Aktif' : 'Nonaktif'"
                                         :status="$vendor->status_aktif ? 'confirmed' : 'cancelled'" class="text-sm" />
                    @endunless
                </div>

                <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="eyebrow">Nama kontak</dt>
                        <dd class="mt-1 text-stone-700">{{ $vendor->nama_kontak ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Telepon</dt>
                        <dd class="mt-1 text-stone-700">{{ $vendor->telepon ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Email</dt>
                        <dd class="mt-1 text-stone-700">{{ $vendor->email ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Assignment</dt>
                        <dd class="mt-1 text-stone-700">{{ $vendor->project_vendors_count }} project</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="eyebrow">Alamat</dt>
                        <dd class="mt-1 whitespace-pre-line text-stone-700">{{ $vendor->alamat ?: 'Belum diisi' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="eyebrow">Deskripsi</dt>
                        <dd class="mt-1 whitespace-pre-line text-stone-700">{{ $vendor->deskripsi ?: 'Belum diisi' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="overflow-hidden rounded-[18px] border border-gold-200 bg-gold-50/40">
                <div class="border-b border-gold-200/70 px-5 py-4">
                    <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Data pembayaran</h2>
                    <p class="mt-0.5 text-xs text-gold-800/80">Hanya untuk Admin WO.</p>
                </div>
                <dl class="grid gap-x-6 gap-y-4 p-5 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="eyebrow !text-gold-800/70">Nama bank</dt>
                        <dd class="mt-1 text-gold-900">{{ $vendor->nama_bank ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow !text-gold-800/70">Nomor rekening</dt>
                        <dd class="mt-1 font-mono text-gold-900">{{ $vendor->nomor_rekening ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow !text-gold-800/70">Atas nama</dt>
                        <dd class="mt-1 text-gold-900">{{ $vendor->atas_nama ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow !text-gold-800/70">NPWP</dt>
                        <dd class="mt-1 font-mono text-gold-900">{{ $vendor->npwp ?: '—' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="overflow-hidden surface">
                <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                    <div>
                        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Layanan vendor</h2>
                        <p class="mt-0.5 text-[11px] text-stone-500">{{ $vendor->vendorServices->count() }} layanan terdaftar.</p>
                    </div>
                    @unless ($vendor->trashed())
                        <a href="{{ route('admin.vendors.services.create', $vendor) }}"
                           class="rounded-full bg-ink-900 px-3 py-1.5 text-xs font-semibold text-gold-100 transition hover:bg-ink-800">
                            Tambah layanan
                        </a>
                    @endunless
                </div>

                @if ($vendor->vendorServices->isEmpty())
                    <div class="p-5">
                        <x-empty-state title="Belum ada layanan" description="Tambahkan paket layanan agar vendor dapat di-assign ke project." />
                    </div>
                @else
                    <div class="divide-y divide-stone-100/80">
                        @foreach ($vendor->vendorServices as $service)
                            <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                                <div>
                                    <p class="font-medium text-ink-900">{{ $service->nama_layanan }}</p>
                                    <p class="mt-0.5 text-[11px] text-stone-500">
                                        {{ $service->category?->nama_kategori ?? '—' }}
                                        @if ($service->satuan) · {{ $service->satuan }} @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="text-sm font-medium text-stone-700"><x-money :value="$service->harga_dasar" /></span>
                                    <x-status-badge :label="$service->is_active ? 'Aktif' : 'Nonaktif'"
                                                     :status="$service->is_active ? 'confirmed' : 'cancelled'" />
                                    <a href="{{ route('admin.vendors.services.edit', [$vendor, $service]) }}"
                                       class="text-xs font-semibold text-gold-700 hover:underline">Edit</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            @unless ($vendor->trashed())
                <section class="surface p-5">
                    <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Status vendor</h2>
                    <p class="mt-1 text-xs leading-relaxed text-stone-500">
                        Vendor nonaktif tidak muncul di form assignment pada modul E05.
                    </p>
                    <form method="POST" action="{{ route('admin.vendors.status', $vendor) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PATCH')
                        <x-form.select name="aktif" label="Status" :options="[1 => 'Aktif', 0 => 'Nonaktif']"
                                       :value="$vendor->status_aktif ? 1 : 0" required />
                        <button type="submit" class="btn-primary w-full">
                            Simpan status
                        </button>
                    </form>
                </section>
            @endunless

            <section class="rounded-[18px] border border-rose-100 bg-rose-50/50 p-5">
                <h2 class="text-sm font-semibold text-rose-800">Zona berbahaya</h2>
                <p class="mt-1 text-xs leading-relaxed text-rose-700/80">
                    @if ($vendor->trashed())
                        Vendor dihapus lunak. Pulihkan dari daftar dengan filter <strong>Dihapus</strong>.
                    @else
                        Vendor yang sudah dipakai assignment tidak dapat dihapus; gunakan status nonaktif.
                    @endif
                </p>

                @if ($vendor->trashed())
                    <form method="POST" action="{{ route('admin.vendors.restore', $vendor) }}" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-xl border border-sage-100 bg-white px-4 py-2 text-sm font-semibold text-sage-700 transition hover:bg-sage-100">
                            Pulihkan vendor
                        </button>
                    </form>
                @elseif ($vendor->project_vendors_count === 0)
                    <form method="POST" action="{{ route('admin.vendors.destroy', $vendor) }}" class="mt-4"
                          onsubmit="return confirm('Hapus vendor {{ addslashes($vendor->nama_vendor) }}?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                            Hapus vendor
                        </button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
