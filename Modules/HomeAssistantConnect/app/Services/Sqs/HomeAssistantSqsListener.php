<?php

namespace Modules\HomeAssistantConnect\Services\Sqs;

use Modules\HomeAssistantConnect\Enums\HomeAssistantTransport;
use Modules\HomeAssistantConnect\Services\HomeAssistantEventPublisher;

/**
 * Handles one message received from the external Home Assistant SQS queue.
 *
 * An AWS SQS consumer/worker receives and acknowledges messages. This class
 * forwards the message body into the module's event pipeline. This provider
 * queue is distinct from Laravel's internal queue connection.
 */
final class HomeAssistantSqsListener
{
    public function __construct(
        private readonly HomeAssistantEventPublisher $eventPublisher,
    ) {
    }

    public function handle(string $messageBody, ?string $messageId = null): void
    {
        $this->eventPublisher->publish(
            transport: HomeAssistantTransport::SQS,
            messageType: 'sqs.message',
            payload: ['body' => $messageBody],
            eventId: $messageId,
        );
    }
}
