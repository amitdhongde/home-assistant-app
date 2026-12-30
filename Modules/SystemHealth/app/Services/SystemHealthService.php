<?php

namespace Modules\SystemHealth\Services;

use Illuminate\Support\Facades\Cache;
use Modules\SystemHealth\Contracts\SystemHealthChecker;
use Modules\SystemHealth\DataObjects\HealthCheckResult;
use Modules\SystemHealth\Enums\HealthStatus;
use Modules\SystemHealth\Services\Checks\DatabaseHealthCheck;
use Modules\SystemHealth\Services\Checks\HomeAssistantHealthCheck;
use Modules\SystemHealth\Services\Checks\MosquittoHealthCheck;
use Modules\SystemHealth\Services\Checks\RaspberryPiHealthCheck;
use Throwable;

final class SystemHealthService
{
    private const CACHE_KEY = 'system-health.latest';

    /**
     * @var list<SystemHealthChecker>
     */
    private readonly array $checkers;

    public function __construct(
        HomeAssistantHealthCheck $homeAssistant,
        MosquittoHealthCheck $mosquitto,
        RaspberryPiHealthCheck $raspberryPi,
        DatabaseHealthCheck $database,
    ) {
        $this->checkers = [$homeAssistant, $mosquitto, $raspberryPi, $database];
    }

    /**
     * Run every configured check and save the resulting snapshot outside the monitored database.
     *
     * @return array<string, mixed>
     */
    public function runChecks(): array
    {
        $results = [];

        foreach ($this->checkers as $checker) {
            try {
                $results[] = $checker->check()->toArray();
            } catch (Throwable) {
                $results[] = (new HealthCheckResult(
                    id: $checker->id(),
                    name: $checker->name(),
                    status: HealthStatus::Unknown,
                    message: 'The health check could not be completed.',
                    responseTimeMs: null,
                    checkedAt: now()->toIso8601String(),
                ))->toArray();
            }
        }

        $statuses = array_map(
            static fn (array $target): HealthStatus => HealthStatus::from($target['status']),
            $results,
        );

        $snapshot = [
            'overall_status' => HealthStatus::combine($statuses)->value,
            'checked_at' => now()->toIso8601String(),
            'targets' => $results,
        ];

        $this->cache()->put(
            self::CACHE_KEY,
            $snapshot,
            now()->addMinutes(max(3, (int) config('systemhealth.stale_after_seconds', 120) / 60 + 2)),
        );

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    public function latest(): array
    {
        $snapshot = $this->cache()->get(self::CACHE_KEY);

        if (! is_array($snapshot) || ! isset($snapshot['targets']) || ! is_array($snapshot['targets'])) {
            return $this->unknownSnapshot();
        }

        $checkedAt = isset($snapshot['checked_at']) ? strtotime((string) $snapshot['checked_at']) : false;

        if ($checkedAt === false) {
            return $this->unknownSnapshot();
        }

        $ageSeconds = max(0, now()->timestamp - $checkedAt);
        $snapshot['age_seconds'] = $ageSeconds;

        if ($ageSeconds > max(1, (int) config('systemhealth.stale_after_seconds', 120))) {
            foreach ($snapshot['targets'] as &$target) {
                $target['last_known_status'] = $target['status'];
                $target['status'] = HealthStatus::Stale->value;
                $target['message'] = 'The last health check is older than the allowed freshness window.';
            }

            unset($target);
            $snapshot['overall_status'] = HealthStatus::Stale->value;
        }

        return $snapshot;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function target(string $targetId): ?array
    {
        foreach ($this->latest()['targets'] as $target) {
            if (($target['id'] ?? null) === $targetId) {
                return $target;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function unknownSnapshot(): array
    {
        $targets = [];

        foreach ($this->checkers as $checker) {
            $targets[] = (new HealthCheckResult(
                id: $checker->id(),
                name: $checker->name(),
                status: HealthStatus::Unknown,
                message: 'No scheduled health check has completed yet.',
                responseTimeMs: null,
                checkedAt: null,
            ))->toArray();
        }

        return [
            'overall_status' => HealthStatus::Unknown->value,
            'checked_at' => null,
            'age_seconds' => null,
            'targets' => $targets,
        ];
    }

    private function cache(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store((string) config('systemhealth.cache_store', 'file'));
    }
}
