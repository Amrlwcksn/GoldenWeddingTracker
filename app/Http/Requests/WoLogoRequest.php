<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WoLogoRequest extends FormRequest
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
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'logo.required' => 'Pilih file logo terlebih dahulu.',
            'logo.file' => 'Logo harus berupa file gambar yang valid.',
            'logo.mimes' => 'Format logo harus PNG, JPG, JPEG, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ];
    }
}
