@extends('layouts.admin')

@section('title', 'Detail Project')

@section('content')
    <x-page-header :title="$project->nama_project" :subtitle="'Kode project '.$project->kode_project">
        <x-slot:actions>
            <a href="{{ route('admin.projects.index') }}"
               class="btn-secondary">
                Kembali
            </a>
            <a href="{{ route('admin.projects.edit', $project) }}"
               class="btn-secondary">
                Edit project
            </a>
        </x-slot:actions>
    </x-page-header>

    @php
        $activeCount = $assignments->count();
        $avgProgress = $activeCount > 0 ? round((float) $assignments->avg('progress_terkini'), 1) : 0.0;
        $totalAgreedAll = (float) $assignments->sum('harga_kesepakatan');
        $totalPaidAll = (float) $assignments->sum(fn ($a) => $a->payments->sum('jumlah_dibayar'));
    @endphp

    <section class="surface mb-6 overflow-hidden">
        <div class="grid grid-cols-2 gap-px bg-stone-100 lg:grid-cols-4">
            <div class="bg-white p-5">
                <p class="eyebrow">Status &amp; Acara</p>
                <div class="mt-2 flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$project->status?->nama_status" />
                </div>
                <p class="mt-2 text-xs text-stone-500">
                    <x-date :value="$project->tanggal_acara" format="d F Y" />
                </p>
            </div>
            <div class="bg-white p-5">
                <p class="eyebrow">Sub-Project Vendor</p>
                <p class="num mt-2 text-xl font-semibold text-ink-900">{{ $activeCount }} vendor</p>
                <p class="mt-1 text-xs text-stone-500">
                    @if (count($overdueIds) > 0)
                        <span class="font-semibold text-rose-700">{{ count($overdueIds) }} terlambat</span>
                    @else
                        Semua sesuai jadwal
                    @endif
                </p>
            </div>
            <div class="bg-white p-5">
                <p class="eyebrow">Progres Rata-Rata</p>
                <p class="num mt-2 text-xl font-semibold text-gold-800">{{ number_format($avgProgress, 1, ',', '.') }}%</p>
                <div class="mt-2">
                    <x-progress-bar :value="$avgProgress" label="Internal" size="sm" :show-label="false" />
                </div>
            </div>
            <div class="bg-white p-5">
                <p class="eyebrow">Realisasi Pembayaran</p>
                <p class="num mt-2 text-lg font-semibold text-sage-700"><x-money :value="$totalPaidAll" /></p>
                <p class="mt-1 text-xs text-stone-500">dari <span class="num font-medium text-ink-900"><x-money :value="$totalAgreedAll" /></span></p>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="surface p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 pb-4">
                    <div>
                        <h2 class="font-serif text-lg text-ink-900">Informasi acara</h2>
                        <p class="mt-1 text-[11px] text-stone-500">Data ini tampil di portal client.</p>
                    </div>
                    <x-status-badge :status="$project->status?->nama_status" class="text-sm" />
                </div>

                <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="eyebrow">Client</dt>
                        <dd class="mt-1 text-sm font-medium text-ink-900">{{ $project->client?->nama_lengkap ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Jenis acara</dt>
                        <dd class="mt-1 text-sm text-stone-700">{{ $project->jenis_acara ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Tanggal acara</dt>
                        <dd class="mt-1 text-sm text-stone-700"><x-date :value="$project->tanggal_acara" format="d F Y" /></dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Waktu</dt>
                        <dd class="mt-1 text-sm text-stone-700">
                            @if ($project->waktu_mulai)
                                {{ \Illuminate\Support\Carbon::parse($project->waktu_mulai)->format('H:i') }}
                                @if ($project->waktu_selesai)
                                    – {{ \Illuminate\Support\Carbon::parse($project->waktu_selesai)->format('H:i') }}
                                @endif
                            @else
                                <span class="text-stone-400">Belum ditentukan</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Jumlah tamu</dt>
                        <dd class="mt-1 text-sm text-stone-700">{{ $project->jumlah_tamu ? number_format($project->jumlah_tamu, 0, ',', '.').' tamu' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Budget</dt>
                        <dd class="mt-1 text-sm text-stone-700"><x-money :value="$project->budget" /></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="eyebrow">Lokasi acara</dt>
                        <dd class="mt-1 text-sm leading-relaxed text-stone-700">{{ $project->lokasi_acara ?: 'Belum ditentukan' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="grid gap-5 sm:grid-cols-2">
                <div class="rounded-[18px] border border-clay-200/70 bg-clay-50/60 p-5">
                    <p class="eyebrow !text-clay-700">Catatan internal</p>
                    <p class="mt-1 text-[11px] text-clay-700/80">Hanya untuk Admin WO.</p>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-clay-700">
                        {{ $project->catatan_internal ?: 'Tidak ada catatan internal.' }}
                    </p>
                </div>

                <div class="rounded-[18px] border border-gold-200/70 bg-gold-50/60 p-5">
                    <p class="eyebrow !text-gold-800">Catatan untuk client</p>
                    <p class="mt-1 text-[11px] text-gold-700/80">Tampil di portal client.</p>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-gold-900">
                        {{ $project->catatan_client ?: 'Tidak ada catatan untuk client.' }}
                    </p>
                </div>
            </section>
        </div>

        <div class="space-y-6">
            <section class="surface p-5">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Ubah status</h2>
                <p class="mt-1 text-xs leading-relaxed text-stone-500">
                    Status saat ini: <strong>{{ $project->status?->nama_status }}</strong>.
                </p>

                @if ($errors->any())
                    <x-alert type="error" class="mt-4">
                        <p class="font-semibold">Status belum berhasil diubah.</p>
                        <p class="mt-1 text-xs">Periksa kolom yang ditandai.</p>
                    </x-alert>
                @endif

                @if ($transitions === [])
                    <p class="mt-4 rounded-xl bg-paper px-3 py-2.5 text-[11px] text-stone-500">
                        Tidak ada transisi lanjutan dari status ini.
                    </p>
                @else
                    <form method="POST"
                          action="{{ route('admin.projects.status', $project) }}"
                          class="mt-5 space-y-5"
                          x-data="{ status: '{{ old('status', '') }}' }">
                        @csrf
                        @method('PATCH')

                        <x-form.select name="status"
                                       label="Status berikutnya"
                                       :options="$transitions"
                                       placeholder="Pilih status"
                                       required
                                       x-model="status" />

                        <div x-show="status === 'dibatalkan'" x-cloak class="space-y-1.5">
                            <x-form.textarea name="alasan"
                                             label="Alasan pembatalan"
                                             :rows="3"
                                             hint="Wajib diisi. Akan disimpan pada catatan internal dengan prefix [BATAL]." />
                        </div>

                        <button type="submit"
                                class="btn-primary w-full">
                            Simpan status
                        </button>
                    </form>
                @endif
            </section>

            <section class="surface p-5">
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Audit</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div>
                        <dt class="eyebrow">Dibuat oleh</dt>
                        <dd class="mt-0.5 text-stone-700">{{ $project->creator?->username ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Terakhir diubah oleh</dt>
                        <dd class="mt-0.5 text-stone-700">{{ $project->updater?->username ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="eyebrow">Dibuat pada</dt>
                        <dd class="mt-0.5 text-stone-700"><x-date :value="$project->created_at" format="d F Y H:i" /></dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-[18px] border border-rose-100 bg-rose-50/50 p-5">
                <h2 class="text-sm font-semibold text-rose-800">Zona berbahaya</h2>
                <p class="mt-1 text-xs leading-relaxed text-rose-700/80">
                    Project dihapus secara lunak dan dapat dipulihkan melalui filter <strong>Arsip</strong>.
                </p>
                <form method="POST"
                      action="{{ route('admin.projects.destroy', $project) }}"
                      class="mt-4"
                      onsubmit="return confirm('Hapus project {{ addslashes($project->nama_project) }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                        Hapus project
                    </button>
                </form>
            </section>
        </div>
    </div>

    <section class="mt-6 overflow-hidden surface">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-100 px-5 py-4 sm:px-6">
            <div>
                <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Sub-Project Vendor Terlibat</h2>
                <p class="mt-0.5 text-[11px] text-stone-500">
                    Daftar layanan vendor pada project {{ $project->client?->nama_lengkap ?? 'client' }} ({{ $assignments->count() }} {{ $arsip ? 'diarsipkan' : 'aktif' }}).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.projects.show', [$project, 'arsip' => $arsip ? 0 : 1]) }}"
                   class="rounded-full border border-stone-300 bg-white px-3 py-1.5 text-xs font-medium text-stone-600 transition hover:border-stone-400 hover:bg-stone-50">
                    {{ $arsip ? 'Lihat aktif' : 'Lihat arsip' }}
                </a>
                @if (! $arsip)
                    <a href="{{ route('admin.projects.assignments.create', $project) }}"
                       class="btn-primary">
                        Tambah vendor
                    </a>
                @endif
            </div>
        </div>

        @if ($assignments->isEmpty())
            <div class="p-5">
                <x-empty-state :title="$arsip ? 'Tidak ada assignment diarsipkan' : 'Belum ada vendor'"
                               :description="$arsip ? 'Assignment yang dihapus lunak tampil di sini.' : 'Gunakan tombol Tambah vendor untuk menugaskan layanan.'" />
            </div>
        @else
            <div class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($assignments as $assignment)
                    @php
                        $totalPaid = (float) $assignment->payments->sum('jumlah_dibayar');
                        $agreedPrice = (float) $assignment->harga_kesepakatan;
                        $isOverdue = in_array($assignment->id_project_vendor, $overdueIds, true);
                    @endphp
                    <article class="flex flex-col rounded-[18px] border border-stone-200 bg-white p-5 transition hover:border-gold-300 hover:shadow-sm">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-stone-400">
                                    {{ $assignment->vendorService?->category?->nama_kategori ?? 'Layanan Vendor' }}
                                </p>
                                <h3 class="mt-0.5 truncate font-serif text-lg text-ink-900">
                                    {{ $assignment->vendor?->nama_vendor ?? '—' }}
                                </h3>
                                <p class="truncate text-xs text-stone-500">
                                    {{ $assignment->vendorService?->nama_layanan ?? '—' }}
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <x-status-badge :status="$assignment->bookingStatus?->nama_status" />
                                @if ($isOverdue)
                                    <x-status-badge status="terlambat" label="Terlambat" />
                                @endif
                            </div>
                        </div>

                        @if ($assignment->catatan_client)
                            <div class="mt-2.5 rounded-lg bg-gold-50/70 px-3 py-2">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-gold-800/80">Catatan untuk client</p>
                                <p class="mt-1 max-h-24 overflow-y-auto whitespace-pre-line break-words pr-1 text-xs leading-relaxed text-gold-900">{{ $assignment->catatan_client }}</p>
                            </div>
                        @endif

                        <div class="mt-4 space-y-2 border-t border-stone-100 pt-4">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-stone-500">Progres pekerjaan</span>
                                <span class="num font-semibold text-gold-800">{{ number_format((float) $assignment->progress_terkini, 1, ',', '.') }}%</span>
                            </div>
                            <x-progress-bar :value="$assignment->progress_terkini"
                                             label="Internal"
                                             size="sm"
                                             :show-label="false" />
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-[11px] text-stone-500">
                                <span>Mulai <x-date :value="$assignment->target_mulai" /></span>
                                <span>Target <x-date :value="$assignment->target_selesai" /></span>
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-paper/70 px-3.5 py-2.5 text-xs">
                            <div>
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">Harga Kesepakatan</p>
                                <p class="num mt-0.5 font-semibold text-ink-900"><x-money :value="$agreedPrice" /></p>
                                <p class="text-[11px] text-stone-500">DP <x-money :value="$assignment->jumlah_dp" /></p>
                            </div>
                            <div class="border-l border-stone-200/70 pl-3">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-stone-400">Realisasi Bayar</p>
                                <p class="num mt-0.5 font-semibold text-sage-700"><x-money :value="$totalPaid" /></p>
                                <p class="text-[11px] text-stone-500">{{ $assignment->payments->count() }} termin</p>
                            </div>
                        </div>

                        <div class="mt-4 flex-1 border-t border-stone-100 pt-4">
                            @if ($arsip)
                                <form method="POST" action="{{ route('admin.projects.assignments.restore', [$project, $assignment]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-secondary w-full">
                                        Pulihkan assignment
                                    </button>
                                </form>
                            @else
                                <div class="flex flex-col gap-2.5">
                                    <a href="{{ route('admin.projects.assignments.manage', [$project, $assignment]) }}"
                                       class="btn-primary w-full justify-center text-center">
                                        Kelola Progres &amp; Bayar
                                    </a>
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="flex flex-wrap items-center gap-3">
                                            <a href="{{ route('admin.projects.assignments.documents.index', [$project, $assignment]) }}"
                                               class="font-semibold text-gold-700 transition hover:text-gold-900">
                                                Dokumen
                                            </a>
                                            <a href="{{ route('admin.projects.assignments.edit', [$project, $assignment]) }}"
                                               class="font-semibold text-stone-600 transition hover:text-ink-900">
                                                Edit
                                            </a>
                                        </div>
                                        <form method="POST"
                                              action="{{ route('admin.projects.assignments.destroy', [$project, $assignment]) }}"
                                              onsubmit="return confirm('Hapus assignment {{ addslashes($assignment->vendor?->nama_vendor ?? '') }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-semibold text-rose-700 transition hover:text-rose-900">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
