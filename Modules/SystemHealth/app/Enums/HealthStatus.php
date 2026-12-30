<?php

namespace Modules\SystemHealth\Enums;

enum HealthStatus: string
{
    case Online = 'online';
    case Offline = 'offline';
    case Degraded = 'degraded';
    case Unknown = 'unknown';
    case Stale = 'stale';

    /**
     * @param list<self> $statuses
     */
    public static function combine(array $statuses): self
    {
        if ($statuses === []) {
            return self::UNKNOWN;
        }

        if (in_array(self::OFFLINE, $statuses, true)) {
            return self::OFFLINE;
        }

        if (in_array(self::DEGRADED, $statuses, true)) {
            return self::DEGRADED;
        }

        if (in_array(self::UNKNOWN, $statuses, true)) {
            return self::UNKNOWN;
        }

        return self::ONLINE;
    }
}
