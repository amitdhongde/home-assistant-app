<?php

namespace Modules\HomeAssistantConnect\Providers;

use Modules\HomeAssistantConnect\Services\HomeAssistantClient;
use Modules\HomeAssistantConnect\Services\Mqtt\HomeAssistantMqttClient;
use Modules\HomeAssistantConnect\Services\Mqtt\HomeAssistantMqttMessageHandler;
use Modules\HomeAssistantConnect\Services\WebSocket\HomeAssistantWebSocketClient;
use Modules\HomeAssistantConnect\Services\WebSocket\HomeAssistantWebSocketMessageHandler;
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

        // Register singleton instances for Home Assistant clients.
        $this->registerSingletonClients();
    }

    private function registerSingletonClients(): void
    {
        $this->app->singleton(
            HomeAssistantClient::class,
            fn ($app): HomeAssistantClient => new HomeAssistantClient(
                $app['config']->get('homeassistantconnect.rest', []),
            ),
        );

        $this->app->singleton(
            HomeAssistantMqttClient::class,
            fn ($app): HomeAssistantMqttClient => new HomeAssistantMqttClient(
                $app['config']->get('homeassistantconnect.mqtt', []),
                $app->make(HomeAssistantMqttMessageHandler::class),
            ),
        );

        $this->app->singleton(
            HomeAssistantWebSocketClient::class,
            fn ($app): HomeAssistantWebSocketClient => new HomeAssistantWebSocketClient(
                $app['config']->get('homeassistantconnect.websocket', []),
                $app->make(HomeAssistantWebSocketMessageHandler::class),
            ),
        );
    }
}
