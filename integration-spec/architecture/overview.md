# Architecture Overview

Specification: 0.1.2

## 1. Logical flow

    Home Assistant REST API ------------------------\
    Home Assistant WebSocket ------------------------+--> HomeAssistantConnect
    Home Assistant --> MQTT broker -----------------+          |
    Home Assistant --> External bridge --> AWS SQS -/          |
                                                                 v
                                                      Provider-ingress event
                                                                 |
    Other MQTT providers --> MQTTConnect ------------------------+
                                                                 |
                                                                 v
                                                          Laravel Queue
                                                                 |
                                                                 v
                                                          the canonical core
                              +----------------------------------+
                              | Device registry                  |
                              | Capability registry              |
                              | State snapshots                   |
                              | State/event resolution            |
                              | Identity and provenance           |
                              +----------------------------------+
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

### Provider connectors

Provider connectors acquire provider data through one or more configured transports and publish a common provider-ingress event envelope.

HomeAssistantConnect supports:
- Home Assistant REST API for state snapshots and reconciliation.
- Home Assistant WebSocket for registry commands, subscriptions, and live events.
- MQTT subscriptions for Home Assistant data exported to a broker.
- An inbound AWS SQS listener for messages forwarded by an external publisher or bridge.

MQTTConnect is a separate integration for MQTT-connected providers that are not necessarily Home Assistant. Both connectors can publish data into the same downstream ingestion contract.

Each transport is independently configurable. A deployment MAY enable one or several transports. A device visible through multiple transports remains subject to explicit identity and source-resolution rules.

### Provider-ingress event

The connector emits a transport-aware envelope containing provider ID, transport, message type, account scope, optional source/event identifiers, source observation time when supplied, application receipt time, and the received payload.

The connector does not assign canonical device IDs, infer capabilities, resolve competing sources, or persist monitoring measurements. Those are the canonical core responsibilities.

### Canonical core

The core:
- Assigns or preserves a stable canonical device identifier.
- Maintains provider references without exposing them as destination identifiers.
- Validates capability declarations and measurements.
- Maintains current snapshots, timestamps, quality, and provenance.
- Resolves multiple providers according to explicit source policy.
- Emits normalized state and registry-change events.

### Destination adapters

A destination adapter projects only devices, capabilities, and states supported by the destination protocol. It MUST NOT leak provider-specific concepts into the destination contract. The initial destination adapter implements Google Home Cloud-to-cloud.

### Runtime and infrastructure

The runtime supplies HTTP hosting and TLS where required, authentication and secret storage, persistent device/account mappings, transport consumers, event delivery/retry/scheduling, and observability. The internal Laravel queue is distinct from any external provider queue such as AWS SQS.

Home Monitoring App, Home Assistant, message brokers, external queues and the application database have independent deployment and lifecycle boundaries.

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

HomeAssistantConnect may retrieve Home Assistant device, entity and area registry metadata over WebSocket. Registry data is published as provider-ingress events. The canonical core maps imported metadata into the canonical registry. The app does not independently manage Home Assistant's physical area hierarchy.

Discovery updates the canonical registry. Addition, removal, rename or capability changes emit a canonical registry-change event. The Google adapter can use that event to schedule Request Sync for linked accounts.

### State changes

REST snapshots, WebSocket state events, MQTT messages and SQS messages enter through their configured HomeAssistantConnect handlers. The canonical core validates and interprets the payload, resolves it to canonical state, and emits canonical events. Accepted changes may cause the Google adapter to project updated state and schedule Report State.

### User-initiated QUERY

The Google adapter resolves the linked account, obtains canonical snapshots for requested Google device IDs, projects supported Google states, and returns the protocol response.

### Commands

The generic Google Cloud-to-cloud destination contract includes EXECUTE for separately declared writable capabilities. This does not grant command capability to Home Monitoring App. The Home Monitoring App product profile remains read-only and MUST NOT dispatch device commands or configuration changes to providers.

EXECUTE is available only for capabilities explicitly declared writable and supported by the destination mapping. A read-only water measurement MUST NOT become writable merely because the protocol has an EXECUTE operation.

## 5. Security boundaries

- Provider credentials MUST be stored outside source control and encrypted at rest where persistence is used.
- Tokens and credentials MUST NOT be written to ordinary application logs.
- Home Assistant API credentials MUST be read-only for this integration; command and configuration endpoints MUST NOT be called.
- MQTT identities MUST be restricted to the topics they need to subscribe to.
- SQS consumers MUST receive/delete only from their assigned queue.
- Device and account lookups MUST be scoped to the authenticated integration account.
- Public fulfillment endpoints MUST use HTTPS.
- OAuth access tokens MUST be validated before processing authenticated intents.
- Home Graph API calls MUST use required Google service credentials and scopes.
- Provider input MUST be treated as untrusted and validated against canonical schemas.

## 6. Design constraints

- No dependency from canonical core to a runtime framework.
- No dependency from provider connectors to Google protocol types.
- No assumption that MQTT/SQS delivery is exactly-once or globally ordered.
- No blind last-write-wins merge across providers.
- No Google payload may contain a state or trait not declared for the device in SYNC.
- Internal-only measurements remain available to the application even when Google cannot represent them.
