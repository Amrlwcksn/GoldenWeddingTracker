@extends('layouts.admin')

@section('title', 'Termin Pembayaran Baru')

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 transition hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <a href="{{ route('admin.projects.assignments.payments.index', [$project, $assignment]) }}" class="font-medium text-gold-700 transition hover:text-gold-900">Pembayaran vendor</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Termin baru</span>
    </nav>

    <x-page-header title="Termin pembayaran baru"
                   :subtitle="'Vendor '.($assignment->vendor?->nama_vendor ?? '—')" />

    <form method="POST"
          action="{{ route('admin.projects.assignments.payments.store', [$project, $assignment]) }}"
          class="mt-6">
        @csrf
        @include('admin.projects.payments._form', [
            'project' => $project,
            'assignment' => $assignment,
            'payment' => null,
            'nextTerm' => $nextTerm,
            'remaining' => null,
        ])
    </form>
@endsection
