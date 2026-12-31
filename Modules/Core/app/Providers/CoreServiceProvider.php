<?php

namespace Modules\Core\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class CoreServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Core';

    protected string $nameLower = 'core';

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
