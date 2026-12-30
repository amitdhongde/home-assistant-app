<?php

namespace Modules\HomeAssistantConnect\DataObjects\Responses;

use InvalidArgumentException;

/**
 * Current Home Assistant state object returned by GET /api/states.
 */
final class State extends HomeAssistantResponseDataObject
{
    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed>|null $context
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $entityId,
        public readonly string $state,
        public readonly array $attributes = [],
        public readonly ?string $lastChanged = null,
        public readonly ?string $lastReported = null,
        public readonly ?string $lastUpdated = null,
        public readonly ?array $context = null,
        array $raw = [],
    ) {
        parent::__construct($raw);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $entityId = $data['entity_id'] ?? null;
        $state = $data['state'] ?? null;

        if (! is_string($entityId) || $entityId === '' || (! is_string($state) && ! is_numeric($state))) {
            throw new InvalidArgumentException('A Home Assistant state must include entity_id and state.');
        }

        return new self(
            entityId: $entityId,
            state: (string) $state,
            attributes: is_array($data['attributes'] ?? null) ? $data['attributes'] : [],
            lastChanged: self::nullableString($data['last_changed'] ?? null),
            lastReported: self::nullableString($data['last_reported'] ?? null),
            lastUpdated: self::nullableString($data['last_updated'] ?? null),
            context: is_array($data['context'] ?? null) ? $data['context'] : null,
            raw: $data,
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
