# Home Monitoring App Implementation Roadmap

Status: Proposed sequence  
Last updated: 2026-12-29.

This roadmap implements the accepted decisions in small, verifiable increments. It deliberately starts with one complete device flow rather than implementing every provider or infrastructure component at once.

## Milestone 0 — Architecture and contracts

- [x] Record product scope and Home Assistant independence.
- [x] Record broker-first telemetry ingestion.
- [x] Record independent deployment, database and network boundaries.
- [x] Record modular application/package boundaries.
- [x] Record Laravel queue abstraction.
- [x] Draft the MQTT telemetry envelope and topic profile.
- [ ] Review the documents and reconcile them with the existing integration specification.
- [ ] Add JSON Schema validation and conformance examples for the MQTT wire envelope.

**Exit criteria:** One agreed, versioned message contract and no contradictory direct-Home-Assistant production data path in project documentation.

## Milestone 1 — Broker and publisher proof of concept

Use the existing Parking Drinking Water Tank as the first telemetry source.

- [ ] Define Mosquitto publisher/subscriber identities and topic ACLs.
- [ ] Verify Home Assistant can publish the selected tank state and event messages.
- [ ] Verify the monitoring identity can subscribe but cannot publish.
- [ ] Verify the Home Assistant identity cannot subscribe to the monitoring application namespace.
- [ ] Test retained latest-state snapshots separately from non-retained change events.
- [ ] Test broker restart and publisher reconnect behaviour.
- [ ] Select the initial Home Assistant exporter method: native MQTT publish actions/automations or a dedicated exporter integration.

**Exit criteria:** The tank telemetry can be published into the broker with the agreed envelope and ACLs prove the intended permissions.

## Milestone 2 — Laravel ingestion and queue

- [ ] Implement a standalone MQTT consumer process.
- [ ] Validate the MQTT envelope and assign the application receipt timestamp.
- [ ] Normalize the provider event into the existing canonical model.
- [ ] Dispatch processing through Laravel's queue abstraction.
- [ ] Implement idempotency and duplicate handling.
- [ ] Handle out-of-order events, stale data, invalid values and unsupported schema versions.
- [ ] Configure retries, failed-job handling, acknowledgement ordering and observability.

**Exit criteria:** The application processes messages without calling Home Assistant REST or WebSocket APIs. Restarting the consumer or queue worker does not lose accepted work.

## Milestone 3 — Canonical persistence and first vertical slice

- [ ] Persist canonical device identity and provider references.
- [ ] Persist the latest resolved device state and measurement history.
- [ ] Implement freshness and quality evaluation.
- [ ] Build the Parking Drinking Water Tank ingestion-to-dashboard flow.
- [ ] Clearly distinguish current values, stale values, invalid readings and unavailable devices.
- [ ] Confirm repeated messages do not create duplicate event history.

**Exit criteria:** A real tank measurement moves from Home Assistant through Mosquitto and Laravel Queue into the external database and appears on the dashboard with provenance and timestamps.

## Milestone 4 — Application identity and RBAC

- [ ] Implement real Laravel authentication.
- [ ] Define roles and permissions for dashboards, locations, devices and monitoring data.
- [ ] Enforce authorization in server-side policies/services, not only in the UI.
- [ ] Add tests for permitted and denied access.
- [ ] Keep all device/provider operations read-only.

**Exit criteria:** Users can only view the monitoring resources assigned to them, and no application route or message path executes device commands.

## Milestone 5 — Independent Docker deployments

- [ ] Dockerize Home Monitoring App with ARM64 and AMD64 build targets.
- [ ] Separate web, MQTT consumer, queue worker and scheduler processes.
- [ ] Keep Home Assistant, Mosquitto and database in independent deployments.
- [ ] Keep the database out of the application Compose project.
- [ ] Add health checks, non-root execution, persistent storage and secrets configuration.
- [ ] Test upgrading/restarting each component without restarting the others.
- [ ] Document backup and restore procedures.

**Exit criteria:** Each component has an independent deployment and lifecycle. The application can be moved to another host without changing the canonical data model.

## Milestone 6 — Network segmentation and operational hardening

- [ ] Deploy the logical automation, messaging, application, data and user-access zones.
- [ ] Apply default-deny inter-zone firewall rules.
- [ ] Test allowed and denied network flows.
- [ ] Enable TLS and credential rotation at the broker boundary.
- [ ] Enable broker persistence and durable subscriber-session behaviour where needed.
- [ ] Test application/broker outages, replay/recovery and queue backlogs.
- [ ] Establish logs, metrics, alerting and security update procedures.

**Exit criteria:** Home Assistant is not directly reachable from the application or user zones; telemetry can be recovered according to documented delivery guarantees.

## Milestone 7 — Community package extraction and additional providers

- [ ] Stabilize the framework-independent Home Automation Core package.
- [ ] Stabilize provider and transport contracts.
- [ ] Publish the first supported Home Assistant exporter/provider integration.
- [ ] Add at least one provider independent of Home Assistant.
- [ ] Add package documentation, compatibility policy, CI and release automation.

**Exit criteria:** A second provider can supply canonical monitoring data without changes to the core or Home Monitoring application domain logic.

## Initial scope guard

Do not introduce Kubernetes, Kafka, cloud-only infrastructure, a custom automation engine or device-control features as prerequisites for the first tank vertical slice. Add infrastructure only when a measurable requirement justifies it.
