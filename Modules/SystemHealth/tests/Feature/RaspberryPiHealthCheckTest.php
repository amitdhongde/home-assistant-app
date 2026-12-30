<?php

namespace Modules\SystemHealth\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\SystemHealth\Services\Checks\RaspberryPiHealthCheck;
use Tests\TestCase;

class RaspberryPiHealthCheckTest extends TestCase
{
    public function test_raspberry_pi_metrics_include_memory_disk_and_cpu_usage_after_two_samples(): void
    {
        config()->set('systemhealth.cache_store', 'array');
        config()->set('systemhealth.raspberry_pi.node_exporter_url', 'http://pi.example.test/metrics');
        Cache::store('array')->flush();

        $firstSample = $this->metricsSample(100, 70);
        $secondSample = $this->metricsSample(200, 130);

        Http::preventStrayRequests();
        Http::fake([
            'http://pi.example.test/metrics' => Http::sequence()
                ->push($firstSample, 200)
                ->push($secondSample, 200),
        ]);

        $checker = app(RaspberryPiHealthCheck::class);
        $checker->check();
        $result = $checker->check();

        $this->assertSame('online', $result->status->value);
        $this->assertSame(40.0, $result->metrics['cpu_percent']);
        $this->assertSame(50.0, $result->metrics['memory_percent']);
        $this->assertSame(60.0, $result->metrics['disk_percent']);
    }

    public function test_raspberry_pi_is_unknown_when_node_exporter_is_not_configured(): void
    {
        config()->set('systemhealth.raspberry_pi.node_exporter_url', '');

        $result = app(RaspberryPiHealthCheck::class)->check();

        $this->assertSame('unknown', $result->status->value);
    }

    private function metricsSample(float $cpuTotal, float $cpuIdle): string
    {
        return implode("\n", [
            'node_cpu_seconds_total{cpu="0",mode="user"} '.($cpuTotal - $cpuIdle),
            'node_cpu_seconds_total{cpu="0",mode="idle"} '.$cpuIdle,
            'node_memory_MemTotal_bytes 8000000000',
            'node_memory_MemAvailable_bytes 4000000000',
            'node_filesystem_size_bytes{device="/dev/root",fstype="ext4",mountpoint="/"} 1000000000',
            'node_filesystem_avail_bytes{device="/dev/root",fstype="ext4",mountpoint="/"} 400000000',
            'node_boot_time_seconds '.(now()->timestamp - 86400),
        ]);
    }
}
