<?php

namespace App\Services;

use App\Integrations\Providers\HomeAssistantProvider;

final class HomeAssistantService
{
    public function __construct(
        private readonly HomeAssistantProvider $provider,
    ) {}

    /**
     * Get provider identity and currently implemented features.
     *
     * @return array{
     *     provider_id: string,
     *     provider_version: string,
     *     supported_features: list<string>
     * }
     */
    public function providerMetadata(): array
    {
        return $this->provider->metadata();
    }

    /**
     * Check Home Assistant connectivity and token validity.
     *
     * @return array{
     *     provider_id: string,
     *     provider_version: string,
     *     connection_status: string,
     *     checked_at: string,
     *     error_code: string|null,
     *     http_status: int|null
     * }
     */
    public function healthCheck(): array
    {
        return $this->provider->healthCheck();
    }

    /**
     * Retrieve normalized entity-state snapshots from Home Assistant.
     *
     * @return list<array{
     *     provider_id: string,
     *     external_id: string,
     *     state: string,
     *     attributes: array<string, mixed>,
     *     observed_at: string|null,
     *     provider_reported_at: string|null,
     *     received_at: string,
     *     timestamps: array{
     *         last_changed: string|null,
     *         last_updated: string|null,
     *         last_reported: string|null
     *     }
     * }>
     */
    public function getEntityStates(): array
    {
        return $this->provider->getEntityStates();
    }

    /**
     * Retrieve one normalized entity-state snapshot.
     *
     * @return array{
     *     provider_id: string,
     *     external_id: string,
     *     state: string,
     *     attributes: array<string, mixed>,
     *     observed_at: string|null,
     *     provider_reported_at: string|null,
     *     received_at: string,
     *     timestamps: array{
     *         last_changed: string|null,
     *         last_updated: string|null,
     *         last_reported: string|null
     *     }
     * }
     */
    public function getEntityState(string $entityId): array
    {
        return $this->provider->getEntityState($entityId);
    }
}
