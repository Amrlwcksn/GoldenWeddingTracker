<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkStatus extends Model
{
    use HasFactory;

    protected $table = 'work_statuses';

    protected $primaryKey = 'id_status';

    protected $fillable = [
        'nama_status',
        'deskripsi',
    ];

    public function progressUpdates(): HasMany
    {
        return $this->hasMany(VendorProgressUpdate::class, 'status_pekerjaan_id', 'id_status');
    }
}
