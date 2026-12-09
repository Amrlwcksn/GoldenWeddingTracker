@extends('layouts.admin')

@section('title', 'Tambah Progres')

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <a href="{{ route('admin.projects.assignments.progress.index', [$project, $assignment]) }}" class="font-medium text-gold-700 hover:text-gold-900">Progres vendor</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Tambah</span>
    </nav>

    <x-page-header title="Tambah update progres"
                   subtitle="Update visible langsung tampil ke client dalam hitungan detik." />

    <form method="POST"
          action="{{ route('admin.projects.assignments.progress.store', [$project, $assignment]) }}"
          enctype="multipart/form-data"
          class="mt-6">
        @csrf
        @include('admin.projects.progress._form', [
            'project' => $project,
            'assignment' => $assignment,
            'update' => null,
            'progressLama' => $progressLama,
            'statuses' => $statuses,
            'isLatest' => true,
        ])
    </form>
@endsection
