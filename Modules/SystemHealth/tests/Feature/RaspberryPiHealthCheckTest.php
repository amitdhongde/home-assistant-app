<?php

namespace Modules\SystemHealth\Tests\Feature;

use Modules\SystemHealth\Contracts\RaspberryPiMetricsCollector;
use Modules\SystemHealth\Services\Checks\RaspberryPiHealthCheck;
use RuntimeException;
use Tests\TestCase;

class RaspberryPiHealthCheckTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('systemhealth.raspberry_pi.ssh', [
            'host' => '192.168.0.104',
            'port' => 22,
            'username' => 'home-monitoring-health',
            'private_key_path' => base_path('composer.json'),
            'known_hosts_path' => base_path('phpunit.xml'),
        ]);
    }

    public function test_raspberry_pi_is_online_when_native_metrics_and_hardware_status_are_healthy(): void
    {
        $collector = $this->createMock(RaspberryPiMetricsCollector::class);
        $collector->expects($this->once())->method('collect')->willReturn($this->healthyMetrics());
        app()->instance(RaspberryPiMetricsCollector::class, $collector);

        $result = app(RaspberryPiHealthCheck::class)->check();

        $this->assertSame('online', $result->status->value);
        $this->assertSame('online', $result->checks['ssh']['status']);
        $this->assertSame('online', $result->checks['hardware']['status']);
        $this->assertSame(52.4, $result->metrics['cpu_temp_celsius']);
        $this->assertSame(41.8, $result->metrics['pmic_temp_celsius']);
    }

    public function test_raspberry_pi_is_degraded_when_an_active_hardware_warning_is_reported(): void
    {
        $metrics = $this->healthyMetrics();
        $metrics['undervoltage_current'] = true;

        $collector = $this->createMock(RaspberryPiMetricsCollector::class);
        $collector->expects($this->once())->method('collect')->willReturn($metrics);
        app()->instance(RaspberryPiMetricsCollector::class, $collector);

        $result = app(RaspberryPiHealthCheck::class)->check();

        $this->assertSame('degraded', $result->status->value);
        $this->assertContains('undervoltage_current', $result->checks['hardware']['current_warnings']);
    }

    public function test_historical_throttling_does_not_degrade_a_currently_healthy_pi(): void
    {
        $metrics = $this->healthyMetrics();
        $metrics['undervoltage_occurred'] = true;
        $metrics['throttled_occurred'] = true;

        $collector = $this->createMock(RaspberryPiMetricsCollector::class);
        $collector->expects($this->once())->method('collect')->willReturn($metrics);
        app()->instance(RaspberryPiMetricsCollector::class, $collector);

        $result = app(RaspberryPiHealthCheck::class)->check();

        $this->assertSame('online', $result->status->value);
        $this->assertContains('undervoltage_occurred', $result->checks['hardware']['historical_conditions']);
    }

    public function test_raspberry_pi_is_unknown_when_ssh_configuration_is_missing(): void
    {
        config()->set('systemhealth.raspberry_pi.ssh.host', '');

        $collector = $this->createMock(RaspberryPiMetricsCollector::class);
        $collector->expects($this->never())->method('collect');
        app()->instance(RaspberryPiMetricsCollector::class, $collector);

        $result = app(RaspberryPiHealthCheck::class)->check();

        $this->assertSame('unknown', $result->status->value);
    }

    public function test_raspberry_pi_is_offline_when_the_ssh_metrics_command_fails(): void
    {
        $collector = $this->createMock(RaspberryPiMetricsCollector::class);
        $collector->expects($this->once())->method('collect')->willThrowException(new RuntimeException('SSH failed.'));
        app()->instance(RaspberryPiMetricsCollector::class, $collector);

        $result = app(RaspberryPiHealthCheck::class)->check();

        $this->assertSame('offline', $result->status->value);
        $this->assertSame('offline', $result->checks['ssh']['status']);
    }

    /** @return array<string, bool|int|float|string|null> */
    private function healthyMetrics(): array
    {
        return [
            'cpu_cores' => 4,
            'cpu_percent' => 12.5,
            'cpu_load_1m' => 0.42,
            'cpu_load_5m' => 0.38,
            'cpu_load_15m' => 0.31,
            'memory_total_bytes' => 8_000_000_000,
            'memory_available_bytes' => 4_000_000_000,
            'memory_used_bytes' => 4_000_000_000,
            'memory_percent' => 50.0,
            'swap_total_bytes' => 1_000_000_000,
            'swap_free_bytes' => 900_000_000,
            'swap_used_bytes' => 100_000_000,
            'swap_percent' => 10.0,
            'swap_enabled' => true,
            'disk_total_bytes' => 64_000_000_000,
            'disk_used_bytes' => 32_000_000_000,
            'disk_available_bytes' => 32_000_000_000,
            'disk_percent' => 50.0,
            'inode_total' => 4_000_000,
            'inode_free' => 3_000_000,
            'inode_used' => 1_000_000,
            'inode_percent' => 25.0,
            'uptime_seconds' => 86_400,
            'cpu_temp_celsius' => 52.4,
            'pmic_temp_celsius' => 41.8,
            'vcgencmd_available' => true,
            'throttled_flags_available' => true,
            'throttled_flags_hex' => '0x00000000',
            'undervoltage_current' => false,
            'arm_frequency_capped_current' => false,
            'throttled_current' => false,
            'soft_temperature_limit_current' => false,
            'undervoltage_occurred' => false,
            'arm_frequency_capped_occurred' => false,
            'throttled_occurred' => false,
            'soft_temperature_limit_occurred' => false,
        ];
    }
}
