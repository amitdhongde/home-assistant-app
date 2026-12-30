<?php
use Illuminate\Support\Facades\Route;
use Modules\SystemHealth\Http\Controllers\Api\SystemHealthController;

Route::middleware(['guest', 'throttle:60,1'])
    ->prefix('system/health')
    ->name('system.health.')
    ->group(function (): void {
        Route::get('/', [SystemHealthController::class, 'index'])->name('index');
        Route::get('/{target}/history', [SystemHealthController::class, 'history'])
            ->where('target', '[a-z0-9-]+')->name('history');
        Route::get('/{target}', [SystemHealthController::class, 'show'])
            ->where('target', '[a-z0-9-]+')->name('show');
    });
