# Messaging and Network Topology

Status: Target design  
Related decisions: [ADR 0002](decisions/0002-brokered-telemetry-ingestion.md), [ADR 0003](decisions/0003-independent-deployment-and-network-segmentation.md).

## Logical zones

The target topology separates responsibilities into network zones. VLAN IDs below are examples only; actual IDs, subnets and firewall objects are deployment decisions.

| Logical zone | Systems | Trust boundary |
|---|---|---|
| Home automation | Home Assistant and local device integrations | Device and automation trust |
| Messaging | Mosquitto broker | Telemetry exchange boundary |
| Application | Laravel web, MQTT consumer, queue workers and scheduler | Application trust |
| Data | Independently managed database | Persistent data boundary |
| User access | Browsers and approved clients | User-facing access boundary |
| Management (optional) | Administrators and infrastructure operations | Restricted administration |

## Required network flows

| Source zone/service | Destination zone/service | Direction initiated by | Permission |
|---|---|---|---|
| Home automation / HA publisher | Messaging / Mosquitto | Home Assistant | MQTT publish to assigned topics |
| Application / MQTT consumer | Messaging / Mosquitto | Consumer | MQTT subscribe to assigned topics |
| Application services | Data / database | Application services | Required database protocol only |
| User access | Application / web endpoint | User client | HTTPS only |
| Home automation | Application | — | Deny direct access |
| Home automation | Data | — | Deny |
| Messaging | Data | — | Deny |
| User access | Messaging | — | Deny by default |
| User access | Data | — | Deny |
| Internet | Home Assistant, broker and database | — | Deny by default |

The broker accepts independent MQTT client connections from the publisher and the consumer. The application does not connect to Home Assistant. The broker is not an application-level proxy for the Home Assistant API.

## Broker authorization

Use separate broker identities:

| Identity | Publish | Subscribe |
|---|---|---|
| Home Assistant exporter | Its assigned provider/tenant telemetry topics | None for Home Monitoring topics |
| Home Monitoring consumer | None | Assigned Home Monitoring telemetry topics |
| Direct MQTT provider | Its assigned provider/tenant telemetry topics | None unless separately justified |
| Broker administrator | Administrative access only through a restricted management path | As required |

The actual ACL must be tested with both allowed and denied publish/subscribe attempts. A client-side convention is not an authorization boundary.

## Connection security

- Use authenticated MQTT connections.
- Use TLS when traffic crosses a host or network boundary; prefer mutual TLS where operationally justified.
- Keep broker management interfaces inaccessible to user VLANs and the public internet.
- Store credentials as deployment secrets or protected files; never commit them or bake them into images.
- Rotate credentials independently for each publisher and subscriber.
- Apply default-deny firewall policy between zones, allowing only the flows listed above.
- Apply broker ACLs in addition to firewall rules.
- Log connection, authorization and delivery failures without logging message secrets.

## One-way telemetry semantics

Home Assistant publishes data to the broker. The Laravel consumer independently subscribes to permitted telemetry topics. Broker ACLs prevent the consumer from publishing commands to Home Assistant's namespace.

MQTT sessions are bidirectional at the protocol level because acknowledgements and connection-control packets flow both ways. The intended one-way property is about permitted application messages and topic operations. A literal physical air gap or hardware data diode is not claimed.

## Database boundary

The database is deployed and managed outside the Home Monitoring App Compose project. Only application services that need database access receive credentials and firewall permission. Home Assistant, Mosquitto and ordinary user clients do not receive database credentials or network access.

Backups, retention, restore testing, database upgrades and credential rotation are managed independently from application container releases.

## Same-host development

On the Raspberry Pi, the services may initially share one physical host but remain separate Compose projects and persistent volumes. Avoid relying on implicit Docker network access between unrelated projects. Define explicit networks, ports, credentials and firewall policy.

A same-host setup is a development/convenience profile, not equivalent to separate VLAN or host isolation.
