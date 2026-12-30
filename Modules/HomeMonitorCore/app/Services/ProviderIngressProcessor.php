<?php

namespace Modules\HomeMonitorCore\Services;

use Illuminate\Support\Facades\Event;
use Modules\HomeMonitorCore\Events\ProviderIngressAcceptedEvent;
use Modules\HomeMonitorCore\DataObjects\ProviderIngressEvent;

final class ProviderIngressProcessor
{
    /**
     * Accept the source envelope and publish a typed ingress event.
     *
     * Canonical device mapping, measurement validation, source resolution and
     * persistence intentionally happen in later processing stages.
     */
    public function accept(ProviderIngressEvent $providerEvent): ProviderIngressAcceptedEvent
    {
        $acceptedEvent = new ProviderIngressAcceptedEvent($providerEvent);

        Event::dispatch($acceptedEvent);

        return $acceptedEvent;
    }
}
