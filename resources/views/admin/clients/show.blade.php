@extends('layouts.admin')

@section('title', 'Detail Client')

@section('content')
    <x-page-header :title="$client->nama_lengkap"
                   subtitle="Detail akun, identitas, alamat, dan project yang terhubung.">
        <x-slot:actions>
            <a href="{{ route('admin.clients.index') }}"
               class="btn-secondary">
                Kembali
            </a>
            <a href="{{ route('admin.clients.edit', $client) }}"
               class="btn-secondary">
                Edit client
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="surface p-5 sm:p-6">
                <h2 class="font-serif text-lg text-ink-900">Identitas client</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="eyebrow">Nama lengkap</dt>
                        <dd class="mt-1 text-sm font-medium text-ink-900">{{ $client->nama_lengkap }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Nama pasangan</dt>
                        <dd class="mt-1 text-sm text-stone-700">{{ $client->nama_pasangan ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Jenis kelamin</dt>
                        <dd class="mt-1 text-sm text-stone-700">{{ $client->jenis_kelamin ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Tanggal lahir</dt>
                        <dd class="mt-1 text-sm text-stone-700"><x-date :value="$client->tanggal_lahir" /></dd>
                    </div>
                </dl>
            </section>

            <section class="surface p-5 sm:p-6">
                <h2 class="font-serif text-lg text-ink-900">Alamat</h2>
                @if ($client->alamat)
                    <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <dt class="eyebrow">Alamat lengkap</dt>
                            <dd class="mt-1 text-sm leading-relaxed text-stone-700">{{ $client->alamat->alamat_lengkap ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Provinsi</dt>
                            <dd class="mt-1 text-sm text-stone-700">{{ $client->alamat->provinsi }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Kabupaten/Kota</dt>
                            <dd class="mt-1 text-sm text-stone-700">{{ $client->alamat->kabupaten }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Kecamatan</dt>
                            <dd class="mt-1 text-sm text-stone-700">{{ $client->alamat->kecamatan }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Desa/Kelurahan</dt>
                            <dd class="mt-1 text-sm text-stone-700">{{ $client->alamat->desa }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">RT/RW</dt>
                            <dd class="mt-1 text-sm text-stone-700">{{ $client->alamat->rt ?: '—' }}/{{ $client->alamat->rw ?: '—' }}</dd>
                        </div>
                        <div>
                            <dt class="eyebrow">Kode pos</dt>
                            <dd class="mt-1 text-sm text-stone-700">{{ $client->alamat->kode_pos ?: '—' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="eyebrow">Detail alamat</dt>
                            <dd class="mt-1 text-sm text-stone-700">{{ $client->alamat->detail_alamat ?: '—' }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="mt-3 text-sm text-stone-500">Alamat belum tersedia.</p>
                @endif
            </section>

            <section class="overflow-hidden surface">
                <div class="flex items-center justify-between border-b border-stone-100 px-5 py-4">
                    <div>
                        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Project client</h2>
                        <p class="mt-0.5 text-[11px] text-stone-500">{{ $projects->count() }} project terhubung.</p>
                    </div>
                </div>

                @if ($projects->isEmpty())
                    <div class="p-5">
                        <x-empty-state title="Belum ada project"
                                       description="Project yang dibuat untuk client ini akan tampil di sini." />
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[720px] text-left text-[13px]">
                            <thead class="border-b border-stone-100 text-[10px] uppercase tracking-[0.14em] text-stone-500">
                                <tr>
                                    <th class="px-5 py-3 font-medium">Project</th>
                                    <th class="px-5 py-3 font-medium">Tanggal acara</th>
                                    <th class="px-5 py-3 font-medium">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100/80">
                                @foreach ($projects as $project)
                                    <tr>
                                        <td class="px-5 py-3.5">
                                            <p class="font-medium text-ink-900">{{ $project->nama_project }}</p>
                                            <p class="font-mono text-[11px] text-stone-500">{{ $project->kode_project }}</p>
                                        </td>
                                        <td class="px-5 py-3.5 text-stone-600"><x-date :value="$project->tanggal_acara" /></td>
                                        <td class="px-5 py-3.5"><x-status-badge :status="$project->status?->nama_status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            <section class="surface p-5">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Akun portal</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="eyebrow">Username</dt>
                        <dd class="mt-0.5 font-medium text-stone-700">{{ $client->user?->username ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Email</dt>
                        <dd class="mt-0.5 text-stone-700">{{ $client->user?->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Telepon</dt>
                        <dd class="mt-0.5 text-stone-700">{{ $client->user?->telpon ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Status akun</dt>
                        <dd class="mt-1">
                            <x-status-badge :status="$client->user?->is_active ? 'confirmed' : 'cancelled'"
                                            :label="$client->user?->is_active ? 'Aktif' : 'Nonaktif'" />
                        </dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-[18px] border border-rose-100 bg-rose-50/50 p-5">
                <h2 class="text-sm font-semibold text-rose-800">Zona berbahaya</h2>
                <p class="mt-1 text-xs leading-relaxed text-rose-700/80">
                    Menghapus client akan menonaktifkan akun portal dan menyembunyikan data dari daftar.
                    Data dapat dipulihkan melalui filter <strong>Dihapus</strong>.
                </p>
                <form method="POST"
                      action="{{ route('admin.clients.destroy', $client) }}"
                      class="mt-4"
                      onsubmit="return confirm('Hapus client {{ addslashes($client->nama_lengkap) }}? Akun client akan dinonaktifkan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                        Hapus client
                    </button>
                </form>
            </section>
        </div>
    </div>
@endsection
