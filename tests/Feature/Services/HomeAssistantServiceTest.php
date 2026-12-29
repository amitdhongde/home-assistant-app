<?php

use App\Services\HomeAssistantService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('returns normalized entity snapshots using the configured bearer token', function () {
    config([
        'services.home_assistant.url' => 'http://homeassistant.test:8123',
        'services.home_assistant.token' => 'test-long-lived-token',
    ]);

    Http::preventStrayRequests();

    Http::fake([
        'http://homeassistant.test:8123/api/states' => Http::response([
            [
                'entity_id' => 'sensor.parking_drinking_water_level',
                'state' => '75.0',
                'attributes' => [
                    'friendly_name' => 'Parking Drinking Water Level',
                    'unit_of_measurement' => '%',
                ],
                'last_changed' => '2026-12-28T10:00:00+00:00',
                'last_updated' => '2026-12-28T10:00:00+00:00',
                'last_reported' => '2026-12-28T10:01:00+00:00',
            ],
        ]),
    ]);

    $states = app(HomeAssistantService::class)->getEntityStates();

    expect($states)->toHaveCount(1)
        ->and($states[0])->toMatchArray([
            'provider_id' => 'home-assistant',
            'external_id' => 'sensor.parking_drinking_water_level',
            'state' => '75.0',
            'observed_at' => null,
            'provider_reported_at' => '2026-12-28T10:01:00+00:00',
            'timestamps' => [
                'last_changed' => '2026-12-28T10:00:00+00:00',
                'last_updated' => '2026-12-28T10:00:00+00:00',
                'last_reported' => '2026-12-28T10:01:00+00:00',
            ],
        ])
        ->and($states[0]['attributes']['unit_of_measurement'])->toBe('%')
        ->and($states[0]['received_at'])->toBeString();

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://homeassistant.test:8123/api/states'
        && $request->hasHeader('Authorization', 'Bearer test-long-lived-token'));
});

it('returns one entity snapshot from its entity id', function () {
    config([
        'services.home_assistant.url' => 'http://homeassistant.test:8123',
        'services.home_assistant.token' => 'test-long-lived-token',
    ]);

    Http::preventStrayRequests();

    Http::fake([
        'http://homeassistant.test:8123/api/states/sensor.outdoor_temperature' => Http::response([
            'entity_id' => 'sensor.outdoor_temperature',
            'state' => '28.4',
            'attributes' => ['unit_of_measurement' => '°C'],
            'last_updated' => '2026-12-28T10:00:00+00:00',
        ]),
    ]);

    $state = app(HomeAssistantService::class)->getEntityState('sensor.outdoor_temperature');

    expect($state)->toMatchArray([
        'provider_id' => 'home-assistant',
        'external_id' => 'sensor.outdoor_temperature',
        'state' => '28.4',
        'observed_at' => null,
        'provider_reported_at' => '2026-12-28T10:00:00+00:00',
    ]);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'http://homeassistant.test:8123/api/states/sensor.outdoor_temperature'
        && $request->hasHeader('Authorization', 'Bearer test-long-lived-token'));
});

it('reports a connected provider when the Home Assistant API responds', function () {
    config([
        'services.home_assistant.url' => 'http://homeassistant.test:8123',
        'services.home_assistant.token' => 'test-long-lived-token',
    ]);

    Http::preventStrayRequests();

    Http::fake([
        'http://homeassistant.test:8123/api/' => Http::response([
            'message' => 'API running.',
        ]),
    ]);

    $health = app(HomeAssistantService::class)->healthCheck();

    expect($health)->toMatchArray([
        'provider_id' => 'home-assistant',
        'connection_status' => 'connected',
        'error_code' => null,
        'http_status' => null,
    ]);
});

it('reports an unknown provider status when Home Assistant is not configured', function () {
    config([
        'services.home_assistant.url' => null,
        'services.home_assistant.token' => null,
    ]);

    Http::preventStrayRequests();

    $health = app(HomeAssistantService::class)->healthCheck();

    expect($health)->toMatchArray([
        'connection_status' => 'unknown',
        'error_code' => 'not_configured',
    ]);
});

it('reports degraded connectivity when the Home Assistant token is rejected', function () {
    config([
        'services.home_assistant.url' => 'http://homeassistant.test:8123',
        'services.home_assistant.token' => 'invalid-token',
    ]);

    Http::preventStrayRequests();

    Http::fake([
        'http://homeassistant.test:8123/api/' => Http::response([], 401),
    ]);

    $health = app(HomeAssistantService::class)->healthCheck();

    expect($health)->toMatchArray([
        'connection_status' => 'degraded',
        'error_code' => 'authentication_failed',
        'http_status' => 401,
    ]);
});

it('reports a disconnected provider when the Home Assistant host cannot be reached', function () {
    config([
        'services.home_assistant.url' => 'http://homeassistant.test:8123',
        'services.home_assistant.token' => 'test-long-lived-token',
    ]);

    Http::preventStrayRequests();

    Http::fake([
        'http://homeassistant.test:8123/api/' => Http::failedConnection(),
    ]);

    $health = app(HomeAssistantService::class)->healthCheck();

    expect($health)->toMatchArray([
        'connection_status' => 'disconnected',
        'error_code' => 'connection_failed',
    ]);
});

it('reports degraded connectivity when Home Assistant returns an unexpected health response', function () {
    config([
        'services.home_assistant.url' => 'http://homeassistant.test:8123',
        'services.home_assistant.token' => 'test-long-lived-token',
    ]);

    Http::preventStrayRequests();

    Http::fake([
        'http://homeassistant.test:8123/api/' => Http::response('<html>Not Home Assistant</html>', 200),
    ]);

    $health = app(HomeAssistantService::class)->healthCheck();

    expect($health)->toMatchArray([
        'connection_status' => 'degraded',
        'error_code' => 'invalid_response',
    ]);
});
