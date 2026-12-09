<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\ClientStateBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StateController extends Controller
{
    public function __invoke(Request $request, ClientStateBuilder $builder): JsonResponse
    {
        $client = $request->user()->client;

        abort_unless($client, 403);

        return response()
            ->json($builder->forClient($client))
            ->header('Cache-Control', 'no-store');
    }
}
