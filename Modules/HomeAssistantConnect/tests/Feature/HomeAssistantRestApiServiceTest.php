<?php

namespace Modules\HomeAssistantConnect\Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent;
use Modules\HomeAssistantConnect\Services\Rest\HomeAssistantRestApiService;
use Tests\TestCase;

class HomeAssistantRestApiServiceTest extends TestCase
{
    public function test_it_retrieves_states_and_publishes_a_snapshot_event(): void
    {
        $states = [
            [
                'entity_id' => 'sensor.parking_drinking_tank_level',
                'state' => '75',
                'attributes' => ['unit_of_measurement' => '%'],
            ],
        ];

        config()->set('homeassistantconnect.rest.enabled', true);
        config()->set('homeassistantconnect.rest.base_url', 'http://ha.example.test');
        config()->set('homeassistantconnect.rest.access_token', 'test-token');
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

    public function test_it_publishes_an_empty_snapshot_when_no_states_exist(): void
    {
        config()->set('homeassistantconnect.rest.enabled', true);
        config()->set('homeassistantconnect.rest.base_url', 'http://ha.example.test');
        config()->set('homeassistantconnect.rest.access_token', 'test-token');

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
}
