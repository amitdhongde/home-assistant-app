<?php
namespace Modules\SystemHealth\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;
use JsonException;

final class HealthHistoryStore
{
    private const DIRECTORY = 'system-health/history';

    /** @param array<string, mixed> $snapshot */
    public function append(array $snapshot): void
    {
        $disk = Storage::disk((string) config('systemhealth.history_disk', 'local'));
        $checkedAt = CarbonImmutable::parse((string) $snapshot['checked_at'])->utc();
        $path = self::DIRECTORY.'/'.$checkedAt->format('Y-m-d').'.jsonl';
        $disk->append($path, json_encode($snapshot, JSON_THROW_ON_ERROR));
        $this->pruneExpiredFiles();
    }

    /** @return list<array<string, mixed>> */
    public function forTarget(string $targetId, ?string $from = null, ?string $to = null, int $limit = 100): array
    {
        $disk = Storage::disk((string) config('systemhealth.history_disk', 'local'));
        $retentionDays = max(1, (int) config('systemhealth.history_retention_days', 30));
        $end = $to !== null ? $this->parseBound($to, false) : CarbonImmutable::now('UTC');
        $start = $from !== null ? $this->parseBound($from, true) : $end->subDay();
        $earliest = CarbonImmutable::now('UTC')->subDays($retentionDays)->startOfDay();

        if ($start->lt($earliest)) $start = $earliest;
        if ($start->gt($end)) return [];

        $records = [];
        $day = $start->startOfDay();
        $lastDay = $end->startOfDay();

        while ($day->lte($lastDay)) {
            $path = self::DIRECTORY.'/'.$day->format('Y-m-d').'.jsonl';
            if ($disk->exists($path)) {
                foreach (preg_split('/\r\n|\r|\n/', $disk->get($path)) ?: [] as $line) {
                    if (trim($line) === '') continue;
                    try {
                        $snapshot = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                    } catch (JsonException) {
                        continue;
                    }
                    if (! is_array($snapshot) || ! is_array($snapshot['targets'] ?? null)) continue;

                    foreach ($snapshot['targets'] as $target) {
                        if (! is_array($target) || ($target['id'] ?? null) !== $targetId || empty($target['checked_at'])) continue;
                        $checkedAt = CarbonImmutable::parse((string) $target['checked_at'])->utc();
                        if ($checkedAt->lt($start) || $checkedAt->gt($end)) continue;
                        $records[] = $target;
                    }
                }
            }
            $day = $day->addDay();
        }

        usort($records, static fn (array $left, array $right): int =>
            strcmp((string) ($right['checked_at'] ?? ''), (string) ($left['checked_at'] ?? ''))
        );

        return array_slice($records, 0, max(1, min(500, $limit)));
    }

    private function parseBound(string $value, bool $start): CarbonImmutable
    {
        $date = CarbonImmutable::parse($value, 'UTC')->utc();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) return $date;
        return $start ? $date->startOfDay() : $date->endOfDay();
    }

    private function pruneExpiredFiles(): void
    {
        $disk = Storage::disk((string) config('systemhealth.history_disk', 'local'));
        $cutoff = CarbonImmutable::now('UTC')
            ->subDays(max(1, (int) config('systemhealth.history_retention_days', 30)))
            ->toDateString();

        foreach ($disk->files(self::DIRECTORY) as $path) {
            $filename = basename($path);
            if (preg_match('/^(\d{4}-\d{2}-\d{2})\.jsonl$/', $filename, $matches) && $matches[1] < $cutoff) {
                $disk->delete($path);
            }
        }
    }
}
