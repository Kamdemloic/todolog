<?php

namespace Activity\Todolog\Services;

use Activity\Todolog\Events\ActionPerformedEvent;
use Activity\Todolog\Services\SseConnectionManager;

class NotificationBroadcaster
{
    public function broadcast(ActionPerformedEvent $event)
    {
        $config = config('todolog.broadcasting');

        if (!$config['enabled']) {
            return;
        }

        $script = $this->generateToastScript($event);
        $targetUsers = $this->getTargetUsers($event, $config);

        foreach ($targetUsers as $userId) {
            // ✅ CORRIGÉ : Utiliser le helper SSE
            sse()->user($userId)->executeScript($script);
        }
    }

    private function generateToastScript(ActionPerformedEvent $event): string
    {
        $actionData = [
            'type' => $this->getToastType($event->action),
            'title' => $this->getToastTitle($event),
            'message' => $this->getToastMessage($event),
            'user' => $event->getUserName(),
            'action' => $event->action,
            'model' => class_basename($event->model),
            'duration' => config('todolog.toast.duration', 5000)  // ✅ CORRIGÉ
        ];

        $jsonData = json_encode($actionData);
        return "window.showToast({$jsonData});";
    }

    private function getTargetUsers(ActionPerformedEvent $event, array $config): array
    {
        $mode = $config['mode'] ?? 'exclude_actor';
        $actorId = $event->userId;

        return match($mode) {
            'all' => $this->getAllConnectedUsers(),
            'exclude_actor' => $this->getAllConnectedUsersExcept($actorId),
            'by_role' => $this->getUsersByRoles($config['target_roles'] ?? []),
            default => []
        };
    }

    private function getToastType(string $action): string
    {
        return match($action) {
            'created' => 'success',
            'updated' => 'info',
            'deleted' => 'warning',
            default => 'info'
        };
    }

    private function getToastTitle(ActionPerformedEvent $event): string
    {
        $modelName = class_basename($event->model);

        return match($event->action) {
            'created' => "Nouveau {$modelName}",
            'updated' => "{$modelName} modifié",
            'deleted' => "{$modelName} supprimé",
            default => "Action sur {$modelName}"
        };
    }

    private function getToastMessage(ActionPerformedEvent $event): string
    {
        $userName = $event->getUserName() ?: 'Un utilisateur';
        $modelName = class_basename($event->model);

        return match($event->action) {
            'created' => "{$userName} a créé un {$modelName}",
            'updated' => "{$userName} a modifié un {$modelName}",
            'deleted' => "{$userName} a supprimé un {$modelName}",
            default => "{$userName} a effectué une action"
        };
    }

    // ✅ CORRIGÉ : Utiliser le helper SSE
    private function getAllConnectedUsers(): array
    {
        return sse()->getConnectedUserIds();
    }

    private function getAllConnectedUsersExcept(int $excludeId): array
    {
        return sse()->getAllConnectedUsersExcept($excludeId);
    }

    private function getUsersByRoles(array $roles): array
    {
        if (empty($roles)) {
            return [];
        }

        return array_filter(
            sse()->getConnectedUserIds(),
            function($userId) use ($roles) {
                $user = \App\Models\User::find($userId);
                return $user && $user->hasAnyRole($roles);
            }
        );
    }
}
