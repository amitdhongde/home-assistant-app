# ADR 0003: Independent Deployment and Network Segmentation

- Status: Accepted
- Date: 2026-12-29
- Decision owners: Home Monitoring App project

## Context

The automation platform, broker, application and database have different security responsibilities, availability requirements, state and upgrade cycles. Combining them into one inseparable deployment would make upgrades and future network separation harder.

The target environment should be able to place these systems in separate VLANs or network zones.

## Decision

The following are independent deployment and lifecycle boundaries from day one:

1. Home Assistant.
2. Mosquitto (or a future message broker).
3. Home Monitoring App.
4. The application database.

They may initially run on the same physical Raspberry Pi host for convenience, but MUST use independent configuration, credentials, persistent storage and deployment/lifecycle controls. Restarting or upgrading one system MUST NOT require restarting the others.

Home Monitoring App will be Dockerized. Docker Compose is the initial deployment mechanism. The Home Monitoring App Compose project MUST NOT include Home Assistant, Mosquitto or the application database as inseparable dependencies.

Within the application deployment, web serving, MQTT consumption, Laravel queue workers and scheduled tasks SHOULD run as separate processes/services so each can be restarted and scaled independently.

The database is managed outside the Home Monitoring App container lifecycle. Its database engine and physical hosting location remain open implementation choices.

## Target network zones

The following logical zones are the target design. VLAN numbers are illustrative and MUST NOT be treated as assigned network configuration:

| Zone | Main systems | Purpose |
|---|---|---|
| Home automation | Home Assistant and local devices | Local device integration and automation |
| Messaging | Mosquitto broker | Controlled telemetry exchange |
| Application | Home Monitoring App containers | Ingestion, processing and user-facing application |
| Data | Application database | Persistent application data |
| User access | Browsers and approved clients | Access to the application only |

## Minimum permitted flows

| Source | Destination | Allowed purpose |
|---|---|---|
| Home Assistant | Mosquitto | Publish to assigned telemetry topics |
| Home Monitoring MQTT consumer | Mosquitto | Subscribe to assigned telemetry topics |
| Application services | Database | Required application database protocol |
| Approved user networks | Home Monitoring web endpoint | HTTPS |
| Home Assistant | Home Monitoring App | Deny direct access |
| Home Assistant | Application database | Deny |
| User networks | Mosquitto management/data ports | Deny unless explicitly required for a separate administrative workflow |
| User networks | Application database | Deny |
| Internet | Home Assistant, broker and database | Deny by default |

Both publisher and subscriber initiate their own connection to the broker. Network rules and broker ACLs enforce the permitted flows independently.

## Operational requirements

- Containers run with least privilege and do not require privileged host access unless explicitly justified.
- Persistent data is stored outside ephemeral container layers.
- Secrets are provided through deployment secrets or protected environment files and are never committed to source control or baked into images.
- Health checks and restart policies are defined per service.
- Database backup and restore are independent of application image deployment.
- Application images SHOULD support the intended ARM64 Raspberry Pi environment and AMD64 deployment environments.
- Moving a service to another host/VLAN should require deployment/network configuration changes, not application domain-code changes.

## Consequences

- Initial single-host deployment remains possible without compromising the separation of ownership.
- The database engine, VLAN IDs, physical hosts and final TLS certificate strategy remain open implementation choices.
- Security depends on actual firewall rules, broker ACLs, credentials, patching and backup practices; VLAN labels alone do not provide security.
