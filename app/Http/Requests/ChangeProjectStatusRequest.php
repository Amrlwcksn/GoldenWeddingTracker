<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatusName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeProjectStatusRequest extends FormRequest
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
            'status' => [
                'required',
                Rule::in(array_column(ProjectStatusName::cases(), 'value')),
            ],
            'alasan' => [
                Rule::requiredIf($this->input('status') === ProjectStatusName::Dibatalkan->value),
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.required' => 'Status wajib dipilih.',
            'status.in' => 'Status project tidak valid.',
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
        ];
    }
}
