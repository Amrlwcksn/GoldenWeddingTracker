@extends('layouts.admin')

@section('title', 'Tambah Layanan')

@section('content')
    <x-page-header title="Tambah Layanan" subtitle="Buat paket layanan untuk {{ $vendor->nama_vendor }}.">
        <x-slot:actions>
            <a href="{{ route('admin.vendors.services.index', $vendor) }}"
               class="btn-secondary">
                Kembali
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.vendors.services.store', $vendor) }}">
        @csrf
        @include('admin.vendors.services._form', ['vendor' => $vendor, 'service' => null])
    </form>
@endsection
