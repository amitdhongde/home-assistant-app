<?php

namespace Modules\HomeMonitorCore\Domain\ValueObjects;

use InvalidArgumentException;
use Modules\HomeMonitorCore\DataObjects\AbstractDataObject;

/**
 * A source-specific external reference scoped to a provider installation.
 */
final class ProviderReference extends AbstractDataObject
{
    public function __construct(
        public readonly string $providerId,
        public readonly string $externalId,
        public readonly ?string $accountScope = null,
        public readonly ?string $eventId = null,
        public readonly string|int|null $sequence = null,
    ) {
        if (trim($providerId) === '' || trim($externalId) === '') {
            throw new InvalidArgumentException('A provider reference requires providerId and externalId.');
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $providerId = $data['providerId'] ?? null;
        $externalId = $data['externalId'] ?? null;

        if (! is_string($providerId) || ! is_string($externalId)) {
            throw new InvalidArgumentException('A provider reference requires string providerId and externalId values.');
        }

        return new self(
            providerId: $providerId,
            externalId: $externalId,
            accountScope: self::nullableString($data['accountScope'] ?? null),
            eventId: self::nullableString($data['eventId'] ?? null),
            sequence: is_string($data['sequence'] ?? null) || is_int($data['sequence'] ?? null)
                ? $data['sequence']
                : null,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'providerId' => $this->providerId,
            'externalId' => $this->externalId,
            'accountScope' => $this->accountScope,
            'eventId' => $this->eventId,
            'sequence' => $this->sequence,
        ], static fn (mixed $value): bool => $value !== null);
    }

    private static function nullableString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
