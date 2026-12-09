@extends('layouts.admin')

@section('title', 'Tambah Kategori')

@section('content')
    <x-page-header title="Tambah Kategori" subtitle="Buat kategori baru untuk layanan vendor.">
        <x-slot:actions>
            <a href="{{ route('admin.vendor-categories.index') }}"
               class="btn-secondary">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.vendor-categories.store') }}">
        @csrf
        @include('admin.vendor-categories._form', ['category' => null])
    </form>
@endsection
