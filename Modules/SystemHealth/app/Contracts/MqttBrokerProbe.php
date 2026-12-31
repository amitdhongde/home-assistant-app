<?php
namespace Modules\SystemHealth\Contracts;

interface MqttBrokerProbe
{
    /** @param array<string, mixed> $configuration */
    public function roundTrip(array $configuration): void;
}
