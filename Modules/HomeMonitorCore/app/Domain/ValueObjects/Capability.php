<?php

namespace Modules\HomeMonitorCore\Domain\ValueObjects;

use InvalidArgumentException;
use Modules\HomeMonitorCore\DataObjects\AbstractDataObject;

/**
 * Provider-independent description of one device capability.
 */
final class Capability extends AbstractDataObject
{
    /**
     * @param array<string, mixed> $googleCloudToCloud
     */
    public function __construct(
        public readonly string $id,
        public readonly string $category,
        public readonly string $valueType,
        public readonly string $access,
        public readonly string $description,
        public readonly ?string $unit = null,
        public readonly int|float|null $minimum = null,
        public readonly int|float|null $maximum = null,
        public readonly array $googleCloudToCloud = [],
    ) {
        if (trim($id) === '' || trim($category) === '' || trim($description) === '') {
            throw new InvalidArgumentException('A capability requires an ID, category and description.');
        }

        if (! in_array($valueType, ['number', 'integer', 'string', 'boolean', 'availability', 'object'], true)) {
            throw new InvalidArgumentException('A capability has an unsupported valueType.');
        }

        if (! in_array($access, ['read_only', 'read_write'], true)) {
            throw new InvalidArgumentException('A capability has an unsupported access value.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: is_string($data['id'] ?? null) ? $data['id'] : '',
            category: is_string($data['category'] ?? null) ? $data['category'] : '',
            valueType: is_string($data['valueType'] ?? null) ? $data['valueType'] : '',
            access: is_string($data['access'] ?? null) ? $data['access'] : '',
            description: is_string($data['description'] ?? null) ? $data['description'] : '',
            unit: is_string($data['unit'] ?? null) ? $data['unit'] : null,
            minimum: is_int($data['minimum'] ?? null) || is_float($data['minimum'] ?? null)
                ? $data['minimum']
                : null,
            maximum: is_int($data['maximum'] ?? null) || is_float($data['maximum'] ?? null)
                ? $data['maximum']
                : null,
            googleCloudToCloud: is_array($data['googleCloudToCloud'] ?? null)
                ? $data['googleCloudToCloud']
                : [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'id' => $this->id,
            'category' => $this->category,
            'valueType' => $this->valueType,
            'unit' => $this->unit,
            'minimum' => $this->minimum,
            'maximum' => $this->maximum,
            'access' => $this->access,
            'description' => $this->description,
            'googleCloudToCloud' => $this->googleCloudToCloud,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
