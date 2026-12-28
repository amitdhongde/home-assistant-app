# Home Assistant App

A self-hosted home automation portal built with **Laravel 13**. The goal is to provide a clean, extensible place to bring together home services, IoT devices, water-tank monitoring, and integrations with platforms such as Home Assistant and Google Home.

This application complements Home Assistant; it is not intended to replace Home Assistant's automation engine.

> **Project status:** The Laravel application currently provides the initial portal/welcome page. The reusable, language-independent Google Home integration is being defined in the [Home Integration Specification](integration-spec/README.md) (draft v0.1.0). The specification is not yet a working Google Home fulfillment implementation.

## Project goals

- Provide a responsive home portal for accessing and monitoring home services.
- Integrate with **Home Assistant** as an automation and device-state source.
- Integrate with **MQTT** for IoT telemetry and event-driven updates.
- Support the Water Tank Monitor project, including multiple tanks and their measurements.
- Define a reusable, provider-independent integration framework for exposing supported devices and capabilities to **Google Home**.
- Keep the core integration contracts independent of programming language, framework, and hosting environment.

## Architecture direction

The intended data flow separates data providers, the canonical device model, and destination integrations:

~~~mermaid
flowchart TD
    ESP[ESP32 / IoT Devices] --> MQTT[MQTT Broker]
    MQTT --> MQA[MQTT Provider Adapter]
    HA[Home Assistant] --> HAA[Home Assistant Provider Adapter]

    MQA --> CORE[Canonical Integration Core]
    HAA --> CORE

    CORE --> PORTAL[Laravel Home Portal]
    CORE --> GH[Google Home Cloud-to-cloud Adapter]
    GH --> GOOGLE[Google Home / Google Assistant]
~~~

The canonical core is intended to normalize device identity, capabilities, measurements, availability, timestamps, data quality, and source provenance. Provider adapters translate Home Assistant and MQTT data into that model. Destination adapters translate the canonical model into destination-specific protocols.

This separation is important: Google-specific protocol logic should not be embedded in MQTT topic handling or Home Assistant entity lookups.

## Google Home Integration Specification

The Google Home integration is being designed as a reusable library/framework rather than a water-tank-specific connector.

The draft specification is in [integration-spec/](integration-spec/README.md).

It currently defines:

- The language-independent architecture and component boundaries.
- Canonical device, capability, measurement, state, and provider-event schemas.
- Provider contracts for Home Assistant and MQTT.
- Multi-provider source authority, freshness, provenance, and conflict-resolution rules.
- The Google Home Cloud-to-cloud boundary, including SYNC, QUERY, EXECUTE, DISCONNECT, Report State, Request Sync, and account linking.
- Runtime requirements while leaving the deployment/hosting choice open.
- Water-tank device and state examples.

### Important capability limitation

The canonical model retains the full water-tank measurements, including level percentage and volume in litres. Google's Cloud-to-cloud protocol does not define a generic numeric water-tank level or volume trait. The specification therefore marks these measurements as internal capabilities rather than mapping them to an unrelated Google sensor type.

See the [capability registry](integration-spec/capabilities/registry.json) and [Google Cloud-to-cloud contract](integration-spec/contracts/google-cloud-to-cloud.md).

### Specification status

| Area | Status |
|---|---|
| Architecture and component boundaries | Drafted |
| Canonical JSON schemas | Drafted; validation work remains |
| Home Assistant provider contract | Drafted |
| MQTT provider contract | Drafted |
| Multi-provider state resolution | Drafted |
| Google Cloud-to-cloud contract | Drafted |
| Runtime/hosting contract | Drafted; hosting undecided |
| Reference implementation | Not started |
| Google account linking and fulfillment | Not implemented |
| End-to-end Google Home testing | Not started |

The specification is currently on the **specification/phase-1-v0.1.0** branch. It has not yet been merged into **main**.

## Water Tank Monitor

The first device domain planned for the integration is the Water Tank Monitor. The current project scope includes:

1. **Parking Drinking Water Tank** — existing monitored tank.
2. **Terrace Tank** — next tank planned for sensor integration.
3. **Parking Gardening Water Tank** — planned tank.

The device model is intended to support measurements such as:

- Water level percentage.
- Water volume in litres.
- Configured tank capacity.
- Device availability and last observation time.
- Measurement quality and low-water conditions.

The same canonical device model should work for other IoT device categories in the future.

## Technology

| Component | Technology / direction |
|---|---|
| Web application | Laravel 13 |
| Language/runtime for the current app | PHP 8.3+ |
| IoT device firmware | ESP32 / Arduino framework |
| Messaging | MQTT / Mosquitto |
| Automation and device state | Home Assistant |
| Google integration | Google Home Cloud-to-cloud |
| Integration specification | Language-independent JSON Schemas and contracts |
| Hosting | Undecided for Google fulfillment |

The integration specification does not prescribe PHP, Node.js, Python, or any other implementation language. The Laravel application itself remains a PHP application.

## Getting started

### Requirements

- PHP 8.3 or later.
- Composer.
- Node.js and npm if building the frontend assets.
- SQLite for the default local development database, or another database supported by Laravel.

### Installation

Clone the repository and install dependencies:

~~~bash
git clone https://github.com/amitdhongde/home-assistant-app.git
cd home-assistant-app

composer install

cp .env.example .env
php artisan key:generate
~~~

For a local SQLite setup, create the database file if it does not already exist:

~~~bash
touch database/database.sqlite
~~~

Confirm the database settings in .env, then run migrations:

~~~bash
php artisan migrate
~~~

Build frontend assets when required:

~~~bash
npm install
npm run build
~~~

Start the local development server:

~~~bash
php artisan serve
~~~

The development server will print the local URL to open in a browser.

### Existing Raspberry Pi deployment

The application can also be served by Apache on the Raspberry Pi. The current local deployment uses the Raspberry Pi hostname and an Apache Alias:

**http://rpi5-8gb.local/home-assistant/**

The Apache document root for the application should point to Laravel's public directory (or use an Alias to that directory). Keep .env, application source, and secrets outside the web-accessible document root.

## Development principles

- Keep provider, canonical-core, destination, and runtime responsibilities separate.
- Prefer explicit capability mappings; never claim a destination supports a measurement unless its protocol actually does.
- Preserve source timestamps and provenance. Do not treat message receipt time as sensor observation time.
- Handle duplicate and out-of-order provider events.
- Do not silently merge conflicting Home Assistant and MQTT values.
- Keep secrets, tokens, and local environment files out of source control.
- Add conformance tests for schemas, provider adapters, state resolution, and destination protocol handling as implementation progresses.

## Documentation

- [Integration specification overview](integration-spec/README.md)
- [Architecture](integration-spec/architecture/overview.md)
- [Provider contract](integration-spec/contracts/provider-contract.md)
- [State resolution](integration-spec/contracts/state-resolution.md)
- [Google Cloud-to-cloud contract](integration-spec/contracts/google-cloud-to-cloud.md)
- [Runtime contract](integration-spec/contracts/runtime-contract.md)
- [Capability registry](integration-spec/capabilities/registry.json)

## License

The application currently declares the MIT license in composer.json. See the repository's licensing files and dependency licenses before redistributing the project.
