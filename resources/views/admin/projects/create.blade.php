@extends('layouts.admin')

@section('title', 'Tambah Project')

@section('content')
    <x-page-header title="Tambah Project"
                   subtitle="Buat project baru dan hubungkan dengan satu client.">
        <x-slot:actions>
            <a href="{{ route('admin.projects.index') }}"
               class="btn-secondary">
                Kembali ke daftar
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
            <p class="mt-1 text-xs">Beberapa kolom belum valid atau client masih memiliki project aktif.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.projects.store') }}">
        @csrf
        @include('admin.projects._form', ['project' => null])
    </form>
@endsection
