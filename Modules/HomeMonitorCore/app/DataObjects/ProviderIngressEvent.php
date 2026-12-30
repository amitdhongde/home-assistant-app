<?php

namespace Modules\HomeMonitorCore\DataObjects;

use InvalidArgumentException;

/**
 * Transport-aware source envelope received before canonical interpretation.
 */
final class ProviderIngressEvent extends AbstractDataObject
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public readonly string $schemaVersion,
        public readonly string $providerId,
        public readonly string $transport,
        public readonly string $messageType,
        public readonly ?string $accountScope,
        public readonly ?string $externalId,
        public readonly ?string $eventId,
        public readonly ?string $observedAt,
        public readonly string $receivedAt,
        public readonly array $payload,
    ) {
        if (
            $schemaVersion !== '0.1.0'
            || trim($providerId) === ''
            || trim($transport) === ''
            || trim($messageType) === ''
            || trim($receivedAt) === ''
        ) {
            throw new InvalidArgumentException('A provider ingress event is missing a required or supported envelope field.');
        }

        if (! in_array($transport, ['rest', 'websocket', 'mqtt', 'sqs'], true)) {
            throw new InvalidArgumentException('The provider ingress event uses an unsupported transport.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (! is_array($data['payload'] ?? null)) {
            throw new InvalidArgumentException('The provider ingress event payload must be an object.');
        }

        return new self(
            schemaVersion: is_string($data['schemaVersion'] ?? null) ? $data['schemaVersion'] : '',
            providerId: is_string($data['providerId'] ?? null) ? $data['providerId'] : '',
            transport: is_string($data['transport'] ?? null) ? $data['transport'] : '',
            messageType: is_string($data['messageType'] ?? null) ? $data['messageType'] : '',
            accountScope: self::nullableString($data['accountScope'] ?? null),
            externalId: self::nullableString($data['externalId'] ?? null),
            eventId: self::nullableString($data['eventId'] ?? null),
            observedAt: self::nullableString($data['observedAt'] ?? null),
            receivedAt: is_string($data['receivedAt'] ?? null) ? $data['receivedAt'] : '',
            payload: $data['payload'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schemaVersion' => $this->schemaVersion,
            'providerId' => $this->providerId,
            'transport' => $this->transport,
            'messageType' => $this->messageType,
            'accountScope' => $this->accountScope,
            'externalId' => $this->externalId,
            'eventId' => $this->eventId,
            'observedAt' => $this->observedAt,
            'receivedAt' => $this->receivedAt,
            'payload' => $this->payload,
        ];
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
