<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetDataRequest extends FormRequest
{
    public const CONFIRMATION_PHRASE = 'RESET DATA';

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
            'confirmation' => ['required', 'string', 'in:'.self::CONFIRMATION_PHRASE],
            'current_password' => ['required', 'string', 'current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirmation.required' => 'Ketik "'.self::CONFIRMATION_PHRASE.'" untuk mengonfirmasi reset data.',
            'confirmation.in' => 'Teks konfirmasi harus persis "'.self::CONFIRMATION_PHRASE.'".',
            'current_password.required' => 'Password admin saat ini wajib diisi.',
            'current_password.current_password' => 'Password admin tidak sesuai.',
        ];
    }
}
