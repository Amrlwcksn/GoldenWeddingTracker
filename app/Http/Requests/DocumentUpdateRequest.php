<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DocumentUpdateRequest extends FormRequest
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
        return [
            'tanggal_dokumen' => ['nullable', 'date_format:Y-m-d'],
            'keterangan' => ['nullable', 'string'],
            'is_visible_to_client' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_dokumen.date_format' => 'Format tanggal dokumen harus YYYY-MM-DD.',
        ];
    }
}
