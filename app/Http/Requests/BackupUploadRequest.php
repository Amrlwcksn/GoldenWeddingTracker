<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BackupUploadRequest extends FormRequest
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
        $maxKilobytes = max(1, (int) config('backup.max_upload_mb', 200)) * 1024;

        return [
            'backup' => ['required', 'file', 'mimes:zip', 'max:'.$maxKilobytes],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $maxMb = max(1, (int) config('backup.max_upload_mb', 200));

        return [
            'backup.required' => 'Pilih file ZIP backup yang ingin diunggah.',
            'backup.file' => 'File backup tidak valid.',
            'backup.mimes' => 'File harus berupa ZIP backup GWT.',
            'backup.max' => "Ukuran file melebihi batas {$maxMb} MB. Gunakan restore melalui CLI untuk file yang lebih besar.",
        ];
    }
}
