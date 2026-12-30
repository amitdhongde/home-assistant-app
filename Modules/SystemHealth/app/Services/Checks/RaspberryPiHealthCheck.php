<?php

namespace Modules\SystemHealth\Services\Checks;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\SystemHealth\Contracts\SystemHealthChecker;
use Modules\SystemHealth\DataObjects\HealthCheckResult;
use Modules\SystemHealth\Enums\HealthStatus;
use Throwable;

final class RaspberryPiHealthCheck implements SystemHealthChecker
{
    public function id(): string
    {
        return 'raspberry-pi';
    }

    public function name(): string
    {
        return 'Raspberry Pi';
    }

    public function check(): HealthCheckResult
    {
        $metricsUrl = trim((string) config('systemhealth.raspberry_pi.node_exporter_url', ''));
        $startedAt = microtime(true);

        if ($metricsUrl === '') {
            return new HealthCheckResult(
                id: $this->id(),
                name: $this->name(),
                status: HealthStatus::Unknown,
                message: 'The Node Exporter metrics URL is not configured.',
                responseTimeMs: null,
                checkedAt: now()->toIso8601String(),
            );
        }

        try {
            $response = Http::connectTimeout(max(1, (int) config('systemhealth.timeouts.connect_seconds', 3)))
                ->timeout(max(1, (int) config('systemhealth.timeouts.request_seconds', 5)))
                ->get($metricsUrl);

            if (! $response->successful()) {
                return new HealthCheckResult(
                    id: $this->id(),
                    name: $this->name(),
                    status: HealthStatus::Degraded,
                    message: 'Node Exporter returned an unsuccessful response.',
                    responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
                    checkedAt: now()->toIso8601String(),
                );
            }

            $samples = $this->parseMetrics($response->body());
            $metrics = $this->collectHostMetrics($samples, $metricsUrl);

            return new HealthCheckResult(
                id: $this->id(),
                name: $this->name(),
                status: HealthStatus::Online,
                message: 'Raspberry Pi metrics are available.',
                responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
                checkedAt: now()->toIso8601String(),
                checks: [
                    'node_exporter' => [
                        'status' => HealthStatus::Online->value,
                        'message' => 'Node Exporter is responding.',
                    ],
                ],
                metrics: $metrics,
            );
        } catch (ConnectionException) {
            return new HealthCheckResult(
                id: $this->id(),
                name: $this->name(),
                status: HealthStatus::Offline,
                message: 'The Raspberry Pi metrics endpoint could not be reached.',
                responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
                checkedAt: now()->toIso8601String(),
            );
        } catch (Throwable) {
            return new HealthCheckResult(
                id: $this->id(),
                name: $this->name(),
                status: HealthStatus::Degraded,
                message: 'Raspberry Pi metrics could not be interpreted.',
                responseTimeMs: (int) round((microtime(true) - $startedAt) * 1000),
                checkedAt: now()->toIso8601String(),
            );
        }
    }

    /**
     * @return array<string, list<array{value: float, labels: array<string, string>}>>
     */
    private function parseMetrics(string $body): array
    {
        $samples = [];

        foreach (preg_split('/\r?\n/', $body) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (! preg_match(
                '/^([a-zA-Z_:][a-zA-Z0-9_:]*)(?:\{([^}]*)\})?\s+([-+]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][-+]?\d+)?)(?:\s+\d+)?$/',
                $line,
                $matches,
            )) {
                continue;
            }

            $labels = [];

            if (($matches[2] ?? '') !== '') {
                preg_match_all(
                    '/([a-zA-Z_][a-zA-Z0-9_]*)="((?:\\\\.|[^"])*)"/',
                    $matches[2],
                    $labelMatches,
                    PREG_SET_ORDER,
                );

                foreach ($labelMatches as $labelMatch) {
                    $labels[$labelMatch[1]] = stripcslashes($labelMatch[2]);
                }
            }

            $value = (float) $matches[3];

            if (is_finite($value)) {
                $samples[$matches[1]][] = [
                    'value' => $value,
                    'labels' => $labels,
                ];
            }
        }

        return $samples;
    }

