<?php

// src/Services/helpers.php
if (!function_exists('sse')) {
    /**
     * Helper global pour SSE
     */
    function sse(): Activity\Todolog\Services\SseHelper
    {
        return app(Activity\Todolog\Services\SseHelper::class);
    }
}
