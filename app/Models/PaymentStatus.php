<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentStatus extends Model
{
    use HasFactory;

    protected $table = 'payment_statuses';

    protected $primaryKey = 'id_status';

    protected $fillable = [
        'nama_status',
        'deskripsi',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(ProjectVendorPayment::class, 'status_pembayaran_id', 'id_status');
    }
}
