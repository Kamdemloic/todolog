<?php

namespace Activity\Todolog;

use Illuminate\Support\ServiceProvider;
use Activity\Todolog\Services\ActionLogger;
use Activity\Todolog\Services\NotificationBroadcaster;
use Activity\Todolog\Services\SseConnectionManager;

class TodologServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__ . '/config/datastar-logger.php',
            'datastar-logger'
        );

        // Register services
        $this->app->singleton(ActionLogger::class);
        $this->app->singleton(NotificationBroadcaster::class);

        // ✅ NOUVEAU : Services SSE
        $this->app->singleton(SseConnectionManager::class);
        $this->app->singleton(SseHelper::class);

        // ✅ NOUVEAU : Charger le helper function
        require_once __DIR__ . '/Services/helpers.php';
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {

        require_once __DIR__ . '/Services/helpers.php';
        // Load routes
        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');

        // Load views
        $this->loadViewsFrom(__DIR__ . '/resources/views', 'todolog');

        // Publish config
        $this->publishes([
            __DIR__ . '/config/datastar-logger.php' => config_path('datastar-logger.php'),
        ], 'todolog-config');

        // Publish assets
        $this->publishes([
            __DIR__ . '/resources/js' => public_path('vendor/todolog/js'),
            __DIR__ . '/resources/css' => public_path('vendor/todolog/css'),
        ], 'todolog-assets');

        // Publish views
        $this->publishes([
            __DIR__ . '/resources/views' => resource_path('views/vendor/todolog'),
        ], 'todolog-views');

        // Publish all
        $this->publishes([
            __DIR__ . '/config/datastar-logger.php' => config_path('datastar-logger.php'),
            __DIR__ . '/resources/js' => public_path('vendor/todolog/js'),
            __DIR__ . '/resources/css' => public_path('vendor/todolog/css'),
            __DIR__ . '/resources/views' => resource_path('views/vendor/todolog'),
        ], 'todolog');

        // Auto-create log file
        $this->ensureLogFileExists();

        $this->scheduleCleanup();


    }

    /**
     * Ensure log file exists
     */
    private function ensureLogFileExists(): void
    {
        $logPath = config('datastar-logger.log_path', storage_path('logs/datastar_actions.log'));

        if (!file_exists($logPath)) {
            $logDir = dirname($logPath);
            if (!is_dir($logDir)) {
                mkdir($logDir, 0755, true);
            }

            file_put_contents($logPath, $this->getLogFileHeader());
            chmod($logPath, 0644);
        }
    }

    /**
     * Log file header
     */
    private function getLogFileHeader(): string
    {
        return json_encode([
            'created_at' => now()->toISOString(),
            'package' => 'activity/todolog',
            'version' => '2.0.0',
            'description' => 'Todolog Actions Log File',
        ]) . "\n";
    }
    /**
     * ✅ NOUVEAU : Programmer le nettoyage des connexions SSE
     */
    private function scheduleCleanup(): void
    {
        if ($this->app->runningInConsole()) {
            // Nettoyer au démarrage en CLI
                app(SseConnectionManager::class)->cleanupExpiredConnections();
        }
    }
}
