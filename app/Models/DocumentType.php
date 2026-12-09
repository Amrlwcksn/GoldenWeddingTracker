<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    use HasFactory;

    protected $table = 'document_types';

    protected $primaryKey = 'id_jenis_dokumen';

    protected $fillable = [
        'nama_jenis',
        'deskripsi',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(ProjectVendorDocument::class, 'jenis_dokumen_id', 'id_jenis_dokumen');
    }
}
