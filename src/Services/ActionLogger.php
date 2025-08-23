<?php

// src/Services/ActionLogger.php - VERSION CORRIGÉE
namespace Activity\Todolog\Services;

class ActionLogger
{
    private string $logPath;
    private int $maxLogSize;

    public function __construct()
    {
        // ✅ CORRIGÉ : Utiliser todolog.* au lieu de datastar-logger.*
        $this->logPath = config('todolog.log_path', storage_path('logs/todolog_actions.log'));
        $this->maxLogSize = config('todolog.max_log_size', 10 * 1024 * 1024);

        $this->ensureLogFileExists();
    }

    public function log(array $data): void
    {
        $this->rotateIfNeeded();

        // ✅ CORRIGÉ : Format adapté au trait HasActionHooks
        $logEntry = [
            'timestamp' => $data['timestamp']->format('Y-m-d H:i:s'),  // Format uniforme
            'user_id' => $data['user_id'],
            'action' => $data['action'],  // Directement depuis le trait
            'model' => $data['model'],    // Classe du modèle
            'model_id' => $data['model_id'],  // ID du modèle
            // 'before_state' => $data['before_state'] ?? null,
            // 'after_state' => $data['after_state'] ?? null,
        ];

        file_put_contents(
            $this->logPath,
            json_encode($logEntry) . "\n",
            FILE_APPEND | LOCK_EX
        );
    }

    private function ensureLogFileExists(): void
    {
        if (!file_exists($this->logPath)) {
            $dir = dirname($this->logPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            file_put_contents($this->logPath, $this->getLogFileHeader());
            chmod($this->logPath, 0644);
        }
    }

    private function rotateIfNeeded(): void
    {
        if (file_exists($this->logPath) && filesize($this->logPath) > $this->maxLogSize) {
            $timestamp = date('Y-m-d_H-i-s');
            $archivePath = str_replace('.log', "_{$timestamp}.log", $this->logPath);

            rename($this->logPath, $archivePath);
            file_put_contents($this->logPath, $this->getLogFileHeader());
            chmod($this->logPath, 0644);
        }
    }

    private function getLogFileHeader(): string
    {
        return json_encode([
            'created_at' => now()->toISOString(),
            'package' => 'activity/todolog',
            'version' => '2.0.0',
            'description' => 'Todolog Actions Log File',
        ]) . "\n";
    }
}
