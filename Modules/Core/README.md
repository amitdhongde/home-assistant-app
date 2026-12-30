# Core

Core is the provider-independent domain module of Home Monitoring. It
consumes provider-ingress events from integration modules such as
HomeAssistantConnect and MQTTConnect, and owns canonical device, capability,
measurement and state concepts.

This first implementation establishes the typed ingress boundary. It does not
yet persist records, discover or reconcile devices, map provider entities to
canonical devices, resolve competing sources, or calculate freshness.

## Responsibilities

- Accept the common provider-ingress envelope.
- Preserve provider identity, transport, account scope, external references,
  event identifiers, source observation time and application receipt time.
- Expose provider-independent canonical domain models and value objects for devices, provider
  references, capabilities, measurements and device state.
- Publish a typed ProviderIngressAcceptedEvent for the next processing stage.

## Domain models and value objects

These are immutable data objects and canonical domain objects, not Eloquent models. No database
schema or persistence strategy is implied by this module.

- ProviderIngressEvent: original provider envelope.
- ProviderReference: provider/account-scoped external reference.
- Device: canonical device identity and declared capabilities.
- Capability: provider-independent capability definition.
- Measurement: value, unit, quality, observation/receipt times and provenance.
- DeviceState: current availability and measurements.

Measurement quality values are VALID, STALE, INVALID, UNAVAILABLE and
CONFLICTED. Device availability values are ONLINE, OFFLINE and UNKNOWN.
These values match the current integration specification.

## Ingress flow

HomeAssistantConnect dispatches
Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent.
The ReceiveHomeAssistantData listener converts its provider envelope to a
ProviderIngressEvent and passes it to ProviderIngressProcessor. The processor
dispatches ProviderIngressAcceptedEvent.

The provider connector remains responsible only for transport and source
payload delivery. Canonical interpretation and persistence will be added in
subsequent stages. The core does not infer that a Home Assistant entity is a
physical device or that an entity's state is a canonical measurement.

## Deliberately deferred

- Provider-to-canonical device/entity mapping and discovery reconciliation.
- Device/capability registry persistence and migrations.
- Measurement validation against capability constraints.
- Source authority, freshness, duplicate and out-of-order resolution.
- Canonical state persistence and read/query services.
- Destination-specific projections such as Google Home.

This module is service-only: it registers its event consumer and has no
controllers or routes.
