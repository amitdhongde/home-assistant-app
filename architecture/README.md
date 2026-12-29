# Home Monitoring App Architecture

Status: Accepted direction; implementation is incremental.  
Last updated: 2026-12-29.

Home Monitoring App is a self-hosted, read-only monitoring application for devices and services across a home. It consumes telemetry from multiple independent sources. Home Assistant is the first source, not an application dependency or the owner of the canonical domain model.

The existing repository name is retained for now. **Home Monitoring App** is the product name used by this architecture.

## Core principles

1. **Observe, do not control.** The application presents device state, measurements, history and monitoring information. It does not configure devices or execute device commands.
2. **Home Assistant independence.** Home Assistant is an optional provider. The application must remain useful if Home Assistant is replaced or removed.
3. **Multiple ingress transports.** HomeAssistantConnect can retrieve data through REST, WebSocket, MQTT or an inbound SQS queue populated by an external publisher/bridge. MQTTConnect can support other MQTT providers. These paths are optional and independently configurable.
4. **Canonical domain model.** Devices, capabilities, measurements, quality, timestamps and provenance are provider- and transport-independent.
5. **Independent infrastructure.** Home Assistant, Mosquitto, external AWS queues, Home Monitoring App and its database have independent deployment and lifecycle boundaries.
6. **Network segmentation.** The target deployment supports separate network zones/VLANs with default-deny inter-zone rules.
7. **Queue abstraction.** Application processing uses Laravel's queue contracts, not a hard-coded internal queue backend. An external SQS provider queue is a separate integration.
8. **Modular Laravel application.** The application uses feature modules while reusable domain contracts remain framework-independent.
9. **Containerized deployment.** Home Monitoring App is Dockerized and independently deployable. Docker Compose is the initial orchestration choice.

## System context

~~~mermaid
flowchart TD
    subgraph Automation["Home automation zone"]
        Devices["Sensors and devices"]
        HA["Home Assistant"]
        Devices --> HA
    end

    subgraph Messaging["Messaging zone"]
        MQTT["Mosquitto MQTT broker"]
        SQS["External AWS SQS queue"]
        Bridge["HA data publisher / bridge"]
    end

    subgraph Application["Application zone"]
        HAC["HomeAssistantConnect"]
        MQTTConnect["MQTTConnect"]
        Queue["Laravel internal queue"]
        Core["HomeMonitoringCore"]
        Web["Home Monitoring App"]
        HAC --> Queue
        MQTTConnect --> Queue
        Queue --> Core --> Web
    end

    subgraph Data["Data zone"]
        DB[("Independently managed database")]
    end

    HA <-->|"REST / WebSocket (read-only)"| HAC
    HA -->|"MQTT publish"| MQTT
    MQTT -->|"HA topic subscriptions"| HAC
    HA --> Bridge --> SQS
    MQTT -->|"Other provider subscriptions"| MQTTConnect
    SQS -->|"SQS receive/delete"| HAC
    Core <--> DB
    Web --> DB
~~~

The arrows represent permitted application data flows. MQTT and SQS are inbound provider data paths; the Home Assistant API/WebSocket path uses read-only credentials and does not expose a device-command path.

## Architecture documents

### Decisions

- [ADR 0001 — Product scope and Home Assistant independence](decisions/0001-product-scope-and-home-assistant-independence.md)
- [ADR 0002 — Brokered telemetry ingestion](decisions/0002-brokered-telemetry-ingestion.md) (superseded by ADR 0006)
- [ADR 0003 — Independent deployment and network segmentation](decisions/0003-independent-deployment-and-network-segmentation.md)
- [ADR 0004 — Modular application and package boundaries](decisions/0004-modular-application-and-package-boundaries.md)
- [ADR 0005 — Laravel queue abstraction](decisions/0005-laravel-queue-abstraction.md)
- [ADR 0006 — Multi-transport Home Assistant ingress](decisions/0006-multi-transport-home-assistant-ingress.md)

### Contracts and operations

- [Telemetry message contract](telemetry-contract.md)
- [Messaging and network topology](messaging-topology.md)
- [Implementation roadmap](roadmap.md)

### Existing domain integration specification

The [Home Integration Specification](../integration-spec/README.md) remains the source of truth for canonical device, capability, measurement, provider-ingress, provider-event and destination contracts.

## Terms

- **Provider:** A system that produces device metadata, state or telemetry, such as Home Assistant, ESPHome or a direct MQTT device.
- **Transport:** The mechanism that carries provider data to the application: REST, WebSocket, MQTT or SQS for Home Assistant.
- **Provider connector:** A module that communicates with an external provider and publishes a provider-ingress event.
- **Provider-ingress event:** A transport-aware source envelope consumed and interpreted by HomeMonitoringCore.
- **Canonical core:** Framework-independent concepts and rules for devices, capabilities, measurements, provenance, freshness and quality.
- **Laravel job:** An internal asynchronous unit of work dispatched after provider-event acceptance. It is not the external telemetry protocol.
- **Read-only integration:** A provider connection that retrieves and receives metadata/state but does not issue device commands or change provider configuration.

## Current implementation status

These documents record the target architecture, not a claim that every transport worker is already deployed. HomeAssistantConnect's module and event envelope are being introduced incrementally. Concrete WebSocket, MQTT and SQS client workers remain separate implementation steps; REST state retrieval is the first concrete client path.
