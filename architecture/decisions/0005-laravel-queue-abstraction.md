# ADR 0005: Laravel Queue Abstraction

- Status: Accepted
- Date: 2026-12-29
- Decision owners: Home Monitoring App project

## Context

Telemetry ingestion should acknowledge external transport independently from processing. Validation, canonical mapping, persistence, freshness evaluation and downstream notifications may have different throughput and retry requirements.

The application should be able to change queue infrastructure as deployment needs grow without rewriting domain processing.

## Decision

1. Internal asynchronous work MUST use Laravel's queue abstraction and jobs, rather than depending directly on one backend's API.
2. Jobs SHOULD implement Laravel's standard queue contracts and be dispatched through the framework's dispatch/bus facilities.
3. Queue backend selection is configuration, not application business logic.
4. The initial queue driver may be the database driver for a small self-hosted deployment. Redis or Amazon SQS may be adopted later without changing job behaviour.
5. The queue backend is separate from the external telemetry transport. MQTT carries messages into the application; Laravel Queue schedules internal work.
6. The MQTT consumer is a long-running process/service separate from the web request lifecycle. It validates the wire envelope and dispatches jobs.
7. The consumer MUST avoid acknowledging a message as successfully processed before the application has safely accepted it for processing. The exact acknowledgement/dispatch ordering and failure recovery strategy must be proven in the implementation.
8. Processing jobs MUST be idempotent because MQTT QoS 1 and queue retries can result in duplicate processing.
9. Failed jobs, retry limits, backoff, dead-letter/parking handling and observability MUST be explicitly configured.

## Consequences

- Switching from database queues to Redis or SQS should be an infrastructure/configuration change, not a rewrite of telemetry processors.
- The initial database queue may share the independently managed database server, but it should be logically isolated by connection/database/table policy and must not couple the queue contract to the application data model.
- Queue jobs should carry stable identifiers and validated data, not live MQTT connection objects or framework-specific transport sessions.
