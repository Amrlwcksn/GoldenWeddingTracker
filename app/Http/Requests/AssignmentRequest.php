<?php

namespace App\Http\Requests;

use App\Enums\BookingStatusName;
use App\Models\Project;
use App\Models\ProjectVendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignmentRequest extends FormRequest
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
        $project = $this->route('project');
        $assignment = $this->route('assignment');

        $projectId = $project instanceof Project ? $project->id_project : null;

        $isEdit = $assignment instanceof ProjectVendor;
        $currentStatus = $isEdit
            ? BookingStatusName::tryFrom((string) ($assignment->bookingStatus?->nama_status))
            : BookingStatusName::tryFrom((string) $this->input('status_booking', BookingStatusName::Pending->value));

        $rules = [];

        if (! $isEdit) {
            $unique = Rule::unique('project_vendors', 'vendor_service_id')
                ->where(fn ($query) => $query
                    ->where('project_id', $projectId)
                    ->whereNull('deleted_at'));

            $rules['vendor_service_id'] = [
                'required', 'integer',
                Rule::exists('vendor_services', 'id_vendor_service')->whereNull('deleted_at'),
                $unique,
            ];

            $rules['status_booking'] = [
                'required',
                Rule::in([
                    BookingStatusName::Pending->value,
                    BookingStatusName::Confirmed->value,
                ]),
            ];
        }

        $rules['harga_kesepakatan'] = [
            Rule::requiredIf($currentStatus === BookingStatusName::Confirmed),
            'nullable', 'numeric', 'min:0',
        ];

        $rules['jumlah_dp'] = ['nullable', 'numeric', 'min:0', 'lte:harga_kesepakatan'];
        $rules['tanggal_booking'] = ['nullable', 'date_format:Y-m-d'];
        $rules['tanggal_kesepakatan'] = ['nullable', 'date_format:Y-m-d'];
        $rules['target_mulai'] = ['nullable', 'date_format:Y-m-d'];
        $rules['target_selesai'] = ['nullable', 'date_format:Y-m-d', 'after_or_equal:target_mulai'];
        $rules['catatan_client'] = ['nullable', 'string'];
        $rules['catatan_internal'] = ['nullable', 'string'];

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vendor_service_id.required' => 'Layanan vendor wajib dipilih.',
            'vendor_service_id.exists' => 'Layanan vendor tidak ditemukan atau sudah dihapus.',
            'vendor_service_id.unique' => 'Layanan ini sudah di-assign ke project yang sama.',
            'status_booking.required' => 'Status booking wajib dipilih.',
            'status_booking.in' => 'Status booking tidak valid.',
            'harga_kesepakatan.required' => 'Harga kesepakatan wajib diisi saat status confirmed.',
            'harga_kesepakatan.numeric' => 'Harga kesepakatan harus berupa angka.',
            'harga_kesepakatan.min' => 'Harga kesepakatan tidak boleh negatif.',
            'jumlah_dp.numeric' => 'Jumlah DP harus berupa angka.',
            'jumlah_dp.min' => 'Jumlah DP tidak boleh negatif.',
            'jumlah_dp.lte' => 'Jumlah DP tidak boleh melebihi harga kesepakatan.',
            'target_selesai.after_or_equal' => 'Target selesai tidak boleh sebelum target mulai.',
        ];
    }
}
