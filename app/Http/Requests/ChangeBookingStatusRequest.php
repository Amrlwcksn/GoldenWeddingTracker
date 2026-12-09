<?php

namespace App\Http\Requests;

use App\Enums\BookingStatusName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeBookingStatusRequest extends FormRequest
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
                Rule::in([
                    BookingStatusName::Confirmed->value,
                    BookingStatusName::Completed->value,
                    BookingStatusName::Cancelled->value,
                ]),
            ],
            'alasan' => [
                Rule::requiredIf($this->input('status') === BookingStatusName::Cancelled->value),
                'nullable', 'string', 'max:1000',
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
            'status.in' => 'Status booking tidak valid.',
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
        ];
    }
}
