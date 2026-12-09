@extends('layouts.admin')

@section('title', 'Edit Dokumen')

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 transition hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <a href="{{ route('admin.projects.assignments.documents.index', [$project, $assignment]) }}" class="font-medium text-gold-700 transition hover:text-gold-900">Dokumen vendor</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Edit metadata</span>
    </nav>

    <x-page-header title="Edit metadata dokumen"
                   :subtitle="$document->nama_file" />

    <form method="POST"
          action="{{ route('admin.projects.assignments.documents.update', [$project, $assignment, $document]) }}"
          class="mt-6">
        @csrf
        @method('PUT')
        @include('admin.projects.documents._form', [
            'project' => $project,
            'assignment' => $assignment,
            'document' => $document,
            'downloadUrl' => $downloadUrl,
        ])
    </form>
@endsection
