<?php

namespace Modules\HomeAssistantConnect\Enums;

enum HomeAssistantTransport: string
{
    case REST = 'rest';
    case WEBSOCKET = 'websocket';
    case MQTT = 'mqtt';
    case SQS = 'sqs';
}
