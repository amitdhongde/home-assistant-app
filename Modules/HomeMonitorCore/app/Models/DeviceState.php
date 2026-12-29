<?php

namespace Modules\HomeMonitorCore\Models;

use InvalidArgumentException;
use Modules\HomeMonitorCore\Enums\DeviceAvailability;

/**
 * Current resolved state snapshot for one canonical device.
 */
final class DeviceState extends CoreModel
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
        $measurements = array_map(
            static fn (array $measurement): Measurement => Measurement::fromArray($measurement),
            array_filter($data['measurements'] ?? [], 'is_array'),
        );

        return new self(
            deviceId: (string) ($data['deviceId'] ?? ''),
            availability: DeviceAvailability::from((string) ($data['availability'] ?? 'UNKNOWN')),
            updatedAt: (string) ($data['updatedAt'] ?? ''),
            measurements: array_values($measurements),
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
