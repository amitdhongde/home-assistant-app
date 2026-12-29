# Architecture Overview

Specification: 0.1.1

## 1. Logical flow

    Home Assistant exporter --> MQTT broker ----\
                                                  +--> Provider manager
    Direct MQTT providers ---> MQTT broker ------/          |
                                                              v
                                                        Canonical core
                              +---------------------------+
                              | Device registry           |
                              | Capability registry       |
                              | State snapshots           |
                              | State/event resolution    |
                              | Identity and provenance   |
                              +---------------------------+
                                            |
                                            v
                                Google Cloud-to-cloud adapter
                                +-----------------------------+
                                | SYNC / QUERY / EXECUTE       |
                                | DISCONNECT                  |
                                | Report State / Request Sync |
                                +-----------------------------+
                                            |
                                            v
                                    Google Home Graph
                                            |
                                            v
                                     Google Home app

The runtime hosts interfaces and background work. It may run on a Raspberry Pi, in a container, on a virtual server, or in a managed cloud environment.

## 2. Components

### Provider adapters

A provider adapter normalizes provider-specific messages or snapshots into the canonical model. Adapters may receive data through push transports or use a pull interface where the deployment explicitly allows it.

For the Home Monitoring App production profile:

- Home Assistant exports selected entity/device telemetry to the MQTT broker.
- The Home Monitoring application consumes those messages using a dedicated subscriber identity.
- The production monitoring path MUST NOT call Home Assistant REST or WebSocket APIs.
- Direct MQTT publishers may publish their own provider-scoped telemetry through the same broker.
- Device discovery and recovery snapshots must be delivered through an explicit exporter/snapshot mechanism; the application must not silently fall back to direct Home Assistant API polling.

Adapters are independent. The same physical device may be visible through more than one provider.

### Canonical core

The core:
- Assigns or preserves a stable canonical device identifier.
- Maintains provider references without exposing them as destination identifiers.
- Validates capability declarations and measurements.
- Maintains current snapshots, timestamps, quality, and provenance.
- Resolves multiple providers according to explicit source policy.
- Emits normalized state and registry-change events.

### Destination adapters

A destination adapter projects only devices, capabilities, and states supported by the destination protocol. It MUST NOT leak provider-specific concepts into the destination contract.

The initial destination adapter implements Google Home Cloud-to-cloud.

### Runtime and infrastructure

The runtime supplies HTTP hosting and TLS where required, authentication and secret storage, persistent device/account mappings, broker/transport consumers, event delivery/retry/scheduling, and observability. For Home Monitoring production deployments, the database and message broker have independent deployment and lifecycle boundaries.

These are runtime ports. The specification does not select a hosting vendor or programming language.

## 3. Identity model

A canonical device ID MUST be stable across provider reconnects, entity renames, and process restarts. It MUST be unique within the owning integration account/tenant namespace.

A provider reference is a scoped tuple: tenantId, providerId, externalId.

Examples:
- (household-1, home-assistant, sensor.parking_tank_level)
- (household-1, mqtt, home/tanks/parking_drinking/state)

A device discovered through multiple sources MUST resolve to one canonical device only when an explicit identity link or deterministic mapping establishes that they represent the same logical device. Similar names alone are insufficient.

Google device IDs and Google agentUserId values are destination/account identifiers. They MUST be mapped to canonical identities and MUST NOT be reused as provider IDs.

## 4. Data flow

### Discovery and registry changes

Provider discovery updates the canonical registry. In a push-based deployment, providers publish registry/device metadata snapshots or registry-change events through the configured transport. Addition, removal, rename or capability changes emit a registry-change event. The Google adapter can use this event to schedule Request Sync for linked accounts.

### State changes

Provider updates are validated and resolved into canonical state. Accepted changes emit a canonical event. The Google adapter projects the changed state and, where supported, schedules Report State.

### User-initiated QUERY

The Google adapter resolves the linked account, obtains canonical snapshots for requested Google device IDs, projects supported Google states, and returns the protocol response.

### Commands

The generic Google Cloud-to-cloud destination contract includes EXECUTE for separately declared writable capabilities. This does not grant command capability to Home Monitoring App. The Home Monitoring App product profile remains read-only and MUST NOT dispatch device commands or configuration changes to providers.

EXECUTE is available only for capabilities explicitly declared writable and supported by the destination mapping. A read-only water measurement MUST NOT become writable merely because the protocol has an EXECUTE operation.

## 5. Security boundaries

- Provider credentials MUST be stored outside source control and encrypted at rest where persistence is used.
- Tokens and credentials MUST NOT be written to ordinary application logs.
- Device and account lookups MUST be scoped to the authenticated integration account.
- Public fulfillment endpoints MUST use HTTPS.
- OAuth access tokens MUST be validated before processing authenticated intents.
- Home Graph API calls MUST use required Google service credentials and scopes.
- Provider input MUST be treated as untrusted and validated against canonical schemas.
- DISCONNECT MUST stop future state reporting for that linked account.

## 6. Design constraints

- No dependency from canonical core to a runtime framework.
- No dependency from provider adapters to Google protocol types.
- No assumption that MQTT delivery is exactly-once or globally ordered.
- No blind last-write-wins merge across providers.
- No Google payload may contain a state or trait not declared for the device in SYNC.
- Internal-only measurements remain available to the application even when Google cannot represent them.
