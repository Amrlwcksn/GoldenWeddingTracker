<?php

namespace App\Support;

use App\Models\VendorUpdateMedia;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class MediaDownloader
{
    public function download(VendorUpdateMedia $media): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($media->path_file), 404, 'File media tidak ditemukan.');

        $fileName = Str::of(str_replace('\\', '/', $media->nama_file))
            ->afterLast('/')
            ->replace(["\r", "\n"], '')
            ->limit(255)
            ->value();

        return Storage::disk('local')->download($media->path_file, $fileName, [
            'Content-Type' => $media->tipe_file ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
