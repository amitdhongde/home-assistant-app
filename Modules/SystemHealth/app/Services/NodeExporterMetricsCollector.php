<?php
namespace Modules\SystemHealth\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class NodeExporterMetricsCollector
{
    /** @return array<string, int|float|null> */
    public function collect(string $url, string $cacheKey): array
    {
        if (trim($url) === '') throw new RuntimeException('The Node Exporter URL is not configured.');
        $response = Http::connectTimeout(max(1, (int) config('systemhealth.timeouts.connect_seconds', 3)))
            ->timeout(max(1, (int) config('systemhealth.timeouts.request_seconds', 5)))
            ->get($url);
        if (! $response->successful()) throw new RuntimeException('Node Exporter returned an unsuccessful response.');

        $samples = $this->parse($response->body());
        $memoryTotal = $this->firstValue($samples, 'node_memory_MemTotal_bytes');
        $memoryAvailable = $this->firstValue($samples, 'node_memory_MemAvailable_bytes');
        if ($memoryTotal === null || $memoryTotal <= 0 || $memoryAvailable === null) {
            throw new RuntimeException('Node Exporter did not provide the required memory metrics.');
        }

        $memoryUsed = max(0, $memoryTotal - $memoryAvailable);
        $metrics = [
            'memory_percent' => round(($memoryUsed / $memoryTotal) * 100, 1),
            'memory_used_bytes' => (int) $memoryUsed,
            'memory_total_bytes' => (int) $memoryTotal,
        ];
        $this->appendCpuMetrics($samples, $cacheKey, $metrics);

        $diskTotal = $this->rootFilesystemValue($samples, 'node_filesystem_size_bytes');
        $diskAvailable = $this->rootFilesystemValue($samples, 'node_filesystem_avail_bytes');
        if ($diskTotal !== null && $diskTotal > 0 && $diskAvailable !== null) {
            $diskUsed = max(0, $diskTotal - $diskAvailable);
            $metrics['disk_percent'] = round(($diskUsed / $diskTotal) * 100, 1);
            $metrics['disk_used_bytes'] = (int) $diskUsed;
            $metrics['disk_total_bytes'] = (int) $diskTotal;
        }

        $temperatures = $samples['node_hwmon_temp_celsius'] ?? [];
        if ($temperatures !== []) $metrics['temperature_celsius'] = round(max(array_column($temperatures, 'value')), 1);
        $bootTime = $this->firstValue($samples, 'node_boot_time_seconds');
        if ($bootTime !== null) $metrics['uptime_seconds'] = max(0, (int) (now()->timestamp - $bootTime));
        $metrics['sampled_at'] = now()->toIso8601String();

        return $metrics;
    }

    /** @return array<string, list<array{value: float, labels: array<string, string>}>> */
    private function parse(string $body): array
    {
        $samples = [];
        foreach (preg_split('/\r\n|\r|\n/', $body) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            if (! preg_match('/^([a-zA-Z_:][a-zA-Z0-9_:]*)(?:\{([^}]*)\})?\s+([-+]?(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][-+]?\d+)?)(?:\s+\d+)?$/', $line, $matches)) continue;

            $labels = [];
            if (($matches[2] ?? '') !== '') {
                preg_match_all('/([a-zA-Z_][a-zA-Z0-9_]*)="((?:\\\\.|[^"])*)"/', $matches[2], $labelMatches, PREG_SET_ORDER);
                foreach ($labelMatches as $labelMatch) $labels[$labelMatch[1]] = stripcslashes($labelMatch[2]);
            }
            $value = (float) $matches[3];
            if (is_finite($value)) $samples[$matches[1]][] = ['value' => $value, 'labels' => $labels];
        }
        return $samples;
    }

    /**
     * @param array<string, list<array{value: float, labels: array<string, string>}>> $samples
     * @param array<string, int|float|null> $metrics
     */
    private function appendCpuMetrics(array $samples, string $cacheKey, array &$metrics): void
    {
        $rows = $samples['node_cpu_seconds_total'] ?? [];
        if ($rows === []) return;
        $total = array_sum(array_column($rows, 'value'));
        $idle = array_sum(array_map(static fn (array $sample): float =>
            ($sample['labels']['mode'] ?? '') === 'idle' ? $sample['value'] : 0.0, $rows));
        if ($total <= 0) return;

        $cache = Cache::store((string) config('systemhealth.cache_store', 'file'));
        $key = 'system-health.node-exporter.'.hash('sha256', $cacheKey);
        $previous = $cache->get($key);
        if (is_array($previous) && isset($previous['total'], $previous['idle']) && $total > (float) $previous['total']) {
            $delta = $total - (float) $previous['total'];
            $idleDelta = max(0, $idle - (float) $previous['idle']);
            if ($delta > 0) $metrics['cpu_percent'] = round(max(0, min(100, (1 - ($idleDelta / $delta)) * 100)), 1);
        }
        $cache->put($key, ['total' => $total, 'idle' => $idle], now()->addMinutes(5));
    }

    /** @param array<string, list<array{value: float, labels: array<string, string>}>> $samples */
    private function firstValue(array $samples, string $name): ?float
    {
        return isset($samples[$name][0]) ? $samples[$name][0]['value'] : null;
    }

    /** @param array<string, list<array{value: float, labels: array<string, string>}>> $samples */
    private function rootFilesystemValue(array $samples, string $name): ?float
    {
        foreach ($samples[$name] ?? [] as $sample) {
            if (($sample['labels']['mountpoint'] ?? null) === '/'
                && ! in_array($sample['labels']['fstype'] ?? '', ['tmpfs', 'overlay', 'squashfs', 'ramfs'], true)) {
                return $sample['value'];
            }
        }
        return null;
    }
}
