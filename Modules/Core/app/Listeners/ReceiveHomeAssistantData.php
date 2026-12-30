<?php

namespace Modules\Core\Listeners;

use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;
use Modules\Core\DataObjects\ProviderIngressEvent;
use Modules\Core\Services\ProviderIngressProcessor;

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
