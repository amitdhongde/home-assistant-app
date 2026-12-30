<?php

namespace Modules\HomeMonitorCore\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;
use Modules\HomeMonitorCore\Events\ProviderIngressAcceptedEvent;
use Modules\HomeMonitorCore\DataObjects\ProviderIngressEvent;
use Tests\TestCase;

class ProviderIngressProcessingTest extends TestCase
{
    public function test_home_assistant_ingress_is_converted_and_accepted_by_the_core(): void
    {
        Event::fake([ProviderIngressAcceptedEvent::class]);

        event(new HomeAssistantDataReceivedEvent([
            'schemaVersion' => '0.1.0',
            'providerId' => 'home-assistant',
            'transport' => 'rest',
            'messageType' => 'states.snapshot',
            'accountScope' => 'household-primary',
            'externalId' => null,
            'eventId' => null,
            'observedAt' => null,
            'receivedAt' => '2026-12-30T00:00:01+00:00',
            'payload' => [
                'states' => [[
                    'entity_id' => 'sensor.parking_water_tank_water_distance',
                    'state' => '29.22',
                    'attributes' => ['unit_of_measurement' => 'cm'],
                ]],
            ],
        ]));

        Event::assertDispatched(
            ProviderIngressAcceptedEvent::class,
            static fn (ProviderIngressAcceptedEvent $event): bool =>
                $event->providerEvent instanceof ProviderIngressEvent
                && $event->providerEvent->providerId === 'home-assistant'
                && $event->providerEvent->transport === 'rest'
                && $event->providerEvent->payload['states'][0]['entity_id']
                    === 'sensor.parking_water_tank_water_distance',
        );
    }
}
