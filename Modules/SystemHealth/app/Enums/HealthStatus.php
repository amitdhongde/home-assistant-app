<?php

namespace Modules\SystemHealth\Enums;

enum HealthStatus: string
{
    case ONLINE = 'online';
    case OFFLINE = 'offline';
    case DEGRADED = 'degraded';
    case UNKNOWN = 'unknown';
    case STALE = 'stale';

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
