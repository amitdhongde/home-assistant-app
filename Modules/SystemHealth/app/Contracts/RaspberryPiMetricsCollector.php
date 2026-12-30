<?php

namespace Modules\SystemHealth\Contracts;

interface RaspberryPiMetricsCollector
{
    /**
     * @return array<string, bool|int|float|string|null>
     */
    public function collect(): array;
}
