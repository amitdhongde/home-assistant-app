<?php

namespace Modules\HomeMonitorCore\Domain\Models;

use InvalidArgumentException;
use Modules\HomeMonitorCore\Domain\ValueObjects\ProviderReference;
use Modules\HomeMonitorCore\DataObjects\AbstractDataObject;

/**
 * Provider-independent identity and declared capabilities for a device.
 */
final class Device extends AbstractDataObject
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

        if ($capabilities === [] || $providerReferences === []) {
            throw new InvalidArgumentException('A canonical device requires at least one capability and provider reference.');
        }

        foreach ($providerReferences as $reference) {
            if (! $reference instanceof ProviderReference) {
                throw new InvalidArgumentException('Device providerReferences must contain ProviderReference data objects.');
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
        $referenceData = $data['providerReferences'] ?? null;
        $capabilityData = $data['capabilities'] ?? null;

        if (! is_array($referenceData) || ! is_array($capabilityData)) {
            throw new InvalidArgumentException('A device requires providerReferences and capabilities arrays.');
        }

        $references = [];

        foreach ($referenceData as $reference) {
            if (! is_array($reference)) {
                throw new InvalidArgumentException('Each device provider reference must be an object.');
            }

            $references[] = ProviderReference::fromArray($reference);
        }

        return new self(
            id: is_string($data['id'] ?? null) ? $data['id'] : '',
            name: is_string($data['name'] ?? null) ? $data['name'] : '',
            deviceType: is_string($data['deviceType'] ?? null) ? $data['deviceType'] : '',
            capabilities: array_values($capabilityData),
            providerReferences: $references,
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
