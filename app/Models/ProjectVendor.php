<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectVendor extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'project_vendors';

    protected $primaryKey = 'id_project_vendor';

    protected $fillable = [
        'project_id',
        'vendor_id',
        'vendor_service_id',
        'status_booking_id',
        'harga_kesepakatan',
        'jumlah_dp',
        'tanggal_booking',
        'tanggal_kesepakatan',
        'target_mulai',
        'target_selesai',
        'progress_terkini',
        'catatan_client',
        'catatan_internal',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_booking' => 'date',
            'tanggal_kesepakatan' => 'date',
            'target_mulai' => 'date',
            'target_selesai' => 'date',
            'harga_kesepakatan' => 'decimal:2',
            'jumlah_dp' => 'decimal:2',
            'progress_terkini' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id', 'id_project');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'vendor_id', 'id_vendor');
    }

    public function vendorService(): BelongsTo
    {
        return $this->belongsTo(VendorService::class, 'vendor_service_id', 'id_vendor_service');
    }

    public function bookingStatus(): BelongsTo
    {
        return $this->belongsTo(BookingStatus::class, 'status_booking_id', 'id_status');
    }

    public function progressUpdates(): HasMany
    {
        return $this->hasMany(VendorProgressUpdate::class, 'project_vendor_id', 'id_project_vendor');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectVendorDocument::class, 'project_vendor_id', 'id_project_vendor');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ProjectVendorPayment::class, 'project_vendor_id', 'id_project_vendor');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by', 'id_user');
    }
}
