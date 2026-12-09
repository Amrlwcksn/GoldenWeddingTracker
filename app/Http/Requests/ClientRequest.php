<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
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
        $client = $this->route('client');
        $userId = $client instanceof Client ? $client->user_id : null;

        $passwordRules = $userId
            ? ['nullable', 'string', 'min:8', 'confirmed']
            : ['required', 'string', 'min:8', 'confirmed'];

        return [
            'username' => [
                'required', 'string', 'max:50',
                Rule::unique('users', 'username')->ignore($userId, 'id_user'),
            ],
            'email' => [
                'required', 'string', 'email', 'max:100',
                Rule::unique('users', 'email')->ignore($userId, 'id_user'),
            ],
            'telpon' => ['nullable', 'string', 'max:20'],
            'password' => $passwordRules,

            'nama_lengkap' => ['required', 'string', 'max:100'],
            'nama_pasangan' => ['nullable', 'string', 'max:100'],
            'jenis_kelamin' => ['nullable', 'in:Laki-laki,Perempuan'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],

            'alamat' => ['required', 'array'],
            'alamat.negara' => ['required', 'string', 'max:50'],
            'alamat.provinsi' => ['required', 'string', 'max:100'],
            'alamat.kabupaten' => ['required', 'string', 'max:100'],
            'alamat.kecamatan' => ['required', 'string', 'max:100'],
            'alamat.desa' => ['required', 'string', 'max:100'],
            'alamat.kode_pos' => ['nullable', 'string', 'max:10'],
            'alamat.jalan' => ['nullable', 'string', 'max:150'],
            'alamat.dusun' => ['nullable', 'string', 'max:100'],
            'alamat.rt' => ['nullable', 'string', 'max:5'],
            'alamat.rw' => ['nullable', 'string', 'max:5'],
            'alamat.detail_alamat' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.required' => 'Password sementara wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'alamat.required' => 'Data alamat wajib diisi.',
        ];
    }
}
