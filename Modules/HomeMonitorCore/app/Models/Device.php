<?php

namespace Modules\HomeMonitorCore\Models;

use InvalidArgumentException;

/**
 * Provider-independent identity and declared capabilities for a device.
 */
final class Device extends CoreModel
{
    /**
     * @param list<string> $capabilities
     * @param list<ProviderReference> $providerReferences
     * @param list<string> $aliases
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $deviceType,
        public readonly array $capabilities,
        public readonly array $providerReferences,
        public readonly array $aliases = [],
        public readonly ?string $room = null,
        public readonly ?string $manufacturer = null,
        public readonly ?string $model = null,
        public readonly array $metadata = [],
        public readonly ?string $createdAt = null,
        public readonly ?string $updatedAt = null,
    ) {
        if (trim($id) === '' || trim($name) === '' || trim($deviceType) === '') {
            throw new InvalidArgumentException('A canonical device requires id, name and deviceType.');
        }

        foreach ($providerReferences as $reference) {
            if (! $reference instanceof ProviderReference) {
                throw new InvalidArgumentException('Device providerReferences must contain ProviderReference models.');
            }
        }

        foreach ($capabilities as $capability) {
            if (! is_string($capability) || $capability === '') {
                throw new InvalidArgumentException('Device capabilities must be non-empty capability IDs.');
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $references = array_map(
            static fn (array $reference): ProviderReference => ProviderReference::fromArray($reference),
            array_filter($data['providerReferences'] ?? [], 'is_array'),
        );

        return new self(
            id: (string) ($data['id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            deviceType: (string) ($data['deviceType'] ?? ''),
            capabilities: is_array($data['capabilities'] ?? null) ? array_values($data['capabilities']) : [],
            providerReferences: array_values($references),
            aliases: is_array($data['aliases'] ?? null) ? array_values($data['aliases']) : [],
            room: self::nullableString($data['room'] ?? null),
            manufacturer: self::nullableString($data['manufacturer'] ?? null),
            model: self::nullableString($data['model'] ?? null),
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
            createdAt: self::nullableString($data['createdAt'] ?? null),
            updatedAt: self::nullableString($data['updatedAt'] ?? null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schemaVersion' => '0.1.0',
            'id' => $this->id,
            'name' => $this->name,
            'aliases' => $this->aliases,
            'deviceType' => $this->deviceType,
            'room' => $this->room,
            'manufacturer' => $this->manufacturer,
            'model' => $this->model,
            'capabilities' => $this->capabilities,
            'providerReferences' => array_map(
                static fn (ProviderReference $reference): array => $reference->toArray(),
                $this->providerReferences,
            ),
            'metadata' => $this->metadata,
            'createdAt' => $this->createdAt,
            'updatedAt' => $this->updatedAt,
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
