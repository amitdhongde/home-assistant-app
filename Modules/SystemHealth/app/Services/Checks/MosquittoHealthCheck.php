<?php

namespace Modules\SystemHealth\Services\Checks;

use Modules\SystemHealth\Contracts\MqttBrokerProbe;
use Modules\SystemHealth\Contracts\SystemHealthChecker;
use Modules\SystemHealth\DataObjects\HealthCheckResult;
use Modules\SystemHealth\Enums\HealthStatus;
use Modules\SystemHealth\Services\DockerContainerInspector;
use Throwable;

final class MosquittoHealthCheck implements SystemHealthChecker
{
    public function __construct(
        private readonly MqttBrokerProbe $mqttBrokerProbe,
        private readonly DockerContainerInspector $containerInspector,
    ) {
    }

    public function id(): string
    {
        return 'mosquitto';
    }

    public function name(): string
    {
        return 'Mosquitto MQTT Broker';
    }

    public function check(): HealthCheckResult
    {
        $configuration = config('systemhealth.mosquitto', []);
        $host = trim((string) ($configuration['host'] ?? ''));
        $startedAt = microtime(true);

        if ($host === '') {
            $mqttCheck = [
                'status' => HealthStatus::UNKNOWN->value,
                'message' => 'The MQTT broker host is not configured.',
                'response_time_ms' => null,
            ];
        } else {
            try {
                $this->mqttBrokerProbe->connect($configuration);

                $mqttCheck = [
                    'status' => HealthStatus::ONLINE->value,
                    'message' => 'MQTT connection and authentication succeeded.',
                    'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            } catch (Throwable) {
                $mqttCheck = [
                    'status' => HealthStatus::OFFLINE->value,
                    'message' => 'An MQTT session could not be established.',
                    'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            }
        }

        $checks = ['mqtt' => $mqttCheck];
        $statuses = [HealthStatus::from($mqttCheck['status'])];
        $metrics = [];
        $containerName = (string) config('systemhealth.containers.mosquitto', '');
        $container = $this->containerInspector->inspect($containerName);

        if ($container !== null) {
            $checks['container'] = $container['check'];
            $statuses[] = HealthStatus::from($container['check']['status']);
            $metrics = $container['metrics'];
        }

        $status = HealthStatus::combine($statuses);

        return new HealthCheckResult(
            id: $this->id(),
            name: $this->name(),
            status: $status,
            message: match ($status) {
                HealthStatus::ONLINE => 'Mosquitto accepted an MQTT connection.',
                HealthStatus::OFFLINE => 'Mosquitto or its container is offline.',
                HealthStatus::DEGRADED => 'Mosquitto is reachable with a health warning.',
                HealthStatus::STALE => 'Mosquitto health data is stale.',
                HealthStatus::UNKNOWN => 'Mosquitto health checks are not fully configured.',
            },
            responseTimeMs: $mqttCheck['response_time_ms'] ?? ($checks['container']['response_time_ms'] ?? null),
            checkedAt: now()->toIso8601String(),
            checks: $checks,
            metrics: $metrics,
        );
    }
}
