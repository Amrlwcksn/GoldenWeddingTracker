@extends('layouts.admin')

@section('title', 'Edit Vendor')

@section('content')
    <x-page-header title="Edit Vendor" subtitle="Perbarui data {{ $vendor->nama_vendor }}.">
        <x-slot:actions>
            <a href="{{ route('admin.vendors.show', $vendor) }}"
               class="btn-secondary">
                Kembali ke detail
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
            <p class="mt-1 text-xs">Beberapa kolom belum valid.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.vendors.update', $vendor) }}">
        @csrf
        @method('PUT')
        @include('admin.vendors._form', ['vendor' => $vendor])
    </form>
@endsection
