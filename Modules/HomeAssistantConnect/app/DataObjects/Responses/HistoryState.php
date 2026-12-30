<?php

namespace Modules\HomeAssistantConnect\DataObjects\Responses;

use InvalidArgumentException;

/**
 * A state row returned inside one entity's GET /api/history/period result.
 *
 * entity_id is optional because Home Assistant can omit repeated entity IDs
 * from compact history responses; the containing group supplies the fallback.
 */
final class HistoryState extends HomeAssistantResponseDataObject
{
    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed>|null $context
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly ?string $entityId,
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
    public static function fromArray(array $data, ?string $entityIdFallback = null): self
    {
        $state = $data['state'] ?? null;

        if (! is_string($state) && ! is_numeric($state)) {
            throw new InvalidArgumentException('A Home Assistant history state must include a state value.');
        }

        $entityId = $data['entity_id'] ?? $entityIdFallback;

        return new self(
            entityId: is_string($entityId) && $entityId !== '' ? $entityId : null,
            state: (string) $state,
            attributes: is_array($data['attributes'] ?? null) ? $data['attributes'] : [],
            lastChanged: is_string($data['last_changed'] ?? null) ? $data['last_changed'] : null,
            lastReported: is_string($data['last_reported'] ?? null) ? $data['last_reported'] : null,
            lastUpdated: is_string($data['last_updated'] ?? null) ? $data['last_updated'] : null,
            context: is_array($data['context'] ?? null) ? $data['context'] : null,
            raw: $data,
        );
    }
}
