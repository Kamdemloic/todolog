<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Todolog Configuration
    |--------------------------------------------------------------------------
    */

    // Chemin du fichier de log
    'log_path' => storage_path('logs/todolog_actions.log'),

    // Rotation des logs
    'max_log_size' => 10 * 1024 * 1024, // 10MB
    'keep_logs' => 5,

    /*
    |--------------------------------------------------------------------------
    | Broadcasting Configuration
    |--------------------------------------------------------------------------
    */
    'broadcasting' => [
        // Activer/désactiver les notifications
        'enabled' => env('TODOLOG_BROADCAST_ENABLED', true),

        // Mode de diffusion : 'all', 'exclude_actor', 'by_role'
        'mode' => env('TODOLOG_BROADCAST_MODE', 'exclude_actor'),

        // Rôles cibles (si mode = 'by_role')
        'target_roles' => ['admin', 'moderator', 'manager'],

        // Modèles exclus du broadcasting
        'excluded_models' => [
            'AuditLog',
            'Session',
            'Cache',
            'Queue',
            'UserToken',
            'ActivityLog',
            'PersonalAccessToken',
        ],

        // Actions exclues du broadcasting
        'excluded_actions' => [
            // Ajouter des actions spécifiques si nécessaire
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Toast Notifications
    |--------------------------------------------------------------------------
    */
    'toast' => [
        // Position du toast : 'top-left', 'top-right', 'bottom-left', 'bottom-right'
        'position' => env('TODOLOG_TOAST_POSITION', 'bottom-left'),

        // Durée d'affichage en millisecondes
        'duration' => env('TODOLOG_TOAST_DURATION', 5000),

        // Styles des toasts par action
        'styles' => [
            'created' => [
                'type' => 'success',
                'icon' => '✅',
                'color' => 'green',
            ],
            'updated' => [
                'type' => 'info',
                'icon' => '📝',
                'color' => 'blue',
            ],
            'deleted' => [
                'type' => 'warning',
                'icon' => '🗑️',
                'color' => 'orange',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SSE Configuration
    |--------------------------------------------------------------------------
    */
    'sse' => [
        // Route pour le stream SSE
        'route' => '/todolog/stream',

        // Middleware appliqué au stream
        'middleware' => ['web', 'auth'],

        // Heartbeat interval (secondes)
        'heartbeat_interval' => 30,

        // TTL des connexions (secondes)
        'connection_ttl' => 3600,
    ],
];
