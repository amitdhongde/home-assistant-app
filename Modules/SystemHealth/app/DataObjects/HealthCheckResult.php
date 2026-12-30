<?php

namespace Modules\SystemHealth\DataObjects;

use JsonSerializable;
use Modules\SystemHealth\Enums\HealthStatus;

final class HealthCheckResult implements JsonSerializable
{
    /**
     * @param array<string, array<string, mixed>> $checks
     * @param array<string, int|float|null> $metrics
     */
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly HealthStatus $status,
        public readonly ?string $message,
        public readonly ?int $responseTimeMs,
        public readonly ?string $checkedAt,
        public readonly array $checks = [],
        public readonly array $metrics = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status->value,
            'message' => $this->message,
            'response_time_ms' => $this->responseTimeMs,
            'checked_at' => $this->checkedAt,
            'checks' => $this->checks,
            'metrics' => $this->metrics,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
