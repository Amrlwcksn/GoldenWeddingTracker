<?php

namespace App\Support;

use App\Models\ProjectVendorDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class DocumentDownloader
{
    public function download(ProjectVendorDocument $document): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($document->path_file), 404, 'File dokumen tidak ditemukan.');

        $fileName = Str::of(str_replace('\\', '/', $document->nama_file))
            ->afterLast('/')
            ->replace(["\r", "\n"], '')
            ->limit(255)
            ->value();

        return Storage::disk('local')->download($document->path_file, $fileName, [
            'Content-Type' => $document->tipe_file ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
