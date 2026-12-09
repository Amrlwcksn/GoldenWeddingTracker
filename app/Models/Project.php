<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'projects';

    protected $primaryKey = 'id_project';

    protected $fillable = [
        'kode_project',
        'client_id',
        'created_by',
        'updated_by',
        'status_id',
        'nama_project',
        'jenis_acara',
        'tanggal_acara',
        'waktu_mulai',
        'waktu_selesai',
        'lokasi_acara',
        'jumlah_tamu',
        'budget',
        'catatan_internal',
        'catatan_client',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_acara' => 'date',
            'jumlah_tamu' => 'integer',
            'budget' => 'decimal:2',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'id_client');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(ProjectStatus::class, 'status_id', 'id_status');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }

    public function projectVendors(): HasMany
    {
        return $this->hasMany(ProjectVendor::class, 'project_id', 'id_project');
    }
}
