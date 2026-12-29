# ADR 0001: Product Scope and Home Assistant Independence

- Status: Accepted
- Date: 2026-12-29
- Decision owners: Home Monitoring App project

## Context

The project began as a Home Assistant-oriented portal. The intended product is broader: a read-only monitoring application that can present data from different device platforms and telemetry sources.

Making Home Assistant the application's domain model or mandatory runtime dependency would make future provider changes expensive and prevent the application from serving homes that use other automation platforms.

The application also has a separate responsibility from the automation platform. Device configuration, integrations, scenes and automations belong in the source automation systems. Home Monitoring App provides monitoring, access control and presentation.

## Decision

1. The product is named **Home Monitoring App**. The existing repository slug may remain unchanged until a separate repository-renaming decision is made.
2. Home Monitoring App is read-only with respect to devices and provider platforms. It MUST NOT expose device configuration or command execution as part of its monitoring role.
3. Home Assistant is the first supported telemetry provider, not a required dependency.
4. The canonical device and capability model MUST NOT contain Home Assistant-specific assumptions or entity identifiers as canonical identity.
5. Provider-specific identifiers and metadata MUST be retained as scoped provenance/references.
6. The application MUST support additional sources, including direct MQTT publishers, ESPHome and other automation or device platforms, without changing the canonical core.
7. Authentication, RBAC, dashboards, monitoring history and application administration belong to Home Monitoring App.
8. Device configuration and automation remain the responsibility of Home Assistant or the relevant source platform.

## Consequences

- Provider adapters translate source-specific identifiers and payloads into canonical devices, capabilities, measurements and events.
- The canonical core remains independent of Laravel, Home Assistant, MQTT and Google Home.
- Application authorization can be more restrictive than provider visibility. Users only see the devices and dashboards allowed by application RBAC.
- Removing or replacing Home Assistant must not require a rewrite of application domain logic.
- Provider-specific packages can be developed and published independently when their APIs stabilize.

## Non-goals

This decision does not prohibit a separate diagnostic or administrative tool from using a provider's native API. Such access is outside the normal production telemetry path and must not become a hidden dependency of Home Monitoring App.
