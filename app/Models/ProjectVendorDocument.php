<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectVendorDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'project_vendor_documents';

    protected $primaryKey = 'id_document';

    protected $fillable = [
        'project_vendor_id',
        'uploaded_by',
        'jenis_dokumen_id',
        'nomor_dokumen',
        'tanggal_dokumen',
        'nama_file',
        'path_file',
        'tipe_file',
        'ukuran_file',
        'keterangan',
        'is_visible_to_client',
        'versi',
        'is_latest',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_dokumen' => 'date',
            'ukuran_file' => 'integer',
            'is_visible_to_client' => 'boolean',
            'versi' => 'integer',
            'is_latest' => 'boolean',
        ];
    }

    public function projectVendor(): BelongsTo
    {
        return $this->belongsTo(ProjectVendor::class, 'project_vendor_id', 'id_project_vendor');
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'jenis_dokumen_id', 'id_jenis_dokumen');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by', 'id_user');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ProjectVendorPayment::class, 'document_id', 'id_document');
    }
}
