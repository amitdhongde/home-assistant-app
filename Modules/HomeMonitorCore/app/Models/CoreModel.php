<?php

namespace Modules\HomeMonitorCore\Models;

use JsonSerializable;

/**
 * Base for immutable canonical DTOs. These are not Eloquent models.
 */
abstract class CoreModel implements JsonSerializable
{
    /**
     * @return array<string, mixed>
     */
    abstract public function toArray(): array;

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
