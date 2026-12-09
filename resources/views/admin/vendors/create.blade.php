@extends('layouts.admin')

@section('title', 'Tambah Vendor')

@section('content')
    <x-page-header title="Tambah Vendor" subtitle="Daftarkan vendor baru beserta data kontak dan rekeningnya.">
        <x-slot:actions>
            <a href="{{ route('admin.vendors.index') }}"
               class="btn-secondary">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
            <p class="mt-1 text-xs">Beberapa kolom belum valid.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.vendors.store') }}">
        @csrf
        @include('admin.vendors._form', ['vendor' => null])
    </form>
@endsection
