<?php

namespace Activity\Todolog\Services;

use Activity\Todolog\Events\ActionPerformedEvent;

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
            // Envoyer le script via SSE à l'utilisateur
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
            'duration' => config('todolog.broadcasting.toast_duration', 5000)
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

    private function getAllConnectedUsers(): array
    {
        // Récupérer tous les utilisateurs connectés via SSE
        return sse()->getConnectedUserIds();
    }

    private function getAllConnectedUsersExcept(int $excludeId): array
    {
        return array_filter(
            $this->getAllConnectedUsers(),
            fn($userId) => $userId !== $excludeId
        );
    }

    private function getUsersByRoles(array $roles): array
    {
        if (empty($roles)) {
            return [];
        }

        // Récupérer utilisateurs connectés avec rôles spécifiés
        return sse()->getConnectedUserIds()
            ->filter(function($userId) use ($roles) {
                $user = \App\Models\User::find($userId);
                return $user && $user->hasAnyRole($roles);
            })
            ->toArray();
    }
}
