<?php

namespace Modules\HomeAssistantConnect\Services\Rest;

use LogicException;
use UnexpectedValueException;
use Illuminate\Support\Facades\Http;
use Modules\HomeAssistantConnect\Enums\HomeAssistantTransport;
use Modules\HomeAssistantConnect\Services\HomeAssistantEventPublisher;

final class HomeAssistantRestApiService
{
    public function __construct(
        private readonly HomeAssistantEventPublisher $eventPublisher,
    ) {
    }

    /**
     * Retrieve all entity states through Home Assistant's REST API.
     *
     * @return array<int|string, mixed>
     */
    public function retrieveStates(): array
    {
        if (! config('homeassistantconnect.rest.enabled')) {
            throw new LogicException('The Home Assistant REST transport is disabled.');
        }

        $baseUrl = rtrim((string) config('homeassistantconnect.rest.base_url'), '/');
        $accessToken = (string) config('homeassistantconnect.rest.access_token');

        if ($baseUrl === '' || $accessToken === '') {
            throw new LogicException('Home Assistant REST base URL and access token must be configured.');
        }

        $timeout = max(1, (int) config('homeassistantconnect.rest.timeout', 15));
        $verifySsl = (bool) config('homeassistantconnect.rest.verify_ssl', true);

        $response = Http::acceptJson()
            ->withToken($accessToken)
            ->timeout($timeout)
            ->withOptions(['verify' => $verifySsl])
            ->get($baseUrl . '/api/states');

        $response->throw();

        $states = $response->json();

        if (! is_array($states)) {
            throw new UnexpectedValueException('Home Assistant REST API returned an unexpected states response.');
        }

        return $states;
    }

    /**
     * Retrieve current states and publish bounded snapshot events.
     *
     * @return array<int|string, mixed>
     */
    public function retrieveAndPublishStates(): array
    {
        $states = $this->retrieveStates();
        $chunkSize = max(1, (int) config('homeassistantconnect.rest.snapshot_chunk_size', 50));

        foreach (array_chunk($states, $chunkSize) as $chunk) {
            $this->eventPublisher->publish(
                transport: HomeAssistantTransport::REST,
                messageType: 'states.snapshot',
                payload: ['states' => $chunk],
            );
        }

        if ($states === []) {
            $this->eventPublisher->publish(
                transport: HomeAssistantTransport::REST,
                messageType: 'states.snapshot',
                payload: ['states' => []],
            );
        }

        return $states;
    }
}
