<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batasi 20 file per menit per pengguna (PRD SYS-07).
 *
 * Penghitung memakai jumlah file sungguhan pada request, bukan jumlah request,
 * sehingga satu request membawa banyak file tetap terhitung adil.
 */
class ThrottleUploads
{
    private const MAX_FILES = 20;

    private const DECAY_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $count = collect(Arr::flatten($request->allFiles()))
            ->filter(fn ($file) => $file instanceof UploadedFile)
            ->count();

        if ($count === 0) {
            return $next($request);
        }

        $key = 'upload:'.($request->user()?->getAuthIdentifier() ?? $request->ip());

        if ($count > RateLimiter::remaining($key, self::MAX_FILES)) {
            throw new ThrottleRequestsException(
                'Terlalu banyak file diunggah. Coba lagi setelah beberapa saat.',
                headers: ['Retry-After' => (string) max(1, RateLimiter::availableIn($key))]
            );
        }

        for ($file = 0; $file < $count; $file++) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
        }

        return $next($request);
    }
}
