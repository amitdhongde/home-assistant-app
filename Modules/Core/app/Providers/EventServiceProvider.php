<?php

namespace Modules\Core\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;
use Modules\Core\Listeners\ReceiveHomeAssistantData;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Core consumes provider-ingress events published by connectors.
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
