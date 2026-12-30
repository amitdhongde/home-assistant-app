<?php

namespace Modules\HomeAssistantConnect\Tests\Unit;

use InvalidArgumentException;
use Modules\HomeAssistantConnect\DataObjects\Responses\Entity;
use Modules\HomeAssistantConnect\DataObjects\Responses\Event;
use Modules\HomeAssistantConnect\DataObjects\Responses\HistoryState;
use Modules\HomeAssistantConnect\DataObjects\Responses\LogbookEntry;
use Modules\HomeAssistantConnect\DataObjects\Responses\Sensor;
use Modules\HomeAssistantConnect\DataObjects\Responses\State;
use PHPUnit\Framework\TestCase;

class HomeAssistantResponseDataObjectsTest extends TestCase
{
    public function test_it_maps_display_registry_entries_to_entity_and_sensor_data objects(): void
    {
        $data objects = Entity::mapDisplayRegistryResponse([
            'result' => [
                'entity_categories' => ['0' => 'diagnostic'],
                'entities' => [
                    ['ei' => 'light.living_room', 'pl' => 'hue', 'lb' => [], 'en' => 'Ceiling'],
                    ['ei' => 'sensor.living_room_signal', 'pl' => 'esphome', 'lb' => [], 'dp' => 2, 'ec' => 0],
                ],
            ],
        ]);

        self::assertCount(2, $data objects);
        self::assertInstanceOf(Entity::class, $data objects[0]);
        self::assertNotInstanceOf(Sensor::class, $data objects[0]);
        self::assertInstanceOf(Sensor::class, $data objects[1]);
        self::assertSame(2, $data objects[1]->displayPrecision);
        self::assertSame('diagnostic', $data objects[1]->entityCategory);
        self::assertSame('sensor.living_room_signal', $data objects[1]->entityId);
    }

    public function test_it_maps_a_current_state_and_preserves_the_original_response(): void
    {
        $payload = [
            'entity_id' => 'sensor.tank_distance',
            'state' => '29.22',
            'attributes' => ['unit_of_measurement' => 'cm', 'device_class' => 'distance'],
            'last_changed' => '2026-12-30T00:00:00+00:00',
            'last_updated' => '2026-12-30T00:00:00+00:00',
        ];

        $state = State::fromArray($payload);

        self::assertSame('sensor.tank_distance', $state->entityId);
        self::assertSame('29.22', $state->state);
        self::assertSame('cm', $state->attributes['unit_of_measurement']);
        self::assertSame($payload, $state->toArray());
    }

    public function test_it_maps_websocket_events_and_rest_event_type_rows(): void
    {
        $websocketEvent = Event::fromArray([
            'id' => 4,
            'type' => 'event',
            'event' => [
                'event_type' => 'state_changed',
                'data' => ['entity_id' => 'sensor.tank_distance'],
                'origin' => 'LOCAL',
                'time_fired' => '2026-12-30T00:00:00+00:00',
                'context' => ['id' => 'context-id'],
            ],
        ]);

        $eventType = Event::fromArray([
            'event' => 'state_changed',
            'listener_count' => 3,
        ]);

        self::assertSame('state_changed', $websocketEvent->eventType);
        self::assertSame('sensor.tank_distance', $websocketEvent->data['entity_id']);
        self::assertSame(4, $websocketEvent->subscriptionId);
        self::assertSame('state_changed', $eventType->eventType);
        self::assertSame(3, $eventType->listenerCount);
    }

    public function test_it_maps_history_states_with_the_parent_entity_fallback(): void
    {
        $history = HistoryState::fromArray([
            'state' => '28.10',
            'last_changed' => '2026-12-29T23:59:00+00:00',
        ], 'sensor.tank_distance');

        self::assertSame('sensor.tank_distance', $history->entityId);
        self::assertSame('28.10', $history->state);
    }

    public function test_it_maps_logbook_entries_and_retains_additional_fields(): void
    {
        $payload = [
            'when' => '2026-12-30T00:00:00+00:00',
            'name' => 'Tank distance',
            'message' => 'changed to 29.22 cm',
            'domain' => 'sensor',
            'entity_id' => 'sensor.tank_distance',
            'context_id' => 'context-id',
            'custom_field' => 'preserved',
        ];

        $entry = LogbookEntry::fromArray($payload);

        self::assertSame('sensor.tank_distance', $entry->entityId);
        self::assertSame('changed to 29.22 cm', $entry->message);
        self::assertSame($payload, $entry->toArray());
    }

    public function test_it_rejects_a_state_without_an_entity_id(): void
    {
        $this->expectException(InvalidArgumentException::class);

        State::fromArray(['state' => 'on']);
    }
}
