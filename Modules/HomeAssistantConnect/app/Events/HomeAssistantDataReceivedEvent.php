<?php

namespace Modules\HomeAssistantConnect\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Published when HomeAssistantConnect receives provider data.
 *
 * The envelope records the transport but contains no canonical monitoring
 * decisions. Consumers interpret the payload in their own module.
 */
final class HomeAssistantDataReceivedEvent
{
    use Dispatchable;

    /**
     * @param array{
     *     schemaVersion: string,
     *     providerId: string,
     *     transport: string,
     *     messageType: string,
     *     accountScope: string|null,
     *     externalId: string|null,
     *     eventId: string|null,
     *     observedAt: string|null,
     *     receivedAt: string,
     *     payload: array<string, mixed>
     * } $providerEvent
     */
    public function __construct(
        public readonly array $providerEvent,
    ) {
    }
}
