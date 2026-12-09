<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\ClientStateBuilder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class EventController extends Controller
{
    public function __invoke(Request $request, ClientStateBuilder $builder): StreamedResponse
    {
        $client = $request->user()->client;

        abort_unless($client, 403);

        session_write_close();

        // Tab lama yang masih membuka SSE tidak boleh mengunci worker server
        // single-thread lebih lama dari satu detik.
        $duration = config('gwt.realtime.sse_enabled')
            ? max(1, (int) config('gwt.realtime.sse_duration_seconds', 55))
            : 1;
        $interval = config('gwt.realtime.sse_enabled')
            ? max(0, (int) config('gwt.realtime.sse_interval_seconds', 2))
            : 0;
        $retry = config('gwt.realtime.sse_enabled')
            ? null
            : 15000;

        return response()->stream(function () use ($client, $builder, $duration, $interval, $retry) {
            if ($retry !== null) {
                echo "retry: {$retry}\n\n";
            }

            $lastHash = null;
            $deadline = time() + $duration;

            while (time() < $deadline && ! connection_aborted()) {
                $state = $builder->forClient($client);

                // `generated_at` berubah tiap cache miss. Jangan masukkan ke hash,
                // jika tidak SSE akan mengirim ulang seluruh payload setiap tick.
                $hash = md5((string) json_encode($state['projects'] ?? []));

                if ($hash !== $lastHash) {
                    echo "event: state\n";
                    echo 'data: '.json_encode($state, JSON_UNESCAPED_UNICODE)."\n\n";
                    $lastHash = $hash;
                } else {
                    echo ": ping\n\n";
                }

                if (ob_get_level() > 0) {
                    @ob_flush();
                }

                flush();

                if ($interval > 0) {
                    sleep($interval);
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
