<?php

namespace Modules\HomeAssistantConnect\Tests\Unit;

use Illuminate\Support\Facades\Event;
use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;
use Modules\HomeAssistantConnect\Services\Mqtt\HomeAssistantMqttMessageHandler;
use Modules\HomeAssistantConnect\Services\Sqs\HomeAssistantSqsListener;
use Modules\HomeAssistantConnect\Services\WebSocket\HomeAssistantWebSocketMessageHandler;
use Tests\TestCase;

class HomeAssistantTransportHandlersTest extends TestCase
{
    public function test_websocket_messages_are_published_without_using_subscription_id_as_event_id(): void
    {
        Event::fake();

        app(HomeAssistantWebSocketMessageHandler::class)->handle([
            'id' => 14,
            'type' => 'event',
            'event' => [
                'event_type' => 'state_changed',
                'time_fired' => '2026-12-29T10:00:00+00:00',
                'data' => ['entity_id' => 'sensor.parking_drinking_tank_level'],
            ],
        ]);

        Event::assertDispatched(
            HomeAssistantDataReceivedEvent::class,
            fn (HomeAssistantDataReceivedEvent $event): bool =>
                $event->providerEvent['transport'] === 'websocket'
                && $event->providerEvent['messageType'] === 'state_changed'
                && $event->providerEvent['externalId'] === 'sensor.parking_drinking_tank_level'
                && $event->providerEvent['eventId'] === null
                && $event->providerEvent['observedAt'] === '2026-12-29T10:00:00+00:00',
        );
    }

    public function test_mqtt_messages_are_published_with_their_topic_and_message_id(): void
    {
        Event::fake();

        app(HomeAssistantMqttMessageHandler::class)->handle(
            'home/tanks/parking_drinking/state',
            '{"level_percent":75}',
            'mqtt-message-123',
        );

        Event::assertDispatched(
            HomeAssistantDataReceivedEvent::class,
            fn (HomeAssistantDataReceivedEvent $event): bool =>
                $event->providerEvent['transport'] === 'mqtt'
                && $event->providerEvent['eventId'] === 'mqtt-message-123'
                && $event->providerEvent['payload']['topic'] === 'home/tanks/parking_drinking/state',
        );
    }

    public function test_sqs_messages_are_published_with_the_sqs_message_id(): void
    {
        Event::fake();

        app(HomeAssistantSqsListener::class)->handle(
            '{"entity_id":"sensor.parking_drinking_tank_level","state":"75"}',
            'sqs-message-456',
        );

        Event::assertDispatched(
            HomeAssistantDataReceivedEvent::class,
            fn (HomeAssistantDataReceivedEvent $event): bool =>
                $event->providerEvent['transport'] === 'sqs'
                && $event->providerEvent['messageType'] === 'sqs.message'
                && $event->providerEvent['eventId'] === 'sqs-message-456',
        );
    }
}
