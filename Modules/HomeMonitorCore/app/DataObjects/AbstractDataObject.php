<?php

namespace Modules\HomeMonitorCore\DataObjects;

use JsonSerializable;

/**
 * Base for immutable data objects. These are not Eloquent models.
 */
abstract class AbstractDataObject implements JsonSerializable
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
