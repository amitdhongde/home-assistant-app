<?php

namespace App\Integrations\Providers;

use App\Services\HomeAssistant\HomeAssistantApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use UnexpectedValueException;

final class HomeAssistantProvider
{
    public const PROVIDER_ID = 'home-assistant';

    public const PROVIDER_VERSION = '0.1.0';

    public function __construct(
        private readonly HomeAssistantApiClient $apiClient,
    ) {}

    /**
     * @return array{
     *     provider_id: string,
     *     provider_version: string,
     *     supported_features: list<string>
     * }
     */
    public function metadata(): array
    {
        return [
            'provider_id' => self::PROVIDER_ID,
            'provider_version' => self::PROVIDER_VERSION,
            'supported_features' => [
                'snapshots',
                'health_checks',
            ],
        ];
    }

    /**
     * Report API connectivity without exposing credentials or response bodies.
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
        $result = [
            'provider_id' => self::PROVIDER_ID,
            'provider_version' => self::PROVIDER_VERSION,
            'connection_status' => 'unknown',
            'checked_at' => now()->toIso8601String(),
            'error_code' => null,
            'http_status' => null,
        ];

        if (! $this->apiClient->isConfigured()) {
            $result['error_code'] = 'not_configured';

            return $result;
        }

        try {
            $this->apiClient->getApiStatus();

            $result['connection_status'] = 'connected';

            return $result;
        } catch (ConnectionException) {
            $result['connection_status'] = 'disconnected';
            $result['error_code'] = 'connection_failed';

            return $result;
        } catch (RequestException $exception) {
            $result['connection_status'] = 'degraded';
            $result['error_code'] = $exception->response->status() === 401
                ? 'authentication_failed'
                : 'request_failed';
            $result['http_status'] = $exception->response->status();

            return $result;
        } catch (UnexpectedValueException) {
            $result['connection_status'] = 'degraded';
            $result['error_code'] = 'invalid_response';

            return $result;
        }
    }

    /**
     * List Home Assistant entity snapshots.
     *
     * This REST endpoint lists entities and their states; it does not expose the
     * Home Assistant device registry or establish canonical device identities.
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
        $states = $this->apiClient->getStates();
        $receivedAt = now()->toIso8601String();
        $entityStates = [];

        foreach ($states as $state) {
            if (! is_array($state)) {
                throw new UnexpectedValueException('Home Assistant returned an invalid entity state.');
            }

            $entityStates[] = $this->normalizeEntityState($state, $receivedAt);
        }

        return $entityStates;
    }

    /**
     * Retrieve one normalized Home Assistant entity snapshot.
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
        return $this->normalizeEntityState(
            $this->apiClient->getState($entityId),
            now()->toIso8601String(),
        );
    }

    /**
     * @param  array<string, mixed>  $state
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
    private function normalizeEntityState(array $state, string $receivedAt): array
    {
        $entityId = $state['entity_id'] ?? null;
        $entityState = $state['state'] ?? null;

        if (! is_string($entityId) || $entityId === '' || ! is_string($entityState)) {
            throw new UnexpectedValueException('Home Assistant returned an entity state without a valid identifier or state.');
        }

        $timestamps = [
            'last_changed' => $this->timestamp($state['last_changed'] ?? null),
            'last_updated' => $this->timestamp($state['last_updated'] ?? null),
            'last_reported' => $this->timestamp($state['last_reported'] ?? null),
        ];

        return [
            'provider_id' => self::PROVIDER_ID,
            'external_id' => $entityId,
            'state' => $entityState,
            'attributes' => is_array($state['attributes'] ?? null) ? $state['attributes'] : [],
            'observed_at' => null,
            'provider_reported_at' => $timestamps['last_reported']
                ?? $timestamps['last_updated']
                ?? $timestamps['last_changed'],
            'received_at' => $receivedAt,
            'timestamps' => $timestamps,
        ];
    }

    private function timestamp(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }
}
