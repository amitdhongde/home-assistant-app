# SystemHealth

SystemHealth monitors infrastructure used by Home Monitoring App. It is separate from canonical device telemetry in Core and does not send commands to monitored systems.

## Targets and checks

| Target | Availability | Optional resources |
|---|---|---|
| Home Assistant | Authenticated GET /api/ and expected API response; optional container state/health | Container CPU and memory |
| Mosquitto | Authenticated MQTT publish/subscribe round trip on a dedicated topic; optional container state/health | Container CPU and memory |
| Raspberry Pi 5 | Restricted SSH command using native Raspberry Pi OS/Linux interfaces | CPU, load, memory, swap, root filesystem/inodes, CPU/PMIC temperatures, uptime, power/throttling flags |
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
| SYSTEM_HEALTH_RASPBERRY_PI_HOST, SYSTEM_HEALTH_RASPBERRY_PI_PORT | Raspberry Pi SSH address |
| SYSTEM_HEALTH_RASPBERRY_PI_USERNAME | Dedicated restricted SSH account |
| SYSTEM_HEALTH_RASPBERRY_PI_PRIVATE_KEY_PATH, SYSTEM_HEALTH_RASPBERRY_PI_KNOWN_HOSTS_PATH | Private key and pinned SSH host keys readable by the Laravel runtime |
| SYSTEM_HEALTH_RASPBERRY_PI_CONNECT_TIMEOUT, SYSTEM_HEALTH_RASPBERRY_PI_COMMAND_TIMEOUT | SSH connection and command timeouts |
| SYSTEM_HEALTH_DOCKER_API_URL | Restricted Docker API proxy |
| SYSTEM_HEALTH_HOME_ASSISTANT_CONTAINER, SYSTEM_HEALTH_MQTT_CONTAINER, SYSTEM_HEALTH_DATABASE_CONTAINER | Container names/IDs visible to the proxy |
| SYSTEM_HEALTH_DATABASE_CONNECTION | Database connection to test; defaults to Laravel's default |
| SYSTEM_HEALTH_DATABASE_NODE_EXPORTER_URL | Optional metrics endpoint on a separate DB host |
| SYSTEM_HEALTH_CHECK_INTERVAL_SECONDS | 30- or 60-second scheduler interval |
| SYSTEM_HEALTH_STALE_AFTER_SECONDS | Snapshot freshness threshold |
| SYSTEM_HEALTH_HISTORY_DISK, SYSTEM_HEALTH_HISTORY_RETENTION_DAYS | JSONL history disk and retention |

## Docker and host metrics

Laravel must not mount /var/run/docker.sock or call an unrestricted Docker API. Container status and /stats data are obtained only through a restricted Docker API proxy. The proxy should allow only read-only inspect and one-shot stats operations for configured targets. Docker State.Running and State.Health.Status are reported separately.

### Raspberry Pi native metrics over SSH

Raspberry Pi monitoring does not depend on where Laravel runs. Laravel invokes the OpenSSH client and connects to a dedicated account on the monitored Pi. The account is restricted to a fixed, read-only metrics command; Laravel does not send a shell command and does not require Node Exporter.

The remote script is provided at `resources/raspberry-pi/system-health-metrics.py`. Copy it to the Pi using an administrator account, then install it as a root-owned executable:

```bash
scp Modules/SystemHealth/resources/raspberry-pi/system-health-metrics.py admin@192.168.0.104:/tmp/
ssh admin@192.168.0.104
sudo install -D -o root -g root -m 0755 /tmp/system-health-metrics.py \
  /usr/local/libexec/home-monitoring/system-health-metrics
```

The script uses Python 3 standard-library interfaces: `/proc/stat`, `/proc/meminfo`, `/proc/uptime`, `/proc/loadavg`, filesystem statistics and `vcgencmd`. It returns one versioned JSON document. It does not change system configuration or start/stop services.

