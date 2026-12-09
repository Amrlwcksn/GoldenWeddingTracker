<?php

namespace App\Http\Requests;

use App\Services\ReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) ($this->user()?->isAdmin() || $this->user()?->isClient());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $client = $this->user()?->client;

        return [
            'jenis' => ['nullable', Rule::in(array_keys(ReportService::TYPES))],
            'q' => ['nullable', 'string', 'max:100'],
            'project_id' => [
                'nullable',
                'integer',
                Rule::exists('projects', 'id_project')->where(function ($query) use ($client) {
                    $query->whereNull('deleted_at');

                    if ($client) {
                        $query->where('client_id', $client->id_client);
                    }
                }),
            ],
            'vendor_id' => [
                'nullable',
                'integer',
                Rule::exists('vendors', 'id_vendor')->whereNull('deleted_at'),
            ],
            'status' => ['nullable', 'string', 'max:50'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jenis.in' => 'Jenis laporan tidak valid.',
            'q.max' => 'Kata kunci maksimal 100 karakter.',
            'project_id.exists' => 'Project tidak ditemukan atau bukan milik Anda.',
            'vendor_id.exists' => 'Vendor tidak ditemukan.',
            'status.max' => 'Status maksimal 50 karakter.',
            'dari.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'sampai.date_format' => 'Format tanggal akhir harus YYYY-MM-DD.',
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ];
    }
}
