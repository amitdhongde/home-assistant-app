# Changelog

All notable specification changes are documented here.

## 0.1.1 - 2026-12-29

- Clarify push-based provider ingestion and the broker-first Home Monitoring production profile.
- Specify that the normal Home Monitoring data path does not call Home Assistant REST or WebSocket APIs.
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
