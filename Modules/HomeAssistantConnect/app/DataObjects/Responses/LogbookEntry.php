<?php

namespace Modules\HomeAssistantConnect\DataObjects\Responses;

/**
 * A logbook row returned by GET /api/logbook.
 *
 * The raw response is retained because logbook fields can vary by event source
 * and Home Assistant release.
 */
final class LogbookEntry extends HomeAssistantResponseDataObject
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly ?string $when,
        public readonly ?string $name,
        public readonly ?string $message,
        public readonly ?string $domain,
        public readonly ?string $entityId,
        public readonly ?string $icon,
        public readonly ?string $contextId,
        public readonly ?string $contextUserId,
        public readonly ?string $contextParentId,
        array $raw = [],
    ) {
        parent::__construct($raw);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            when: self::nullableString($data['when'] ?? null),
            name: self::nullableString($data['name'] ?? null),
            message: self::nullableString($data['message'] ?? null),
            domain: self::nullableString($data['domain'] ?? null),
            entityId: self::nullableString($data['entity_id'] ?? null),
            icon: self::nullableString($data['icon'] ?? null),
            contextId: self::nullableString($data['context_id'] ?? null),
            contextUserId: self::nullableString($data['context_user_id'] ?? null),
            contextParentId: self::nullableString($data['context_parent_id'] ?? null),
            raw: $data,
        );
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
