<?php

namespace Modules\HomeMonitorCore\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\HomeMonitorCore\DataObjects\ProviderIngressEvent;

/**
 * Published after an ingress envelope has been parsed into its typed data object.
 */
final class ProviderIngressAcceptedEvent
{
    use Dispatchable;

    public function __construct(
        public readonly ProviderIngressEvent $providerEvent,
    ) {
    }
}
