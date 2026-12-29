# Home Monitoring App Architecture

Status: Accepted direction; implementation is incremental.  
Last updated: 2026-12-29.

Home Monitoring App is a self-hosted, read-only monitoring application for devices and services across a home. It consumes telemetry from multiple independent sources. Home Assistant is the first source, not an application dependency or the owner of the canonical domain model.

The existing repository name is retained for now. **Home Monitoring App** is the product name used by this architecture.

## Core principles

1. **Observe, do not control.** The application presents device state, measurements, history and monitoring information. It does not configure devices or execute device commands.
2. **Home Assistant independence.** Home Assistant is an optional provider. The application must remain useful if Home Assistant is replaced or removed.
3. **Brokered telemetry.** Production telemetry enters through a message transport. MQTT with Mosquitto is the initial transport. Home Assistant publishes; the application subscribes. The application does not call Home Assistant REST or WebSocket APIs in its normal production data path.
4. **Canonical domain model.** Devices, capabilities, measurements, quality, timestamps and provenance are provider- and transport-independent.
5. **Independent infrastructure.** Home Assistant, Mosquitto, Home Monitoring App and its database have independent deployment and lifecycle boundaries.
6. **Network segmentation.** The target deployment supports separate network zones/VLANs with default-deny inter-zone rules.
7. **Queue abstraction.** Application processing uses Laravel's queue contracts, not a hard-coded queue backend.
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
    end

    subgraph Application["Application zone"]
        Ingest["MQTT consumer"]
        Queue["Laravel Queue"]
        Core["Canonical processing"]
        Web["Home Monitoring App"]
        Ingest --> Queue --> Core --> Web
    end

    subgraph Data["Data zone"]
        DB[("Independently managed database")]
    end

    HA -->|"Publish selected telemetry"| MQTT
    MQTT -->|"Subscribe to permitted topics"| Ingest
    Core <--> DB
    Web --> DB
~~~

The arrows represent permitted application data flows. MQTT connections are initiated independently by publishers and subscribers toward the broker. MQTT uses a bidirectional network session for protocol acknowledgements; the intended one-way property is enforced at the application/topic-permission level, not by claiming a physical air gap.

## Architecture documents

### Decisions

- [ADR 0001 — Product scope and Home Assistant independence](decisions/0001-product-scope-and-home-assistant-independence.md)
- [ADR 0002 — Brokered telemetry ingestion](decisions/0002-brokered-telemetry-ingestion.md)
- [ADR 0003 — Independent deployment and network segmentation](decisions/0003-independent-deployment-and-network-segmentation.md)
- [ADR 0004 — Modular application and package boundaries](decisions/0004-modular-application-and-package-boundaries.md)
- [ADR 0005 — Laravel queue abstraction](decisions/0005-laravel-queue-abstraction.md)

### Contracts and operations

- [Telemetry message contract](telemetry-contract.md)
- [Messaging and network topology](messaging-topology.md)
- [Implementation roadmap](roadmap.md)

### Existing domain integration specification

The [Home Integration Specification](../integration-spec/README.md) remains the source of truth for canonical device, capability, measurement, provider-event and destination contracts. This architecture applies those contracts to Home Monitoring App deployment and broker-first ingestion.

## Terms

- **Provider:** A system that produces device metadata, state or telemetry, such as Home Assistant, ESPHome or a direct MQTT device.
- **Transport:** The mechanism that carries provider messages to the application, initially MQTT.
- **Ingestion adapter:** The application boundary that receives transport messages and translates provider-specific content into canonical events.
- **Canonical core:** Framework-independent concepts and rules for devices, capabilities, measurements, provenance, freshness and quality.
- **Laravel job:** An internal asynchronous unit of work dispatched after message acceptance. It is not the external telemetry protocol.
- **Logical one-way telemetry:** Publishers may publish to allowed topics and consumers may subscribe to allowed topics; consumers cannot use this path to send commands back to Home Assistant.

## Current implementation status

These documents record the target architecture, not a claim that it is already deployed. Existing Laravel code, the direct Home Assistant client, MQTT services and the dashboard are transitional implementation pieces. Production adoption of the broker-first path requires the roadmap milestones, especially message-contract validation, ACL testing, durable ingestion and the water-tank vertical slice.
