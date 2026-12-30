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
        $subscriber = null;
        $publisher = null;
        $nonce = Str::random(48);
        $received = false;

        $settings = (new ConnectionSettings())
            ->setConnectTimeout($timeout)
            ->setKeepAliveInterval(max(5, $timeout))
            ->setUseTls((bool) ($configuration['use_tls'] ?? false));

        if (! empty($configuration['username'])) $settings->setUsername((string) $configuration['username']);
        if (! empty($configuration['password'])) $settings->setPassword((string) $configuration['password']);

        try {
            $subscriber = new Mqtt3Client($host, $port, $prefix.Str::uuid()->toString(), Mqtt3ProtocolVersion::MQTT_3_1_1);
            $publisher = new Mqtt3Client($host, $port, $prefix.Str::uuid()->toString(), Mqtt3ProtocolVersion::MQTT_3_1_1);
            $subscriber->connect($settings, true);
            $publisher->connect($settings, true);

            $subscriber->subscribe(
                $topic,
                function (string $receivedTopic, string $message) use (&$received, $topic, $nonce, $subscriber): void {
                    if ($receivedTopic === $topic && hash_equals($nonce, $message)) {
                        $received = true;
                        $subscriber->interrupt();
                    }
                },
                $qos,
            );

            // Flush the subscription before sending the test message.
            $subscriber->loop(true, true);
            $publisher->publish($topic, $nonce, $qos, false);
            $publisher->loop(true, true);

            $subscriber->registerLoopEventHandler(
                function (Mqtt3Client $client, float $elapsedTime) use ($timeout): void {
                    if ($elapsedTime >= $timeout) $client->interrupt();
                },
            );
            $subscriber->loop(true);

            if (! $received) throw new RuntimeException('The MQTT health-check message was not received.');
        } catch (Throwable $exception) {
            throw new RuntimeException('MQTT publish/subscribe health check failed.', previous: $exception);
        } finally {
            foreach ([$publisher, $subscriber] as $client) {
                try {
                    if ($client?->isConnected()) $client->disconnect();
                } catch (Throwable) {
                    // Cleanup must not hide a failed health probe.
                }
            }
        }
    }
}
