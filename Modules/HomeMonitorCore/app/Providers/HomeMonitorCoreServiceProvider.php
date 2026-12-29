<?php

namespace Modules\HomeMonitorCore\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class HomeMonitorCoreServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'HomeMonitorCore';

    protected string $nameLower = 'homemonitorcore';

    /**
     * This is a service-only module; it registers an ingress event consumer
     * and deliberately has no HTTP controllers or routes.
     *
     * @var array<int, class-string>
     */
    protected array $providers = [
        EventServiceProvider::class,
    ];
}
