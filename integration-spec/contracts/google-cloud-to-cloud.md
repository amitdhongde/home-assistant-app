# Google Home Cloud-to-cloud Destination Contract

Specification: 0.1.1  
External protocol: Google Home Cloud-to-cloud

This document defines the destination adapter boundary. Google protocol details MUST remain outside the canonical core and provider adapters.

## Intent handling

The fulfillment adapter MUST implement the intents required by the Google integration:

| Intent | Adapter responsibility |
|---|---|
| action.devices.SYNC | Return devices authorized for the linked account, with only Google-supported device types, traits, and required attributes |
| action.devices.QUERY | Return current state for requested Google device IDs and supported traits |
| action.devices.EXECUTE | Execute only declared, writable, supported commands and return resulting status/state |
| action.devices.DISCONNECT | Stop reporting state and syncing for the disconnected linked account |

The adapter MUST authenticate requests using the OAuth access token supplied by Google and resolve it to an immutable internal account identifier. Email addresses or mutable profile attributes MUST NOT be used as the internal account key.

## Account linking

The integration MUST provide OAuth 2.0 authorization-code account linking. The authorization server and token store are runtime responsibilities.

- Authorization codes MUST be short-lived and single-use.
- Access and refresh tokens MUST be securely generated, stored, rotated, and revoked.
- Tokens MUST be scoped to the integration account.
- Client secrets and service credentials MUST never be committed.
- Token exchange and redirect URI validation MUST follow Google's current account-linking requirements.

## Capability projection

The adapter MUST project only capabilities supported by a declared Google device type and trait. The mapping registry is authoritative.

- A device with no usable Google mapping MUST NOT be exposed merely to make it appear in Google Home.
- SYNC MUST describe traits the device actually supports.
- QUERY and Report State MUST return only states belonging to those declared traits.
- EXECUTE MUST NOT be advertised for read-only capabilities.
- Provider IDs, raw MQTT topics, access tokens, and internal metadata MUST NOT be exposed in Google payloads unless explicitly required and reviewed.

The internal water-tank measurements water.level_percentage and water.volume are retained in the canonical model. Google's SensorState trait supports a defined list of sensor names and units (for example, FilterLifeTime with PERCENTAGE, and CarbonMonoxideLevel with PARTS_PER_MILLION); it does not provide a general custom numeric sensor name for tank level or volume. Water tank level and volume are not in the documented supported sensor list. Do not mislabel tank level as FilterLifeTime or water volume as an unrelated sensor trait. Re-check the current supported sensor list before adding any future mapping. See https://developers.home.google.com/cloud-to-cloud/traits/sensorstate.

## QUERY

QUERY MUST obtain a sufficiently fresh canonical snapshot or report the device as offline/unavailable using Google's supported response shape. It MUST NOT report stale, invalid, or conflicted data as a current valid measurement.

The adapter MUST map canonical availability to Google's supported online state where applicable.

## EXECUTE

The initial water-tank integration is read-only. It therefore exposes no water-level or water-volume commands. A future actuator, such as a controllable pump, requires a separate capability definition, safety review, provider command contract, and supported Google trait mapping before EXECUTE is enabled.

## Report State

The integration MUST implement Report State for supported stateful traits as required by Google's Cloud-to-cloud requirements.

- State changes are reported only for linked accounts.
- Payloads MUST contain complete state for each reported trait because Home Graph overwrites state per trait.
- On a transition from offline to online, report current supported state.
- On DISCONNECT, stop Report State and Request Sync for that account.
- Failed reports MUST be retried with bounded backoff and observable failure state.

## Request Sync

Request Sync MUST be invoked when the linked user's device inventory, device name, supported type, traits, or trait attributes change in a way that requires Google to re-sync. It MUST NOT substitute for ordinary state reporting.

## Home Graph client

The Google adapter/runtime MUST call Home Graph using required Google service-account credentials and scopes. Credentials are deployment secrets and MUST be supplied through a secret manager or protected runtime configuration, never source control.

## Delivery and reliability

- Google request handling MUST be idempotent where possible.
- Report State and Request Sync jobs SHOULD be queued/retried.
- DISCONNECT MUST invalidate pending work for the affected account where practical.
- Logs MUST include request correlation IDs but MUST redact OAuth tokens and secrets.
- The runtime MUST expose health/diagnostic information without revealing credentials.

## Protocol verification

Before release, verify the implementation against current Google documentation and test tools. This specification intentionally avoids duplicating every wire-level JSON field; the Google adapter MUST use Google's current schemas and examples as source of truth.

## Official references

- https://developers.home.google.com/cloud-to-cloud/primer/intents
- https://developers.home.google.com/cloud-to-cloud/integration/sync
- https://developers.home.google.com/cloud-to-cloud/integration/query-execute
- https://developers.home.google.com/cloud-to-cloud/integration/report-state
- https://developers.home.google.com/cloud-to-cloud/integration/request-sync
- https://developers.home.google.com/cloud-to-cloud/integration/account-linking
