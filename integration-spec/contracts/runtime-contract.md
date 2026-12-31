# Runtime Contract

Specification: 0.1.2

## Purpose

The runtime is the executable host around provider connectors, the canonical core and destination adapters. It supplies infrastructure without changing the canonical model or provider/destination contracts.

## Home Monitoring deployment profile

Home Monitoring supports multiple independently configurable provider-ingress paths. For Home Assistant, these include direct REST API retrieval, WebSocket subscriptions, MQTT subscriptions, and an inbound AWS SQS queue populated by an external publisher or bridge. A deployment MAY enable one or several paths.

MQTTConnect may independently subscribe to MQTT providers that are not Home Assistant. Each connector publishes provider-ingress events, which are delivered to the canonical core through the internal Laravel queue.

The external AWS SQS provider queue is distinct from Laravel's internal queue. Laravel may use a database, Redis, or SQS connection for internal queued listeners; this does not make the external provider queue and internal queue the same contract.

Home Monitoring App, Home Assistant, message brokers, external queues and the application database are independently deployable systems. The application database is outside the app container lifecycle. The Home Monitoring App is containerized, with web, transport-consumer, queue-worker and scheduler processes independently manageable. Network segmentation and least-privilege flows are described in the Home Monitoring App architecture.

This deployment profile does not change the Google Cloud-to-cloud public HTTPS requirements below. A Google fulfillment endpoint may be deployed separately from the local read-only monitoring interface.

## Required runtime ports

| Port | Responsibility |
|---|---|
| HTTP fulfillment | Receive Google Cloud-to-cloud intent requests over HTTPS |
| Provider transport clients | Manage REST, WebSocket, MQTT and SQS connections enabled for a provider |
| Account/token store | Resolve OAuth tokens to immutable integration account IDs |
| Device registry store | Persist canonical devices and provider references |
| State store | Persist the latest resolved snapshot and provenance |
| Event delivery | Deliver provider-ingress and canonical events with retry/deduplication |
| Job scheduler/queue | Schedule snapshots, retries, Report State and Request Sync |
| Secret store | Supply provider and Google credentials without source control |
| Clock | Provide UTC timestamps and bounded clock-skew diagnostics |
| Observability | Structured logs, metrics, health and correlation IDs |

A runtime MAY combine several ports in one component. The contract does not require a particular database, queue, broker, cloud provider, or operating system.

## Deployment profiles

The following profiles are candidate deployments, not product decisions:

- Single-host: all components on a Raspberry Pi or other always-on host.
- Containerized: one or more containers with persistent volumes and externally managed ingress.
- Cloud-hosted: a public HTTPS service with managed persistence, queueing, and secrets.
- Hybrid: private provider connectors communicate securely with a public fulfillment runtime.

## Public ingress

Google Cloud-to-cloud fulfillment requires a publicly reachable HTTPS endpoint. A LAN-only address such as a private Raspberry Pi hostname is not sufficient for Google's cloud requests.

A deployment MUST provide:
- Public DNS and valid TLS for the fulfillment endpoint.
- A supported path from the fulfillment runtime to provider data.
- Authentication between remote components where a hybrid design is used.
- No direct exposure of unauthenticated MQTT, SQS consumer credentials or Home Assistant administration interfaces.

## Runtime portability

Implementations SHOULD provide a container image or documented runtime package, health endpoint, configuration reference, backup/restore guidance, and migration path for persistent state.

The core MUST NOT assume process-local memory is durable. Event delivery and report jobs MUST be recoverable after process restart.
