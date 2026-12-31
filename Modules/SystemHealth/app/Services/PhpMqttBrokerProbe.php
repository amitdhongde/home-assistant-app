<?php

namespace Modules\SystemHealth\Services;

use Illuminate\Support\Str;
use Modules\SystemHealth\Contracts\MqttBrokerProbe;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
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

        // ConnectionSettings is immutable: each setter returns a new instance.
        // Reassign it or the credentials will not be included in the CONNECT packet.
        $username = (string) ($configuration['username'] ?? '');
        $password = (string) ($configuration['password'] ?? '');

        if ($username !== '') {
            $settings = $settings->setUsername($username);
        }

        if ($password !== '') {
            $settings = $settings->setPassword($password);
        }

        try {
            // php-mqtt/client v2.x exposes MqttClient and protocol constants;
            // it does not provide Mqtt3Client / Mqtt3ProtocolVersion classes.
            $client = new MqttClient(
                $host,
                $port,
                $prefix.Str::uuid()->toString(),
                MqttClient::MQTT_3_1_1,
            );

            $client->connect($settings, true);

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
                function (MqttClient $mqttClient, float $elapsedTime) use ($timeout): void {
                    if ($elapsedTime >= $timeout) {
                        $mqttClient->interrupt();
                    }
                },
            );

            // Run until the broker routes the nonce back or the timeout expires.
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
