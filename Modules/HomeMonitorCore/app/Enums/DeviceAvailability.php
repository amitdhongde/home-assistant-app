<?php

namespace Modules\HomeMonitorCore\Enums;

enum DeviceAvailability: string
{
    case ONLINE = 'ONLINE';
    case OFFLINE = 'OFFLINE';
    case UNKNOWN = 'UNKNOWN';
}
