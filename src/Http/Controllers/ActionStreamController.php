<?php

namespace Activity\Todolog\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ActionStreamController
{
    /**
     * Stream SSE pour les notifications d'actions
     */
    public function stream(Request $request): Response
    {
        // if (!auth()->check()) {
        //     abort(401, 'Authentication required');
        // }

        $userId = auth()->id();

        return response()->stream(function() use ($userId) {
            // Headers SSE
            echo "data: " . json_encode([
                'type' => 'connection',
                'message' => 'Connected to Todolog notifications',
                'user_id' => $userId,
                'timestamp' => now()->toISOString()
            ]) . "\n\n";

            ob_flush();
            flush();

            // Maintenir la connexion
            while (true) {
                // Heartbeat toutes les 30 secondes
                echo "data: " . json_encode([
                    'type' => 'heartbeat',
                    'timestamp' => now()->toISOString()
                ]) . "\n\n";

                ob_flush();
                flush();

                sleep(30);

                // Vérifier si la connexion est toujours active
                if (connection_aborted()) {
                    break;
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no', // Nginx
        ]);
    }

    /**
     * Endpoint pour tester la connectivité
     */
    public function ping(): array
    {
        return [
            'status' => 'ok',
            'user_id' => auth()->id(),
            'timestamp' => now()->toISOString(),
        ];
    }
}
