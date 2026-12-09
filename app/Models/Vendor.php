<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendors';

    protected $primaryKey = 'id_vendor';

    protected $fillable = [
        'nama_vendor',
        'nama_kontak',
        'email',
        'telepon',
        'alamat',
        'deskripsi',
        'nama_bank',
        'nomor_rekening',
        'atas_nama',
        'npwp',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function vendorServices(): HasMany
    {
        return $this->hasMany(VendorService::class, 'vendor_id', 'id_vendor');
    }

    public function projectVendors(): HasMany
    {
        return $this->hasMany(ProjectVendor::class, 'vendor_id', 'id_vendor');
    }
}
