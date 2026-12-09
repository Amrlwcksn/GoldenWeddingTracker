<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WoBankAccount extends Model
{
    protected $table = 'wo_bank_accounts';

    protected $primaryKey = 'id_wo_bank_account';

    protected $fillable = [
        'nama_bank',
        'nomor_rekening',
        'atas_nama',
        'nomor_whatsapp',
        'is_active',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    /**
     * @param  Builder<WoBankAccount>  $query
     * @return Builder<WoBankAccount>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
