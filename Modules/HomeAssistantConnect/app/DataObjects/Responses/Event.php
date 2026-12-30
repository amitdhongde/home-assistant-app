<?php

namespace Modules\HomeAssistantConnect\DataObjects\Responses;

use InvalidArgumentException;

/**
 * Home Assistant event data or an event type/listener-count row.
 *
 * fromArray accepts both WebSocket event messages and GET /api/events rows.
 */
final class Event extends HomeAssistantResponseDataObject
{
    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed>|null $context
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $eventType,
        public readonly array $data = [],
        public readonly ?string $origin = null,
        public readonly ?string $timeFired = null,
        public readonly ?array $context = null,
        public readonly ?int $subscriptionId = null,
        public readonly ?int $listenerCount = null,
        array $raw = [],
    ) {
        parent::__construct($raw);
    }

    /**
     * @param array<string, mixed> $response
     */
    public static function fromArray(array $response): self
    {
        $event = is_array($response['event'] ?? null) ? $response['event'] : $response;
        $eventType = $event['event_type'] ?? (is_string($response['event'] ?? null) ? $response['event'] : null);

        if (! is_string($eventType) || $eventType === '') {
            throw new InvalidArgumentException('A Home Assistant event response must include an event type.');
        }

        return new self(
            eventType: $eventType,
            data: is_array($event['data'] ?? null) ? $event['data'] : [],
            origin: is_string($event['origin'] ?? null) ? $event['origin'] : null,
            timeFired: is_string($event['time_fired'] ?? null) ? $event['time_fired'] : null,
            context: is_array($event['context'] ?? null) ? $event['context'] : null,
            subscriptionId: isset($response['id']) && is_numeric($response['id']) ? (int) $response['id'] : null,
            listenerCount: isset($response['listener_count']) && is_numeric($response['listener_count'])
                ? (int) $response['listener_count']
                : null,
            raw: $response,
        );
    }
}
