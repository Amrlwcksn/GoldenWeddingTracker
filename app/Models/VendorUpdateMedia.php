<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorUpdateMedia extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'vendor_update_media';

    protected $primaryKey = 'id_media';

    protected $fillable = [
        'update_id',
        'uploaded_by',
        'nama_file',
        'path_file',
        'tipe_file',
        'ukuran_file',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'ukuran_file' => 'integer',
        ];
    }

    public function progressUpdate(): BelongsTo
    {
        return $this->belongsTo(VendorProgressUpdate::class, 'update_id', 'id_update');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by', 'id_user');
    }
}
