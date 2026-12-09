<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorCategory extends Model
{
    use HasFactory;

    protected $table = 'vendor_categories';

    protected $primaryKey = 'id_kategori_vendor';

    protected $fillable = [
        'nama_kategori',
        'deskripsi',
    ];

    public function vendorServices(): HasMany
    {
        return $this->hasMany(VendorService::class, 'kategori_vendor_id', 'id_kategori_vendor');
    }
}
