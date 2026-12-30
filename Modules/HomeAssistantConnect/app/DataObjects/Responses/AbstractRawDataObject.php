<?php

namespace Modules\HomeAssistantConnect\DataObjects\Responses;

use JsonSerializable;

/**
 * Base class for immutable data objects that preserve raw Home Assistant responses.
 *
 * These are response data objects, not Eloquent models. The original response
 * fields are retained so provider-specific data is not lost during mapping.
 */
abstract class AbstractRawDataObject implements JsonSerializable
{
    /**
     * @param array<string, mixed> $raw
     */
    protected function __construct(
        protected readonly array $raw,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
