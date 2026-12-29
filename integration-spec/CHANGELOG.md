# Changelog

All notable specification changes are documented here.

## 0.1.2 - 2026-12-29

- Add a provider-ingress event envelope separating transport receipt from canonical interpretation.
- Support Home Assistant data through REST, WebSocket, MQTT and an external AWS SQS queue.
- Clarify that HomeAssistantConnect owns provider communication and event publication while HomeMonitoringCore owns canonical interpretation and persistence.
- Clarify that the external SQS provider queue is separate from Laravel's internal queue.
- Retain MQTT as a supported path without making it the exclusive Home Assistant ingress path.
- Supersede the broker-only production profile; canonical JSON Schema identifiers remain at 0.1.0.

## 0.1.1 - 2026-12-29

- Clarify push-based provider ingestion and the original broker-first Home Monitoring production profile.
- Clarify read-only Home Monitoring behaviour separately from optional command support in the generic destination/provider contracts.
- Align runtime documentation with independently deployed application, message broker and database boundaries.
- Keep canonical JSON Schema identifiers at 0.1.0 because their field definitions are unchanged.

## 0.1.0 - 2026-12-28

- Establish language-independent architecture and provider/destination boundaries.
- Define canonical device, capability, measurement, state, and provider-event schemas.
- Define Home Assistant and MQTT provider adapter contracts.
- Define multi-provider source authority, freshness, quality, and conflict handling.
- Define Google Cloud-to-cloud intent, account-linking, Report State, and Request Sync boundaries.
- Record explicit Google capability mapping status for water-tank measurements.
- Define runtime ports while leaving hosting and implementation language undecided.
