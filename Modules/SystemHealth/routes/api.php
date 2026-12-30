<?php

use Illuminate\Support\Facades\Route;
use Modules\SystemHealth\Http\Controllers\Api\SystemHealthController;

Route::middleware('throttle:60,1')
    ->prefix('system/health')
    ->name('system.health.')
    ->group(function (): void {
        Route::get('/', [SystemHealthController::class, 'index'])->name('index');
        Route::get('/{target}', [SystemHealthController::class, 'show'])
            ->where('target', '[a-z0-9-]+')
            ->name('show');
    });
