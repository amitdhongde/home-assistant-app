<?php

namespace Modules\HomeMonitorCore\Tests\Unit;

use InvalidArgumentException;
use Modules\HomeMonitorCore\Enums\DeviceAvailability;
use Modules\HomeMonitorCore\Enums\MeasurementQuality;
use Modules\HomeMonitorCore\Domain\ValueObjects\Capability;
use Modules\HomeMonitorCore\Domain\Models\Device;
use Modules\HomeMonitorCore\Domain\ValueObjects\DeviceState;
use Modules\HomeMonitorCore\Domain\ValueObjects\Measurement;
use Modules\HomeMonitorCore\DataObjects\ProviderIngressEvent;
use PHPUnit\Framework\TestCase;

class CanonicalDomainObjectsTest extends TestCase
{
    public function test_device_domain object_round_trips_canonical_provider_references(): void
    {
        $device = Device::fromArray([
            'id' => 'water-tank.parking-drinking',
            'name' => 'Parking Drinking Water Tank',
            'deviceType' => 'water_tank',
            'capabilities' => ['water.level_percentage', 'water.volume'],
            'providerReferences' => [[
                'providerId' => 'home-assistant',
                'externalId' => 'sensor.parking_water_tank_water_distance',
                'accountScope' => 'household-primary',
            ]],
        ]);

        self::assertSame('water-tank.parking-drinking', $device->id);
        self::assertSame(
            'sensor.parking_water_tank_water_distance',
            $device->providerReferences[0]->externalId,
        );
        self::assertSame('water.volume', $device->toArray()['capabilities'][1]);
    }

    public function test_capability_domain object_preserves_destination_projection_metadata(): void
    {
        $capability = Capability::fromArray([
            'id' => 'water.level_percentage',
            'category' => 'water',
            'valueType' => 'number',
            'unit' => '%',
            'minimum' => 0,
            'maximum' => 100,
            'access' => 'read_only',
            'description' => 'Water level percentage.',
            'googleCloudToCloud' => [
                'status' => 'internal_only',
                'mapping' => null,
                'notes' => 'No generic water tank trait exists.',
            ],
        ]);

        self::assertSame('%', $capability->unit);
        self::assertSame('internal_only', $capability->toArray()['googleCloudToCloud']['status']);
    }

    public function test_measurement_and_device_state_round_trip_quality_and_provenance(): void
    {
        $measurement = Measurement::fromArray([
            'capabilityId' => 'water.volume',
            'value' => 235.62,
            'unit' => 'L',
            'quality' => 'VALID',
            'observedAt' => '2026-12-30T00:00:00+00:00',
            'receivedAt' => '2026-12-30T00:00:01+00:00',
            'source' => [
                'providerId' => 'home-assistant',
                'externalId' => 'sensor.parking_water_tank_volume',
                'accountScope' => 'household-primary',
            ],
        ]);

        $state = DeviceState::fromArray([
            'deviceId' => 'water-tank.parking-drinking',
            'availability' => 'ONLINE',
            'updatedAt' => '2026-12-30T00:00:01+00:00',
            'measurements' => [$measurement->toArray()],
        ]);

        self::assertSame(MeasurementQuality::VALID, $state->measurements[0]->quality);
        self::assertSame('home-assistant', $state->measurements[0]->source->providerId);
        self::assertSame(DeviceAvailability::ONLINE, $state->availability);
    }

    public function test_provider_ingress_event_preserves_source_timestamps_and_payload(): void
    {
        $payload = [
            'schemaVersion' => '0.1.0',
            'providerId' => 'home-assistant',
            'transport' => 'rest',
            'messageType' => 'states.snapshot',
            'accountScope' => 'household-primary',
            'externalId' => null,
            'eventId' => null,
            'observedAt' => null,
            'receivedAt' => '2026-12-30T00:00:01+00:00',
            'payload' => ['states' => [['entity_id' => 'sensor.tank', 'state' => '28']]],
        ];

        $event = ProviderIngressEvent::fromArray($payload);

        self::assertSame($payload, $event->toArray());
        self::assertNull($event->observedAt);
    }

    public function test_device_factory_rejects_incomplete_provider_references(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Device::fromArray([
            'id' => 'device.one',
            'name' => 'Device One',
            'deviceType' => 'sensor',
            'capabilities' => ['temperature'],
            'providerReferences' => [['providerId' => 'home-assistant']],
        ]);
    }
}
