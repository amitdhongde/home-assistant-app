<?php

namespace Modules\HomeAssistantConnect\Services\Mqtt;

use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConfigurationException;
use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConnectException;
use Modules\HomeAssistantConnect\Exceptions\UnauthorizedException;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Mqtt3Client;
use PhpMqtt\Client\Mqtt3ProtocolVersion;
use Throwable;

final class HomeAssistantMqttClient
{
    private readonly bool $enabled;

    private readonly string $host;

    private readonly int $port;

    private readonly ?string $username;

    private readonly ?string $password;

    private readonly string $clientId;

    /**
     * @var array<int, string>
     */
    private readonly array $topics;

    private readonly int $qos;

    private readonly int $connectTimeout;

    private readonly int $keepAliveInterval;

    private readonly bool $useTls;

    private ?Mqtt3Client $client = null;

    /**
     * @param array<string, mixed> $config Home Assistant MQTT configuration.
     */
    public function __construct(
        array $config,
        private readonly HomeAssistantMqttMessageHandler $messageHandler,
    ) {
        $this->enabled = (bool) ($config['enabled'] ?? false);
        $this->host = trim((string) ($config['host'] ?? ''));
        $this->port = (int) ($config['port'] ?? 1883);
        $this->username = isset($config['username']) ? (string) $config['username'] : null;
        $this->password = isset($config['password']) ? (string) $config['password'] : null;
        $this->clientId = trim((string) ($config['client_id'] ?? ''));
        $this->topics = array_values(array_filter(
            array_map('trim', (array) ($config['topics'] ?? [])),
            static fn (string $topic): bool => $topic !== '',
        ));
        $this->qos = (int) ($config['qos'] ?? 1);
        $this->connectTimeout = max(1, (int) ($config['connect_timeout_seconds'] ?? 10));
        $this->keepAliveInterval = max(1, (int) ($config['keep_alive_interval_seconds'] ?? 10));
        $this->useTls = (bool) ($config['use_tls'] ?? false);
    }

    /**
     * Connect to the configured MQTT broker.
     *
     * @throws HomeAssistantConfigurationException
     * @throws HomeAssistantConnectException
     * @throws UnauthorizedException
     */
    public function connect(): void
    {
        $this->ensureEnabled();

        if ($this->host === '' || $this->clientId === '' || $this->port < 1 || $this->port > 65535) {
            throw new HomeAssistantConfigurationException(
                'Home Assistant MQTT host, port and client ID must be configured correctly.',
            );
        }

        if ($this->client?->isConnected()) {
            return;
        }

        try {
            $this->client = new Mqtt3Client(
                $this->host,
                $this->port,
                $this->clientId,
                Mqtt3ProtocolVersion::MQTT_3_1_1,
            );

            $settings = (new ConnectionSettings())
                ->setConnectTimeout($this->connectTimeout)
                ->setKeepAliveInterval($this->keepAliveInterval)
                ->setUseTls($this->useTls);

            if ($this->username !== null) {
                $settings = $settings->setUsername($this->username);
            }

            if ($this->password !== null) {
                $settings = $settings->setPassword($this->password);
            }

            $this->client->connect($settings, true);
        } catch (Throwable $exception) {
            $this->client = null;

            throw new HomeAssistantConnectException(
                502,
                'Unable to connect to the Home Assistant MQTT broker.',
                $exception,
            );
        }
    }

    /**
     * Subscribe to all configured topics and forward messages to the ingress handler.
     */
    public function subscribe(): void
    {
        $this->ensureConnected();

        if ($this->topics === []) {
            throw new HomeAssistantConfigurationException(
                'At least one Home Assistant MQTT topic must be configured.',
            );
        }

        if ($this->qos < 0 || $this->qos > 2) {
            throw new HomeAssistantConfigurationException('Home Assistant MQTT QoS must be 0, 1 or 2.');
        }

        try {
            foreach ($this->topics as $topic) {
                $this->client->subscribe(
                    $topic,
                    function (string $receivedTopic, string $message): void {
                        $this->messageHandler->handle($receivedTopic, $message);
                    },
                    $this->qos,
                );
            }
        } catch (Throwable $exception) {
            throw new HomeAssistantConnectException(
                502,
                'Unable to subscribe to the configured Home Assistant MQTT topics.',
                $exception,
            );
        }
    }

    /**
     * Run the MQTT receive loop. This blocks until the loop is interrupted or the connection ends.
     */
    public function loop(bool $allowSleep = true): void
    {
        $this->ensureConnected();

        try {
            $this->client->loop($allowSleep);
        } catch (Throwable $exception) {
            throw new HomeAssistantConnectException(
                502,
                'The Home Assistant MQTT receive loop failed.',
                $exception,
            );
        }
    }

    /**
     * Interrupt the receive loop so a worker can shut down gracefully.
     */
    public function interrupt(): void
    {
        if ($this->client?->isConnected()) {
            $this->client->interrupt();
        }
    }

    public function disconnect(): void
    {
        if (! $this->client?->isConnected()) {
            $this->client = null;

            return;
        }

        try {
            $this->client->disconnect();
        } catch (Throwable $exception) {
            throw new HomeAssistantConnectException(
                502,
                'Unable to disconnect from the Home Assistant MQTT broker.',
                $exception,
            );
        } finally {
            $this->client = null;
        }
    }

    public function isConnected(): bool
    {
        return $this->client?->isConnected() ?? false;
    }

    private function ensureEnabled(): void
    {
        if (! $this->enabled) {
            throw new UnauthorizedException('The Home Assistant MQTT transport is disabled.');
        }
    }

    private function ensureConnected(): void
    {
        $this->ensureEnabled();

        if (! $this->client?->isConnected()) {
            throw new HomeAssistantConfigurationException(
                'The Home Assistant MQTT client must be connected before this operation.',
            );
        }
    }
}