Create a dedicated account and add it to the `video` group so `vcgencmd` can access Raspberry Pi hardware telemetry where the device is group-restricted:

```bash
sudo useradd --system --create-home \
  --home-dir /var/lib/home-monitoring-health \
  --shell /bin/sh home-monitoring-health
sudo passwd home-monitoring-health
sudo usermod -aG video home-monitoring-health
sudo install -d -o home-monitoring-health -g home-monitoring-health -m 0700 \
  /var/lib/home-monitoring-health/.ssh
sudo touch /var/lib/home-monitoring-health/.ssh/authorized_keys
sudo chown home-monitoring-health:home-monitoring-health \
  /var/lib/home-monitoring-health/.ssh/authorized_keys
sudo chmod 0600 /var/lib/home-monitoring-health/.ssh/authorized_keys
```

Set a long random local account password, then disable SSH password authentication for this account. Append this block at the end of `/etc/ssh/sshd_config`:

```text
Match User home-monitoring-health
    AuthenticationMethods publickey
    PasswordAuthentication no
    KbdInteractiveAuthentication no
    AllowTcpForwarding no
    AllowAgentForwarding no
    X11Forwarding no
    PermitTTY no
    PermitTunnel no
    ForceCommand /usr/local/libexec/home-monitoring/system-health-metrics
```

On the Laravel host, generate a dedicated Ed25519 key pair for the OS user running Laravel. The private key must be readable only by that user:

```bash
sudo install -d -o <laravel-user> -g <laravel-group> -m 0700 /etc/home-monitoring/ssh
sudo -u <laravel-user> ssh-keygen -t ed25519 -N '' \
  -f /etc/home-monitoring/ssh/raspberry-pi-health \
  -C home-monitoring-raspberry-pi-health
```

Add the contents of `raspberry-pi-health.pub` to the Pi service account's `authorized_keys`, prefixed with per-key restrictions:

```text
restrict,command="/usr/local/libexec/home-monitoring/system-health-metrics" ssh-ed25519 AAAA... home-monitoring-health
```

Ensure the authorized key file remains owned by `home-monitoring-health` and mode `0600`. Validate and reload SSH after editing:

```bash
sudo sshd -t
sudo systemctl reload ssh
```

Add the Pi host key to a dedicated known-hosts file on the Laravel host. Verify its fingerprint against the fingerprint shown locally on the Pi (`sudo ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub`). Do not treat `ssh-keyscan` alone as host-key verification. The Laravel runtime must have the OpenSSH client installed and be able to read both the private key and pinned known-hosts file.

Configure the following variables in Laravel's environment:

- `SYSTEM_HEALTH_RASPBERRY_PI_HOST`
- `SYSTEM_HEALTH_RASPBERRY_PI_PORT`
- `SYSTEM_HEALTH_RASPBERRY_PI_USERNAME`
- `SYSTEM_HEALTH_RASPBERRY_PI_PRIVATE_KEY_PATH`
- `SYSTEM_HEALTH_RASPBERRY_PI_KNOWN_HOSTS_PATH`

The Laravel runtime needs the OpenSSH client, permission to read the private key and known-hosts file, and network access to the Pi's SSH port. For containerised Laravel, install the SSH client in the app container and mount the key and known-hosts file read-only. The collector enforces public-key authentication, strict host-key verification, a pinned known-hosts file, no agent, no forwarding, no TTY and bounded connection/command timeouts.

CPU percentage is calculated from successive `/proc/stat` samples and is therefore omitted on the first sample. Historical `vcgencmd get_throttled` flags are exposed separately from current flags; historical events alone do not mark the current Pi status degraded. Active undervoltage, frequency capping, throttling or soft temperature-limit flags do mark it degraded.

For a separate database host, set `SYSTEM_HEALTH_DATABASE_NODE_EXPORTER_URL`; for a database container, set `SYSTEM_HEALTH_DATABASE_CONTAINER`.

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
