<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentRealizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $assignment = $this->route('assignment');
        $assignmentId = (int) ($assignment?->id_project_vendor ?? 0);
        $paidInput = $this->input('jumlah_dibayar');
        $hasPaid = is_numeric($paidInput)
            && preg_match('/^\d+(\.\d{1,2})?$/', (string) $paidInput) === 1
            && bccomp((string) $paidInput, '0', 2) > 0;

        return [
            'jumlah_dibayar' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'tanggal_bayar' => [
                Rule::requiredIf($hasPaid),
                'nullable',
                'date_format:Y-m-d',
            ],
            'metode' => [
                Rule::requiredIf($hasPaid),
                'nullable',
                'string',
                'max:50',
            ],
            'document_id' => [
                'nullable',
                'integer',
                Rule::exists('project_vendor_documents', 'id_document')
                    ->where(fn ($query) => $query
                        ->where('project_vendor_id', $assignmentId)
                        ->whereNull('deleted_at')),
            ],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jumlah_dibayar.required' => 'Jumlah dibayar wajib diisi.',
            'jumlah_dibayar.numeric' => 'Jumlah dibayar harus berupa angka.',
            'jumlah_dibayar.decimal' => 'Jumlah dibayar maksimal 2 angka di belakang koma.',
            'jumlah_dibayar.min' => 'Jumlah dibayar tidak boleh negatif.',
            'tanggal_bayar.required' => 'Tanggal bayar wajib diisi jika sudah ada realisasi.',
            'tanggal_bayar.date_format' => 'Format tanggal bayar harus YYYY-MM-DD.',
            'metode.required' => 'Metode pembayaran wajib diisi jika sudah ada realisasi.',
            'metode.max' => 'Metode pembayaran maksimal 50 karakter.',
            'document_id.exists' => 'Dokumen bukti harus milik assignment ini dan belum diarsipkan.',
            'catatan.max' => 'Catatan maksimal 2000 karakter.',
        ];
    }
}
