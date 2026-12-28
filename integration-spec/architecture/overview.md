# Architecture Overview

Specification: 0.1.0

## 1. Logical flow

    Home Assistant adapter ----\
                                +--> Provider manager
    MQTT adapter --------------/           |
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

A provider adapter discovers devices and normalizes provider-specific state into the canonical model. Initial adapters are:

- Home Assistant: device/entity discovery and state snapshots/events through supported Home Assistant APIs.
- MQTT: topic-to-device/capability mapping, retained/current state handling, and message/event normalization.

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

The runtime supplies HTTP hosting and TLS, authentication and secret storage, persistent device/account mappings, event delivery/retry/scheduling, provider connections, and observability.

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

Provider discovery updates the canonical registry. Addition, removal, rename, or capability changes emit a registry-change event. The Google adapter can use this event to schedule Request Sync for linked accounts.

### State changes

Provider updates are validated and resolved into canonical state. Accepted changes emit a canonical event. The Google adapter projects the changed state and, where supported, schedules Report State.

### User-initiated QUERY

The Google adapter resolves the linked account, obtains canonical snapshots for requested Google device IDs, projects supported Google states, and returns the protocol response.

### Commands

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
