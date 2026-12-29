# Home Monitoring App

A self-hosted, read-only monitoring application built with **Laravel 13**. It presents devices, measurements, availability and history from independent home-automation and telemetry sources.

Home Assistant is the first supported telemetry source, not a required application dependency. Device configuration and automation remain with Home Assistant or the relevant source platform.

> **Project status:** The responsive Home Hub dashboard is implemented as a static preview. Tank values are illustrative and are not live sensor readings. Home Assistant, MQTT, and Google Home connections are not yet wired into the dashboard. The reusable, language-independent Google Home integration is being defined in the [Home Integration Specification](integration-spec/README.md) (draft v0.1.0); it is not yet a working fulfillment implementation.

## Project goals

- Provide a responsive home portal for accessing and monitoring home services.
- Consume telemetry exported by **Home Assistant** and other providers through a message transport.
- Use **MQTT / Mosquitto** as the initial external messaging boundary.
- Support the Water Tank Monitor project, including multiple tanks and their measurements.
- Define a reusable, provider-independent integration framework for exposing supported devices and capabilities to **Google Home**.
- Keep the core integration contracts independent of programming language, framework, and hosting environment.

## Dashboard

The dashboard is the application's home page. It uses the dark navy and blue Home Hub visual theme and includes:

- A persistent navigation sidebar for Dashboard, Tanks, Devices, Automations, Integrations, Google Home, and System.
- Summary cards for tank scope, data sources, total volume, average level, and alerts.
- Three circular liquid-fill tank gauges for Parking Drinking Water Tank, Terrace Tank, and Parking Gardening Water Tank.
- Water-volume distribution, device and sensor inventory, and a historical trend empty state.
- System Status, Recent Activity, and Quick Actions panels.
- A responsive mobile navigation menu and local date/time display.

The circular gauges are reusable Blade components. Their sample percentages and volumes are **illustrative preview data**, clearly labelled as such. They must be replaced with validated measurements from the canonical device model when provider integration is implemented. Quick Actions are intentionally disabled until their behavior is connected.

Styles are maintained in `resources/css/app.css`, JavaScript in `resources/js/app.js`, the shared shell in `resources/views/layouts/app.blade.php`, and the page in `resources/views/dashboard.blade.php`.

## Authentication UI

The repository includes static authentication interface previews:

- `/login` — email/password form and Google/Apple sign-in buttons.
- `/forgot-password` — account recovery email form.
- `/reset-password` — new password and confirmation form.

These pages share a standalone authentication layout and generic Home Hub showcase illustration. Their styles live in `resources/css/app.css`, with password visibility toggles in `resources/js/app.js`.

**Important:** These are UI-only preview pages. The social sign-in buttons and form submission buttons are disabled. Socialite, OAuth credentials/callbacks, user authentication, password reset email delivery, reset tokens, and password updates have not been implemented.

## Architecture direction

Home Monitoring App is designed to be independent of Home Assistant and other individual providers. The production telemetry path is broker-first:

~~~mermaid
flowchart TD
    Sources[Home Assistant / ESPHome / MQTT devices / Other providers]
    Sources -->|Publish telemetry| Broker[Mosquitto MQTT broker]
    Broker -->|Subscribe| Consumer[Laravel MQTT consumer]
    Consumer --> Queue[Laravel Queue]
    Queue --> Core[Canonical processing]
    Core --> DB[(Independently managed database)]
    DB --> App[Home Monitoring App]
    Core --> Google[Optional Google Home destination adapter]
~~~

The canonical core normalizes device identity, capabilities, measurements, availability, timestamps, data quality and source provenance. Provider adapters translate source-specific messages into that model. Destination adapters translate the canonical model into destination-specific protocols.

Home Monitoring App does not call Home Assistant REST or WebSocket APIs in its normal production monitoring path. Home Assistant publishes selected telemetry to Mosquitto; the application subscribes using a separate, read-only broker identity. The application does not publish commands back to Home Assistant.

Home Assistant, Mosquitto, Home Monitoring App and the application database have independent deployment and lifecycle boundaries. The target deployment supports separate VLANs/network zones and default-deny inter-zone access. Docker Compose is the initial deployment approach for the application; Laravel Queue abstracts the internal processing backend.

