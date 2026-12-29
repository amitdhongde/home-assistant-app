# Telemetry Message Contract

Status: Draft for implementation  
Related specification: [Home Integration Specification](../integration-spec/README.md), release 0.1.1. Canonical JSON Schema identifiers remain at 0.1.0.

This document defines the first broker-facing message profile for Home Monitoring App. It builds on the existing canonical provider-event and measurement schemas; it does not create a second canonical device model.

## Contract layers

There are three distinct representations:

1. **MQTT wire envelope:** A versioned transport message published to Mosquitto.
2. **Provider event:** The validated, source-aware event produced by the ingestion adapter. It corresponds to the existing provider-event schema.
3. **Canonical measurement/state:** The provider adapter maps the event to the existing measurement, device and device-state schemas.

Transport delivery metadata MUST NOT become canonical device identity.

## Initial MQTT wire envelope

The initial event envelope is JSON:

~~~json
{
  "envelopeVersion": "1.0",
  "messageId": "7f1a4c5b-2a2a-4c74-9a7e-1e5a4c62f900",
  "publishedAt": "2026-12-29T07:30:01Z",
  "provider": {
    "providerId": "home-assistant",
    "instanceId": "home-primary",
    "externalId": "sensor.parking_drinking_tank_level"
  },
  "eventType": "measurement.changed",
  "observedAt": "2026-12-29T07:30:00Z",
  "sequence": "1842",
  "payload": {
    "capabilityId": "water.level_percentage",
    "value": 75.0,
    "unit": "%",
    "quality": "VALID"
  }
}
~~~

The values are illustrative. The example uses the existing capability identifier **water.level_percentage** and canonical unit **%**.

### Field semantics

| Field | Requirement | Meaning |
|---|---|---|
| envelopeVersion | Required | Version of this MQTT wire envelope; incompatible changes require a new major version |
| messageId | Required | Stable unique identifier for deduplication |
| publishedAt | Required | UTC time the publisher emitted the message |
| provider.providerId | Required | Stable provider ID, such as home-assistant or mqtt |
| provider.instanceId | Required | Non-secret identifier for the provider installation |
| provider.externalId | Required | Opaque source-side entity/device reference |
| eventType | Required | Event name from the canonical provider-event contract |
| observedAt | Nullable | Actual source observation time, if known; MUST NOT be fabricated |
| sequence | Nullable | Source sequence/counter when available |
| payload | Required | Event-specific data; validated by the provider adapter |

The consumer assigns receivedAt when it receives the message. It MUST NOT trust a publisher-supplied receipt time as the consumer's actual receipt time. The provider adapter then creates the canonical provider event and measurement using that receipt timestamp.

The production MQTT profile MUST set a non-empty messageId even though the current generic provider-event schema allows a nullable eventId. The adapter maps messageId to the canonical event/deduplication identifier.

## Event types

The initial profile uses the existing provider-event event types:

- measurement.changed
- availability.changed
- metadata.changed
- device.removed
- provider.health.changed

The application remains read-only. A command/request event from Home Monitoring App to Home Assistant is explicitly outside this contract.

## Snapshot and event topics

The topic profile is:

~~~text
home-monitoring/v1/{tenant-key}/{provider-id}/{device-key}/state
home-monitoring/v1/{tenant-key}/{provider-id}/{device-key}/events
~~~

- **state** carries the latest full snapshot and MAY be retained.
- **events** carries individual changes and MUST NOT be retained as a substitute for history.
- Topic keys MUST be stable, topic-safe and non-sensitive. Do not put personal names, email addresses, secrets or raw credentials in topics.
- Raw provider external IDs SHOULD be carried in the payload rather than used as arbitrary topic path segments.
- Provider IDs and tenant/device keys MUST be validated against configured allow-lists.

This topic structure is a draft and must be validated against broker ACL design before implementation.

## Delivery, ordering and idempotency

- QoS 1 is the initial delivery target. It provides at-least-once delivery, not exactly-once processing.
- Consumers MUST deduplicate using the stable message ID within the provider/tenant scope.
- Queue jobs MUST also be idempotent because dispatch and worker retries can repeat work.
- Consumers MUST tolerate duplicate and out-of-order messages.
- Use source observation time and sequence when available; do not use broker arrival order as source truth.
- A retained snapshot is the most recently published snapshot, not a complete event history and not necessarily fresh.
- Persist accepted measurements and events in the application database. Broker retention is not a replacement for application history.

## Schema and validation

The ingestion adapter MUST:
- Reject malformed JSON, unsupported envelope versions, unknown event types and invalid provider identities.
- Enforce payload size limits and rate limits appropriate to each provider.
- Validate capability identifiers, types, units, quality and numeric ranges against the canonical schemas and registry.
- Preserve observation, publish and consumer receipt timestamps separately.
- Quarantine or safely reject invalid messages without logging secrets or unbounded payload content.
- Record correlation IDs and provider/message identifiers for diagnostics.

## Compatibility

The wire envelope begins at version 1.0. Additive optional fields may be introduced compatibly. Removing fields, changing field meanings or changing required semantics requires a new major envelope version. Schema changes must be accompanied by examples and conformance tests.

The envelope version is separate from the canonical specification's current 0.1.0 version. An adapter performs the mapping between them; they must not be treated as interchangeable version numbers.

## Open implementation questions

- Select and pin the MQTT client/library for the Laravel consumer.
- Decide whether Home Assistant publishes through native MQTT publish actions/automations or a dedicated exporter integration.
- Finalize MQTT protocol version, persistent-session settings, expiry and broker persistence limits.
- Decide how device/registry snapshots are published and reconciled after reconnect.
- Define payload size, rate and offline-buffer limits based on measured needs.
