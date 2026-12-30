<?php

namespace Modules\SystemHealth\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Modules\SystemHealth\Services\SshRaspberryPiMetricsCollector;
use Tests\TestCase;

class SshRaspberryPiMetricsCollectorTest extends TestCase
{
    /** @var list<string> */
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_it_normalises_native_metrics_and_calculates_cpu_from_two_samples(): void
    {
        config()->set('systemhealth.cache_store', 'array');
        Cache::store('array')->flush();

        $sshBinary = $this->temporaryFile();
        $privateKey = $this->temporaryFile();
        $knownHosts = $this->temporaryFile();

        file_put_contents($privateKey, 'test-key');
        file_put_contents($knownHosts, 'test-known-host');
        chmod($privateKey, 0600);

        config()->set('systemhealth.raspberry_pi.ssh', [
            'host' => '192.168.0.104',
            'port' => 22,
            'username' => 'home-monitoring-health',
            'private_key_path' => $privateKey,
            'known_hosts_path' => $knownHosts,
            'binary' => $sshBinary,
            'connect_timeout_seconds' => 2,
            'command_timeout_seconds' => 5,
        ]);

        $this->writeFakeSsh($sshBinary, $this->payload(1_000, 600));
        $collector = app(SshRaspberryPiMetricsCollector::class);

        $firstSample = $collector->collect();
        $this->assertArrayNotHasKey('cpu_percent', $firstSample);
        $this->assertSame(50.0, $firstSample['memory_percent']);
        $this->assertSame(52.4, $firstSample['cpu_temp_celsius']);
        $this->assertSame(41.8, $firstSample['pmic_temp_celsius']);

        $this->writeFakeSsh($sshBinary, $this->payload(1_100, 650));
        $secondSample = $collector->collect();

        $this->assertSame(50.0, $secondSample['cpu_percent']);
        $this->assertSame(50.0, $secondSample['disk_percent']);
        $this->assertSame(25.0, $secondSample['inode_percent']);
        $this->assertSame('0x00000000', $secondSample['throttled_flags_hex']);
    }

    private function temporaryFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'system-health-');

        if ($path === false) {
            $this->fail('Unable to create a temporary test file.');
        }

        $this->temporaryFiles[] = $path;

        return $path;
    }

    /** @param array<string, mixed> $payload */
    private function writeFakeSsh(string $path, array $payload): void
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        $script = "#!/bin/sh\nprintf '%s\\\\n' ".escapeshellarg($json)."\n";
        file_put_contents($path, $script);
        chmod($path, 0700);
    }

    /** @return array<string, mixed> */
    private function payload(int $cpuTotal, int $cpuIdle): array
    {
        return [
            'schema_version' => 1,
            'sampled_at' => '2026-12-30T08:00:00+00:00',
            'cpu_total_jiffies' => $cpuTotal,
            'cpu_idle_jiffies' => $cpuIdle,
            'cpu_cores' => 4,
            'cpu_load_1m' => 0.42,
            'cpu_load_5m' => 0.38,
            'cpu_load_15m' => 0.31,
            'memory_total_bytes' => 8_000_000_000,
            'memory_available_bytes' => 4_000_000_000,
            'swap_total_bytes' => 1_000_000_000,
            'swap_free_bytes' => 900_000_000,
            'disk_total_bytes' => 64_000_000_000,
            'disk_used_bytes' => 32_000_000_000,
            'disk_free_bytes' => 32_000_000_000,
            'inode_total' => 4_000_000,
            'inode_free' => 3_000_000,
            'uptime_seconds' => 86_400,
            'cpu_temp_celsius' => 52.4,
            'pmic_temp_celsius' => 41.8,
            'vcgencmd_available' => true,
            'throttled_flags' => 0,
        ];
    }
}
