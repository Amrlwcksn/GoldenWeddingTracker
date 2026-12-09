@extends('layouts.admin')

@section('title', 'Tambah Client')

@section('content')
    <x-page-header title="Tambah Client"
                   subtitle="Buat akun client beserta data diri dan alamatnya dalam satu langkah.">
        <x-slot:actions>
            <a href="{{ route('admin.clients.index') }}"
               class="btn-secondary">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
            <p class="mt-1 text-xs">Beberapa kolom belum valid. Perbaiki kolom yang ditandai sebelum menyimpan.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.clients.store') }}">
        @csrf
        @include('admin.clients._form', ['client' => null])
    </form>
@endsection
