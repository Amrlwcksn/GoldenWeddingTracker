<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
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
        return [
            'client_id' => [
                'required',
                'integer',
                Rule::exists('clients', 'id_client')->whereNull('deleted_at'),
            ],
            'nama_project' => ['required', 'string', 'max:150'],
            'jenis_acara' => ['nullable', 'string', 'max:50'],
            'tanggal_acara' => ['required', 'date'],
            'waktu_mulai' => ['nullable', 'date_format:H:i'],
            'waktu_selesai' => ['nullable', 'date_format:H:i'],
            'lokasi_acara' => ['nullable', 'string'],
            'jumlah_tamu' => ['nullable', 'integer', 'min:1'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'catatan_internal' => ['nullable', 'string'],
            'catatan_client' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Client wajib dipilih.',
            'nama_project.required' => 'Nama project wajib diisi.',
            'tanggal_acara.required' => 'Tanggal acara wajib diisi.',
            'budget.min' => 'Budget tidak boleh negatif.',
            'jumlah_tamu.min' => 'Jumlah tamu minimal 1.',
        ];
    }
}
