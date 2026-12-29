# Messaging and Network Topology

Status: Target design  
Related decisions: [ADR 0002](decisions/0002-brokered-telemetry-ingestion.md), [ADR 0003](decisions/0003-independent-deployment-and-network-segmentation.md), [ADR 0006](decisions/0006-multi-transport-home-assistant-ingress.md).

## Logical zones

| Logical zone | Systems | Trust boundary |
|---|---|---|
| Home automation | Home Assistant and local device integrations | Device and automation trust |
| Messaging | Mosquitto broker and external AWS SQS provider queue | Telemetry exchange boundary |
| Application | Laravel web, provider transport workers, queue workers and scheduler | Application trust |
| Data | Independently managed database | Persistent data boundary |
| User access | Browsers and approved clients | User-facing access boundary |
| Management (optional) | Administrators and infrastructure operations | Restricted administration |

## Supported provider ingress flows

| Source zone/service | Destination zone/service | Direction initiated by | Permission |
|---|---|---|---|
| Application / HomeAssistantConnect REST client | Home automation / Home Assistant | Application | Read-only REST API |
| Application / HomeAssistantConnect WebSocket client | Home automation / Home Assistant | Application | Read-only WebSocket authentication, registry reads and subscriptions |
| Home automation / HA MQTT publisher | Messaging / Mosquitto | Home Assistant | Publish to assigned topics |
| Application / HomeAssistantConnect MQTT subscriber | Messaging / Mosquitto | Subscriber | Subscribe to assigned Home Assistant topics |
| External HA publisher/bridge | Messaging / AWS SQS | External publisher | Send to assigned provider queue |
| Application / HomeAssistantConnect SQS consumer | Messaging / AWS SQS | Consumer | Receive/delete from assigned provider queue |
| Application / MQTTConnect | Messaging / Mosquitto | Consumer | Subscribe to configured non-HA provider topics |
| Application services | Data / database | Application services | Required database protocol only |
| User access | Application / web endpoint | User client | HTTPS only |
| User access | Messaging or Data | — | Deny |
| Internet | Home Assistant, broker and database | — | Deny by default, except explicitly configured secure flows |

The direct API/WebSocket path is optional and uses read-only credentials. MQTT and SQS are alternatives or additional ingress paths; they are not mandatory prerequisites.

## Broker authorization

Use separate broker identities:

| Identity | Publish | Subscribe |
|---|---|---|
| Home Assistant exporter | Its assigned provider/tenant telemetry topics | None for Home Monitoring topics |
| HomeAssistantConnect MQTT consumer | None | Assigned Home Assistant monitoring topics |
| MQTTConnect consumer | None | Assigned non-HA provider topics |
| Direct MQTT provider | Its assigned provider/tenant telemetry topics | None unless separately justified |
| Broker administrator | Administrative access only through a restricted management path | As required |

The actual ACL must be tested with both allowed and denied publish/subscribe attempts. A client-side convention is not an authorization boundary.

## Connection security

- Use read-only Home Assistant credentials for REST/WebSocket access. Do not call service/command endpoints.
- Use authenticated MQTT connections.
- Use TLS when traffic crosses a host or network boundary; prefer mutual TLS where operationally justified.
- Keep broker management interfaces inaccessible to user VLANs and the public internet.
- Store credentials as deployment secrets or protected files; never commit them or bake them into images.
- Rotate credentials independently for each provider connection.
- Apply default-deny firewall policy between zones, allowing only explicitly configured flows.
- Apply broker ACLs in addition to firewall rules.
- Scope SQS IAM permissions to the assigned queue and only the required receive/delete operations.
- Log connection, authorization and delivery failures without logging message secrets.

## One-way telemetry semantics

The MQTT path is a logical one-way telemetry path at the application/topic-permission level. MQTT protocol sessions remain bidirectional for acknowledgements and connection-control packets.

The REST/WebSocket path is also read-only at the application level: it retrieves state/metadata and subscribes to updates, but does not invoke device services or write provider configuration. A literal physical air gap or hardware data diode is not claimed.

## Database boundary

The database is deployed and managed outside the Home Monitoring App Compose project. Only application services that need database access receive credentials and firewall permission. Home Assistant, Mosquitto and ordinary user clients do not receive database credentials or network access.

Backups, retention, restore testing, database upgrades and credential rotation are managed independently from application container releases.

## Same-host development

On the Raspberry Pi, the services may initially share one physical host but remain separate Compose projects and persistent volumes. Avoid relying on implicit Docker network access between unrelated projects. Define explicit networks, ports, credentials and firewall policy.

A same-host setup is a development/convenience profile, not equivalent to separate VLAN or host isolation.
