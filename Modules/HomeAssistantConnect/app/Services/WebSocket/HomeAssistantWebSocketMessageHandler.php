<?php

namespace Modules\HomeAssistantConnect\Services\WebSocket;

use InvalidArgumentException;
use Modules\HomeAssistantConnect\Enums\HomeAssistantTransport;
use Modules\HomeAssistantConnect\Services\HomeAssistantEventPublisher;

/**
 * Entry point for messages delivered by a Home Assistant WebSocket worker.
 * The connection client and lifecycle are intentionally separate.
 */
final class HomeAssistantWebSocketMessageHandler
{
    public function __construct(
        private readonly HomeAssistantEventPublisher $eventPublisher,
    ) {
    }

    /**
     * @param array<string, mixed> $message
     */
    public function handle(array $message): void
    {
        if ($message === []) {
            throw new InvalidArgumentException('A Home Assistant WebSocket message cannot be empty.');
        }

        $messageType = data_get($message, 'event.event_type')
            ?? data_get($message, 'type')
            ?? 'websocket.message';

        if (! is_string($messageType) || trim($messageType) === '') {
            $messageType = 'websocket.message';
        }

        $externalId = data_get($message, 'event.data.entity_id');
        $observedAt = data_get($message, 'event.time_fired');

        // The top-level WebSocket "id" is a subscription/command identifier,
        // not a unique event ID. Do not use it for message deduplication.
        $this->eventPublisher->publish(
            transport: HomeAssistantTransport::WEBSOCKET,
            messageType: $messageType,
            payload: ['message' => $message],
            externalId: is_string($externalId) ? $externalId : null,
            observedAt: is_string($observedAt) ? $observedAt : null,
        );
    }
}
