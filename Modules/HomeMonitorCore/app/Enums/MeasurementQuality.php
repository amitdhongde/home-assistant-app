<?php

namespace Modules\HomeMonitorCore\Enums;

enum MeasurementQuality: string
{
    case VALID = 'VALID';
    case STALE = 'STALE';
    case INVALID = 'INVALID';
    case UNAVAILABLE = 'UNAVAILABLE';
    case CONFLICTED = 'CONFLICTED';
}
