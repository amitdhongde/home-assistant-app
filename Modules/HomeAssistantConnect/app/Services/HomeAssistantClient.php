<?php

namespace Modules\HomeAssistantConnect\Services;

use Illuminate\Support\Facades\Http;
use Modules\HomeAssistantConnect\Exceptions\EntityException;
use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConfigurationException;
use Modules\HomeAssistantConnect\Exceptions\HomeAssistantConnectException;
use Modules\HomeAssistantConnect\Exceptions\UnauthorizedException;
use UnexpectedValueException;

final class HomeAssistantClient
{
    private readonly bool $enabled;

    private readonly string $baseUrl;

    private readonly string $accessToken;

    private readonly int $timeout;

    private readonly bool $verifySsl;

    /**
     * @param array<string, mixed> $config Home Assistant REST configuration.
     */
    public function __construct(array $config)
    {
        $this->enabled = (bool) ($config['enabled'] ?? false);
        $this->baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $this->accessToken = (string) ($config['access_token'] ?? '');
        $this->timeout = max(1, (int) ($config['timeout'] ?? 15));
        $this->verifySsl = (bool) ($config['verify_ssl'] ?? true);
    }

    /**
     * Send an authenticated GET request and return the decoded JSON response.
     *
     * @return array<array-key, mixed>
     *
     * @throws HomeAssistantConnectException
     */
    public function get(string $path): array
    {
        $this->ensureRestEnabled();

        if ($this->baseUrl === '' || $this->accessToken === '') {
            throw new HomeAssistantConfigurationException(
                'Home Assistant REST base URL and access token must be configured.',
            );
        }

        $path = '/' . ltrim($path, '/');

        $response = Http::acceptJson()
            ->withToken($this->accessToken)
            ->timeout($this->timeout)
            ->withOptions(['verify' => $this->verifySsl])
            ->get($this->baseUrl . $path);

        if (! $response->successful()) {
            $statusCode = $response->status();
            $message = $response->json('message');

            if (! is_string($message) || $message === '') {
                $message = trim($response->body())
                    ?: "Home Assistant request failed with HTTP status {$statusCode}.";
            }

            throw match ($statusCode) {
                400 => new EntityException($message),
                401 => new UnauthorizedException($message),
                default => new HomeAssistantConnectException($statusCode, $message),
            };
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new UnexpectedValueException('Home Assistant REST API returned an unexpected JSON response.');
        }

        return $data;
    }

    private function ensureRestEnabled(): void
    {
        if (! $this->enabled) {
            throw new UnauthorizedException('The Home Assistant REST transport is disabled.');
        }
    }
}
