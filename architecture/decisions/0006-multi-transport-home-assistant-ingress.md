# ADR 0006: Multi-Transport Home Assistant Ingress

- Status: Accepted direction
- Date: 2026-12-29
- Decision owners: Home Monitoring App project
- Supersedes: The exclusive broker-first requirement in ADR 0002

## Context

Home Monitoring needs flexibility in how it receives Home Assistant data. Different deployments may prefer direct API access, event subscriptions, brokered MQTT telemetry, or a cloud bridge that forwards data to AWS SQS.

The transport choice must not change canonical device identity, measurement history, source provenance, or monitoring behaviour.

## Decision

1. HomeAssistantConnect supports four independently configurable ingress transports:
   - Home Assistant REST API.
   - Home Assistant WebSocket API.
   - MQTT subscription for Home Assistant-exported data.
   - An inbound AWS SQS listener for data forwarded by an external publisher or bridge.
2. A deployment MAY enable one or several transports. No one transport is mandatory for all deployments.
3. HomeAssistantConnect is responsible for provider communication, transport-level handling and publishing a provider-ingress event. It does not own canonical monitoring rules or persistence.
4. All four transports publish the same provider-ingress envelope. The transport and message type are recorded as metadata; canonical interpretation is performed by HomeMonitoringCore.
5. MQTTConnect remains a separate module for MQTT-connected providers that are not necessarily Home Assistant.
6. HomeMonitoringCore owns canonical device identity, capability interpretation, measurement validation, state resolution and persistence.
7. The external SQS provider queue is distinct from Laravel's internal queue, even when Laravel itself uses SQS for queued listeners.
8. The application remains read-only. HomeAssistantConnect MUST NOT invoke Home Assistant command/service endpoints or modify Home Assistant configuration.
9. Provider credentials and transport permissions MUST be least-privilege and scoped to the selected Home Assistant installation.
10. Duplicate and out-of-order observations across transports MUST be handled through explicit source identity, deduplication and state-resolution policy. Arrival time alone is not an authority rule.

## Security and operational properties

- REST/WebSocket credentials are used only for read-only retrieval and subscriptions.
- MQTT identities subscribe only to assigned Home Assistant monitoring topics.
- The SQS consumer receives/deletes messages only from its assigned provider queue.
- Secrets are kept outside source control and ordinary logs.
- Transport clients have independent connection, retry, health and observability settings.
- Snapshot reconciliation is used after reconnect or detected delivery gaps where the enabled transport supports it.

## Consequences

- A direct REST/WebSocket path requires an explicit, restricted network flow from the application zone to Home Assistant.
- MQTT remains useful where network segmentation, exporter decoupling or independent telemetry sources make it preferable.
- SQS supports a remote bridge without exposing Home Assistant directly to the cloud application.
- The internal Laravel event/queue pipeline receives a common provider-ingress contract regardless of external transport.
- Concrete WebSocket, MQTT and AWS SQS client libraries/workers can be selected independently from canonical processing.
