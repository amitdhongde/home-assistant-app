# HomeAssistantConnect

A service-only Laravel module that communicates with Home Assistant and publishes
HomeAssistantDataReceivedEvent events. It has no controllers, routes or
monitoring-domain persistence.

## Supported ingress transports

Each transport is independently enabled through configuration:

- REST API retrieves current entity states from GET /api/states and publishes
  bounded snapshot events.
- WebSocket accepts messages from a long-running Home Assistant WebSocket
  worker and publishes them.
- MQTT accepts messages from an MQTT subscriber for Home Assistant topics.
- AWS SQS accepts messages received from an external SQS queue populated by
  a publisher or bridge forwarding Home Assistant data.

All transports publish the same event envelope. receivedAt is assigned by this
application. observedAt is populated only when the source supplies an actual
observation/event timestamp. The module does not infer canonical device
identity, capabilities, measurement quality or source authority.

## Event contract

The module dispatches
Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent. Its
providerEvent property follows the provider-ingress-event JSON Schema in the
integration-spec directory. Consumers register listeners in their own module
EventServiceProvider. HomeMonitoringCore interprets the ingress payload and
applies canonical monitoring rules.

## Configuration

Module configuration is exposed under homeassistantconnect.*. Credentials
must be supplied through environment variables or a protected secret store,
never committed to source control.

The inbound SQS provider queue is separate from Laravel's internal queue.
Laravel may use SQS as its internal queue backend later, but these two message
flows have different contracts and responsibilities.

## Transport worker boundary

The REST API client uses Laravel's HTTP client. The WebSocket connection
lifecycle, MQTT subscription loop, and AWS SQS polling/acknowledgement worker
are separate transport workers. Their concrete client libraries and worker
processes have not yet been selected. Those workers call the corresponding
message handler after receiving a message.

No Home Assistant command or configuration endpoints are implemented. This
module is for read-only data retrieval and event publication.
