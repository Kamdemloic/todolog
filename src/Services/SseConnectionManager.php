<?php

namespace Activity\Todolog\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class SseConnectionManager
{
    private string $cachePrefix = 'todolog_sse_';
    private int $connectionTtl = 3600; // 1 heure

    /**
     * Enregistrer une connexion utilisateur
     */
    public function registerConnection(int $userId, string $connectionId): void
    {
        $connections = $this->getUserConnections($userId);
        $connections[$connectionId] = time();

        Cache::put(
            $this->cachePrefix . "user_{$userId}",
            $connections,
            $this->connectionTtl
        );
    }

    /**
     * Supprimer une connexion utilisateur
     */
    public function removeConnection(int $userId, string $connectionId): void
    {
        $connections = $this->getUserConnections($userId);
        unset($connections[$connectionId]);

        if (empty($connections)) {
            Cache::forget($this->cachePrefix . "user_{$userId}");
        } else {
            Cache::put($this->cachePrefix . "user_{$userId}", $connections, $this->connectionTtl);
        }
    }

    /**
     * Obtenir les connexions d'un utilisateur
     */
    public function getUserConnections(int $userId): array
    {
        return Cache::get($this->cachePrefix . "user_{$userId}", []);
    }

    /**
     * Obtenir tous les utilisateurs connectés
     */
    public function getConnectedUserIds(): array
    {
        $pattern = $this->cachePrefix . "user_*";
        $keys = $this->getCacheKeys($pattern);

        return array_map(function($key) {
            return (int) str_replace($this->cachePrefix . "user_", '', $key);
        }, $keys);
    }

    /**
     * Stocker une notification pour un utilisateur
     */
    public function storeNotification(int $userId, array $notification): void
    {
        $key = $this->cachePrefix . "notifications_{$userId}";
        $notifications = Cache::get($key, []);

        $notifications[] = [
            'id' => uniqid(),
            'data' => $notification,
            'timestamp' => time(),
        ];

        // Garder seulement les 50 dernières notifications
        if (count($notifications) > 50) {
            $notifications = array_slice($notifications, -50);
        }

        Cache::put($key, $notifications, 300); // 5 minutes
    }

    /**
     * Récupérer et supprimer les notifications d'un utilisateur
     */
    public function getAndClearNotifications(int $userId): array
    {
        $key = $this->cachePrefix . "notifications_{$userId}";
        $notifications = Cache::get($key, []);

        if (!empty($notifications)) {
            Cache::forget($key);
        }

        return $notifications;
    }

    /**
     * Nettoyer les connexions expirées
     */
    public function cleanupExpiredConnections(): void
    {
        $currentTime = time();
        $userIds = $this->getConnectedUserIds();

        foreach ($userIds as $userId) {
            $connections = $this->getUserConnections($userId);
            $activeConnections = [];

            foreach ($connections as $connectionId => $timestamp) {
                // Connexion active si moins de 2 minutes d'inactivité
                if (($currentTime - $timestamp) < 120) {
                    $activeConnections[$connectionId] = $timestamp;
                }
            }

            if (empty($activeConnections)) {
                Cache::forget($this->cachePrefix . "user_{$userId}");
            } else {
                Cache::put(
                    $this->cachePrefix . "user_{$userId}",
                    $activeConnections,
                    $this->connectionTtl
                );
            }
        }
    }

    /**
     * Mettre à jour le heartbeat d'une connexion
     */
    public function updateHeartbeat(int $userId, string $connectionId): void
    {
        $connections = $this->getUserConnections($userId);

        if (isset($connections[$connectionId])) {
            $connections[$connectionId] = time();
            Cache::put($this->cachePrefix . "user_{$userId}", $connections, $this->connectionTtl);
        }
    }

    /**
     * Obtenir les clés de cache (implémentation simple)
     */
    private function getCacheKeys(string $pattern): array
    {
        // Cette méthode dépend du driver de cache utilisé
        // Pour Redis : utiliser SCAN
        // Pour file/database : implémentation différente nécessaire

        if (config('cache.default') === 'redis') {
            $redis = Cache::getRedis();
            return $redis->keys(str_replace('*', '*', $pattern));
        }

        // Fallback : tracker manuellement les utilisateurs
        return Cache::get('todolog_connected_users', []);
    }
}


/**
 * Helper SSE Global
 */
class SseHelper
{
    private SseConnectionManager $connectionManager;

    public function __construct(SseConnectionManager $connectionManager)
    {
        $this->connectionManager = $connectionManager;
    }


    /**
     * Envoyer une notification à un utilisateur spécifique
     */
    public function user(int $userId): UserSseHelper
    {
        return new UserSseHelper($this->connectionManager, $userId);
    }

    /**
     * Obtenir tous les utilisateurs connectés
     */
    public function getConnectedUserIds(): array
    {
        return $this->connectionManager->getConnectedUserIds();
    }

    /**
     * Obtenir les utilisateurs connectés sauf un
     */
    public function getAllConnectedUsersExcept(int $excludeUserId): array
    {
        return array_filter(
            $this->getConnectedUserIds(),
            fn($userId) => $userId !== $excludeUserId
        );
    }
}


/**
 * Helper pour un utilisateur spécifique
 */
class UserSseHelper
{
    private SseConnectionManager $connectionManager;
    private int $userId;

    public function __construct(SseConnectionManager $connectionManager, int $userId)
    {
        $this->connectionManager = $connectionManager;
        $this->userId = $userId;
    }

    /**
     * Exécuter du JavaScript côté client
     */
    public function executeScript(string $script): void
    {
        $this->connectionManager->storeNotification($this->userId, [
            'type' => 'execute_script',
            'script' => $script,
        ]);
    }

    /**
     * Envoyer des données brutes
     */
    public function send(array $data): void
    {
        $this->connectionManager->storeNotification($this->userId, [
            'type' => 'data',
            'data' => $data,
        ]);
    }

    /**
     * Envoyer une notification toast
     */
    public function toast(string $message, string $type = 'info', array $options = []): void
    {
        $this->executeScript("window.showToast(" . json_encode([
            'message' => $message,
            'type' => $type,
            ...$options
        ]) . ");");
    }
}
