# Home Integration Specification

Specification version: 0.1.1  
Status: Draft  
Scope: Language-independent contracts for connecting device-state providers to Google Home Cloud-to-cloud.

This directory defines interoperable contracts. It is not a runtime implementation and does not add dependencies to the Laravel application.

The Home Monitoring App production profile uses brokered, push-based telemetry ingestion. Home Assistant exports selected data through MQTT; the application does not call Home Assistant REST or WebSocket APIs in its normal production monitoring path. Provider and transport contracts remain independent of that deployment choice. See [Home Monitoring App Architecture](../architecture/README.md).

## Goals

- Keep the canonical device model independent of providers and destination protocols.
- Support multiple providers, initially Home Assistant and MQTT.
- Support multiple runtimes and deployment targets.
- Define explicit capability mappings rather than assuming every internal measurement is supported by Google Home.
- Make identity, freshness, provenance, conflict resolution, and account isolation testable.

## Normative language

MUST, MUST NOT, SHOULD, SHOULD NOT, and MAY are normative requirements.

## Documents

- Architecture: architecture/overview.md
- Provider contract: contracts/provider-contract.md
- State resolution: contracts/state-resolution.md
- Google Cloud-to-cloud contract: contracts/google-cloud-to-cloud.md
- Canonical device schema: schemas/device.schema.json
- Measurement schema: schemas/measurement.schema.json
- Device state schema: schemas/device-state.schema.json
- Capability definition schema: schemas/capability.schema.json
- Capability registry schema: schemas/capability-registry.schema.json
- Capability registry: capabilities/registry.json
- Provider event schema: schemas/provider-event.schema.json
- Runtime contract: contracts/runtime-contract.md
- Water-tank example: examples/water-tank/

## Core boundaries

1. Provider adapters translate Home Assistant, MQTT, or another source into canonical devices, measurements, and events.
2. Canonical core owns stable identity, capability declarations, state snapshots, freshness, provenance, and source resolution.
3. Destination adapters translate canonical information into a destination protocol. The initial destination is Google Home Cloud-to-cloud.
4. Runtime and transport host interfaces and provide persistence, credentials, scheduling, and delivery. They are deployment choices, not core assumptions.

A provider adapter MUST NOT contain Google-specific protocol logic. A Google adapter MUST NOT depend directly on MQTT topics or Home Assistant entity IDs.

## Current non-goals

- No PHP, Node.js, Python, or other implementation is prescribed.
- No Laravel service provider or application integration is implemented here.
- No hosting or public HTTPS ingress provider is selected.
- No custom Google device type or unsupported Google trait is invented.
- No claim is made that Google Home will display arbitrary tank percentage or litre measurements.

## Compatibility and evolution

The specification uses semantic versioning. Within a 0.x release, changes may be breaking and MUST be called out in release notes. A 1.0.0 release will freeze the v1 canonical contracts. JSON Schemas use Draft 2020-12. The 0.1.1 release clarifies the broker-first push-provider profile; canonical JSON Schema identifiers remain at 0.1.0 because their field definitions have not changed.

## Google platform references

- https://developers.home.google.com/cloud-to-cloud/primer/intents
- https://developers.home.google.com/cloud-to-cloud/integration/sync
- https://developers.home.google.com/cloud-to-cloud/integration/query-execute
- https://developers.home.google.com/cloud-to-cloud/integration/report-state
- https://developers.home.google.com/cloud-to-cloud/integration/request-sync
- https://developers.home.google.com/cloud-to-cloud/integration/account-linking
