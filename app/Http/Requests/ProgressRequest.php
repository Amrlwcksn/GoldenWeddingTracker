<?php

namespace App\Http\Requests;

use App\Enums\WorkStatusName;
use App\Models\ProjectVendor;
use App\Models\VendorProgressUpdate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('is_visible')) {
            $this->merge(['is_visible' => true]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $update = $this->route('update');
        $assignment = $this->route('assignment');

        $current = $update instanceof VendorProgressUpdate
            ? (string) ($update->progress_lama ?? '0.00')
            : ($assignment instanceof ProjectVendor ? (string) $assignment->progress_terkini : '0.00');

        $progress = $this->input('progress_baru');
        $decreasing = is_numeric($progress) && bccomp((string) $progress, $current, 2) < 0;
        $hidden = ! $this->boolean('is_visible', true);

        return [
            'judul_update' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'progress_baru' => ['required', 'numeric', 'decimal:0,2', 'between:0,100'],
            'status_pekerjaan' => [
                'required',
                Rule::in(array_column(WorkStatusName::cases(), 'value')),
            ],
            'is_visible' => ['required', 'boolean'],
            'catatan_internal' => [
                'nullable',
                'string',
                'max:2000',
                Rule::requiredIf($hidden || $decreasing),
            ],
            'media' => ['nullable', 'array', 'max:10'],
            'media.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp,mp4',
                'mimetypes:image/jpeg,image/png,image/webp,video/mp4',
                'max:20480',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul_update.required' => 'Judul update wajib diisi.',
            'judul_update.max' => 'Judul update maksimal 150 karakter.',
            'progress_baru.required' => 'Progress baru wajib diisi.',
            'progress_baru.numeric' => 'Progress harus berupa angka.',
            'progress_baru.decimal' => 'Progress maksimal dua angka desimal.',
            'progress_baru.between' => 'Progress harus 0–100.',
            'status_pekerjaan.required' => 'Status pekerjaan wajib dipilih.',
            'status_pekerjaan.in' => 'Status pekerjaan tidak valid.',
            'catatan_internal.required' => 'Alasan wajib diisi saat update disembunyikan atau progres menurun.',
            'media.max' => 'Maksimal 10 file per update.',
            'media.*.mimes' => 'Format file harus JPG, PNG, WebP, atau MP4.',
            'media.*.mimetypes' => 'Tipe file tidak didukung.',
            'media.*.max' => 'Ukuran setiap file maksimal 20 MB.',
        ];
    }
}
