<?php
namespace Modules\SystemHealth\Services\Checks;

use Illuminate\Http\Client\ConnectionException;
use Modules\SystemHealth\Contracts\SystemHealthChecker;
use Modules\SystemHealth\DataObjects\HealthCheckResult;
use Modules\SystemHealth\Enums\HealthStatus;
use Modules\SystemHealth\Services\NodeExporterMetricsCollector;
use Throwable;

final class RaspberryPiHealthCheck implements SystemHealthChecker
{
    public function __construct(private readonly NodeExporterMetricsCollector $metricsCollector) {}
    public function id(): string { return 'raspberry-pi'; }
    public function name(): string { return 'Raspberry Pi 5'; }

    public function check(): HealthCheckResult
    {
        $url = trim((string) config('systemhealth.raspberry_pi.node_exporter_url', ''));
        $startedAt = microtime(true);
        if ($url === '') {
            return new HealthCheckResult(
                id: $this->id(), name: $this->name(), status: HealthStatus::Unknown,
                message: 'The Node Exporter metrics URL is not configured.',
                responseTimeMs: null, checkedAt: now()->toIso8601String(),
            );
        }

        try {
            $metrics = $this->metricsCollector->collect($url, 'raspberry-pi:'.$url);
            return new HealthCheckResult(
                id: $this->id(), name: $this->name(), status: HealthStatus::Online,
                message: 'Raspberry Pi Node Exporter metrics are available.',
                responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
                checkedAt: now()->toIso8601String(),
                checks: ['node_exporter' => ['status' => HealthStatus::Online->value]],
                metrics: $metrics,
            );
        } catch (ConnectionException) {
            return new HealthCheckResult(
                id: $this->id(), name: $this->name(), status: HealthStatus::Offline,
                message: 'The Raspberry Pi metrics endpoint could not be reached.',
                responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
                checkedAt: now()->toIso8601String(),
                checks: ['node_exporter' => ['status' => HealthStatus::Offline->value]],
            );
        } catch (Throwable) {
            return new HealthCheckResult(
                id: $this->id(), name: $this->name(), status: HealthStatus::Degraded,
                message: 'The host metrics agent responded but its metrics could not be interpreted.',
                responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
                checkedAt: now()->toIso8601String(),
                checks: ['node_exporter' => ['status' => HealthStatus::Degraded->value]],
            );
        }
    }
}
