<?php

namespace Modules\SystemHealth\Services;

use Illuminate\Support\Str;
use Modules\SystemHealth\Contracts\MqttBrokerProbe;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Mqtt3Client;
use PhpMqtt\Client\Mqtt3ProtocolVersion;
use RuntimeException;
use Throwable;

final class PhpMqttBrokerProbe implements MqttBrokerProbe
{
    /** @param array<string, mixed> $configuration */
    public function roundTrip(array $configuration): void
    {
        $host = trim((string) ($configuration['host'] ?? ''));
        $port = (int) ($configuration['port'] ?? 1883);
        $topic = trim((string) ($configuration['health_topic'] ?? ''));
        $timeout = max(1, min(15, (int) ($configuration['connect_timeout_seconds'] ?? 5)));
        $qos = max(0, min(2, (int) ($configuration['qos'] ?? 1)));

        if ($host === '' || $topic === '' || $port < 1 || $port > 65535) {
            throw new RuntimeException('MQTT health-check connection details are incomplete.');
        }

        $prefix = trim((string) ($configuration['client_id_prefix'] ?? 'home-health-')) ?: 'home-health-';
        $client = null;
        $nonce = Str::random(48);
        $received = false;

        $settings = (new ConnectionSettings())
            ->setConnectTimeout($timeout)
            ->setKeepAliveInterval(max(5, $timeout))
            ->setUseTls((bool) ($configuration['use_tls'] ?? false));

        if (! empty($configuration['username'])) {
            $settings->setUsername((string) $configuration['username']);
        }

        if (! empty($configuration['password'])) {
            $settings->setPassword((string) $configuration['password']);
        }

        try {
            $client = new Mqtt3Client(
                $host,
                $port,
                $prefix.Str::uuid()->toString(),
                Mqtt3ProtocolVersion::MQTT_3_1_1,
            );

            $client->connect($settings, true);

            // MQTT 3.1.1 routes a client's publication back to that client
            // when it has an active matching subscription. The outgoing
            // SUBSCRIBE and PUBLISH packets are queued in this order.
            $client->subscribe(
                $topic,
                function (string $receivedTopic, string $message) use (&$received, $topic, $nonce, $client): void {
                    if ($receivedTopic === $topic && hash_equals($nonce, $message)) {
                        $received = true;
                        $client->interrupt();
                    }
                },
                $qos,
            );

            // Never retain a one-off diagnostic nonce on the broker.
            $client->publish($topic, $nonce, $qos, false);

            $client->registerLoopEventHandler(
                function (Mqtt3Client $mqttClient, float $elapsedTime) use ($timeout): void {
                    if ($elapsedTime >= $timeout) {
                        $mqttClient->interrupt();
                    }
                },
            );

            // The active subscription intentionally keeps the loop running
            // until the callback receives the nonce or the timeout interrupts it.
            $client->loop(true);

            if (! $received) {
                throw new RuntimeException('The MQTT health-check message was not received before timeout.');
            }
        } catch (Throwable $exception) {
            throw new RuntimeException('MQTT publish/subscribe health check failed.', previous: $exception);
        } finally {
            try {
                if ($client?->isConnected()) {
                    $client->disconnect();
                }
            } catch (Throwable) {
                // Cleanup must not obscure the health-check result.
            }
        }
    }
}
