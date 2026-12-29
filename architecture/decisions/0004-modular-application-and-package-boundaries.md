# ADR 0004: Modular Application and Package Boundaries

- Status: Accepted
- Date: 2026-12-29
- Decision owners: Home Monitoring App project

## Context

Home Monitoring App is expected to grow to support multiple device providers, dashboards, RBAC and reusable community packages. Organizing everything as one undifferentiated Laravel application would make future extraction harder. Prematurely turning every feature into a separate Composer package would add maintenance and release overhead before the boundaries are proven.

## Decision

1. The Laravel application will use a modular-monolith structure.
2. The project intends to use **nwidart/laravel-modules** for Laravel feature modules. The exact package version, Laravel 13 compatibility and Composer plugin configuration MUST be verified before adding it as a dependency.
3. Modules communicate through documented public contracts or application services; they MUST NOT depend on another module's internal implementation.
4. Candidate feature modules include:
   - Identity and Access — users, roles, permissions and access policies.
   - Monitoring — canonical device registry, capabilities, measurements, history and dashboards.
   - Ingestion — message consumer, validation, idempotency and dispatch to internal processing.
   - Integrations — provider-specific adapters and exporter metadata.
   - Administration — application and system administration.
5. The language/framework-independent Home Automation Core remains a standalone Composer package (or package repository) from the outset. It MUST NOT depend on Laravel, Home Assistant, MQTT or Google Home.
6. Provider-specific packages, beginning with a Home Assistant exporter/provider integration, may be extracted when their public contracts and tests are stable.
7. Laravel modules are not assumed to be independently installable Composer packages simply because they have separate directories or module metadata.
8. Home Monitoring App consumes reusable packages; packages MUST NOT depend on the application.

## Extraction criteria

A module or component is ready to become a standalone package when it has:
- A stable public API and explicit dependency list.
- Its own tests and documentation.
- No dependency on application-only configuration or internal classes.
- A real reuse case beyond merely moving files to another repository.
- A clear versioning and compatibility policy.

## Consequences

The application can evolve as one deployable unit while maintaining clear boundaries. Stable domain and provider components can later be published independently through Composer/Packagist without making the Home Monitoring App itself a dependency.
