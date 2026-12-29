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

    public function test_it_retrieves_states_and_publishes_a_snapshot_event(): void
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

        $this->assertSame($states, $result);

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

    public function test_it_retrieves_and_publishes_a_single_entity_state(): void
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

        $this->assertSame($state, $result);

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
