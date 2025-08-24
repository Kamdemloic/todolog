<?php

if (!function_exists('todolog_sse')) {
    function todolog_sse(): \Activity\Todolog\Services\SseHelper
    {
        return app(\Activity\Todolog\Services\SseHelper::class);
    }
}
