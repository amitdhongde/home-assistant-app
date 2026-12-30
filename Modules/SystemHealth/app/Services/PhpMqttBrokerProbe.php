<?php

namespace Modules\SystemHealth\Services;

use Illuminate\Support\Str;
use Modules\SystemHealth\Contracts\MqttBrokerProbe;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Mqtt3Client;
use PhpMqtt\Client\Mqtt3ProtocolVersion;

final class PhpMqttBrokerProbe implements MqttBrokerProbe
{
    /**
     * @param array<string, mixed> $configuration
     */
    public function connect(array $configuration): void
    {
        $clientIdPrefix = trim((string) ($configuration['client_id_prefix'] ?? 'home-health-'));
        $clientId = ($clientIdPrefix !== '' ? $clientIdPrefix : 'home-health-').Str::uuid()->toString();

        $client = new Mqtt3Client(
            (string) $configuration['host'],
            (int) ($configuration['port'] ?? 1883),
            $clientId,
            Mqtt3ProtocolVersion::MQTT_3_1_1,
        );

        $settings = (new ConnectionSettings())
            ->setConnectTimeout(max(1, (int) ($configuration['connect_timeout_seconds'] ?? 5)))
            ->setKeepAliveInterval(10)
            ->setUseTls((bool) ($configuration['use_tls'] ?? false));

        if (isset($configuration['username']) && $configuration['username'] !== '') {
            $settings = $settings->setUsername((string) $configuration['username']);
        }

        if (isset($configuration['password']) && $configuration['password'] !== '') {
            $settings = $settings->setPassword((string) $configuration['password']);
        }

        $client->connect($settings, true);

        if ($client->isConnected()) {
            $client->disconnect();
        }
    }
}
