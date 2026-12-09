<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorService extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendor_services';

    protected $primaryKey = 'id_vendor_service';

    protected $fillable = [
        'vendor_id',
        'kategori_vendor_id',
        'nama_layanan',
        'deskripsi_layanan',
        'harga_dasar',
        'satuan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'harga_dasar' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id', 'id_vendor');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(VendorCategory::class, 'kategori_vendor_id', 'id_kategori_vendor');
    }

    public function projectVendors(): HasMany
    {
        return $this->hasMany(ProjectVendor::class, 'vendor_service_id', 'id_vendor_service');
    }
}
