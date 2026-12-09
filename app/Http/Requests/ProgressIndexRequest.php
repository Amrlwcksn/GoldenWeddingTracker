<?php

namespace App\Http\Requests;

use App\Enums\WorkStatusName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgressIndexRequest extends FormRequest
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
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'status_pekerjaan' => [
                'nullable',
                Rule::in(array_column(WorkStatusName::cases(), 'value')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dari.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'sampai.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            'status_pekerjaan.in' => 'Status pekerjaan tidak valid.',
        ];
    }
}
