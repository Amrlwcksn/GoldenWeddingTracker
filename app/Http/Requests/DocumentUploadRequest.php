<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('is_visible_to_client')) {
            $this->merge(['is_visible_to_client' => true]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('gwt.documents.max_file_size_kb', 10240);

        return [
            'jenis_dokumen_id' => ['required', 'exists:document_types,id_jenis_dokumen'],
            'nomor_dokumen' => ['nullable', 'string', 'max:100'],
            'tanggal_dokumen' => ['nullable', 'date_format:Y-m-d'],
            'keterangan' => ['nullable', 'string'],
            'is_visible_to_client' => ['required', 'boolean'],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:'.$maxKb,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis_dokumen_id.required' => 'Jenis dokumen wajib dipilih.',
            'jenis_dokumen_id.exists' => 'Jenis dokumen tidak valid.',
            'nomor_dokumen.max' => 'Nomor dokumen maksimal 100 karakter.',
            'tanggal_dokumen.date_format' => 'Format tanggal dokumen harus YYYY-MM-DD.',
            'file.required' => 'File dokumen wajib diunggah.',
            'file.mimes' => 'Format dokumen harus PDF, JPG, JPEG, atau PNG.',
            'file.mimetypes' => 'Tipe dokumen tidak didukung.',
            'file.max' => 'Ukuran dokumen maksimal 10 MB.',
        ];
    }
}
