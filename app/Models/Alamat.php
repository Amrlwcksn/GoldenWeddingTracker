<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Alamat extends Model
{
    use HasFactory;

    protected $table = 'alamat';

    protected $primaryKey = 'id_alamat';

    protected $fillable = [
        'negara',
        'provinsi',
        'kabupaten',
        'kecamatan',
        'desa',
        'kode_pos',
        'jalan',
        'dusun',
        'rt',
        'rw',
        'detail_alamat',
    ];

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'alamat_id', 'id_alamat');
    }

    public function getAlamatLengkapAttribute(): string
    {
        return collect([
            $this->jalan,
            $this->dusun,
            $this->desa,
            $this->kecamatan,
            $this->kabupaten,
            $this->provinsi,
            $this->kode_pos,
        ])->filter()->implode(', ');
    }
}
