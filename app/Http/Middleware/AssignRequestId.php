<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menautkan setiap request ke satu ID untuk structured logging (SYS-05).
 */
class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $provided = $request->headers->get('X-Request-ID');
        $requestId = is_string($provided) && preg_match('/^[A-Za-z0-9_-]{1,64}$/', $provided) === 1
            ? $provided
            : (string) Str::uuid();

        $request->attributes->set('request_id', $requestId);
        Log::shareContext(['request_id' => $requestId]);

        $response = $next($request);
        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }
}
