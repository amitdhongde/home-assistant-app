<?php

namespace Modules\HomeAssistantConnect\Providers;

use Modules\HomeAssistantConnect\Services\HomeAssistantClient;
use Nwidart\Modules\Support\ModuleServiceProvider;

class HomeAssistantConnectServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'HomeAssistantConnect';

    protected string $nameLower = 'homeassistantconnect';

    /**
     * No route provider is registered: this module is service-only.
     *
     * @var array<int, class-string>
     */
    protected array $providers = [
        EventServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(
            HomeAssistantClient::class,
            fn ($app): HomeAssistantClient => new HomeAssistantClient(
                $app['config']->get('homeassistantconnect.rest', []),
            ),
        );
    }
}
