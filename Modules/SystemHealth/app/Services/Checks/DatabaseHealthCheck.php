<?php
namespace Modules\SystemHealth\Services\Checks;

use Illuminate\Support\Facades\DB;
use Modules\SystemHealth\Contracts\SystemHealthChecker;
use Modules\SystemHealth\DataObjects\HealthCheckResult;
use Modules\SystemHealth\Enums\HealthStatus;
use Modules\SystemHealth\Services\DockerContainerInspector;
use Modules\SystemHealth\Services\NodeExporterMetricsCollector;
use Throwable;

final class DatabaseHealthCheck implements SystemHealthChecker
{
    public function __construct(
        private readonly DockerContainerInspector $containerInspector,
        private readonly NodeExporterMetricsCollector $nodeExporterMetrics,
    ) {}
    public function id(): string { return 'database'; }
    public function name(): string { return 'Database'; }

    public function check(): HealthCheckResult
    {
        $connection = config('systemhealth.database.connection') ?: config('database.default');
        $startedAt = microtime(true);
        try {
            DB::connection($connection)->selectOne('SELECT 1');
            $databaseCheck = [
                'status' => HealthStatus::Online->value,
                'message' => 'The database accepted a connection and query.',
                'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        } catch (Throwable) {
            $databaseCheck = [
                'status' => HealthStatus::Offline->value,
                'message' => 'The database connection or health query failed.',
                'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        }

        $checks = ['connection' => $databaseCheck];
        $statuses = [HealthStatus::from($databaseCheck['status'])];
        $metrics = [];
        $containerName = trim((string) config('systemhealth.containers.database', ''));
        $nodeExporterUrl = trim((string) config('systemhealth.database.node_exporter_url', ''));

        if ($containerName !== '') {
            $container = $this->containerInspector->inspect($containerName);
            if ($container !== null) {
                $checks['container'] = $container['check'];
                $containerStatus = HealthStatus::from($container['check']['status']);
                if ($containerStatus !== HealthStatus::Unknown) $statuses[] = $containerStatus;
                $metrics = $container['metrics'];
            }
        } elseif ($nodeExporterUrl !== '') {
            try {
                $metrics = $this->nodeExporterMetrics->collect($nodeExporterUrl, 'database:'.$nodeExporterUrl);
                $checks['host_metrics'] = ['status' => HealthStatus::Online->value];
            } catch (Throwable) {
                $checks['host_metrics'] = ['status' => HealthStatus::Degraded->value];
                if ($statuses[0] === HealthStatus::Online) $statuses[] = HealthStatus::Degraded;
            }
        }

        $status = HealthStatus::combine($statuses);
        return new HealthCheckResult(
            id: $this->id(), name: $this->name(), status: $status,
            message: match ($status) {
                HealthStatus::Online => 'The database is responding.',
                HealthStatus::Offline => 'The database or its configured container is offline.',
                HealthStatus::Degraded => 'The database is responding with a health warning.',
                HealthStatus::Stale => 'Database health data is stale.',
                HealthStatus::Unknown => 'Database health checks are not fully configured.',
            },
            responseTimeMs: $databaseCheck['response_time_ms'] ?? ($checks['container']['response_time_ms'] ?? null),
            checkedAt: now()->toIso8601String(),
            checks: $checks,
            metrics: $metrics,
        );
    }
}
