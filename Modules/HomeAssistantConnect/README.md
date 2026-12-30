# HomeAssistantConnect

A service-only Laravel module that communicates with Home Assistant and publishes
HomeAssistantDataReceivedEvent events. It has no controllers, routes or
monitoring-domain persistence.

## Supported ingress transports

Each transport is independently enabled through configuration:

- REST API retrieves current states, event types, history and logbook entries.
- WebSocket connects to Home Assistant, authenticates, and subscribes to events.
- MQTT connects to the configured broker, subscribes to configured Home Assistant topics,
  and forwards received messages.
- AWS SQS accepts messages received from an external SQS queue populated by
  a publisher or bridge forwarding Home Assistant data.

All transports publish the same event envelope. receivedAt is assigned by this
application. observedAt is populated only when the source supplies an actual
observation/event timestamp. The module does not infer canonical device
identity, capabilities, measurement quality or source authority.

## Response data objects

The DataObjects\\Responses namespace contains immutable response data objects, not Eloquent
models. They preserve the original response arrays through toArray() and
JsonSerializable while exposing commonly used fields as typed properties.

- Entity and Sensor data objects map Home Assistant's compact
  config/entity_registry/list_for_display response. Sensor is a specialised
  Entity data object and exposes the sensor display precision.
- State data object maps a current entity state.
- Event data object maps either a WebSocket event message or an event type/listener-count row.
- HistoryState data object maps an item within the entity-grouped history response.
- LogbookEntry data object maps a logbook row while retaining additional provider fields.

HomeAssistantRestApiService returns arrays of these response data objects for list
operations and a single State for single-entity retrieval. History remains
grouped by entity to preserve Home Assistant's response structure. Published
state snapshots are converted back to their original arrays so the ingress
envelope remains provider-native.

Entity registry response mapping is available on Entity, but the current
WebSocket client does not yet issue registry commands. The full registry
retrieval workflow remains a separate follow-up.

## Event contract

The module dispatches
Modules\HomeAssistantConnect\Events\HomeAssistantDataReceivedEvent. Its
providerEvent property follows the
[provider-ingress-event JSON Schema](../../integration-spec/schemas/provider-ingress-event.schema.json).
Consumers register listeners in their own module EventServiceProvider.
HomeMonitorCore accepts the envelope as a typed ProviderIngressEvent; canonical
device mapping, measurement validation and source resolution remain core work.

## Configuration

Module configuration is exposed under homeassistantconnect.*. Credentials
must be supplied through environment variables or a protected secret store,
never committed to source control.

| Environment variable | Purpose |
|---|---|
| HOMEASSISTANT_ACCOUNT_SCOPE | Non-secret identifier for this HA installation |
| HA_CONNECT_REST_ENABLED | Enable REST retrieval |
| HOMEASSISTANT_URL | HA base URL |
| HOMEASSISTANT_ACCESS_TOKEN | HA access token |
| HA_CONNECT_REST_TIMEOUT | REST request timeout |
| HA_CONNECT_REST_VERIFY_SSL | Verify TLS certificates |
| HA_CONNECT_REST_SNAPSHOT_CHUNK_SIZE | Number of states per snapshot event |
| HA_CONNECT_WEBSOCKET_ENABLED | Enable the WebSocket transport |
| HOMEASSISTANT_WEBSOCKET_URL | HA WebSocket URL, normally ws(s)://host:port/api/websocket |
| HA_CONNECT_WEBSOCKET_CONNECT_TIMEOUT | WebSocket handshake timeout |
| HA_CONNECT_WEBSOCKET_VERIFY_SSL | Verify WSS certificates |
| HA_CONNECT_WEBSOCKET_RECONNECT_DELAY | Reconnect delay exposed to the supervising worker |
| HA_CONNECT_MQTT_ENABLED | Enable HA MQTT ingestion |
| HA_CONNECT_MQTT_HOST / PORT | MQTT broker address |
| HA_CONNECT_MQTT_USERNAME / PASSWORD | MQTT credentials |
| HA_CONNECT_MQTT_CLIENT_ID | MQTT subscriber client ID |
| HA_CONNECT_MQTT_TOPICS | Comma-separated topic subscriptions |
| HA_CONNECT_MQTT_QOS | Subscription QoS (0, 1 or 2) |
| HA_CONNECT_MQTT_CONNECT_TIMEOUT | MQTT broker connection timeout |
| HA_CONNECT_MQTT_KEEP_ALIVE_INTERVAL | MQTT keep-alive interval |
| HA_CONNECT_MQTT_USE_TLS | Use TLS for MQTT broker connection |
| HA_CONNECT_SQS_ENABLED | Enable inbound SQS consumption |
| HA_CONNECT_SQS_QUEUE_URL / REGION | External provider queue |
| HA_CONNECT_SQS_WAIT_TIME_SECONDS | Long-poll wait duration |
| HA_CONNECT_SQS_MAX_MESSAGES | Maximum messages per receive operation |

AWS authentication for the external provider queue should use the AWS SDK
credential provider chain or an attached IAM role. Scope permissions to the
assigned queue and required receive/delete operations.

The inbound SQS provider queue is separate from Laravel's internal queue.
Laravel may use SQS as its internal queue backend later, but these two message
flows have different purposes and responsibilities.

## Transport clients and worker lifecycle

The REST, MQTT and WebSocket clients are registered as module singletons.
HomeAssistantConnectServiceProvider passes each transport's configuration
array into its client constructor. Clients do not read Laravel configuration
directly.

- The REST client uses Laravel's HTTP client for authenticated requests.
- HomeAssistantMqttClient uses php-mqtt/client (MQTT 3.1.1). A worker calls
  connect(), subscribe(), and loop(); disconnect() closes the broker session.
  The loop is blocking and should run in a supervised CLI worker.
- HomeAssistantWebSocketClient uses Ratchet Pawl and ReactPHP. connect()
  returns a promise that resolves after Home Assistant authentication and
  subscription to events. The worker must run the ReactPHP event loop and
  supervise reconnects using getReconnectDelaySeconds().

MQTT and WebSocket messages are passed to their existing message handlers,
which publish the common HomeAssistantDataReceivedEvent envelope. Transport
workers remain separate from the provider-independent monitoring core.

No Home Assistant command or configuration endpoints are implemented. This
module is for read-only data retrieval and event publication.

## REST client and exceptions

HomeAssistantClient is registered as a singleton and centralizes the Home
Assistant REST base URL, bearer-token authentication, timeout and TLS
verification. Its get() method returns the decoded JSON response as an array.

Non-success HTTP responses are translated as follows:

- HTTP 400 becomes EntityException (status 400).
- HTTP 401 becomes UnauthorizedException (status 401).
- Missing REST base URL or access token becomes HomeAssistantConfigurationException (status 500).
- Other HTTP errors become HomeAssistantConnectException with the received
  HTTP status code preserved.
- Calling the REST client while the REST transport is disabled also raises
  UnauthorizedException (status 401).

HomeAssistantRestApiService maps response arrays into typed response data objects
and publishes current-state snapshots through HomeAssistantEventPublisher.
