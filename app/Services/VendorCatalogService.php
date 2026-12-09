<?php

namespace App\Services;

use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Master data vendor, kategori, dan layanan, termasuk guard untuk assignment.
 */
class VendorCatalogService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createVendor(array $data): Vendor
    {
        return DB::transaction(fn () => Vendor::create($this->vendorAttributes($data)));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateVendor(Vendor $vendor, array $data): Vendor
    {
        return DB::transaction(function () use ($vendor, $data) {
            $vendor->update($this->vendorAttributes($data));

            return $vendor->refresh();
        });
    }

    public function setVendorStatus(Vendor $vendor, bool $active): Vendor
    {
        return DB::transaction(function () use ($vendor, $active) {
            $vendor->update(['status_aktif' => $active]);

            return $vendor->refresh();
        });
    }

    public function deleteVendor(Vendor $vendor): void
    {
        DB::transaction(function () use ($vendor) {
            if ($vendor->projectVendors()->exists()) {
                throw ValidationException::withMessages([
                    'vendor' => 'Vendor sudah dipakai assignment. Nonaktifkan vendor, jangan hapus.',
                ]);
            }

            $vendor->delete();
        });
    }

    public function restoreVendor(Vendor $vendor): void
    {
        DB::transaction(fn () => $vendor->restore());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data): VendorCategory
    {
        return DB::transaction(fn () => VendorCategory::create([
            'nama_kategori' => $data['nama_kategori'],
            'deskripsi' => $data['deskripsi'] ?? null,
        ]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(VendorCategory $category, array $data): VendorCategory
    {
        return DB::transaction(function () use ($category, $data) {
            $category->update([
                'nama_kategori' => $data['nama_kategori'],
                'deskripsi' => $data['deskripsi'] ?? null,
            ]);

            return $category->refresh();
        });
    }

    public function deleteCategory(VendorCategory $category): void
    {
        DB::transaction(function () use ($category) {
            if ($category->vendorServices()->withTrashed()->exists()) {
                throw ValidationException::withMessages([
                    'kategori' => 'Kategori masih dipakai layanan dan tidak dapat dihapus.',
                ]);
            }

            $category->delete();
        });
    }

    /**
     * Buat layanan. Jika kombinasi yang sama pernah dihapus lunak, baris lama
     * dipulihkan dan diperbarui agar constraint unik ERD tetap terpenuhi.
     *
     * @param  array<string, mixed>  $data
     */
    public function createService(Vendor $vendor, array $data): VendorService
    {
        return DB::transaction(function () use ($vendor, $data) {
            $service = VendorService::withTrashed()->firstOrNew([
                'vendor_id' => $vendor->id_vendor,
                'kategori_vendor_id' => $data['kategori_vendor_id'],
                'nama_layanan' => $data['nama_layanan'],
            ]);

            if (! $service->exists) {
                $service->is_active = true;
            } elseif (! $service->trashed()) {
                throw ValidationException::withMessages([
                    'nama_layanan' => 'Layanan dengan nama ini sudah ada untuk vendor dan kategori tersebut.',
                ]);
            } else {
                $service->restore();
            }

            $service->fill($this->serviceAttributes($data));
            $service->save();

            return $service->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateService(VendorService $service, array $data): VendorService
    {
        return DB::transaction(function () use ($service, $data) {
            $duplicate = VendorService::query()
                ->where('vendor_id', $service->vendor_id)
                ->where('kategori_vendor_id', $data['kategori_vendor_id'])
                ->where('nama_layanan', $data['nama_layanan'])
                ->whereKeyNot($service->id_vendor_service)
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'nama_layanan' => 'Layanan dengan nama ini sudah ada untuk vendor dan kategori tersebut.',
                ]);
            }

            $service->update($this->serviceAttributes($data));

            return $service->refresh();
        });
    }

    public function setServiceStatus(VendorService $service, bool $active): VendorService
    {
        return DB::transaction(function () use ($service, $active) {
            $service->update(['is_active' => $active]);

            return $service->refresh();
        });
    }

    public function deleteService(VendorService $service): void
    {
        DB::transaction(function () use ($service) {
            if ($service->projectVendors()->exists()) {
                throw ValidationException::withMessages([
                    'layanan' => 'Layanan sudah dipakai assignment. Nonaktifkan layanan, jangan hapus.',
                ]);
            }

            $service->delete();
        });
    }

    public function restoreService(VendorService $service): void
    {
        DB::transaction(fn () => $service->restore());
    }

    /**
     * Query layanan yang boleh dipilih saat assign: vendor aktif, layanan aktif,
     * keduanya tidak terhapus, dan kategori masih ada.
     */
    public function assignableServices(?int $vendorId = null): Builder
    {
        return VendorService::query()
            ->with(['vendor', 'category'])
            ->where('is_active', true)
            ->whereHas('vendor', fn (Builder $query) => $query->where('status_aktif', true))
            ->whereHas('category')
            ->when($vendorId, fn (Builder $query) => $query->where('vendor_id', $vendorId))
            ->orderBy('nama_layanan');
    }

    /**
     * Guard yang dipakai E05 sebelum assignment dibuat.
     */
    public function assertAssignable(VendorService $service): void
    {
        if ($service->trashed() || ! $service->is_active) {
            throw ValidationException::withMessages([
                'vendor_service_id' => 'Layanan tidak aktif dan tidak dapat di-assign.',
            ]);
        }

        $vendor = $service->vendor;

        if (! $vendor || $vendor->trashed() || ! $vendor->status_aktif) {
            throw ValidationException::withMessages([
                'vendor_service_id' => 'Vendor tidak aktif dan tidak dapat di-assign.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function vendorAttributes(array $data): array
    {
        return [
            'nama_vendor' => $data['nama_vendor'],
            'nama_kontak' => $data['nama_kontak'] ?? null,
            'email' => $data['email'] ?? null,
            'telepon' => $data['telepon'] ?? null,
            'alamat' => $data['alamat'] ?? null,
            'deskripsi' => $data['deskripsi'] ?? null,
            'nama_bank' => $data['nama_bank'] ?? null,
            'nomor_rekening' => $data['nomor_rekening'] ?? null,
            'atas_nama' => $data['atas_nama'] ?? null,
            'npwp' => $data['npwp'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function serviceAttributes(array $data): array
    {
        return [
            'kategori_vendor_id' => $data['kategori_vendor_id'],
            'nama_layanan' => $data['nama_layanan'],
            'deskripsi_layanan' => $data['deskripsi_layanan'] ?? null,
            'harga_dasar' => $data['harga_dasar'] ?? null,
            'satuan' => $data['satuan'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ];
    }
}
