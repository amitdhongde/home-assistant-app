<?php

namespace Modules\SystemHealth\Contracts;

use Modules\SystemHealth\DataObjects\HealthCheckResult;

interface SystemHealthChecker
{
    public function id(): string;

    public function name(): string;

    public function check(): HealthCheckResult;
}
