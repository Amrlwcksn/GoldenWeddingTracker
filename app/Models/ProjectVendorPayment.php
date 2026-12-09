<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectVendorPayment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'project_vendor_payments';

    protected $primaryKey = 'id_payment';

    protected $fillable = [
        'project_vendor_id',
        'termin_ke',
        'jumlah',
        'jumlah_dibayar',
        'tanggal_jatuh_tempo',
        'tanggal_bayar',
        'metode',
        'status_pembayaran_id',
        'document_id',
        'catatan',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'termin_ke' => 'integer',
            'jumlah' => 'decimal:2',
            'jumlah_dibayar' => 'decimal:2',
            'tanggal_jatuh_tempo' => 'date',
            'tanggal_bayar' => 'date',
        ];
    }

    public function projectVendor(): BelongsTo
    {
        return $this->belongsTo(ProjectVendor::class, 'project_vendor_id', 'id_project_vendor');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(PaymentStatus::class, 'status_pembayaran_id', 'id_status');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(ProjectVendorDocument::class, 'document_id', 'id_document');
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
