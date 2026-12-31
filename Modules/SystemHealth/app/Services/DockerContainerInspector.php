<?php

namespace Modules\SystemHealth\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\SystemHealth\Enums\HealthStatus;
use Throwable;

final class DockerContainerInspector
{
    /**
     * @return array{
     *     check: array<string, mixed>,
     *     metrics: array<string, int|float|null>
     * }|null
     */
    public function inspect(string $containerName): ?array
    {
        $baseUrl = rtrim(trim((string) config('systemhealth.docker.api_url', '')), '/');
        $containerName = trim($containerName);

        if ($baseUrl === '' || $containerName === '') {
            return null;
        }

        $apiVersion = trim((string) config('systemhealth.docker.api_version', 'v1.41'), '/');
        $containerPath = rawurlencode($containerName);
        $url = $baseUrl.'/'.$apiVersion.'/containers/'.$containerPath;
        $startedAt = microtime(true);

        try {
            $response = $this->request($url.'/json');

            if ($response->notFound()) {
                return $this->result(
                    HealthStatus::Offline,
                    'The configured container was not found.',
                    (int) round((microtime(true) - $startedAt) * 1000),
                    'not-found',
                    'unknown',
                );
            }

            if (! $response->successful()) {
                return $this->result(
                    HealthStatus::Unknown,
                    'Container inspection is unavailable.',
                    (int) round((microtime(true) - $startedAt) * 1000),
                    'unknown',
                    'unknown',
                );
            }

            $state = $response->json('State', []);
            $state = is_array($state) ? $state : [];
            $running = (bool) ($state['Running'] ?? false);
            $healthStatus = (string) data_get($state, 'Health.Status', 'not-configured');
            $containerState = (string) ($state['Status'] ?? ($running ? 'running' : 'unknown'));

            $status = ! $running
                ? HealthStatus::Offline
                : ($healthStatus === 'unhealthy' || $healthStatus === 'starting'
                    ? HealthStatus::Degraded
                    : HealthStatus::Online);

            $message = match ($status) {
                HealthStatus::Offline => 'The container is not running.',
                HealthStatus::Degraded => 'The container health check is not healthy.',
                default => 'The container is running.',
            };

            $metrics = [];

            if ($running) {
                $statsResponse = $this->request($url.'/stats?stream=false');

                if ($statsResponse->successful()) {
                    $metrics = $this->mapStats($statsResponse->json());
                }
            }

            return [
                'check' => [
                    'status' => $status->value,
                    'message' => $message,
                    'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                    'container_state' => $containerState,
                    'health_status' => $healthStatus,
                ],
                'metrics' => $metrics,
            ];
        } catch (ConnectionException) {
            return $this->result(
                HealthStatus::Unknown,
                'The Docker API proxy is unreachable.',
                (int) round((microtime(true) - $startedAt) * 1000),
                'unknown',
                'unknown',
            );
        } catch (Throwable) {
            return $this->result(
                HealthStatus::Unknown,
                'Container inspection could not be completed.',
                (int) round((microtime(true) - $startedAt) * 1000),
                'unknown',
                'unknown',
            );
        }
    }

    private function request(string $url): \Illuminate\Http\Client\Response
    {
        return Http::acceptJson()
            ->connectTimeout(max(1, (int) config('systemhealth.timeouts.connect_seconds', 3)))
            ->timeout(max(1, (int) config('systemhealth.timeouts.request_seconds', 5)))
            ->withOptions([
                'verify' => (bool) config('systemhealth.docker.verify_ssl', true),
            ])
            ->get($url);
    }

    /**
     * @param array<string, mixed>|null $stats
     * @return array<string, int|float|null>
     */
    private function mapStats(?array $stats): array
    {
        if (! is_array($stats)) {
            return [];
        }

        $cpuStats = is_array($stats['cpu_stats'] ?? null) ? $stats['cpu_stats'] : [];
        $previousCpuStats = is_array($stats['precpu_stats'] ?? null) ? $stats['precpu_stats'] : [];
        $cpuUsage = (int) data_get($cpuStats, 'cpu_usage.total_usage', 0);
        $previousCpuUsage = (int) data_get($previousCpuStats, 'cpu_usage.total_usage', 0);
        $systemUsage = (int) ($cpuStats['system_cpu_usage'] ?? 0);
        $previousSystemUsage = (int) ($previousCpuStats['system_cpu_usage'] ?? 0);
        $cpuDelta = $cpuUsage - $previousCpuUsage;
        $systemDelta = $systemUsage - $previousSystemUsage;
        $onlineCpus = max(1, (int) ($cpuStats['online_cpus'] ?? count(data_get($cpuStats, 'cpu_usage.percpu_usage', []))));

        $metrics = [
            'cpu_percent' => $cpuDelta > 0 && $systemDelta > 0
                ? round(($cpuDelta / $systemDelta) * $onlineCpus * 100, 1)
                : null,
        ];

        $memoryUsage = (int) data_get($stats, 'memory_stats.usage', 0);
        $memoryLimit = (int) data_get($stats, 'memory_stats.limit', 0);
        $memoryCache = (int) (
            data_get($stats, 'memory_stats.stats.total_inactive_file')
            ?? data_get($stats, 'memory_stats.stats.cache')
            ?? 0
        );
        $workingSet = max(0, $memoryUsage - $memoryCache);

        if ($memoryLimit > 0) {
            $metrics['memory_percent'] = round(($workingSet / $memoryLimit) * 100, 1);
            $metrics['memory_used_bytes'] = $workingSet;
            $metrics['memory_limit_bytes'] = $memoryLimit;
        }

        return $metrics;
    }

    /**
     * @return array{
     *     check: array<string, mixed>,
     *     metrics: array<string, int|float|null>
     * }
     */
    private function result(
        HealthStatus $status,
        string $message,
        int $responseTimeMs,
        string $containerState,
        string $healthStatus,
    ): array {
        return [
            'check' => [
                'status' => $status->value,
                'message' => $message,
                'response_time_ms' => $responseTimeMs,
                'container_state' => $containerState,
                'health_status' => $healthStatus,
            ],
            'metrics' => [],
        ];
    }
}
