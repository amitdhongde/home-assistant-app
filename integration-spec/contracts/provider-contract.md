# Provider Adapter Contract

Specification: 0.1.1

## Purpose

A provider adapter translates one external source into canonical devices, measurements, availability, and events. The contract is language-neutral; implementations may expose operations as methods, messages, callbacks, or an equivalent transport.

## Push-based provider profile

A provider MAY deliver data by publishing messages to a broker rather than accepting polling requests from the runtime. The provider adapter then consumes the delivered messages, validates provider identity and payloads, and maps them into canonical events and snapshots.

For the Home Monitoring App production profile, Home Assistant is a push-based provider: it publishes selected telemetry to Mosquitto, and the application consumes it. The application MUST NOT call Home Assistant REST or WebSocket APIs as a fallback for normal production monitoring. Snapshot/reconciliation data must be exported through an explicit message or snapshot mechanism.

The operations below describe the adapter's logical capabilities. They MUST NOT be interpreted as permission or requirement for the runtime to open a direct network connection to a provider. Where a provider is push-only, device/state reads are served from the canonical registry and accepted snapshots maintained by the runtime; the adapter does not fetch them from the provider API.

## Provider identity

Each adapter MUST expose:
- providerId: stable namespaced identifier such as home-assistant or mqtt.
- providerVersion: adapter implementation version.
- supportedFeatures: discovery, snapshots, subscriptions, commands, and health checks actually implemented.
- connectionStatus: connected, degraded, disconnected, or unknown.

A provider reference is scoped by tenant/account and consists of providerId plus externalId. External IDs MUST be treated as opaque values.

## Required operations

| Operation | Input | Output | Requirement |
|---|---|---|---|
| Discover devices | Account context, optional cursor | Canonical device candidates and next cursor | MUST |
| Read device | Account context, external ID | Device metadata or not found | MUST |
| Read state | Account context, external ID | Canonical state snapshot | MUST |
| Health check | Account context | Connection and provider health | MUST |

## Optional operations

| Operation | Purpose |
|---|---|
| Subscribe to changes | Push normalized measurement/availability changes |
| Unsubscribe | Stop a subscription and release resources |
| Execute command | Invoke a provider action for a writable capability |
| Validate mapping | Check whether a configured external reference still exists |

A pull-only provider is valid. A provider that cannot stream events MUST still support snapshots; the runtime may poll according to configured policy.

## Canonical outputs

Provider adapters MUST emit data conforming to schemas in ../schemas.

Adapters MUST:
- Preserve provider observation timestamps when available.
- Record ingestion/receipt time separately from observation time.
- Attach source provenance to each measurement.
- Declare quality as VALID, STALE, INVALID, UNAVAILABLE, or CONFLICTED.
- Normalize units only through explicit, tested conversions.
- Reject or quarantine malformed, non-finite, or out-of-range values.
- Avoid inventing measurements when the source has no valid value.

Adapters MUST NOT:
- Generate Google device types, traits, intents, or Home Graph payloads.
- Assume an unavailable entity means the physical device was removed.
- Interpret MQTT retained messages as fresh solely because they were just received.
- Convert unknown units by guessing.
- Treat entity/topic names as stable canonical device IDs.

## Discovery and pagination

Discovery MUST be repeatable and safe to run more than once. Repeated discovery of the same provider reference MUST resolve to the same provider-to-canonical mapping unless an explicit remapping is performed.

When discovery is paginated, the cursor MUST be opaque to the caller and scoped to the provider account/context.

A missing device in one discovery result MUST NOT automatically delete the canonical device. Implementations SHOULD use a configurable missing-device grace period and explicit removal policy.

## Event contract

Provider events MUST include:
- Event ID or another deduplication key where the provider supports one.
- Provider ID and scoped external device reference.
- Event type: measurement changed, availability changed, metadata changed, removed, or provider health changed.
- Event/observation timestamp when known.
- Receipt timestamp assigned by the adapter/runtime.
- Canonicalizable payload.

Consumers MUST tolerate duplicate and out-of-order events. They MUST compare observation times and apply state-resolution policy before replacing a current snapshot.

## Commands

The generic provider contract allows command operations for integrations that explicitly require them. The Home Monitoring App product profile is read-only: its provider adapters MUST NOT expose or invoke provider commands or configuration changes.

Commands are opt-in for other runtimes. An adapter MUST declare command/capability pairs it supports. It MUST return a structured result containing accepted/rejected status, resulting state when known, and an error code when unsuccessful.

A command MUST be scoped to an authenticated tenant and canonical device. The runtime MUST NOT accept arbitrary provider topic names or entity IDs supplied by an unauthenticated caller.

## Account isolation

Provider credentials and external IDs MUST be scoped to a tenant/account. An adapter MUST NOT return one account's devices or state to another account. Logs MUST redact credentials and tokens.
