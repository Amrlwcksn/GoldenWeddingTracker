@extends('layouts.admin')

@section('title', 'Unggah Dokumen')

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 transition hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <a href="{{ route('admin.projects.assignments.documents.index', [$project, $assignment]) }}" class="font-medium text-gold-700 transition hover:text-gold-900">Dokumen vendor</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Unggah</span>
    </nav>

    <x-page-header title="Unggah dokumen"
                   subtitle="File disimpan privat dan dibagikan ke client lewat tautan berumur pendek." />

    <form method="POST"
          action="{{ route('admin.projects.assignments.documents.store', [$project, $assignment]) }}"
          enctype="multipart/form-data"
          class="mt-6">
        @csrf
        @include('admin.projects.documents._form', [
            'project' => $project,
            'assignment' => $assignment,
            'document' => null,
            'types' => $types,
        ])
    </form>
@endsection
