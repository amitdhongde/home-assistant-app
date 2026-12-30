<?php
namespace Modules\SystemHealth\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class SystemHealthRouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            Route::middleware('web')
                ->prefix('api')
                ->name('api.')
                ->group(module_path('SystemHealth', 'routes/api.php'));
        }
    }
}
