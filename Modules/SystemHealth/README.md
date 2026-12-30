# SystemHealth

SystemHealth monitors infrastructure used by Home Monitoring App. It is separate from canonical device telemetry in Core and does not send commands to monitored systems.

## Targets and checks

| Target | Availability | Optional resources |
|---|---|---|
| Home Assistant | Authenticated GET /api/ and expected API response; optional container state/health | Container CPU and memory |
| Mosquitto | Authenticated MQTT publish/subscribe round trip on a dedicated topic; optional container state/health | Container CPU and memory |
| Raspberry Pi 5 | Node Exporter metrics endpoint heartbeat | CPU, memory, root filesystem, temperature when exported, uptime |
| Database | SELECT 1 on the configured Laravel connection | Database container metrics or a separate database host's Node Exporter metrics |

## Status model

- online: required availability check succeeded.
- offline: required availability check failed.
- degraded: target responded but readiness, container health, or a configured secondary check reported a problem.
- unknown: no result exists yet or a required monitoring endpoint is not configured.
- stale: latest result is older than SYSTEM_HEALTH_STALE_AFTER_SECONDS.

Unavailable optional metrics are omitted, not represented as zero. If the optional Docker API proxy is down but the Home Assistant API or MQTT probe succeeds, the corresponding application-level check remains the target availability result; the container sub-check is shown as unknown.

## API

The read-only API is session-authenticated and rate-limited for same-origin dashboard use.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | /api/system/health | Overall status and latest result for all targets |
| GET | /api/system/health/{target} | Latest result for one target |
| GET | /api/system/health/{target}/history | Historical health and resource samples |

History accepts from, to, and limit parameters. The limit is bounded to 500. API responses do not expose credentials, connection strings, exception details or Docker socket paths.

## Configuration

Home Assistant reuses HomeAssistantConnect REST settings:
- HOMEASSISTANT_URL
- HOMEASSISTANT_ACCESS_TOKEN
- HA_CONNECT_REST_VERIFY_SSL

The check calls /api/ and verifies the expected API response. Container running state alone is not treated as application readiness.

Configure a dedicated, least-privilege Mosquitto account and a dedicated health topic. Its ACL must permit publish and subscribe on SYSTEM_HEALTH_MQTT_HEALTH_TOPIC. The probe uses a unique client ID and nonce; it subscribes before publishing and does not retain the diagnostic message.

| Variable | Purpose |
|---|---|
| SYSTEM_HEALTH_MQTT_HOST, SYSTEM_HEALTH_MQTT_PORT | Broker address |
| SYSTEM_HEALTH_MQTT_USERNAME, SYSTEM_HEALTH_MQTT_PASSWORD | Dedicated health-check identity |
| SYSTEM_HEALTH_MQTT_HEALTH_TOPIC, SYSTEM_HEALTH_MQTT_QOS | Round-trip topic and QoS |
| SYSTEM_HEALTH_MQTT_CLIENT_ID_PREFIX, SYSTEM_HEALTH_MQTT_CONNECT_TIMEOUT, SYSTEM_HEALTH_MQTT_USE_TLS | MQTT client options |
| SYSTEM_HEALTH_NODE_EXPORTER_URL | Node Exporter /metrics URL reachable by Laravel |
| SYSTEM_HEALTH_DOCKER_API_URL | Restricted Docker API proxy |
| SYSTEM_HEALTH_HOME_ASSISTANT_CONTAINER, SYSTEM_HEALTH_MQTT_CONTAINER, SYSTEM_HEALTH_DATABASE_CONTAINER | Container names/IDs visible to the proxy |
| SYSTEM_HEALTH_DATABASE_CONNECTION | Database connection to test; defaults to Laravel's default |
| SYSTEM_HEALTH_DATABASE_NODE_EXPORTER_URL | Optional metrics endpoint on a separate DB host |
| SYSTEM_HEALTH_CHECK_INTERVAL_SECONDS | 30- or 60-second scheduler interval |
| SYSTEM_HEALTH_STALE_AFTER_SECONDS | Snapshot freshness threshold |
| SYSTEM_HEALTH_HISTORY_DISK, SYSTEM_HEALTH_HISTORY_RETENTION_DAYS | JSONL history disk and retention |

## Docker and host metrics

Laravel must not mount /var/run/docker.sock or call an unrestricted Docker API. Container status and /stats data are obtained only through a restricted Docker API proxy. The proxy should allow only read-only inspect and one-shot stats operations for configured targets. Docker State.Running and State.Health.Status are reported separately.

Install Prometheus Node Exporter on Raspberry Pi OS and configure SYSTEM_HEALTH_NODE_EXPORTER_URL with a URL reachable from the Laravel runtime. In Docker, 127.0.0.1 refers to the Laravel container, not the Pi host. Allow only the necessary metrics path from the application network. CPU is calculated from counter deltas and is unavailable on the first sample; memory and filesystem metrics are returned when present. Temperature is optional and depends on exported node_hwmon_temp_celsius.

For a separate database host, set SYSTEM_HEALTH_DATABASE_NODE_EXPORTER_URL; for a database container, set SYSTEM_HEALTH_DATABASE_CONTAINER.

## Running checks

Run once:

    php artisan system-health:check

Run the scheduler as a supervised process:

    php artisan schedule:work

The scheduler supports 30- or 60-second checks. A 30-second interval requires a continuously running scheduler process. The dashboard JavaScript uses native fetch(), same-origin session credentials, a 30-second refresh, pause-on-hidden-tab and overlap protection.

Latest snapshots use the configured cache store. Historical snapshots are appended to daily JSONL files under storage/app/private/system-health/history with this application's default local disk. Keep that storage persistent in Docker and back it up. JSONL history does not depend on the monitored database. This local-disk implementation is for a single application instance; multiple app replicas need shared storage or a centralized metrics backend.

## Operational limitations

If Home Monitoring App, Home Assistant and Mosquitto share the same Raspberry Pi, the app cannot report or notify of a live Pi outage while it is itself offline. Real-time outage alerting requires an independent observer. After the app returns, the last host heartbeat can be shown as stale.

MQTT $SYS broker statistics and alert delivery are not part of this first implementation. The module is read-only and does not start, stop, restart or configure infrastructure.
