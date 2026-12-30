<?php

namespace Modules\SystemHealth\Tests\Feature;

use Modules\SystemHealth\Contracts\MqttBrokerProbe;
use Modules\SystemHealth\Services\Checks\MosquittoHealthCheck;
use Tests\TestCase;

class MosquittoHealthCheckTest extends TestCase
{
    public function test_mosquitto_is_online_when_publish_subscribe_round_trip_succeeds(): void
    {
        config()->set('systemhealth.mosquitto', [
            'host' => 'mqtt.example.test',
            'port' => 1883,
            'username' => 'health-check',
            'password' => 'secret',
            'client_id_prefix' => 'test-health-',
            'health_topic' => 'home-monitoring/healthcheck',
            'qos' => 1,
            'connect_timeout_seconds' => 2,
            'use_tls' => false,
        ]);
        config()->set('systemhealth.docker.api_url', '');

        $probe = $this->createMock(MqttBrokerProbe::class);
        $probe->expects($this->once())->method('roundTrip');
        app()->instance(MqttBrokerProbe::class, $probe);

        $result = app(MosquittoHealthCheck::class)->check();

        $this->assertSame('online', $result->status->value);
        $this->assertSame('online', $result->checks['mqtt']['status']);
    }

    public function test_mosquitto_is_unknown_when_required_mqtt_settings_are_missing(): void
    {
        config()->set('systemhealth.mosquitto.host', '');
        config()->set('systemhealth.docker.api_url', '');

        $probe = $this->createMock(MqttBrokerProbe::class);
        $probe->expects($this->never())->method('roundTrip');
        app()->instance(MqttBrokerProbe::class, $probe);

        $result = app(MosquittoHealthCheck::class)->check();

        $this->assertSame('unknown', $result->status->value);
    }
}
