@extends('layouts.admin')

@section('title', 'Edit Termin Pembayaran')

@section('content')
    <nav class="mb-4 text-[11px] text-stone-500">
        <a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-gold-700 transition hover:text-gold-900">{{ $project->kode_project }}</a>
        <span class="mx-2 text-stone-300">/</span>
        <a href="{{ route('admin.projects.assignments.payments.index', [$project, $assignment]) }}" class="font-medium text-gold-700 transition hover:text-gold-900">Pembayaran vendor</a>
        <span class="mx-2 text-stone-300">/</span>
        <span>Termin {{ (int) $payment->termin_ke }}</span>
    </nav>

    <x-page-header :title="'Termin '.$payment->termin_ke"
                   :subtitle="'Vendor '.($assignment->vendor?->nama_vendor ?? '—')">
        <x-slot:actions>
            <x-status-badge :status="$payment->status?->nama_status" class="text-sm" />
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        <form method="POST"
              action="{{ route('admin.projects.assignments.payments.update', [$project, $assignment, $payment]) }}">
            @csrf
            @method('PUT')
            @include('admin.projects.payments._form', [
                'project' => $project,
                'assignment' => $assignment,
                'payment' => $payment,
                'nextTerm' => (int) $payment->termin_ke,
                'remaining' => $remaining,
            ])
        </form>

        @include('admin.projects.payments._realization', [
            'project' => $project,
            'assignment' => $assignment,
            'payment' => $payment,
            'documents' => $documents,
            'proofUrl' => $proofUrl,
            'remaining' => $remaining,
        ])

        <section class="rounded-[18px] border border-rose-100 bg-rose-50/50 p-5 sm:p-6">
            <h2 class="font-serif text-lg text-rose-900">Void termin</h2>
            <p class="mt-1 text-xs leading-relaxed text-rose-700/80">
                Termin dihapus lunak dan tidak lagi tampil ke client. Alasan void disimpan pada catatan audit.
            </p>

            <form method="POST"
                  action="{{ route('admin.projects.assignments.payments.destroy', [$project, $assignment, $payment]) }}"
                  class="mt-4"
                  onsubmit="return confirm('Void termin {{ (int) $payment->termin_ke }}?')">
                @csrf
                @method('DELETE')
                <x-form.input name="alasan"
                              label="Alasan void"
                              placeholder="Contoh: termin duplikat"
                              :required="true" />
                <button type="submit" class="mt-4 rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                    Void termin
                </button>
            </form>
        </section>
    </div>
@endsection
