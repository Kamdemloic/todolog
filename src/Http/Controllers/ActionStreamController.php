<?php

namespace Activity\Todolog\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Activity\Todolog\Services\SseConnectionManager;
use Illuminate\Support\Str;
use Activity\Todolog\Services\SseConnectionManager;

class ActionStreamController
{
    public function __construct(
        private SseConnectionManager $connectionManager
    ) {}

    /**
     * Stream SSE pour les notifications d'actions
     */
    public function stream(Request $request): Response
    {
        if (!auth()->check()) {
            abort(401, 'Authentication required');
        }

        $userId = auth()->id();
        $connectionId = Str::uuid()->toString();

        return response()->stream(function() use ($userId, $connectionId) {
            // Enregistrer la connexion
            $this->connectionManager->registerConnection($userId, $connectionId);

            // Message de connexion initial
            $this->sendMessage([
                'type' => 'connection',
                'message' => 'Connected to Todolog notifications',
                'user_id' => $userId,
                'connection_id' => $connectionId,
                'timestamp' => now()->toISOString()
            ]);

            $lastCheck = time();

            // Boucle principale
            while (true) {
                // 1. Vérifier les notifications en attente
                $notifications = $this->connectionManager->getAndClearNotifications($userId);

                foreach ($notifications as $notification) {
                    $this->sendMessage([
                        'type' => $notification['data']['type'] ?? 'notification',
                        'data' => $notification['data'],
                        'timestamp' => now()->toISOString()
                    ]);
                }

                // 2. Heartbeat + nettoyage toutes les 30 secondes
                $currentTime = time();
                if (($currentTime - $lastCheck) >= 30) {
                    $this->sendMessage([
                        'type' => 'heartbeat',
                        'timestamp' => now()->toISOString()
                    ]);

                    $this->connectionManager->updateHeartbeat($userId, $connectionId);
                    $lastCheck = $currentTime;
                }

                // 3. Nettoyer les connexions expirées (occasionnellement)
                if (rand(1, 100) === 1) {
                    $this->connectionManager->cleanupExpiredConnections();
                }

                // 4. Vérifier si la connexion est toujours active
                if (connection_aborted()) {
                    break;
                }

                // 5. Attendre 1 seconde avant le prochain cycle
                sleep(1);
            }

            // Nettoyer à la déconnexion
            $this->connectionManager->removeConnection($userId, $connectionId);

        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Headers' => 'Cache-Control',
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
            'connected_users' => $this->connectionManager->getConnectedUserIds(),
            'timestamp' => now()->toISOString(),
        ];
    }

    /**
     * Envoyer un message SSE formaté
     */
    private function sendMessage(array $data): void
    {
        echo "data: " . json_encode($data) . "\n\n";

        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }
}