    /**
     * @param array<string, list<array{value: float, labels: array<string, string>}>> $samples
     * @return array<string, int|float|null>
     */
    private function collectHostMetrics(array $samples, string $metricsUrl): array
    {
        $metrics = [];
        $totalCpuSeconds = 0.0;
        $idleCpuSeconds = 0.0;

        foreach ($samples['node_cpu_seconds_total'] ?? [] as $sample) {
            $totalCpuSeconds += $sample['value'];

            if (($sample['labels']['mode'] ?? null) === 'idle') {
                $idleCpuSeconds += $sample['value'];
            }
        }

        if ($totalCpuSeconds > 0) {
            $cache = Cache::store((string) config('systemhealth.cache_store', 'file'));
            $cpuCacheKey = 'system-health.node-exporter.'.hash('sha256', $metricsUrl);
            $previous = $cache->get($cpuCacheKey);

            if (
                is_array($previous)
                && isset($previous['total'], $previous['idle'])
                && $totalCpuSeconds > (float) $previous['total']
            ) {
                $totalDelta = $totalCpuSeconds - (float) $previous['total'];
                $idleDelta = max(0, $idleCpuSeconds - (float) $previous['idle']);

                if ($totalDelta > 0) {
                    $metrics['cpu_percent'] = round(
                        max(0, min(100, (1 - ($idleDelta / $totalDelta)) * 100)),
                        1,
                    );
                }
            }

            $cache->put($cpuCacheKey, [
                'total' => $totalCpuSeconds,
                'idle' => $idleCpuSeconds,
            ], now()->addMinutes(5));
        }

        $memoryTotal = $this->firstMetricValue($samples, 'node_memory_MemTotal_bytes');
        $memoryAvailable = $this->firstMetricValue($samples, 'node_memory_MemAvailable_bytes');

        if ($memoryTotal !== null && $memoryTotal > 0 && $memoryAvailable !== null) {
            $memoryUsed = max(0, $memoryTotal - $memoryAvailable);
            $metrics['memory_percent'] = round(($memoryUsed / $memoryTotal) * 100, 1);
            $metrics['memory_used_bytes'] = (int) $memoryUsed;
            $metrics['memory_total_bytes'] = (int) $memoryTotal;
        }

        $diskTotal = $this->firstFilesystemMetric($samples, 'node_filesystem_size_bytes');
        $diskAvailable = $this->firstFilesystemMetric($samples, 'node_filesystem_avail_bytes');

        if ($diskTotal !== null && $diskTotal > 0 && $diskAvailable !== null) {
            $diskUsed = max(0, $diskTotal - $diskAvailable);
            $metrics['disk_percent'] = round(($diskUsed / $diskTotal) * 100, 1);
            $metrics['disk_used_bytes'] = (int) $diskUsed;
            $metrics['disk_total_bytes'] = (int) $diskTotal;
        }

        $bootTime = $this->firstMetricValue($samples, 'node_boot_time_seconds');

        if ($bootTime !== null) {
            $metrics['uptime_seconds'] = max(0, (int) (now()->timestamp - $bootTime));
        }

        return $metrics;
    }

    /**
     * @param array<string, list<array{value: float, labels: array<string, string>}>> $samples
     */
    private function firstMetricValue(array $samples, string $metricName): ?float
    {
        return isset($samples[$metricName][0])
            ? $samples[$metricName][0]['value']
            : null;
    }

    /**
     * @param array<string, list<array{value: float, labels: array<string, string>}>> $samples
     */
    private function firstFilesystemMetric(array $samples, string $metricName): ?float
    {
        foreach ($samples[$metricName] ?? [] as $sample) {
            if (
                ($sample['labels']['mountpoint'] ?? null) === '/'
                && ! in_array($sample['labels']['fstype'] ?? '', ['tmpfs', 'overlay', 'squashfs'], true)
            ) {
                return $sample['value'];
            }
        }

        return null;
    }
}
