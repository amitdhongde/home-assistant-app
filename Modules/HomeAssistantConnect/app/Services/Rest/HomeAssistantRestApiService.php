<?php

namespace Modules\HomeAssistantConnect\Services\Rest;

use InvalidArgumentException;
use Modules\HomeAssistantConnect\Enums\HomeAssistantTransport;
use Modules\HomeAssistantConnect\Services\HomeAssistantClient;
use Modules\HomeAssistantConnect\Services\HomeAssistantEventPublisher;

final class HomeAssistantRestApiService
{
    public function __construct(
        private readonly HomeAssistantClient $client,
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
        return $this->client->get('/api/states');
    }

    /**
     * Retrieve the current state of a single Home Assistant entity.
     *
     * @return array<string, mixed>
     */
    public function retrieveState(string $entityId): array
    {
        if (trim($entityId) === '') {
            throw new InvalidArgumentException('A Home Assistant entity ID is required.');
        }

        return $this->client->get('/api/states/' . rawurlencode($entityId));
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

    /**
     * Retrieve one entity and publish it using the common states snapshot envelope.
     *
     * @return array<string, mixed>
     */
    public function retrieveAndPublishState(string $entityId): array
    {
        $state = $this->retrieveState($entityId);

        $this->eventPublisher->publish(
            transport: HomeAssistantTransport::REST,
            messageType: 'states.snapshot',
            payload: ['states' => [$state]],
        );

        return $state;
    }
}