This separation is important: Google-specific protocol logic must not be embedded in MQTT topic handling or Home Assistant entity lookups.

See the [Home Monitoring App Architecture](architecture/README.md) for accepted decisions, telemetry contracts, messaging topology and implementation roadmap.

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

The specification was introduced on the **specification/phase-1-v0.1.0** branch. The dashboard work is on **feature/static-dashboard**. Neither branch has been merged into **main**.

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
| Frontend assets | Vite, Tailwind CSS 4, custom dashboard CSS |
| IoT device firmware | ESP32 / Arduino framework |
| Messaging | MQTT / Mosquitto |
| Automation and device state | Home Assistant or another provider |
| External messaging | MQTT / Mosquitto initially |
| Internal asynchronous processing | Laravel Queue (configurable driver) |
| Application deployment | Docker Compose; independently deployable |
| Persistence | Independently managed database |
| Google integration | Optional Google Home Cloud-to-cloud destination |
| Integration specification | Language-independent JSON Schemas and contracts |

The integration specification does not prescribe PHP, Node.js, Python, or any other implementation language. The Laravel application itself remains a PHP application.

## Getting started

### Requirements

- PHP 8.3 or later.
- Composer.
- Node.js and npm.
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

Confirm the database settings in `.env`, then run migrations:

~~~bash
php artisan migrate
~~~

Install frontend dependencies and build the assets:

~~~bash
npm ci
npm run build
~~~

Start the local development server:

~~~bash
php artisan serve
~~~

The development server will print the local URL to open in a browser.

## Raspberry Pi / Apache deployment

The current local deployment serves the application through an Apache Alias:

**http://rpi5-8gb.local/home-assistant/**

The Alias should point to Laravel's `public/` directory. Keep `.env`, application source, and secrets outside the web-accessible document root.

Because the application is served under the `/home-assistant` URL prefix, configure the application URL and Vite asset prefix in the server's uncommitted `.env` file:

~~~dotenv
APP_URL=http://rpi5-8gb.local/home-assistant
ASSET_URL=http://rpi5-8gb.local/home-assistant
~~~

Then rebuild the frontend assets:

~~~bash
npm ci
npm run build
php artisan optimize:clear
~~~

Laravel's Vite integration uses `ASSET_URL` to prefix built asset URLs. See the [Laravel Vite custom base URL documentation](https://laravel.com/docs/13.x/vite#custom-base-urls).

Do not commit the server's `.env` file, application key, database, tokens, or provider credentials.

## Project TODOs

See [TODO.md](TODO.md) for intentionally deferred work. In particular, the dashboard GET route is deliberately scheduled for the authentication-middleware milestone; its current absence is not a defect.

## Development principles

- Keep provider, canonical-core, destination, and runtime responsibilities separate.
- Prefer explicit capability mappings; never claim a destination supports a measurement unless its protocol actually does.
- Preserve source timestamps and provenance. Do not treat message receipt time as sensor observation time.
- Handle duplicate and out-of-order provider events.
- Do not silently merge conflicting Home Assistant and MQTT values.
- Keep secrets, tokens, and local environment files out of source control.
- Add conformance tests for schemas, provider adapters, state resolution, and destination protocol handling as implementation progresses.
- Never present illustrative dashboard values as live measurements.

## Documentation

- [Home Monitoring App architecture](architecture/README.md)
- [Architecture decisions](architecture/decisions/)
- [Telemetry message contract](architecture/telemetry-contract.md)
- [Messaging and network topology](architecture/messaging-topology.md)
- [Implementation roadmap](architecture/roadmap.md)
- [Integration specification overview](integration-spec/README.md)
- [Architecture](integration-spec/architecture/overview.md)
- [Provider contract](integration-spec/contracts/provider-contract.md)
- [State resolution](integration-spec/contracts/state-resolution.md)
- [Google Cloud-to-cloud contract](integration-spec/contracts/google-cloud-to-cloud.md)
- [Runtime contract](integration-spec/contracts/runtime-contract.md)
- [Capability registry](integration-spec/capabilities/registry.json)

## License

The application currently declares the MIT license in `composer.json`. See the repository's licensing files and dependency licenses before redistributing the project.
