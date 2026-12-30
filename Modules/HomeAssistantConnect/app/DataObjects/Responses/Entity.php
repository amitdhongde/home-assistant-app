<?php

namespace Modules\HomeAssistantConnect\DataObjects\Responses;

use InvalidArgumentException;

/**
 * Entity-registry entry returned by config/entity_registry/list_for_display.
 *
 * Home Assistant uses compact keys in this response. The model exposes named
 * PHP properties while retaining the original compact response in toArray().
 */
class Entity extends HomeAssistantResponseDataObject
{
    /**
     * @param list<string> $labelIds
     */
    public function __construct(
        public readonly string $entityId,
        public readonly string $platform,
        public readonly array $labelIds = [],
        public readonly ?string $areaId = null,
        public readonly ?string $deviceId = null,
        public readonly ?string $name = null,
        public readonly ?string $icon = null,
        public readonly ?string $translationKey = null,
        public readonly ?string $entityCategory = null,
        public readonly ?bool $hidden = null,
        public readonly ?bool $hasEntityName = null,
        public readonly ?string $namePosition = null,
        public readonly ?int $displayPrecision = null,
        array $raw = [],
    ) {
        parent::__construct($raw);
    }

    /**
     * @param array<string, mixed> $entry
     * @param array<string, string> $entityCategories
     */
    public static function fromDisplayRegistryEntry(
        array $entry,
        array $entityCategories = [],
    ): static {
        $entityId = $entry['ei'] ?? $entry['entity_id'] ?? null;
        $platform = $entry['pl'] ?? $entry['platform'] ?? null;

        if (! is_string($entityId) || $entityId === '' || ! is_string($platform) || $platform === '') {
            throw new InvalidArgumentException('A Home Assistant entity registry entry must include entity ID and platform.');
        }

        $labels = $entry['lb'] ?? $entry['labels'] ?? [];
        $categoryKey = isset($entry['ec']) ? (string) $entry['ec'] : null;

        return new static(
            entityId: $entityId,
            platform: $platform,
            labelIds: is_array($labels) ? array_values(array_filter($labels, 'is_string')) : [],
            areaId: self::nullableString($entry['ai'] ?? $entry['area_id'] ?? null),
            deviceId: self::nullableString($entry['di'] ?? $entry['device_id'] ?? null),
            name: self::nullableString($entry['en'] ?? $entry['name'] ?? null),
            icon: self::nullableString($entry['ic'] ?? $entry['icon'] ?? null),
            translationKey: self::nullableString($entry['tk'] ?? $entry['translation_key'] ?? null),
            entityCategory: self::nullableString(
                ($categoryKey !== null ? ($entityCategories[$categoryKey] ?? null) : null)
                    ?? ($entry['entity_category'] ?? null),
            ),
            hidden: isset($entry['hb']) ? (bool) $entry['hb'] : (isset($entry['hidden']) ? (bool) $entry['hidden'] : null),
            hasEntityName: isset($entry['hn']) ? (bool) $entry['hn'] : (isset($entry['has_entity_name']) ? (bool) $entry['has_entity_name'] : null),
            namePosition: self::nullableString($entry['np'] ?? $entry['name_position'] ?? null),
            displayPrecision: isset($entry['dp']) ? (int) $entry['dp'] : (isset($entry['display_precision']) ? (int) $entry['display_precision'] : null),
            raw: $entry,
        );
    }

    /**
     * Map the result of config/entity_registry/list_for_display to Entity and
     * Sensor response data objects.
     *
     * @param array<string, mixed> $response WebSocket command response or its result object.
     * @return list<Entity>
     */
    public static function mapDisplayRegistryResponse(array $response): array
    {
        $result = is_array($response['result'] ?? null) ? $response['result'] : $response;
        $entries = $result['entities'] ?? [];

        if (! is_array($entries)) {
            throw new InvalidArgumentException('The Home Assistant entity registry response must contain an entities array.');
        }

        $categories = is_array($result['entity_categories'] ?? null)
            ? $result['entity_categories']
            : [];

        $models = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                throw new InvalidArgumentException('Every Home Assistant entity registry entry must be an object.');
            }

            $entityId = $entry['ei'] ?? $entry['entity_id'] ?? '';
            $modelClass = is_string($entityId) && str_starts_with($entityId, 'sensor.')
                ? Sensor::class
                : self::class;

            $models[] = $modelClass::fromDisplayRegistryEntry($entry, $categories);
        }

        return $models;
    }

    public function isSensor(): bool
    {
        return false;
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
