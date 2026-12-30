<?php

namespace Modules\HomeMonitorCore\Listeners;

use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;
use Modules\HomeMonitorCore\DataObjects\ProviderIngressEvent;
use Modules\HomeMonitorCore\Services\ProviderIngressProcessor;

final class ReceiveHomeAssistantData
{
    public function __construct(
        private readonly ProviderIngressProcessor $processor,
    ) {
    }

    public function handle(HomeAssistantDataReceivedEvent $event): void
    {
        $providerEvent = ProviderIngressEvent::fromArray($event->providerEvent);

        $this->processor->accept($providerEvent);
    }
}
