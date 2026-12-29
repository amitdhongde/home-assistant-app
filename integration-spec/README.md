# Home Integration Specification

Specification version: 0.1.2  
Status: Draft  
Scope: Language-independent contracts for connecting device-state providers to the Home Monitoring canonical core and destination integrations.

This directory defines interoperable contracts. It is not a runtime implementation and does not add dependencies to the Laravel application.

## Goals

- Keep the canonical device model independent of providers and destination protocols.
- Support multiple provider integrations and transports.
- Support Home Assistant data through REST, WebSocket, MQTT and an external AWS SQS queue.
- Support MQTT-connected providers independently of Home Assistant.
- Define provider-ingress envelopes separately from canonical provider events and measurements.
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
- Provider ingress event schema: schemas/provider-ingress-event.schema.json
- Canonical provider event schema: schemas/provider-event.schema.json
- Runtime contract: contracts/runtime-contract.md
- Water-tank example: examples/water-tank/

## Core boundaries

1. Provider connectors communicate with external providers over configured transports and publish provider-ingress events.
2. HomeMonitoringCore interprets provider-ingress payloads, maintains stable identity, capability declarations, state snapshots, freshness, provenance, and source resolution.
3. Destination adapters translate canonical information into destination protocols. The initial destination is Google Home Cloud-to-cloud.
4. Runtime and transport host interfaces and provide persistence, credentials, scheduling, and delivery. They are deployment choices, not core assumptions.

A provider connector MUST NOT contain Google-specific protocol logic. A Google adapter MUST NOT depend directly on MQTT topics or Home Assistant entity IDs. Provider connectors MUST NOT execute device commands or change provider configuration in the read-only Home Monitoring App.

## Current non-goals

- No PHP, Node.js, Python, or other implementation language is prescribed by these contracts.
- No hosting or public HTTPS ingress provider is selected.
- No custom Google device type or unsupported Google trait is invented.
- No claim is made that Google Home will display arbitrary tank percentage or litre measurements.

## Compatibility and evolution

The specification uses semantic versioning. Within a 0.x release, changes may be breaking and MUST be called out in release notes. A 1.0.0 release will freeze the v1 canonical contracts. JSON Schemas use Draft 2020-12. The 0.1.2 release introduces a transport-aware provider-ingress envelope and permits multiple Home Assistant ingress paths. Existing canonical JSON Schema identifiers remain at 0.1.0 because their field definitions are unchanged.

## Google platform references

- https://developers.home.google.com/cloud-to-cloud/primer/intents
- https://developers.home.google.com/cloud-to-cloud/integration/sync
- https://developers.home.google.com/cloud-to-cloud/integration/query-execute
- https://developers.home.google.com/cloud-to-cloud/integration/report-state
- https://developers.home.google.com/cloud-to-cloud/integration/request-sync
- https://developers.home.google.com/cloud-to-cloud/integration/account-linking
