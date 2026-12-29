# Home Monitoring App Implementation Roadmap

Status: Proposed sequence  
Last updated: 2026-12-29.

This roadmap implements the accepted decisions in small, verifiable increments. It deliberately starts with one complete device flow rather than implementing every provider or infrastructure component at once.

## Milestone 0 — Architecture and contracts

- [x] Record product scope and Home Assistant independence.
- [x] Record multi-transport Home Assistant ingress.
- [x] Record independent deployment, database and network boundaries.
- [x] Record modular application/package boundaries.
- [x] Record Laravel queue abstraction.
- [x] Draft the MQTT telemetry envelope and topic profile.
- [x] Define the transport-aware provider-ingress event envelope.
- [ ] Review the documents and verify that module responsibilities and schemas agree.
- [ ] Add JSON Schema validation and conformance examples for provider-ingress and MQTT wire envelopes.

**Exit criteria:** One agreed provider-ingress contract that supports REST, WebSocket, MQTT and SQS without changing canonical processing.

## Milestone 1 — HomeAssistantConnect foundation

- [ ] Complete the REST API client and initial state snapshot retrieval.
- [ ] Implement WebSocket authentication, registry reads, subscriptions and reconnect/resynchronization.
- [ ] Select and implement the Home Assistant MQTT client/worker.
- [ ] Select and implement the AWS SQS client/worker for the external provider queue.
- [ ] Verify all four transports publish the same provider-ingress event envelope.
- [ ] Test duplicate, delayed, malformed and out-of-order source messages.
- [ ] Confirm HomeAssistantConnect cannot invoke commands or change HA configuration.

**Exit criteria:** Each enabled transport can publish provider-ingress events, and disabling one transport does not affect the others.

## Milestone 2 — Core ingestion and queue

- [ ] Implement HomeMonitoringCore listeners for provider-ingress events.
- [ ] Normalize provider metadata and state into the canonical schemas.
- [ ] Dispatch expensive canonical processing through Laravel's queue abstraction.
- [ ] Implement idempotency and duplicate handling.
- [ ] Handle out-of-order events, stale data, invalid values and unsupported schema versions.
- [ ] Configure retries, failed-job handling, acknowledgement ordering and observability.

**Exit criteria:** HomeMonitoringCore processes events from any enabled transport without depending on the transport implementation.

## Milestone 3 — Canonical persistence and first vertical slice

- [ ] Persist canonical device identity and provider references.
- [ ] Persist the latest resolved device state and measurement history.
- [ ] Implement freshness and quality evaluation.
- [ ] Build the Parking Drinking Water Tank ingestion-to-dashboard flow.
- [ ] Clearly distinguish current values, stale values, invalid readings and unavailable devices.
- [ ] Confirm repeated messages do not create duplicate event history.

**Exit criteria:** A real tank measurement moves from an enabled Home Assistant ingress path through Laravel Queue into the external database and appears on the dashboard with provenance and timestamps.

## Milestone 4 — Application identity and RBAC

- [ ] Implement real Laravel authentication.
- [ ] Define roles and permissions for dashboards, locations, devices and monitoring data.
- [ ] Enforce authorization in server-side policies/services, not only in the UI.
- [ ] Add tests for permitted and denied access.
- [ ] Keep all device/provider operations read-only.

**Exit criteria:** Users can only view the monitoring resources assigned to them, and no application route or message path executes device commands.

## Milestone 5 — Independent Docker deployments

- [ ] Dockerize Home Monitoring App with ARM64 and AMD64 build targets.
- [ ] Separate web, enabled transport consumers, queue workers and scheduler processes.
- [ ] Keep Home Assistant, Mosquitto, external SQS provider queue and database in independent deployments.
- [ ] Keep the database out of the application Compose project.
- [ ] Add health checks, non-root execution, persistent storage and secrets configuration.
- [ ] Test upgrading/restarting each component without restarting the others.
- [ ] Document backup and restore procedures.

**Exit criteria:** Each component has an independent deployment and lifecycle. The application can be moved to another host without changing the canonical data model.

## Milestone 6 — Network segmentation and operational hardening

- [ ] Deploy the logical automation, messaging, application, data and user-access zones.
- [ ] Apply default-deny inter-zone firewall rules.
- [ ] Test allowed and denied network flows for each enabled transport.
- [ ] Enable TLS and credential rotation at network boundaries.
- [ ] Enable broker persistence and durable subscriber-session behaviour where needed.
- [ ] Test application/provider outages, replay/recovery and queue backlogs.
- [ ] Establish logs, metrics, alerting and security update procedures.

**Exit criteria:** Every enabled ingress path has least-privilege access and documented delivery/recovery guarantees.

## Milestone 7 — Community package extraction and additional providers

- [ ] Stabilize the framework-independent Home Automation Core package.
- [ ] Stabilize provider and transport contracts.
- [ ] Publish the first supported Home Assistant integration.
- [ ] Add at least one provider independent of Home Assistant.
- [ ] Add package documentation, compatibility policy, CI and release automation.

**Exit criteria:** A second provider can supply canonical monitoring data without changes to the core or Home Monitoring application domain logic.

## Initial scope guard

Do not introduce Kubernetes, Kafka, cloud-only infrastructure, a custom automation engine or device-control features as prerequisites for the first tank vertical slice. Add infrastructure only when a measurable requirement justifies it.
