@extends('layouts.admin')

@section('title', 'Edit Progres')

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <a href="{{ route('admin.projects.assignments.progress.index', [$project, $assignment]) }}" class="font-medium text-gold-700 hover:text-gold-900">Progres vendor</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Edit</span>
    </nav>

    <x-page-header title="Edit update progres"
                   subtitle="Perubahan dicatat pada kolom updated_by; penghapusan bersifat soft delete." />

    <form method="POST"
          action="{{ route('admin.projects.assignments.progress.update', [$project, $assignment, $update]) }}"
          enctype="multipart/form-data"
          class="mt-6">
        @csrf
        @method('PUT')
        @include('admin.projects.progress._form', [
            'project' => $project,
            'assignment' => $assignment,
            'update' => $update,
            'progressLama' => $progressLama,
            'statuses' => $statuses,
            'isLatest' => $isLatest,
        ])
    </form>
@endsection
