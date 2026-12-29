<?php

namespace Modules\HomeAssistantConnect\Tests\Feature;

use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConfigurationException;
use Modules\HomeAssistantConnect\Exceptions\UnauthorizedException;
use Modules\HomeAssistantConnect\Services\Mqtt\HomeAssistantMqttClient;
use Modules\HomeAssistantConnect\Services\WebSocket\HomeAssistantWebSocketClient;
use Tests\TestCase;

class HomeAssistantTransportClientTest extends TestCase
{
    public function test_mqtt_and_websocket_clients_are_registered_as_singletons(): void
    {
        $this->assertSame(
            app(HomeAssistantMqttClient::class),
            app(HomeAssistantMqttClient::class),
        );

        $this->assertSame(
            app(HomeAssistantWebSocketClient::class),
            app(HomeAssistantWebSocketClient::class),
        );
    }

    public function test_mqtt_client_uses_the_injected_configuration(): void
    {
        config()->set('homeassistantconnect.mqtt', [
            'enabled' => true,
            'host' => '',
            'port' => 1883,
            'client_id' => 'test-client',
            'topics' => ['home/tanks/#'],
            'qos' => 1,
        ]);

        try {
            app(HomeAssistantMqttClient::class)->connect();
            $this->fail('Expected a HomeAssistantConfigurationException to be thrown.');
        } catch (HomeAssistantConfigurationException $exception) {
            $this->assertSame(500, $exception->getStatusCode());
            $this->assertSame(
                'Home Assistant MQTT host, port and client ID must be configured correctly.',
                $exception->getMessage(),
            );
        }
    }

    public function test_websocket_client_uses_the_injected_configuration(): void
    {
        config()->set('homeassistantconnect.websocket', [
            'enabled' => true,
            'url' => '',
            'access_token' => 'test-token',
            'connect_timeout_seconds' => 5,
            'verify_ssl' => true,
            'reconnect_delay_seconds' => 3,
        ]);

        try {
            app(HomeAssistantWebSocketClient::class)->connect();
            $this->fail('Expected a HomeAssistantConfigurationException to be thrown.');
        } catch (HomeAssistantConfigurationException $exception) {
            $this->assertSame(500, $exception->getStatusCode());
            $this->assertSame(
                'Home Assistant WebSocket URL and access token must be configured.',
                $exception->getMessage(),
            );
        }
    }

    public function test_disabled_mqtt_transport_throws_unauthorized_exception(): void
    {
        config()->set('homeassistantconnect.mqtt.enabled', false);

        try {
            app(HomeAssistantMqttClient::class)->connect();
            $this->fail('Expected an UnauthorizedException to be thrown.');
        } catch (UnauthorizedException $exception) {
            $this->assertSame(401, $exception->getStatusCode());
            $this->assertSame(
                'The Home Assistant MQTT transport is disabled.',
                $exception->getMessage(),
            );
        }
    }

    public function test_disabled_websocket_transport_throws_unauthorized_exception(): void
    {
        config()->set('homeassistantconnect.websocket.enabled', false);

        try {
            app(HomeAssistantWebSocketClient::class)->connect();
            $this->fail('Expected an UnauthorizedException to be thrown.');
        } catch (UnauthorizedException $exception) {
            $this->assertSame(401, $exception->getStatusCode());
            $this->assertSame(
                'The Home Assistant WebSocket transport is disabled.',
                $exception->getMessage(),
            );
        }
    }
}
