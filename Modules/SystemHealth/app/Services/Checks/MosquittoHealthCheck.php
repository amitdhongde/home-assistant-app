<?php

namespace Modules\\SystemHealth\\Services\\Checks;

use Illuminate\\Support\\Facades\\Log;
use Modules\\SystemHealth\\Contracts\\MqttBrokerProbe;
use Modules\\SystemHealth\\Contracts\\SystemHealthChecker;
use Modules\\SystemHealth\\DataObjects\\HealthCheckResult;
use Modules\\SystemHealth\\Enums\\HealthStatus;
use Modules\\SystemHealth\\Services\\DockerContainerInspector;
use Throwable;

final class MosquittoHealthCheck implements SystemHealthChecker
{
    public function __construct(
        private readonly MqttBrokerProbe $mqttBrokerProbe,
        private readonly DockerContainerInspector $containerInspector,
    ) {}

    public function id(): string { return 'mosquitto'; }
    public function name(): string { return 'Mosquitto MQTT Broker'; }

    public function check(): HealthCheckResult
    {
        $configuration = (array) config('systemhealth.mosquitto', []);
        $host = trim((string) ($configuration['host'] ?? ''));
        $topic = trim((string) ($configuration['health_topic'] ?? ''));
        $startedAt = microtime(true);

        if ($host === '' || $topic === '') {
            $mqttCheck = [
                'status' => HealthStatus::Unknown->value,
                'message' => 'The MQTT broker host and health topic are not configured.',
                'response_time_ms' => null,
            ];
        } else {
            try {
                $this->mqttBrokerProbe->roundTrip($configuration);
                $mqttCheck = [
                    'status' => HealthStatus::Online->value,
                    'message' => 'Authenticated MQTT publish/subscribe round trip succeeded.',
                    'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            } catch (Throwable $exception) {
                // Log the complete exception chain for diagnosis, but redact MQTT
                // credentials and never return implementation details through the API.
                $sensitiveValues = array_values(array_filter([
                    (string) ($configuration['username'] ?? ''),
                    (string) ($configuration['password'] ?? ''),
                ], static fn (string $value): bool => $value !== ''));

                $exceptionChain = [];
                $currentException = $exception;

                while ($currentException !== null) {
                    $reason = $currentException->getMessage();

                    foreach ($sensitiveValues as $sensitiveValue) {
                        $reason = str_replace($sensitiveValue, '[redacted]', $reason);
                    }

                    $exceptionChain[] = [
                        'exception_class' => $currentException::class,
                        'code' => $currentException->getCode(),
                        'reason' => $reason,
                    ];

                    $currentException = $currentException->getPrevious();
                }

                Log::warning('SystemHealth MQTT probe failed.', [
                    'exception_chain' => $exceptionChain,
                ]);

                $mqttCheck = [
                    'status' => HealthStatus::Offline->value,
                    'message' => 'MQTT authentication or publish/subscribe round trip failed.',
                    'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            }
        }

        $checks = ['mqtt' => $mqttCheck];
        $statuses = [HealthStatus::from($mqttCheck['status'])];
        $metrics = [];
        $container = $this->containerInspector->inspect((string) config('systemhealth.containers.mosquitto', ''));

        if ($container !== null) {
            $checks['container'] = $container['check'];
            $containerStatus = HealthStatus::from($container['check']['status']);

            if ($containerStatus !== HealthStatus::Unknown) {
                $statuses[] = $containerStatus;
            }

            $metrics = $container['metrics'];
        }

        $status = HealthStatus::combine($statuses);

        return new HealthCheckResult(
            id: $this->id(),
            name: $this->name(),
            status: $status,
            message: match ($status) {
                HealthStatus::Online => 'Mosquitto is accepting MQTT traffic.',
                HealthStatus::Offline => 'Mosquitto or its configured container is offline.',
                HealthStatus::Degraded => 'Mosquitto is reachable with a health warning.',
                HealthStatus::Stale => 'Mosquitto health data is stale.',
                HealthStatus::Unknown => 'Mosquitto health checks are not fully configured.',
            },
            responseTimeMs: $mqttCheck['response_time_ms'] ?? ($checks['container']['response_time_ms'] ?? null),
            checkedAt: now()->toIso8601String(),
            checks: $checks,
            metrics: $metrics,
        );
    }
}
