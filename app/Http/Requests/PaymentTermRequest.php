<?php

namespace App\Http\Requests;

use App\Models\ProjectVendorPayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentTermRequest extends FormRequest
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
        $payment = $this->route('payment');
        $assignmentId = (int) ($assignment?->id_project_vendor ?? 0);

        $uniqueTerm = Rule::unique('project_vendor_payments', 'termin_ke')
            ->where(fn ($query) => $query->where('project_vendor_id', $assignmentId));

        if ($payment instanceof ProjectVendorPayment) {
            $uniqueTerm->ignore($payment->id_payment, 'id_payment');
        }

        return [
            'termin_ke' => ['required', 'integer', 'min:1', 'max:999', $uniqueTerm],
            'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'tanggal_jatuh_tempo' => ['required', 'date_format:Y-m-d'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'termin_ke.required' => 'Termin ke wajib diisi.',
            'termin_ke.integer' => 'Termin ke harus berupa angka bulat.',
            'termin_ke.min' => 'Termin ke minimal 1.',
            'termin_ke.unique' => 'Termin ke tersebut sudah ada untuk assignment ini.',
            'jumlah.required' => 'Nilai termin wajib diisi.',
            'jumlah.numeric' => 'Nilai termin harus berupa angka.',
            'jumlah.min' => 'Nilai termin tidak boleh negatif.',
            'tanggal_jatuh_tempo.required' => 'Tanggal jatuh tempo wajib diisi.',
            'tanggal_jatuh_tempo.date_format' => 'Format tanggal jatuh tempo harus YYYY-MM-DD.',
            'catatan.max' => 'Catatan maksimal 2000 karakter.',
        ];
    }
}
