<?php

namespace Modules\SystemHealth\Services;

use Illuminate\Support\Facades\Cache;
use JsonException;
use Modules\SystemHealth\Contracts\RaspberryPiMetricsCollector;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

final class SshRaspberryPiMetricsCollector implements RaspberryPiMetricsCollector
{
    public function collect(): array
    {
        $configuration = (array) config('systemhealth.raspberry_pi.ssh', []);
        $host = trim((string) ($configuration['host'] ?? ''));
        $username = trim((string) ($configuration['username'] ?? ''));
        $privateKeyPath = trim((string) ($configuration['private_key_path'] ?? ''));
        $knownHostsPath = trim((string) ($configuration['known_hosts_path'] ?? ''));

        if ($host === '' || $username === '' || $privateKeyPath === '' || $knownHostsPath === '') {
            throw new RuntimeException('Raspberry Pi SSH monitoring is not fully configured.');
        }

        if (! $this->isValidHost($host)) {
            throw new RuntimeException('The configured Raspberry Pi SSH host is invalid.');
        }

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_.-]*$/D', $username)) {
            throw new RuntimeException('The configured Raspberry Pi SSH username is invalid.');
        }

        if (! is_file($privateKeyPath) || ! is_readable($privateKeyPath)) {
            throw new RuntimeException('The Raspberry Pi SSH private key is not readable by Laravel.');
        }

        if (! is_file($knownHostsPath) || ! is_readable($knownHostsPath)) {
            throw new RuntimeException('The Raspberry Pi SSH known-hosts file is not readable by Laravel.');
        }

        $port = max(1, min(65535, (int) ($configuration['port'] ?? 22)));
        $connectTimeout = max(1, min(30, (int) ($configuration['connect_timeout_seconds'] ?? 5)));
        $commandTimeout = max($connectTimeout + 2, min(60, (int) ($configuration['command_timeout_seconds'] ?? 12)));
        $sshBinary = trim((string) ($configuration['binary'] ?? 'ssh')) ?: 'ssh';
        $destinationHost = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '['.$host.']' : $host;

        // No remote command is supplied. The Pi's SSH account enforces a fixed
        // ForceCommand, so this client cannot select or inject a shell command.
        $command = [
            $sshBinary,
            '-F', '/dev/null',
            '-T',
            '-p', (string) $port,
            '-i', $privateKeyPath,
            '-o', 'BatchMode=yes',
            '-o', 'IdentitiesOnly=yes',
            '-o', 'IdentityAgent=none',
            '-o', 'PreferredAuthentications=publickey',
            '-o', 'PasswordAuthentication=no',
            '-o', 'KbdInteractiveAuthentication=no',
            '-o', 'StrictHostKeyChecking=yes',
            '-o', 'UpdateHostKeys=no',
            '-o', 'UserKnownHostsFile='.$knownHostsPath,
            '-o', 'GlobalKnownHostsFile=/dev/null',
            '-o', 'ConnectTimeout='.$connectTimeout,
            '-o', 'ConnectionAttempts=1',
            '-o', 'ClearAllForwardings=yes',
            '-o', 'ForwardAgent=no',
            '-o', 'ControlMaster=no',
            '-o', 'ControlPath=none',
            '-o', 'LogLevel=ERROR',
            $username.'@'.$destinationHost,
        ];

        try {
            $environment = ['LC_ALL' => 'C'];
            $path = getenv('PATH');
            if (is_string($path) && $path !== '') {
                $environment['PATH'] = $path;
            }

            $process = new Process($command, null, $environment, null, (float) $commandTimeout);
            $process->run();
        } catch (Throwable $exception) {
            throw new RuntimeException('The Raspberry Pi SSH metrics command could not be started or completed.', previous: $exception);
        }

        if (! $process->isSuccessful()) {
            throw new RuntimeException('The Raspberry Pi SSH connection or restricted metrics command failed.');
        }

        try {
            $payload = json_decode(trim($process->getOutput()), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The Raspberry Pi metrics command returned invalid JSON.', previous: $exception);
        }

        if (! is_array($payload) || ($payload['schema_version'] ?? null) !== 1) {
            throw new RuntimeException('The Raspberry Pi metrics response has an unsupported schema.');
        }

        return $this->normalise($payload, $host, $port, $username);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, bool|int|float|string|null>
     */
    private function normalise(array $payload, string $host, int $port, string $username): array
    {
        $cpuTotal = (int) $this->number($payload, 'cpu_total_jiffies');
        $cpuIdle = (int) $this->number($payload, 'cpu_idle_jiffies');
        $memoryTotal = (int) $this->number($payload, 'memory_total_bytes');
        $memoryAvailable = (int) $this->number($payload, 'memory_available_bytes');
        $swapTotal = (int) $this->number($payload, 'swap_total_bytes');
        $swapFree = (int) $this->number($payload, 'swap_free_bytes');
        $diskTotal = (int) $this->number($payload, 'disk_total_bytes');
        $diskUsed = (int) $this->number($payload, 'disk_used_bytes');
        $inodeTotal = (int) $this->number($payload, 'inode_total');
        $inodeFree = (int) $this->number($payload, 'inode_free');
        $uptime = $this->number($payload, 'uptime_seconds');

        if (
            $cpuTotal <= 0 || $cpuIdle < 0 || $cpuIdle > $cpuTotal
            || $memoryTotal <= 0 || $memoryAvailable < 0 || $memoryAvailable > $memoryTotal
            || $swapTotal < 0 || $swapFree < 0 || $swapFree > $swapTotal
            || $diskTotal <= 0 || $diskUsed < 0 || $diskUsed > $diskTotal
            || $inodeTotal <= 0 || $inodeFree < 0 || $inodeFree > $inodeTotal
            || $uptime < 0
        ) {
            throw new RuntimeException('The Raspberry Pi metrics response contains invalid system counters.');
        }

        $metrics = [
            'cpu_cores' => max(1, (int) $this->number($payload, 'cpu_cores')),
            'cpu_load_1m' => round($this->number($payload, 'cpu_load_1m'), 2),
            'cpu_load_5m' => round($this->number($payload, 'cpu_load_5m'), 2),
            'cpu_load_15m' => round($this->number($payload, 'cpu_load_15m'), 2),
            'memory_total_bytes' => $memoryTotal,
            'memory_available_bytes' => $memoryAvailable,
            'memory_used_bytes' => max(0, $memoryTotal - $memoryAvailable),
            'memory_percent' => round((($memoryTotal - $memoryAvailable) / $memoryTotal) * 100, 1),
            'swap_total_bytes' => $swapTotal,
            'swap_free_bytes' => $swapFree,
            'swap_used_bytes' => max(0, $swapTotal - $swapFree),
            'swap_percent' => $swapTotal > 0 ? round((($swapTotal - $swapFree) / $swapTotal) * 100, 1) : 0.0,
            'swap_enabled' => $swapTotal > 0,
            'disk_total_bytes' => $diskTotal,
            'disk_used_bytes' => $diskUsed,
            'disk_available_bytes' => max(0, $diskTotal - $diskUsed),
            'disk_percent' => round(($diskUsed / $diskTotal) * 100, 1),
            'inode_total' => $inodeTotal,
            'inode_free' => $inodeFree,
            'inode_used' => max(0, $inodeTotal - $inodeFree),
            'inode_percent' => round((($inodeTotal - $inodeFree) / $inodeTotal) * 100, 1),
            'uptime_seconds' => (int) $uptime,
            'vcgencmd_available' => (bool) ($payload['vcgencmd_available'] ?? false),
        ];

        foreach (['cpu_temp_celsius', 'pmic_temp_celsius'] as $temperatureKey) {
            $value = $payload[$temperatureKey] ?? null;
            if (is_numeric($value) && is_finite((float) $value)) {
                $metrics[$temperatureKey] = round((float) $value, 1);
            }
        }

        $flags = $payload['throttled_flags'] ?? null;
        $flags = is_numeric($flags) ? max(0, (int) $flags) : null;
        $metrics['throttled_flags_available'] = $flags !== null;

        if ($flags !== null) {
            $metrics['throttled_flags_hex'] = sprintf('0x%08x', $flags);
            $flagMap = [
                'undervoltage_current' => 0,
                'arm_frequency_capped_current' => 1,
                'throttled_current' => 2,
                'soft_temperature_limit_current' => 3,
                'undervoltage_occurred' => 16,
                'arm_frequency_capped_occurred' => 17,
                'throttled_occurred' => 18,
                'soft_temperature_limit_occurred' => 19,
            ];

            foreach ($flagMap as $name => $bit) {
                $metrics[$name] = (bool) ($flags & (1 << $bit));
            }
        } else {
            foreach ([
                'undervoltage_current',
                'arm_frequency_capped_current',
                'throttled_current',
                'soft_temperature_limit_current',
                'undervoltage_occurred',
                'arm_frequency_capped_occurred',
                'throttled_occurred',
                'soft_temperature_limit_occurred',
            ] as $name) {
                $metrics[$name] = false;
            }
        }

        // CPU utilisation is a rate, so it is calculated between two samples
        // taken by Laravel rather than from a single remote /proc/stat reading.
        $cache = Cache::store((string) config('systemhealth.cache_store', 'file'));
        $cacheKey = 'system-health.raspberry-pi.cpu.'.hash('sha256', $host.'|'.$port.'|'.$username);
        $previous = $cache->get($cacheKey);

        if (
            is_array($previous)
            && isset($previous['total'], $previous['idle'])
            && $cpuTotal > (int) $previous['total']
            && $cpuIdle >= (int) $previous['idle']
        ) {
            $totalDelta = $cpuTotal - (int) $previous['total'];
            $idleDelta = min($totalDelta, $cpuIdle - (int) $previous['idle']);
            $metrics['cpu_percent'] = round(max(0, min(100, (1 - ($idleDelta / $totalDelta)) * 100)), 1);
        }

        $cache->put($cacheKey, ['total' => $cpuTotal, 'idle' => $cpuIdle], now()->addMinutes(10));

        return $metrics;
    }

    /** @param array<string, mixed> $payload */
    private function number(array $payload, string $key): float
    {
        $value = $payload[$key] ?? null;

        if (! is_numeric($value) || ! is_finite((float) $value)) {
            throw new RuntimeException('The Raspberry Pi metrics response is missing a required numeric field.');
        }

        return (float) $value;
    }

    private function isValidHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return true;
        }

        return (bool) preg_match(
            '/^(?=.{1,253}$)[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?$/D',
            $host,
        );
    }
}
