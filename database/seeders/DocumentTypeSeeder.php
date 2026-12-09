<?php

namespace Database\Seeders;

use App\Enums\DocumentTypeName;
use App\Models\DocumentType;
use Illuminate\Database\Seeder;

class DocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['nama_jenis' => DocumentTypeName::Kontrak->value, 'deskripsi' => 'Kontrak kerja sama vendor'],
            ['nama_jenis' => DocumentTypeName::Invoice->value, 'deskripsi' => 'Tagihan vendor'],
            ['nama_jenis' => DocumentTypeName::Kwitansi->value, 'deskripsi' => 'Bukti penerimaan pembayaran'],
            ['nama_jenis' => DocumentTypeName::BuktiTransfer->value, 'deskripsi' => 'Bukti transfer pembayaran'],
            ['nama_jenis' => DocumentTypeName::Lainnya->value, 'deskripsi' => 'Dokumen lain'],
        ];

        foreach ($types as $type) {
            DocumentType::updateOrCreate(['nama_jenis' => $type['nama_jenis']], $type);
        }
    }
}
