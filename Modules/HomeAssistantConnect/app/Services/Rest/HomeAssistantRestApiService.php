<?php

namespace Modules\HomeAssistantConnect\Services\Rest;

use DateTimeInterface;
use InvalidArgumentException;
use Modules\HomeAssistantConnect\Enums\HomeAssistantTransport;
use Modules\HomeAssistantConnect\DataObjects\Responses\Event;
use Modules\HomeAssistantConnect\DataObjects\Responses\HistoryState;
use Modules\HomeAssistantConnect\DataObjects\Responses\LogbookEntry;
use Modules\HomeAssistantConnect\DataObjects\Responses\State;
use Modules\HomeAssistantConnect\Services\HomeAssistantClient;
use Modules\HomeAssistantConnect\Services\HomeAssistantEventPublisher;
use UnexpectedValueException;

final class HomeAssistantRestApiService
{
    public function __construct(
        private readonly HomeAssistantClient $client,
        private readonly HomeAssistantEventPublisher $eventPublisher,
    ) {
    }

    /**
     * Retrieve current states as typed response data objects.
     *
     * @return list<State>
     */
    public function retrieveStates(): array
    {
        return $this->mapResponseItems(
            $this->client->get('/api/states'),
            State::fromArray(...),
            'state',
        );
    }

    /**
     * Retrieve the current state of a single Home Assistant entity.
     */
    public function retrieveState(string $entityId): State
    {
        if (trim($entityId) === '') {
            throw new InvalidArgumentException('A Home Assistant entity ID is required.');
        }

        return State::fromArray($this->client->get('/api/states/' . rawurlencode($entityId)));
    }

    /**
     * Retrieve event types and listener counts from GET /api/events.
     *
     * @return list<Event>
     */
    public function retrieveEvents(): array
    {
        return $this->mapResponseItems(
            $this->client->get('/api/events'),
            Event::fromArray(...),
            'event',
        );
    }

    /**
     * Retrieve historical states grouped by entity, as Home Assistant returns them.
     *
     * @param list<string> $entityIds At least one entity ID is required by Home Assistant.
     * @return list<list<HistoryState>>
     */
    public function retrieveHistory(
        array $entityIds,
        ?DateTimeInterface $startTime = null,
        ?DateTimeInterface $endTime = null,
        bool $minimalResponse = false,
        bool $noAttributes = false,
        bool $significantChangesOnly = true,
        bool $skipInitialState = false,
    ): array {
        $entityIds = $this->normaliseEntityIds($entityIds);

        if ($entityIds === []) {
            throw new InvalidArgumentException('At least one entity ID is required to retrieve Home Assistant history.');
        }

        $query = ['filter_entity_id' => implode(',', $entityIds)];

        if ($endTime !== null) {
            $query['end_time'] = $endTime->format(DateTimeInterface::ATOM);
        }

        if ($minimalResponse) {
            $query['minimal_response'] = 1;
        }

        if ($noAttributes) {
            $query['no_attributes'] = 1;
        }

        if (! $significantChangesOnly) {
            $query['significant_changes_only'] = 0;
        }

        if ($skipInitialState) {
            $query['skip_initial_state'] = 1;
        }

        $path = '/api/history/period';

        if ($startTime !== null) {
            $path .= '/' . rawurlencode($startTime->format(DateTimeInterface::ATOM));
        }

        $response = $this->client->get($path . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
        $groups = [];

        foreach ($response as $group) {
            if (! is_array($group)) {
                throw new UnexpectedValueException('Home Assistant history response must contain an array for each entity.');
            }

            $models = [];
            $entityIdFallback = null;

            foreach ($group as $item) {
                if (! is_array($item)) {
                    throw new UnexpectedValueException('Home Assistant history entries must be objects.');
                }

                $model = HistoryState::fromArray($item, $entityIdFallback);
                $models[] = $model;
                $entityIdFallback ??= $model->entityId;
            }

            $groups[] = $models;
        }

        return $groups;
    }

    /**
     * Retrieve logbook entries for a time range or entity/context filter.
     *
     * @param list<string> $entityIds
     * @return list<LogbookEntry>
     */
    public function retrieveLogbook(
        ?DateTimeInterface $startTime = null,
        array $entityIds = [],
        ?DateTimeInterface $endTime = null,
        ?int $period = 1,
        ?string $contextId = null,
    ): array {
        $entityIds = $this->normaliseEntityIds($entityIds);

        if ($contextId !== null && trim($contextId) === '') {
            throw new InvalidArgumentException('A context ID cannot be empty.');
        }

        if ($contextId !== null && $entityIds !== []) {
            throw new InvalidArgumentException('A Home Assistant logbook context filter cannot be combined with entity filters.');
        }

        if ($period !== null && $period < 1) {
            throw new InvalidArgumentException('The Home Assistant logbook period must be at least one day.');
        }

        $path = '/api/logbook';

        if ($startTime !== null) {
            $path .= '/' . rawurlencode($startTime->format(DateTimeInterface::ATOM));
        }

        $query = [];

        if ($entityIds !== []) {
            $query['entity'] = implode(',', $entityIds);
        }

        if ($endTime !== null) {
            $query['end_time'] = $endTime->format(DateTimeInterface::ATOM);
        } elseif ($period !== null) {
            $query['period'] = $period;
        }

        if ($contextId !== null) {
            $query['context_id'] = $contextId;
        }

        if ($query !== []) {
            $path .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        return $this->mapResponseItems(
            $this->client->get($path),
            LogbookEntry::fromArray(...),
            'logbook entry',
        );
    }

    /**
     * Retrieve current states and publish bounded snapshot events.
     *
     * @return list<State>
     */
    public function retrieveAndPublishStates(): array
    {
        $states = $this->retrieveStates();
        $chunkSize = max(1, (int) config('homeassistantconnect.rest.snapshot_chunk_size', 50));
        $payloadStates = array_map(
            static fn (State $state): array => $state->toArray(),
            $states,
        );

        foreach (array_chunk($payloadStates, $chunkSize) as $chunk) {
            $this->eventPublisher->publish(
                transport: HomeAssistantTransport::REST,
                messageType: 'states.snapshot',
                payload: ['states' => $chunk],
            );
        }

        if ($payloadStates === []) {
            $this->eventPublisher->publish(
                transport: HomeAssistantTransport::REST,
                messageType: 'states.snapshot',
                payload: ['states' => []],
            );
        }

        return $states;
    }

    /**
     * Retrieve one entity and publish it using the common states snapshot envelope.
     */
    public function retrieveAndPublishState(string $entityId): State
    {
        $state = $this->retrieveState($entityId);

        $this->eventPublisher->publish(
            transport: HomeAssistantTransport::REST,
            messageType: 'states.snapshot',
            payload: ['states' => [$state->toArray()]],
        );

        return $state;
    }

    /**
     * @param array<array-key, mixed> $items
     * @param callable(array<string, mixed>): object $factory
     * @return list<object>
     */
    private function mapResponseItems(array $items, callable $factory, string $modelName): array
    {
        $models = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                throw new UnexpectedValueException("Home Assistant {$modelName} response entries must be objects.");
            }

            $models[] = $factory($item);
        }

        return $models;
    }

    /**
     * @param list<string> $entityIds
     * @return list<string>
     */
    private function normaliseEntityIds(array $entityIds): array
    {
        return array_values(array_unique(array_filter(
            array_map(static fn (mixed $entityId): string => is_string($entityId) ? trim($entityId) : '', $entityIds),
            static fn (string $entityId): bool => $entityId !== '',
        )));
    }
}
