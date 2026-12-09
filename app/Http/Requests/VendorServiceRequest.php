<?php

namespace App\Http\Requests;

use App\Models\Vendor;
use App\Models\VendorService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VendorServiceRequest extends FormRequest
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
        $vendor = $this->route('vendor');
        $vendorId = $vendor instanceof Vendor ? $vendor->id_vendor : null;

        $service = $this->route('service');
        $serviceId = $service instanceof VendorService ? $service->id_vendor_service : null;

        return [
            'kategori_vendor_id' => [
                'required', 'integer',
                Rule::exists('vendor_categories', 'id_kategori_vendor'),
            ],
            'nama_layanan' => [
                'required', 'string', 'max:150',
                Rule::unique('vendor_services', 'nama_layanan')
                    ->where(fn ($query) => $query
                        ->where('vendor_id', $vendorId)
                        ->where('kategori_vendor_id', $this->input('kategori_vendor_id'))
                        ->whereNull('deleted_at'))
                    ->ignore($serviceId, 'id_vendor_service'),
            ],
            'deskripsi_layanan' => ['nullable', 'string'],
            'harga_dasar' => ['nullable', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori_vendor_id.required' => 'Kategori wajib dipilih.',
            'nama_layanan.required' => 'Nama layanan wajib diisi.',
            'nama_layanan.unique' => 'Layanan dengan nama ini sudah ada untuk vendor dan kategori tersebut.',
            'harga_dasar.numeric' => 'Harga dasar harus berupa angka.',
            'harga_dasar.min' => 'Harga dasar tidak boleh negatif.',
        ];
    }
}
