<?php

namespace Activity\Todolog\Traits;

use Activity\Todolog\Services\ActionLogger;
use Activity\Todolog\Services\NotificationBroadcaster;
use Activity\Todolog\Events\ActionPerformedEvent;

trait HasActionHooks
{
    /**
     * Boot du trait - Enregistrement automatique des model events
     */
    protected static function bootHasActionHooks()
    {
        static::created(fn($model) => $model->handleAction('created'));
        static::updated(fn($model) => $model->handleAction('updated'));
        static::deleted(fn($model) => $model->handleAction('deleted'));
    }

    /**
     * Gestion centralisée des actions
     */
    public function handleAction(string $action)
    {
        // 1. Logger l'action
        $this->logAction($action);

        // 2. Broadcaster via SSE
        $this->broadcastAction($action);

        // 3. Exécuter les hooks personnalisés
        $this->executeCustomHook($action);
    }

    /**
     * Logger l'action dans le fichier
     */
    private function logAction(string $action)
    {
        try {
            app(ActionLogger::class)->log([
                'action' => $action,
                'model' => get_class($this),
                'model_id' => $this->getKey(),
                // 'before_state' => $this->getBeforeState($action),
                // 'after_state' => $this->getAfterState($action),
                'user_id' => auth()->id(),
                'timestamp' => now(),
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur lors du logging de l\'action', [
                'action' => $action,
                'model' => get_class($this),
                'model_id' => $this->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Broadcaster l'action via Server-Sent Events
     */
    private function broadcastAction(string $action)
    {
        if (!$this->shouldBroadcast($action)) {
            return;
        }

        try {
            // Via SSE au lieu de Laravel Echo
            app(NotificationBroadcaster::class)->broadcast(
                new ActionPerformedEvent($action, $this)
            );
        } catch (\Exception $e) {
            \Log::error('Erreur lors du broadcasting SSE', [
                'action' => $action,
                'model' => get_class($this),
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Détermine si l'action doit être broadcastée
     */
    private function shouldBroadcast(string $action): bool
    {
        // 1. Broadcasting globalement désactivé
        // if (!config('todolog.broadcasting.enabled', true)) {
        //     return false;
        // }

        // 2. Pas d'utilisateur authentifié
        // if (!auth()->id()) {
        //     return false;
        // }

        // 3. Modèles exclus du broadcasting
        $excludedModels = config('todolog.broadcasting.excluded_models', [
            'AuditLog', 'Session', 'Cache', 'Queue', 'UserToken'
        ]);

        if (in_array(class_basename(get_class($this)), $excludedModels)) {
            return false;
        }

        // 4. Actions non pertinentes
        $excludedActions = config('todolog.broadcasting.excluded_actions', []);
        if (in_array($action, $excludedActions)) {
            return false;
        }

        // 5. Hook personnalisé sur le modèle
        if (method_exists($this, 'shouldBroadcastAction')) {
            return $this->shouldBroadcastAction($action);
        }

        return true;
    }

    /**
     * Exécuter les hooks personnalisés du modèle
     */
    private function executeCustomHook(string $action)
    {
        $method = 'on' . ucfirst($action);

        if (method_exists($this, $method)) {
            try {
                $this->$method();
            } catch (\Exception $e) {
                \Log::error('Erreur dans le hook personnalisé', [
                    'method' => $method,
                    'model' => get_class($this),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Récupérer l'état AVANT l'action
     */
    // private function getBeforeState(string $action): ?array
    // {
    //     return match($action) {
    //         'updated' => $this->getOriginal(),
    //         'deleted' => $this->toArray(),
    //         'created' => null,
    //         default => null,
    //     };
    // }

    /**
     * Récupérer l'état APRÈS l'action
     */
    // private function getAfterState(string $action): ?array
    // {
    //     return match($action) {
    //         'created', 'updated' => $this->toArray(),
    //         'deleted' => null,
    //         default => null,
    //     };
    // }

    /**
     * Hooks personnalisés optionnels à implémenter dans les modèles :
     *
     * protected function onCreated() { }
     * protected function onUpdated() { }
     * protected function onDeleted() { }
     *
     * protected function shouldBroadcastAction(string $action): bool { }
     */
}
