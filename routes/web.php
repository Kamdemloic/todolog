<?php

use Illuminate\Support\Facades\Route;
use Activity\Todolog\Http\Controllers\ActionStreamController;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/todolog/stream', [ActionStreamController::class, 'stream'])
        ->name('todolog.stream');

    Route::get('/todolog/ping', [ActionStreamController::class, 'ping'])
        ->name('todolog.ping');
});
