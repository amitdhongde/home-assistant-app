<?php

namespace Modules\HomeMonitorCore\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;
use Modules\HomeMonitorCore\Listeners\ReceiveHomeAssistantData;

class EventServiceProvider extends ServiceProvider
{
    /**
     * HomeMonitorCore consumes provider-ingress events published by connectors.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        HomeAssistantDataReceivedEvent::class => [
            ReceiveHomeAssistantData::class,
        ],
    ];

    protected function configureEmailVerification(): void
    {
    }
}
