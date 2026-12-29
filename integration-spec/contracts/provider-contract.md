# Provider Connector and Ingress Contract

Specification: 0.1.2

## Purpose

A provider connector communicates with an external provider through one or more configured transports and publishes a provider-ingress event. The contract is language-neutral; implementations may expose transport handlers as methods, messages, callbacks, listeners, or an equivalent mechanism.

The connector owns provider communication, transport-level authentication and handling, and event publication. HomeMonitoringCore owns canonical device identity, capability interpretation, measurement validation, source authority, state resolution, and persistence.

## Supported Home Assistant transports

HomeAssistantConnect MAY use any combination of:
- REST API for initial state snapshots and reconciliation.
- WebSocket API for registry access and live state subscriptions.
- MQTT subscription for Home Assistant data published to a broker.
- An inbound AWS SQS consumer for messages delivered by an external publisher or bridge.

Each transport is optional and independently configurable. A separate MQTTConnect module MAY support direct MQTT providers independently of Home Assistant.

The inbound AWS SQS provider queue is not the Laravel internal queue. A Laravel deployment MAY also use SQS as its internal queue backend, but the two message flows have different purposes and contracts.

## Provider identity

Each connector MUST expose or configure:
- providerId: stable namespaced identifier such as home-assistant or mqtt.
- providerVersion: adapter implementation version.
- supportedTransports: transports actually implemented.
- accountScope: a non-secret identifier for the provider installation/account.
- connectionStatus: connected, degraded, disconnected, or unknown, where applicable.

Provider external IDs MUST be treated as opaque values and scoped to the provider/account.

## Provider-ingress event

Before canonical interpretation, a connector MUST publish an envelope conforming to provider-ingress-event.schema.json.

The envelope contains:
- schemaVersion and providerId.
- transport and messageType.
- optional accountScope, externalId and eventId.
- observedAt only when supplied by the source.
- receivedAt assigned by the receiving application.
- payload containing the original or minimally wrapped provider data.

Connectors MUST NOT fabricate observation timestamps, canonical device IDs, capability IDs, measurement quality, or source authority. A connector MUST NOT treat receipt time as observation time.

Consumers MUST tolerate duplicate and out-of-order events. Event IDs SHOULD be preserved where the source supplies a stable identifier. A connector MUST NOT invent a new ID on every delivery and present it as a source deduplication key.

## Canonical interpretation

HomeMonitoringCore consumes provider-ingress events and:
- identifies or maps canonical devices using explicit provider references;
- interprets provider-specific entities and payloads;
- validates capability declarations and measurements;
- preserves provider observation time and application receipt time separately;
- attaches source provenance;
- assigns quality as VALID, STALE, INVALID, UNAVAILABLE, or CONFLICTED;
- applies source-authority and freshness policies;
- emits canonical device, measurement, state and registry events.

The canonical outputs MUST conform to the schemas in ../schemas.

## Discovery, snapshots and recovery

Discovery and snapshot retrieval MUST be safe to repeat. Repeated retrieval of the same provider reference MUST resolve to the same provider-to-canonical mapping unless an explicit remapping is performed.

A missing device in one discovery result MUST NOT automatically delete the canonical device. Implementations SHOULD use a configurable missing-device grace period and explicit removal policy.

After a WebSocket/MQTT/SQS reconnect or detected delivery gap, the runtime SHOULD request a fresh snapshot through an enabled supported transport before declaring its provider view current.

## Read-only profile

The Home Monitoring App product profile is read-only. HomeAssistantConnect MAY retrieve state and metadata, subscribe to events and consume inbound messages, but MUST NOT invoke Home Assistant service/command endpoints or modify Home Assistant configuration. MQTT subscriptions MUST NOT be used to publish commands. The connector MUST NOT send device-control messages to the external SQS publisher.
