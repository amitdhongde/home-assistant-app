<?php

namespace Modules\SystemHealth\Contracts;

interface MqttBrokerProbe
{
    /**
     * Establish and close an authenticated MQTT session.
     *
     * @param array<string, mixed> $configuration
     */
    public function connect(array $configuration): void;
}
