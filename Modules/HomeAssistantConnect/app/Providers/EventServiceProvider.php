<?php

namespace Modules\HomeAssistantConnect\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * HomeAssistantConnect publishes events for other modules to consume.
     * Consumers register their listeners in their own module provider.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [];

    /**
     * Avoid registering Laravel's default email verification listener again.
     */
    protected function configureEmailVerification(): void
    {
    }
}
