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
            return self::Unknown;
        }

        if (in_array(self::Offline, $statuses, true)) {
            return self::Offline;
        }

        if (in_array(self::Degraded, $statuses, true)) {
            return self::Degraded;
        }

        if (in_array(self::Unknown, $statuses, true)) {
            return self::Unknown;
        }

        return self::Online;
    }
}
