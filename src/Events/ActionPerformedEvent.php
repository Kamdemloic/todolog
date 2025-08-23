<?php

namespace Activity\Todolog\Events;

use Illuminate\Database\Eloquent\Model;

class ActionPerformedEvent
{
    public string $action;
    public Model $model;
    public ?int $userId;
    public ?string $userName;
    public array $modelData;
    public string $timestamp;

    public function __construct(string $action, Model $model)
    {
        $this->action = $action;
        $this->model = $model;
        $this->userId = auth()->id();
        $this->userName = auth()->user()?->name;
        $this->modelData = $model->toArray();
        $this->timestamp = now()->format('Y-m-d H:i:s');
    }

    public function getUserName(): ?string
    {
        return $this->userName ?: 'Utilisateur inconnu';
    }

    public function getModelName(): string
    {
        return class_basename($this->model);
    }

    public function getModelId(): mixed
    {
        return $this->model->getKey();
    }

    public function toArray(): array
    {
        return [
            'action' => $this->action,
            'model' => $this->getModelName(),
            'model_id' => $this->getModelId(),
            'model_data' => $this->modelData,
            'user_id' => $this->userId,
            'user_name' => $this->userName,
            'timestamp' => $this->timestamp,
        ];
    }
}
