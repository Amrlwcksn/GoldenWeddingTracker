<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingStatus extends Model
{
    use HasFactory;

    protected $table = 'booking_statuses';

    protected $primaryKey = 'id_status';

    protected $fillable = [
        'nama_status',
        'deskripsi',
    ];

    public function projectVendors(): HasMany
    {
        return $this->hasMany(ProjectVendor::class, 'status_booking_id', 'id_status');
    }
}
