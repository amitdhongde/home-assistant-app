<?php

namespace Modules\HomeAssistantConnect\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;
use Modules\HomeAssistantConnect\Exceptions\EntityException;
use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConnectException;
use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConfigurationException;
use Modules\HomeAssistantConnect\Exceptions\UnauthorizedException;
use Modules\HomeAssistantConnect\DataObjects\Responses\Event as HomeAssistantEvent;
use Modules\HomeAssistantConnect\DataObjects\Responses\HistoryState;
use Modules\HomeAssistantConnect\DataObjects\Responses\LogbookEntry;
use Modules\HomeAssistantConnect\DataObjects\Responses\State;
use Modules\HomeAssistantConnect\Services\HomeAssistantClient;
use Modules\HomeAssistantConnect\Services\Rest\HomeAssistantRestApiService;
use Tests\TestCase;

class HomeAssistantRestApiServiceTest extends TestCase
{
    public function test_homeassistant_client_is_registered_as_a_singleton(): void
    {
        $this->assertSame(
            app(HomeAssistantClient::class),
            app(HomeAssistantClient::class),
        );
    }

    public function test_it_retrieves_states_as_data_objects_and_publishes_a_snapshot_event(): void
    {
        $states = [
            [
                'entity_id' => 'sensor.parking_water_tank_water_distance',
                'state' => '29.22',
                'attributes' => [
                    'state_class' => 'measurement',
                    'unit_of_measurement' => 'cm',
                    'device_class' => 'distance',
                ],
            ],
        ];

        $this->configureHomeAssistantRest();

        config()->set('homeassistantconnect.rest.snapshot_chunk_size', 50);
        config()->set('homeassistantconnect.account_scope', 'household-primary');

        Http::fake([
            'http://ha.example.test/api/states' => Http::response($states, 200),
        ]);
        Event::fake();

        $result = app(HomeAssistantRestApiService::class)->retrieveAndPublishStates();

        $this->assertCount(1, $result);
        $this->assertInstanceOf(State::class, $result[0]);
        $this->assertSame($states[0], $result[0]->toArray());

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'http://ha.example.test/api/states'
                && $request->hasHeader('Authorization', 'Bearer test-token');
        });

        Event::assertDispatched(
            HomeAssistantDataReceivedEvent::class,
            fn (HomeAssistantDataReceivedEvent $event): bool =>
                $event->providerEvent['providerId'] === 'home-assistant'
                && $event->providerEvent['transport'] === 'rest'
                && $event->providerEvent['messageType'] === 'states.snapshot'
                && $event->providerEvent['accountScope'] === 'household-primary'
                && $event->providerEvent['payload']['states'] === $states,
        );
    }

    public function test_it_retrieves_and_publishes_a_single_entity_state_data_object(): void
    {
        $entityId = 'sensor.parking_water_tank_water_distance';
        $state = [
            'entity_id' => $entityId,
            'state' => '29.22',
            'attributes' => [
                'state_class' => 'measurement',
                'unit_of_measurement' => 'cm',
                'device_class' => 'distance',
            ],
        ];

        $this->configureHomeAssistantRest();
        config()->set('homeassistantconnect.account_scope', 'household-primary');

        Http::fake([
            'http://ha.example.test/api/states/' . $entityId => Http::response($state, 200),
        ]);
        Event::fake();

        $result = app(HomeAssistantRestApiService::class)
            ->retrieveAndPublishState($entityId);

        $this->assertInstanceOf(State::class, $result);
        $this->assertSame($state, $result->toArray());

        Http::assertSent(function (Request $request) use ($entityId): bool {
            return $request->url() === 'http://ha.example.test/api/states/' . $entityId
                && $request->hasHeader('Authorization', 'Bearer test-token');
        });

        Event::assertDispatched(
            HomeAssistantDataReceivedEvent::class,
            fn (HomeAssistantDataReceivedEvent $event): bool =>
                $event->providerEvent['providerId'] === 'home-assistant'
                && $event->providerEvent['transport'] === 'rest'
                && $event->providerEvent['messageType'] === 'states.snapshot'
                && $event->providerEvent['accountScope'] === 'household-primary'
                && $event->providerEvent['payload']['states'] === [$state],
        );
    }

    public function test_it_retrieves_event_types_as_event_models(): void
    {
        $this->configureHomeAssistantRest();

        Http::fake([
            'http://ha.example.test/api/events' => Http::response([
                ['event' => 'state_changed', 'listener_count' => 2],
            ], 200),
        ]);

        $events = app(HomeAssistantRestApiService::class)->retrieveEvents();

        $this->assertCount(1, $events);
        $this->assertInstanceOf(HomeAssistantEvent::class, $events[0]);
        $this->assertSame('state_changed', $events[0]->eventType);
        $this->assertSame(2, $events[0]->listenerCount);
    }

    public function test_it_retrieves_history_as_entity_grouped_history_state_data_objects(): void
    {
        $this->configureHomeAssistantRest();

        Http::fake([
            'http://ha.example.test/api/history/period*' => Http::response([
                [
                    ['entity_id' => 'sensor.tank_distance', 'state' => '30.0', 'last_changed' => '2026-12-29T23:00:00+00:00'],
                    ['state' => '29.0', 'last_changed' => '2026-12-29T23:30:00+00:00'],
                ],
            ], 200),
        ]);

        $history = app(HomeAssistantRestApiService::class)->retrieveHistory(
            ['sensor.tank_distance'],
        );

        $this->assertCount(1, $history);
        $this->assertCount(2, $history[0]);
        $this->assertInstanceOf(HistoryState::class, $history[0][0]);
        $this->assertSame('sensor.tank_distance', $history[0][1]->entityId);
    }

    public function test_it_retrieves_logbook_entries_as_data_objects(): void
    {
        $this->configureHomeAssistantRest();

        Http::fake([
            'http://ha.example.test/api/logbook*' => Http::response([
                [
                    'when' => '2026-12-30T00:00:00+00:00',
                    'name' => 'Tank distance',
                    'message' => 'changed to 29.22 cm',
                    'domain' => 'sensor',
                    'entity_id' => 'sensor.tank_distance',
                ],
            ], 200),
        ]);

        $entries = app(HomeAssistantRestApiService::class)->retrieveLogbook(
            entityIds: ['sensor.tank_distance'],
        );

        $this->assertCount(1, $entries);
        $this->assertInstanceOf(LogbookEntry::class, $entries[0]);
        $this->assertSame('sensor.tank_distance', $entries[0]->entityId);
    }

    public function test_it_rejects_history_requests_without_entity_ids(): void
    {
        $this->configureHomeAssistantRest();

        $this->expectException(\InvalidArgumentException::class);

        app(HomeAssistantRestApiService::class)->retrieveHistory([]);
    }

    public function test_it_publishes_an_empty_snapshot_when_no_states_exist(): void
    {
        $this->configureHomeAssistantRest();

        Http::fake([
            'http://ha.example.test/api/states' => Http::response([], 200),
        ]);
        Event::fake();

        app(HomeAssistantRestApiService::class)->retrieveAndPublishStates();

        Event::assertDispatched(
            HomeAssistantDataReceivedEvent::class,
            fn (HomeAssistantDataReceivedEvent $event): bool =>
                $event->providerEvent['messageType'] === 'states.snapshot'
                && $event->providerEvent['payload']['states'] === [],
        );
    }

    public function test_it_maps_http_400_to_entity_exception(): void
    {
        $this->configureHomeAssistantRest();

        Http::fake([
            'http://ha.example.test/api/states' => Http::response(
                ['message' => 'Invalid entity request.'],
                400,
            ),
        ]);

        try {
            app(HomeAssistantRestApiService::class)->retrieveStates();
            $this->fail('Expected an EntityException to be thrown.');
        } catch (EntityException $exception) {
            $this->assertSame(400, $exception->getStatusCode());
            $this->assertSame('Invalid entity request.', $exception->getMessage());
        }
    }

    public function test_it_maps_http_401_to_unauthorized_exception(): void
    {
        $this->configureHomeAssistantRest();

        Http::fake([
            'http://ha.example.test/api/states' => Http::response(
                ['message' => 'Invalid access token.'],
                401,
            ),
        ]);

        try {
            app(HomeAssistantRestApiService::class)->retrieveStates();
            $this->fail('Expected an UnauthorizedException to be thrown.');
        } catch (UnauthorizedException $exception) {
            $this->assertSame(401, $exception->getStatusCode());
            $this->assertSame('Invalid access token.', $exception->getMessage());
        }
    }

    public function test_it_uses_received_http_status_for_other_errors(): void
    {
        $this->configureHomeAssistantRest();

        Http::fake([
            'http://ha.example.test/api/states' => Http::response(
                ['message' => 'Home Assistant is unavailable.'],
                503,
            ),
        ]);

        try {
            app(HomeAssistantRestApiService::class)->retrieveStates();
            $this->fail('Expected a HomeAssistantConnectException to be thrown.');
        } catch (HomeAssistantConnectException $exception) {
            $this->assertSame(503, $exception->getStatusCode());
            $this->assertSame('Home Assistant is unavailable.', $exception->getMessage());
        }
    }

    public function test_it_throws_configuration_exception_when_base_url_is_missing(): void
    {
        config()->set('homeassistantconnect.rest.enabled', true);
        config()->set('homeassistantconnect.rest.base_url', '');
        config()->set('homeassistantconnect.rest.access_token', 'test-token');

        try {
            app(HomeAssistantClient::class)->get('/api/states');
            $this->fail('Expected a HomeAssistantConfigurationException to be thrown.');
        } catch (HomeAssistantConfigurationException $exception) {
            $this->assertSame(500, $exception->getStatusCode());
            $this->assertSame(
                'Home Assistant REST base URL and access token must be configured.',
                $exception->getMessage(),
            );
        }
    }

    public function test_it_throws_unauthorized_exception_when_rest_transport_is_disabled(): void
    {
        config()->set('homeassistantconnect.rest.enabled', false);

        try {
            app(HomeAssistantClient::class)->get('/api/states');
            $this->fail('Expected an UnauthorizedException to be thrown.');
        } catch (UnauthorizedException $exception) {
            $this->assertSame(401, $exception->getStatusCode());
            $this->assertSame(
                'The Home Assistant REST transport is disabled.',
                $exception->getMessage(),
            );
        }
    }

    private function configureHomeAssistantRest(): void
    {
        config()->set('homeassistantconnect.rest.enabled', true);
        config()->set('homeassistantconnect.rest.base_url', 'http://ha.example.test');
        config()->set('homeassistantconnect.rest.access_token', 'test-token');
    }
}
