# ADR 0002: Brokered Telemetry Ingestion

- Status: Accepted
- Date: 2026-12-29
- Decision owners: Home Monitoring App project

## Context

A direct application-to-Home Assistant REST or WebSocket connection makes the monitoring application a network client of the automation system. That expands the application's access to Home Assistant and couples normal monitoring to Home Assistant availability and API behaviour.

The desired design is to isolate automation from application services while allowing selected telemetry to leave the automation zone.

## Decision

1. Production telemetry enters Home Monitoring App through a message transport. MQTT with Mosquitto is the initial transport.
2. Home Assistant publishes selected monitoring telemetry to the broker. It does not accept connections from Home Monitoring App for routine monitoring.
3. Home Monitoring App subscribes only to explicitly permitted monitoring topics.
4. The application MUST NOT publish commands to Home Assistant or use the broker as a reverse-control path.
5. The normal production monitoring path MUST NOT call Home Assistant REST or WebSocket APIs.
6. Direct MQTT devices and other provider exporters MAY publish through the same broker, subject to the common message contract and per-provider authorization.
7. Provider adapters normalize incoming messages into the existing canonical provider-event and measurement contracts.
8. The broker is a transport boundary, not the canonical source of truth or the long-term history database.
9. State snapshots and event messages are distinct. Retained messages MAY be used for the latest snapshot; event history MUST be persisted by the application after ingestion.
10. The first production transport may be replaced without changing canonical processing or application services.

## Security properties

- Give Home Assistant a dedicated publisher identity with write access only to its assigned topic namespace.
- Give the Home Monitoring consumer a separate subscriber identity with read access only to assigned monitoring namespaces.
- Do not reuse Home Assistant administrative credentials in Laravel.
- Use broker authentication, topic ACLs, network firewall rules, and TLS where traffic crosses a network boundary.
- Validate every message as untrusted input before dispatching application work.
- Do not treat a retained message as fresh merely because it was just received.
- Apply payload size limits, schema/version checks, rate limits where appropriate, and per-source observability.

## Meaning of one-way and air-gapped

This is a **logical one-way telemetry design**, not a literal air gap or physical data diode.

Home Assistant and the Laravel consumer each establish their own MQTT network session to the broker. MQTT uses bidirectional protocol traffic for acknowledgements and connection management. The one-way security property is that Home Assistant is authorized to publish selected data, while the monitoring consumer is authorized only to subscribe; the application has no direct route to Home Assistant and no authorized command path back to it.

A strict physical one-way boundary would require additional infrastructure such as a data diode or controlled unidirectional gateway and is not part of the initial implementation.

## Consequences

- A broker outage can delay telemetry ingestion, but MUST NOT stop Home Assistant automations.
- An application outage MUST NOT require Home Assistant or the broker to restart.
- Durable broker sessions and persistence must be configured and tested; MQTT retained messages alone are not event history.
- The Laravel consumer and internal queue must tolerate duplicate and out-of-order delivery.
- Snapshots/reconciliation are required after reconnect or detected gaps.
- Home Assistant-specific exporter logic is isolated from application ingestion and canonical processing.
