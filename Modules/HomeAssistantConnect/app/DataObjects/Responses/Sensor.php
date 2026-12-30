<?php

namespace Modules\HomeAssistantConnect\DataObjects\Responses;

/**
 * Entity-registry entry for a sensor domain entity.
 *
 * Sensor-specific display precision is exposed through Entity::$displayPrecision.
 */
final class Sensor extends Entity
{
    public function isSensor(): bool
    {
        return true;
    }
}
