<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BackupRestoreRequest extends FormRequest
{
    public const CONFIRMATION_PHRASE = 'RESTORE';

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
            'source' => ['required', 'string', 'in:server,upload'],
            'file' => ['nullable', 'required_if:source,server', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/'],
            'token' => ['nullable', 'required_if:source,upload', 'string', 'regex:/^[A-Za-z0-9]{32,64}$/'],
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
            'source.required' => 'Sumber backup tidak dikenali.',
            'source.in' => 'Sumber backup harus dari server atau upload.',
            'file.required_if' => 'Pilih file backup dari daftar server.',
            'file.regex' => 'Nama file backup tidak valid.',
            'token.required_if' => 'Sesi upload tidak ditemukan. Silakan unggah ulang file backup.',
            'token.regex' => 'Token upload tidak valid.',
            'confirmation.required' => 'Ketik "'.self::CONFIRMATION_PHRASE.'" untuk mengonfirmasi restore.',
            'confirmation.in' => 'Teks konfirmasi harus persis "'.self::CONFIRMATION_PHRASE.'".',
            'current_password.required' => 'Password admin saat ini wajib diisi.',
            'current_password.current_password' => 'Password admin tidak sesuai.',
        ];
    }
}
