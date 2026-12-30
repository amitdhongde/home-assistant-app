<?php

namespace Modules\SystemHealth\Services\Checks;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Modules\SystemHealth\Contracts\SystemHealthChecker;
use Modules\SystemHealth\DataObjects\HealthCheckResult;
use Modules\SystemHealth\Enums\HealthStatus;
use Modules\SystemHealth\Services\DockerContainerInspector;
use Throwable;

final class HomeAssistantHealthCheck implements SystemHealthChecker
{
    public function __construct(
        private readonly DockerContainerInspector $containerInspector,
    ) {
    }

    public function id(): string
    {
        return 'home-assistant';
    }

    public function name(): string
    {
        return 'Home Assistant';
    }

    public function check(): HealthCheckResult
    {
        $restConfig = config('homeassistantconnect.rest', []);
        $baseUrl = rtrim(trim((string) ($restConfig['base_url'] ?? '')), '/');
        $accessToken = trim((string) ($restConfig['access_token'] ?? ''));
        $apiStartedAt = microtime(true);

        if ($baseUrl === '' || $accessToken === '') {
            $apiCheck = [
                'status' => HealthStatus::Unknown->value,
                'message' => 'Home Assistant URL and access token are not configured.',
                'response_time_ms' => null,
            ];
        } else {
            try {
                $response = Http::acceptJson()
                    ->withToken($accessToken)
                    ->connectTimeout(max(1, (int) config('systemhealth.timeouts.connect_seconds', 3)))
                    ->timeout(max(1, (int) config('systemhealth.timeouts.request_seconds', 5)))
                    ->get($baseUrl.'/api/');

                $apiStatus = $response->successful()
                    ? HealthStatus::Online
                    : HealthStatus::Degraded;

                $apiCheck = [
                    'status' => $apiStatus->value,
                    'message' => $response->successful()
                        ? 'Home Assistant API is responding.'
                        : 'Home Assistant API returned an unsuccessful response.',
                    'http_status' => $response->status(),
                    'response_time_ms' => (int) round((microtime(true) - $apiStartedAt) * 1000),
                ];
            } catch (ConnectionException) {
                $apiCheck = [
                    'status' => HealthStatus::Offline->value,
                    'message' => 'Home Assistant API could not be reached.',
                    'response_time_ms' => (int) round((microtime(true) - $apiStartedAt) * 1000),
                ];
            } catch (Throwable) {
                $apiCheck = [
                    'status' => HealthStatus::Degraded->value,
                    'message' => 'Home Assistant API check could not be completed.',
                    'response_time_ms' => (int) round((microtime(true) - $apiStartedAt) * 1000),
                ];
            }
        }

        $checks = ['api' => $apiCheck];
        $statuses = [HealthStatus::from($apiCheck['status'])];
        $metrics = [];
        $containerName = (string) config('systemhealth.containers.home_assistant', '');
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
                HealthStatus::Online => 'Home Assistant is responding.',
                HealthStatus::Offline => 'Home Assistant or its container is offline.',
                HealthStatus::Degraded => 'Home Assistant is responding with a health warning.',
                HealthStatus::Stale => 'Home Assistant health data is stale.',
                HealthStatus::Unknown => 'Home Assistant health checks are not fully configured.',
            },
            responseTimeMs: $apiCheck['response_time_ms'] ?? ($checks['container']['response_time_ms'] ?? null),
            checkedAt: now()->toIso8601String(),
            checks: $checks,
            metrics: $metrics,
        );
    }
}
