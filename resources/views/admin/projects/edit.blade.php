@extends('layouts.admin')

@section('title', 'Edit Project')

@section('content')
    <x-page-header title="Edit Project"
                   subtitle="Perbarui data acara dan catatan {{ $project->nama_project }}.">
        <x-slot:actions>
            <a href="{{ route('admin.projects.show', $project) }}"
               class="btn-secondary">
                Kembali ke detail
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->any())
        <x-alert type="error" class="mb-5">
            <p class="font-semibold">Periksa kembali data yang diisi.</p>
            <p class="mt-1 text-xs">Beberapa kolom belum valid atau client masih memiliki project aktif.</p>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.projects.update', $project) }}">
        @csrf
        @method('PUT')
        @include('admin.projects._form', ['project' => $project])
    </form>
@endsection
