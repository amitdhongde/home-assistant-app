<?php

namespace Modules\HomeMonitorCore\Domain\ValueObjects;

use InvalidArgumentException;
use Modules\HomeMonitorCore\DataObjects\AbstractDataObject;
use Modules\HomeMonitorCore\Enums\MeasurementQuality;

/**
 * One canonical observation of a device capability with source provenance.
 */
final class Measurement extends AbstractDataObject
{
    /**
     * @param array<string, mixed> $attributes
     */
    public function __construct(
        public readonly string $capabilityId,
        public readonly int|float|string|bool|null $value,
        public readonly MeasurementQuality $quality,
        public readonly ?string $observedAt,
        public readonly string $receivedAt,
        public readonly ProviderReference $source,
        public readonly ?string $unit = null,
        public readonly array $attributes = [],
    ) {
        if (trim($capabilityId) === '' || trim($receivedAt) === '') {
            throw new InvalidArgumentException('A measurement requires capabilityId and receivedAt.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $source = $data['source'] ?? null;

        if (! is_array($source)) {
            throw new InvalidArgumentException('A measurement requires source provenance.');
        }

        $value = $data['value'] ?? null;

        if (! is_null($value) && ! is_int($value) && ! is_float($value) && ! is_string($value) && ! is_bool($value)) {
            throw new InvalidArgumentException('A measurement value must be a scalar or null.');
        }

        return new self(
            capabilityId: (string) ($data['capabilityId'] ?? ''),
            value: $value,
            quality: MeasurementQuality::from((string) ($data['quality'] ?? '')),
            observedAt: is_string($data['observedAt'] ?? null) ? $data['observedAt'] : null,
            receivedAt: (string) ($data['receivedAt'] ?? ''),
            source: ProviderReference::fromArray($source),
            unit: is_string($data['unit'] ?? null) ? $data['unit'] : null,
            attributes: is_array($data['attributes'] ?? null) ? $data['attributes'] : [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schemaVersion' => '0.1.0',
            'capabilityId' => $this->capabilityId,
            'value' => $this->value,
            'unit' => $this->unit,
            'quality' => $this->quality->value,
            'observedAt' => $this->observedAt,
            'receivedAt' => $this->receivedAt,
            'source' => $this->source->toArray(),
            'attributes' => $this->attributes,
        ];
    }
}
