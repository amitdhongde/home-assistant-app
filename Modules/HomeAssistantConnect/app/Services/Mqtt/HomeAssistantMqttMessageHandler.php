<?php

namespace Modules\HomeAssistantConnect\Services\Mqtt;

use InvalidArgumentException;
use Modules\HomeAssistantConnect\Enums\HomeAssistantTransport;
use Modules\HomeAssistantConnect\Services\HomeAssistantEventPublisher;

/**
 * Entry point called by the Home Assistant MQTT subscriber for each message.
 * The MQTT client and subscription loop are supplied by the transport worker.
 */
final class HomeAssistantMqttMessageHandler
{
    public function __construct(
        private readonly HomeAssistantEventPublisher $eventPublisher,
    ) {
    }

    public function handle(string $topic, string $message, ?string $messageId = null): void
    {
        if (trim($topic) === '') {
            throw new InvalidArgumentException('The Home Assistant MQTT topic cannot be empty.');
        }

        $this->eventPublisher->publish(
            transport: HomeAssistantTransport::MQTT,
            messageType: 'mqtt.message',
            payload: [
                'topic' => $topic,
                'message' => $message,
            ],
            eventId: $messageId,
        );
    }
}
