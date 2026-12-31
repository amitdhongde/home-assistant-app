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
    public function __construct(private readonly DockerContainerInspector $containerInspector) {}
    public function id(): string { return 'home-assistant'; }
    public function name(): string { return 'Home Assistant'; }

    public function check(): HealthCheckResult
    {
        $restConfig = (array) config('homeassistantconnect.rest', []);
        $baseUrl = rtrim(trim((string) ($restConfig['base_url'] ?? '')), '/');
        $token = trim((string) ($restConfig['access_token'] ?? ''));
        $startedAt = microtime(true);

        if ($baseUrl === '' || $token === '') {
            $apiCheck = [
                'status' => HealthStatus::Unknown->value,
                'message' => 'Home Assistant URL and access token are not configured.',
                'response_time_ms' => null,
            ];
        } else {
            try {
                $response = Http::acceptJson()
                    ->withToken($token)
                    ->connectTimeout(max(1, (int) config('systemhealth.timeouts.connect_seconds', 3)))
                    ->timeout(max(1, (int) config('systemhealth.timeouts.request_seconds', 5)))
                    ->withOptions(['verify' => (bool) ($restConfig['verify_ssl'] ?? true)])
                    ->get($baseUrl.'/api/');

                $ready = $response->successful() && $response->json('message') === 'API running.';
                $apiStatus = $ready
                    ? HealthStatus::Online
                    : ($response->successful() || in_array($response->status(), [401, 403], true)
                        ? HealthStatus::Degraded
                        : HealthStatus::Offline);
                $apiCheck = [
                    'status' => $apiStatus->value,
                    'message' => match ($apiStatus) {
                        HealthStatus::Online => 'Home Assistant API is responding.',
                        HealthStatus::Degraded => 'Home Assistant API responded but did not pass its readiness check.',
                        default => 'Home Assistant API returned an unsuccessful response.',
                    },
                    'http_status' => $response->status(),
                    'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            } catch (ConnectionException) {
                $apiCheck = [
                    'status' => HealthStatus::Offline->value,
                    'message' => 'Home Assistant API could not be reached.',
                    'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            } catch (Throwable) {
                $apiCheck = [
                    'status' => HealthStatus::Degraded->value,
                    'message' => 'Home Assistant API check could not be completed.',
                    'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                ];
            }
        }

        $checks = ['api' => $apiCheck];
        $statuses = [HealthStatus::from($apiCheck['status'])];
        $container = $this->containerInspector->inspect((string) config('systemhealth.containers.home_assistant', ''));
        $metrics = [];

        if ($container !== null) {
            $checks['container'] = $container['check'];
            $containerStatus = HealthStatus::from($container['check']['status']);
            if ($containerStatus !== HealthStatus::Unknown) $statuses[] = $containerStatus;
            $metrics = $container['metrics'];
        }

        $status = HealthStatus::combine($statuses);

        return new HealthCheckResult(
            id: $this->id(), name: $this->name(), status: $status,
            message: match ($status) {
                HealthStatus::Online => 'Home Assistant is responding.',
                HealthStatus::Offline => 'Home Assistant or its configured container is offline.',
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
