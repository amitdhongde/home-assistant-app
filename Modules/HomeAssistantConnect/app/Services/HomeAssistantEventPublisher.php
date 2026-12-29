<?php

namespace Modules\HomeAssistantConnect\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Illuminate\Support\Facades\Event;
use Modules\HomeAssistantConnect\Enums\HomeAssistantTransport;
use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;

final class HomeAssistantEventPublisher
{
    /**
     * Publish a source envelope for data received from Home Assistant.
     *
     * Canonical device identity, capabilities, measurement quality and source
     * authority are interpreted downstream by HomeMonitoringCore.
     *
     * @param array<string, mixed> $payload
     */
    public function publish(
        HomeAssistantTransport $transport,
        string $messageType,
        array $payload,
        ?string $externalId = null,
        ?string $eventId = null,
        ?string $observedAt = null,
    ): HomeAssistantDataReceivedEvent {
        if (trim($messageType) === '') {
            throw new InvalidArgumentException('The Home Assistant message type cannot be empty.');
        }

        $providerEvent = [
            'schemaVersion' => '0.1.0',
            'providerId' => 'home-assistant',
            'transport' => $transport->value,
            'messageType' => $messageType,
            'accountScope' => config('homeassistantconnect.account_scope'),
            'externalId' => $externalId,
            'eventId' => $eventId,
            'observedAt' => $observedAt,
            'receivedAt' => CarbonImmutable::now('UTC')->toIso8601String(),
            'payload' => $payload,
        ];

        $event = new HomeAssistantDataReceivedEvent($providerEvent);

        Event::dispatch($event);

        return $event;
    }
}
