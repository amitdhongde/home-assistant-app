<?php

namespace Modules\HomeAssistantConnect\Services\WebSocket;

use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConfigurationException;
use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConnectException;
use Modules\HomeAssistantConnect\Exceptions\UnauthorizedException;
use Ratchet\Client\Connector as PawlConnector;
use React\EventLoop\Loop;
use React\Promise\Deferred;
use React\Promise\PromiseInterface;
use React\Socket\Connector as SocketConnector;
use Throwable;

final class HomeAssistantWebSocketClient
{
    private readonly bool $enabled;

    private readonly string $url;

    private readonly string $accessToken;

    private readonly int $connectTimeout;

    private readonly bool $verifySsl;

    private readonly int $reconnectDelaySeconds;

    /**
     * @param array<string, mixed> $config Home Assistant WebSocket configuration.
     */
    public function __construct(
        array $config,
        private readonly HomeAssistantWebSocketMessageHandler $messageHandler,
    ) {
        $this->enabled = (bool) ($config['enabled'] ?? false);
        $this->url = trim((string) ($config['url'] ?? ''));
        $this->accessToken = (string) ($config['access_token'] ?? '');
        $this->connectTimeout = max(1, (int) ($config['connect_timeout_seconds'] ?? 15));
        $this->verifySsl = (bool) ($config['verify_ssl'] ?? true);
        $this->reconnectDelaySeconds = max(1, (int) ($config['reconnect_delay_seconds'] ?? 5));
    }

    /**
     * Connect, authenticate, and subscribe to Home Assistant events.
     *
     * The returned promise resolves with the authenticated WebSocket connection.
     * The ReactPHP event loop must be run by the calling worker.
     *
     * @return PromiseInterface<object>
     *
     * @throws HomeAssistantConfigurationException
     * @throws UnauthorizedException
     */
    public function connect(): PromiseInterface
    {
        $this->ensureEnabled();

        if ($this->url === '' || $this->accessToken === '') {
            throw new HomeAssistantConfigurationException(
                'Home Assistant WebSocket URL and access token must be configured.',
            );
        }

        $urlParts = parse_url($this->url);

        if (
            ! is_array($urlParts)
            || ! in_array($urlParts['scheme'] ?? null, ['ws', 'wss'], true)
            || empty($urlParts['host'])
        ) {
            throw new HomeAssistantConfigurationException(
                'The Home Assistant WebSocket URL must be a valid ws:// or wss:// URL.',
            );
        }

        $deferred = new Deferred();
        $socketOptions = [
            'timeout' => (float) $this->connectTimeout,
        ];

        if (! $this->verifySsl) {
            $socketOptions['tls'] = [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ];
        }

        $connector = new PawlConnector(
            Loop::get(),
            new SocketConnector($socketOptions),
        );

        $connector($this->url)->then(
            function ($connection) use ($deferred): void {
                $settled = false;
                $authenticated = false;
                $subscriptionId = 1;

                $connection->on('message', function ($rawMessage) use (
                    $connection,
                    $deferred,
                    &$settled,
                    &$authenticated,
                    $subscriptionId,
                ): void {
                    try {
                        $message = json_decode((string) $rawMessage, true, 512, JSON_THROW_ON_ERROR);

                        if (! is_array($message) || ! is_string($message['type'] ?? null)) {
                            throw new HomeAssistantConnectException(
                                502,
                                'Home Assistant sent an invalid WebSocket message.',
                            );
                        }

                        switch ($message['type']) {
                            case 'auth_required':
                                $connection->send(json_encode([
                                    'type' => 'auth',
                                    'access_token' => $this->accessToken,
                                ], JSON_THROW_ON_ERROR));

                                break;

                            case 'auth_ok':
                                $authenticated = true;

                                $connection->send(json_encode([
                                    'id' => $subscriptionId,
                                    'type' => 'subscribe_events',
                                ], JSON_THROW_ON_ERROR));

                                break;

                            case 'auth_invalid':
                                if (! $settled) {
                                    $settled = true;
                                    $deferred->reject(new UnauthorizedException(
                                        (string) ($message['message'] ?? 'Home Assistant WebSocket authentication failed.'),
                                    ));
                                }

                                $connection->close();

                                break;

                            case 'result':
                                if ((int) ($message['id'] ?? 0) !== $subscriptionId || $settled) {
                                    break;
                                }

                                if (($message['success'] ?? false) === true) {
                                    $settled = true;
                                    $deferred->resolve($connection);
                                    break;
                                }

                                $errorMessage = data_get($message, 'error.message')
                                    ?? 'Home Assistant rejected the WebSocket event subscription.';

                                $settled = true;
                                $deferred->reject(new HomeAssistantConnectException(
                                    400,
                                    (string) $errorMessage,
                                ));
                                $connection->close();

                                break;

                            case 'event':
                                if ($authenticated && $settled) {
                                    $this->messageHandler->handle($message);
                                }

                                break;
                        }
                    } catch (Throwable $exception) {
                        if (! $settled) {
                            $settled = true;
                            $deferred->reject(
                                $exception instanceof HomeAssistantConnectException
                                    ? $exception
                                    : new HomeAssistantConnectException(
                                        502,
                                        'Unable to process the Home Assistant WebSocket message.',
                                        $exception,
                                    ),
                            );
                        }

                        $connection->close();
                    }
                });

                $connection->on('error', function (Throwable $exception) use (
                    $connection,
                    $deferred,
                    &$settled,
                ): void {
                    if (! $settled) {
                        $settled = true;
                        $deferred->reject(new HomeAssistantConnectException(
                            502,
                            'The Home Assistant WebSocket connection failed.',
                            $exception,
                        ));
                    }

                    $connection->close();
                });

                $connection->on('close', function ($code = null, $reason = null) use (
                    $deferred,
                    &$settled,
                ): void {
                    if (! $settled) {
                        $settled = true;
                        $deferred->reject(new HomeAssistantConnectException(
                            502,
                            'The Home Assistant WebSocket connection closed before authentication and subscription completed.',
                        ));
                    }
                });
            },
            function (Throwable $exception) use ($deferred): void {
                $deferred->reject(new HomeAssistantConnectException(
                    502,
                    'Unable to establish the Home Assistant WebSocket connection.',
                    $exception,
                ));
            },
        );

        return $deferred->promise();
    }

    public function getReconnectDelaySeconds(): int
    {
        return $this->reconnectDelaySeconds;
    }

    private function ensureEnabled(): void
    {
        if (! $this->enabled) {
            throw new UnauthorizedException('The Home Assistant WebSocket transport is disabled.');
        }
    }
}
