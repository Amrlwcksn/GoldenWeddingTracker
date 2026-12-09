<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorProgressUpdate extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendor_progress_updates';

    protected $primaryKey = 'id_update';

    protected $fillable = [
        'project_vendor_id',
        'created_by',
        'updated_by',
        'judul_update',
        'deskripsi',
        'progress_lama',
        'progress_baru',
        'status_pekerjaan_id',
        'is_visible',
        'catatan_internal',
    ];

    protected function casts(): array
    {
        return [
            'progress_lama' => 'decimal:2',
            'progress_baru' => 'decimal:2',
            'is_visible' => 'boolean',
        ];
    }

    public function projectVendor(): BelongsTo
    {
        return $this->belongsTo(ProjectVendor::class, 'project_vendor_id', 'id_project_vendor');
    }

    public function workStatus(): BelongsTo
    {
        return $this->belongsTo(WorkStatus::class, 'status_pekerjaan_id', 'id_status');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }

    public function media(): HasMany
    {
        return $this->hasMany(VendorUpdateMedia::class, 'update_id', 'id_update');
    }
}
