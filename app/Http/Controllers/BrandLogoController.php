<?php

namespace App\Http\Controllers;

use App\Models\WoSetting;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BrandLogoController extends Controller
{
    public function __invoke(): StreamedResponse
    {
        $path = WoSetting::getValue('logo_path');

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
