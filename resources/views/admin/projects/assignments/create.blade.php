@extends('layouts.admin')

@section('title', 'Tambah Vendor')

@section('content')
    <x-page-header title="Tambah Vendor"
                   subtitle="Tugaskan layanan vendor aktif ke {{ $project->nama_project }}.">
        <x-slot:actions>
            <a href="{{ route('admin.projects.show', $project) }}"
               class="btn-secondary">
                Kembali ke project
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data assignment.</p>
            <p class="mt-1 text-xs">Layanan mungkin sudah di-assign, tidak aktif, atau harga belum diisi saat confirmed.</p>
        </x-alert>
    @endif

    @if ($services->isNotEmpty())
        <form method="GET" action="{{ route('admin.projects.assignments.create', $project) }}" class="mb-5 flex flex-wrap items-end gap-3">
            <div class="w-full max-w-xs space-y-1.5">
                <label for="vendor_id" class="field-label">Filter vendor</label>
                <select id="vendor_id"
                        name="vendor_id"
                        onchange="this.form.submit()"
                        class="field">
                    <option value="">Semua vendor</option>
                    @foreach ($services->pluck('vendor.nama_vendor', 'vendor_id')->unique() as $vendorId => $vendorName)
                        <option value="{{ $vendorId }}" @selected(request()->integer('vendor_id') === (int) $vendorId)>{{ $vendorName }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit"
                    class="btn-secondary">
                Terapkan
            </button>
        </form>
    @endif

    @if ($services->isEmpty())
        <x-alert type="info" :dismissible="false">
            Belum ada layanan aktif dari vendor aktif. Tambahkan vendor/layanan atau aktifkan data terlebih dahulu.
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.projects.assignments.store', $project) }}">
        @csrf
        @include('admin.projects.assignments._form', [
            'project' => $project,
            'assignment' => null,
            'services' => $services,
            'statuses' => $statuses,
        ])
    </form>
@endsection
