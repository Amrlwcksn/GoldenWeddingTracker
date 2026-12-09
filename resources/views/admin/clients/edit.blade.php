@extends('layouts.admin')

@section('title', 'Edit Client')

@section('content')
    <x-page-header title="Edit Client"
                   subtitle="Perbarui data akun, identitas, dan alamat {{ $client->nama_lengkap }}.">
        <x-slot:actions>
            <a href="{{ route('admin.clients.show', $client) }}"
               class="btn-secondary">
                Kembali ke detail
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
            <p class="mt-1 text-xs">Beberapa kolom belum valid. Perbaiki kolom yang ditandai sebelum menyimpan.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.clients.update', $client) }}">
        @csrf
        @method('PUT')
        @include('admin.clients._form', ['client' => $client])
    </form>
@endsection
