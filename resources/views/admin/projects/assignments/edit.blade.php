@extends('layouts.admin')

@section('title', 'Edit Assignment')

@section('content')
    <x-page-header title="Edit Assignment"
                   :subtitle="$assignment->vendor?->nama_vendor.' — '.$assignment->vendorService?->nama_layanan">
        <x-slot:actions>
            <a href="{{ route('admin.projects.show', $project) }}"
               class="btn-secondary">
                Kembali ke project
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
            <p class="mt-1 text-xs">Beberapa kolom belum valid atau transisi status tidak diizinkan.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.projects.assignments.update', [$project, $assignment]) }}">
        @csrf
        @method('PATCH')
        @include('admin.projects.assignments._form', [
            'project' => $project,
            'assignment' => $assignment,
        ])
    </form>

    <section class="mt-6 surface p-5">
        <h2 class="text-[15px] font-semibold tracking-[-0.01em] text-ink-900">Status booking</h2>
        <p class="mt-1 text-xs leading-relaxed text-stone-500">
            Status saat ini: <strong>{{ $assignment->bookingStatus?->nama_status }}</strong>.
            Transisi: <code>pending → confirmed → completed</code>; pembatalan dari pending/confirmed.
        </p>

        @if ($transitions === [])
            <p class="mt-4 rounded-xl bg-paper px-3 py-2.5 text-[11px] text-stone-500">
                Tidak ada transisi lanjutan dari status ini.
            </p>
        @else
            <form method="POST"
                  action="{{ route('admin.projects.assignments.status', [$project, $assignment]) }}"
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

                <div x-show="status === 'cancelled'" x-cloak class="space-y-1.5">
                    <x-form.textarea name="alasan"
                                     label="Alasan pembatalan"
                                     :rows="3"
                                     hint="Wajib diisi. Akan disimpan pada catatan internal dengan prefix [BATAL]." />
                </div>

                <button type="submit"
                        class="btn-primary">
                    Simpan status
                </button>
            </form>
        @endif
    </section>
@endsection
