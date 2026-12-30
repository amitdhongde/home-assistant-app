<?php

namespace Modules\HomeMonitorCore\Domain\ValueObjects;

use InvalidArgumentException;
use Modules\HomeMonitorCore\DataObjects\AbstractDataObject;
use Modules\HomeMonitorCore\Domain\ValueObjects\Measurement;
use Modules\HomeMonitorCore\Enums\DeviceAvailability;

/**
 * Current resolved state snapshot for one canonical device.
 */
final class DeviceState extends AbstractDataObject
{
    /**
     * @param list<Measurement> $measurements
     * @param array<string, mixed> $diagnostics
     */
    public function __construct(
        public readonly string $deviceId,
        public readonly DeviceAvailability $availability,
        public readonly string $updatedAt,
        public readonly array $measurements,
        public readonly array $diagnostics = [],
    ) {
        if (trim($deviceId) === '' || trim($updatedAt) === '') {
            throw new InvalidArgumentException('A device state requires deviceId and updatedAt.');
        }

        foreach ($measurements as $measurement) {
            if (! $measurement instanceof Measurement) {
                throw new InvalidArgumentException('Device state measurements must contain Measurement models.');
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $measurementData = $data['measurements'] ?? null;

        if (! is_array($measurementData)) {
            throw new InvalidArgumentException('A device state requires a measurements array.');
        }

        $measurements = [];

        foreach ($measurementData as $measurement) {
            if (! is_array($measurement)) {
                throw new InvalidArgumentException('Each device state measurement must be an object.');
            }

            $measurements[] = Measurement::fromArray($measurement);
        }

        return new self(
            deviceId: is_string($data['deviceId'] ?? null) ? $data['deviceId'] : '',
            availability: DeviceAvailability::from(is_string($data['availability'] ?? null) ? $data['availability'] : 'UNKNOWN'),
            updatedAt: is_string($data['updatedAt'] ?? null) ? $data['updatedAt'] : '',
            measurements: $measurements,
            diagnostics: is_array($data['diagnostics'] ?? null) ? $data['diagnostics'] : [],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schemaVersion' => '0.1.0',
            'deviceId' => $this->deviceId,
            'availability' => $this->availability->value,
            'updatedAt' => $this->updatedAt,
            'measurements' => array_map(
                static fn (Measurement $measurement): array => $measurement->toArray(),
                $this->measurements,
            ),
            'diagnostics' => $this->diagnostics,
        ];
    }
}
