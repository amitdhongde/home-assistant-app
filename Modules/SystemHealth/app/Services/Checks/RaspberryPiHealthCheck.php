<?php

namespace Modules\SystemHealth\Services\Checks;

use Illuminate\Support\Facades\Log;
use Modules\SystemHealth\Contracts\RaspberryPiMetricsCollector;
use Modules\SystemHealth\Contracts\SystemHealthChecker;
use Modules\SystemHealth\DataObjects\HealthCheckResult;
use Modules\SystemHealth\Enums\HealthStatus;
use Throwable;

final class RaspberryPiHealthCheck implements SystemHealthChecker
{
    public function __construct(
        private readonly RaspberryPiMetricsCollector $metricsCollector,
    ) {}

    public function id(): string
    {
        return 'raspberry-pi';
    }

    public function name(): string
    {
        return 'Raspberry Pi 5';
    }

    public function check(): HealthCheckResult
    {
        $configuration = (array) config('systemhealth.raspberry_pi.ssh', []);
        $requiredSettings = [
            $configuration['host'] ?? null,
            $configuration['username'] ?? null,
            $configuration['private_key_path'] ?? null,
            $configuration['known_hosts_path'] ?? null,
        ];

        if (in_array(null, $requiredSettings, true) || in_array('', array_map('trim', array_map('strval', $requiredSettings)), true)) {
            return new HealthCheckResult(
                id: $this->id(),
                name: $this->name(),
                status: HealthStatus::Unknown,
                message: 'Raspberry Pi SSH monitoring is not fully configured.',
                responseTimeMs: null,
                checkedAt: now()->toIso8601String(),
            );
        }

        if (
            ! is_file((string) $configuration['private_key_path'])
            || ! is_readable((string) $configuration['private_key_path'])
            || ! is_file((string) $configuration['known_hosts_path'])
            || ! is_readable((string) $configuration['known_hosts_path'])
        ) {
            return new HealthCheckResult(
                id: $this->id(),
                name: $this->name(),
                status: HealthStatus::Unknown,
                message: 'The Raspberry Pi SSH key or known-hosts file is unavailable to Laravel.',
                responseTimeMs: null,
                checkedAt: now()->toIso8601String(),
            );
        }

        $startedAt = microtime(true);

        try {
            $metrics = $this->metricsCollector->collect();
        } catch (Throwable $exception) {
            Log::warning('SystemHealth Raspberry Pi SSH probe failed.', [
                'exception_class' => $exception::class,
                'reason' => $exception->getMessage(),
            ]);

            return new HealthCheckResult(
                id: $this->id(),
                name: $this->name(),
                status: HealthStatus::Offline,
                message: 'The Raspberry Pi could not be reached through its restricted SSH metrics command.',
                responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
                checkedAt: now()->toIso8601String(),
                checks: ['ssh' => ['status' => HealthStatus::Offline->value]],
            );
        }

        $currentWarningKeys = [
            'undervoltage_current',
            'arm_frequency_capped_current',
            'throttled_current',
            'soft_temperature_limit_current',
        ];

        $currentWarnings = array_filter(
            $currentWarningKeys,
            static fn (string $key): bool => (bool) ($metrics[$key] ?? false),
        );

        $hardwareTelemetryAvailable = (bool) ($metrics['vcgencmd_available'] ?? false)
            && (bool) ($metrics['throttled_flags_available'] ?? false)
            && array_key_exists('cpu_temp_celsius', $metrics)
            && array_key_exists('pmic_temp_celsius', $metrics);

        $hardwareStatus = $hardwareTelemetryAvailable && $currentWarnings === []
            ? HealthStatus::Online
            : HealthStatus::Degraded;

        $historicalKeys = [
            'undervoltage_occurred',
            'arm_frequency_capped_occurred',
            'throttled_occurred',
            'soft_temperature_limit_occurred',
        ];

        $checks = [
            'ssh' => [
                'status' => HealthStatus::Online->value,
                'message' => 'The Raspberry Pi restricted SSH metrics command responded.',
            ],
            'hardware' => [
                'status' => $hardwareStatus->value,
                'vcgencmd_available' => (bool) ($metrics['vcgencmd_available'] ?? false),
                'throttled_flags_available' => (bool) ($metrics['throttled_flags_available'] ?? false),
                'current_warnings' => array_values($currentWarnings),
                'historical_conditions' => array_values(array_filter(
                    $historicalKeys,
                    static fn (string $key): bool => (bool) ($metrics[$key] ?? false),
                )),
            ],
        ];

        $status = HealthStatus::combine([HealthStatus::Online, $hardwareStatus]);
        $message = match (true) {
            ! $hardwareTelemetryAvailable => 'The Raspberry Pi is reachable, but some hardware telemetry is unavailable.',
            $currentWarnings !== [] => 'The Raspberry Pi is reachable but reports an active power or thermal warning.',
            default => 'Raspberry Pi OS and hardware health metrics are available.',
        };

        return new HealthCheckResult(
            id: $this->id(),
            name: $this->name(),
            status: $status,
            message: $message,
            responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
            checkedAt: now()->toIso8601String(),
            checks: $checks,
            metrics: $metrics,
        );
    }
}
