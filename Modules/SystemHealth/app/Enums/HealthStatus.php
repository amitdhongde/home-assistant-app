<?php
namespace Modules\SystemHealth\Enums;

enum HealthStatus: string
{
    case Online = 'online';
    case Offline = 'offline';
    case Degraded = 'degraded';
    case Unknown = 'unknown';
    case Stale = 'stale';

    /** @param list<self> $statuses */
    public static function combine(array $statuses): self
    {
        if ($statuses === []) return self::Unknown;
        foreach ([self::Offline, self::Degraded, self::Stale, self::Unknown] as $priority) {
            if (in_array($priority, $statuses, true)) return $priority;
        }
        return self::Online;
    }
}
