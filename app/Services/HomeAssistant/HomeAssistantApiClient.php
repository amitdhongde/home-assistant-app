<?php

namespace App\Services\HomeAssistant;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

final class HomeAssistantApiClient
{
    public function isConfigured(): bool
    {
        $url = config('services.home_assistant.url');
        $token = config('services.home_assistant.token');

        return is_string($url)
            && trim($url) !== ''
            && is_string($token)
            && trim($token) !== '';
    }

    /**
     * Check whether the Home Assistant REST API is responding.
     *
     * @return array<string, mixed>
     */
    public function getApiStatus(): array
    {
        return $this->get('/api/');
    }

    /**
     * Retrieve all entity states available to the configured Home Assistant user.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getStates(): array
    {
        return $this->get('/api/states');
    }

    /**
     * Retrieve one entity state.
     *
     * @return array<string, mixed>
     */
    public function getState(string $entityId): array
    {
        if (trim($entityId) === '') {
            throw new InvalidArgumentException('A Home Assistant entity ID is required.');
        }

        return $this->get('/api/states/'.rawurlencode($entityId));
    }

    /**
     * @return array<int|string, mixed>
     */
    private function get(string $uri): array
    {
        return $this->decodeResponse($this->request()->get($uri));
    }

    private function request(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Home Assistant is not configured. Set HOME_ASSISTANT_URL and HOME_ASSISTANT_TOKEN.');
        }

        return Http::baseUrl(rtrim((string) config('services.home_assistant.url'), '/'))
            ->withToken((string) config('services.home_assistant.token'))
            ->acceptJson()
            ->connectTimeout((int) config('services.home_assistant.connect_timeout', 3))
            ->timeout((int) config('services.home_assistant.timeout', 10));
    }

    /**
     * @return array<int|string, mixed>
     */
    private function decodeResponse(Response $response): array
    {
        $response->throw();

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new UnexpectedValueException('Home Assistant returned an unexpected JSON response.');
        }

        return $payload;
    }
}
