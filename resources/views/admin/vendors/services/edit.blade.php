@extends('layouts.admin')

@section('title', 'Edit Layanan')

@section('content')
    <x-page-header title="Edit Layanan" subtitle="Perbarui paket {{ $service->nama_layanan }}.">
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

    <form method="POST" action="{{ route('admin.vendors.services.update', [$vendor, $service]) }}">
        @csrf
        @method('PUT')
        @include('admin.vendors.services._form', ['vendor' => $vendor, 'service' => $service])
    </form>
@endsection
