@extends('layouts.admin')

@section('title', 'Edit Kategori')

@section('content')
    <x-page-header title="Edit Kategori" subtitle="Perbarui {{ $category->nama_kategori }}.">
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

    <form method="POST" action="{{ route('admin.vendor-categories.update', $category) }}">
        @csrf
        @method('PUT')
        @include('admin.vendor-categories._form', ['category' => $category])
    </form>
@endsection
