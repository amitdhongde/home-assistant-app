#!/usr/bin/env bash
# Two-stage setup for native Raspberry Pi health metrics over restricted SSH.
# Run "client" on the Laravel host as the Artisan user; "pi" on the Raspberry Pi as root.
set -Eeuo pipefail

SCRIPT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd -- "$SCRIPT_DIR/.." && pwd)"
DEFAULT_METRICS_SCRIPT="$REPO_ROOT/Modules/SystemHealth/resources/raspberry-pi/system-health-metrics.py"
METRICS_DEST="/usr/local/libexec/home-monitoring/system-health-metrics"
DEFAULT_SSH_DIR="/etc/home-monitoring/ssh"
DEFAULT_PI_USER="home-monitoring-health"
DEFAULT_PI_HOME="/var/lib/home-monitoring-health"

usage() {
    cat <<'USAGE'
Usage:
  # On Laravel host, as the same user that runs Artisan:
  scripts/setup-raspberry-pi-health.sh client --host 192.168.0.104 \
    --expected-fingerprint 'SHA256:<fingerprint-read-directly-on-Pi>'

  # On Raspberry Pi, as root, after copying the three files to /tmp:
  sudo bash /tmp/setup-raspberry-pi-health.sh pi \
    --public-key-file /tmp/raspberry-pi-health.pub \
    --metrics-script /tmp/system-health-metrics.py

Client options:
  --host HOST                    Pi IP address/hostname (required)
  --port PORT                    SSH port (default: 22)
  --username USER                SSH account (default: home-monitoring-health)
  --expected-fingerprint SHA256  Fingerprint read directly on the Pi (required)
  --key-dir PATH                 Credential directory (default: /etc/home-monitoring/ssh)

Pi options:
  --public-key-file PATH         Laravel .pub file copied to the Pi (required)
  --metrics-script PATH          Python script (defaults to repository copy)
  --username USER                Service account (default: home-monitoring-health)
  --home PATH                    Service account home (default: /var/lib/home-monitoring-health)
  --sshd-config PATH             sshd config (default: /etc/ssh/sshd_config)

Do not run client mode with sudo. It uses sudo only to create the protected credential directory.
The expected fingerprint must be obtained directly on the Pi; ssh-keyscan alone is not verification.
USAGE
}

die() { printf 'ERROR: %s\n' "$*" >&2; exit 1; }
info() { printf '\n==> %s\n' "$*"; }
need() { command -v "$1" >/dev/null 2>&1 || die "Required command not found: $1"; }
valid_port() { [[ "$1" =~ ^[0-9]+$ ]] && (( 10#$1 >= 1 && 10#$1 <= 65535 )); }

MODE="${1:-}"
[[ -n "$MODE" ]] || { usage; exit 1; }
shift

HOST=""
PORT=22
PI_USER="$DEFAULT_PI_USER"
EXPECTED_FINGERPRINT=""
KEY_DIR="$DEFAULT_SSH_DIR"
PUBLIC_KEY_FILE=""
METRICS_SCRIPT="$DEFAULT_METRICS_SCRIPT"
PI_HOME="$DEFAULT_PI_HOME"
SSHD_CONFIG="/etc/ssh/sshd_config"

while (($#)); do
    case "$1" in
        --host) (($# >= 2)) || die "--host needs a value"; HOST="$2"; shift 2 ;;
        --port) (($# >= 2)) || die "--port needs a value"; PORT="$2"; shift 2 ;;
        --username) (($# >= 2)) || die "--username needs a value"; PI_USER="$2"; shift 2 ;;
        --expected-fingerprint) (($# >= 2)) || die "--expected-fingerprint needs a value"; EXPECTED_FINGERPRINT="$2"; shift 2 ;;
        --key-dir) (($# >= 2)) || die "--key-dir needs a value"; KEY_DIR="$2"; shift 2 ;;
        --public-key-file) (($# >= 2)) || die "--public-key-file needs a value"; PUBLIC_KEY_FILE="$2"; shift 2 ;;
        --metrics-script) (($# >= 2)) || die "--metrics-script needs a value"; METRICS_SCRIPT="$2"; shift 2 ;;
        --home) (($# >= 2)) || die "--home needs a value"; PI_HOME="$2"; shift 2 ;;
        --sshd-config) (($# >= 2)) || die "--sshd-config needs a value"; SSHD_CONFIG="$2"; shift 2 ;;
        --help|-h) usage; exit 0 ;;
        *) die "Unknown option: $1" ;;
    esac
done

client_mode() {
    [[ "$(id -u)" -ne 0 ]] || die "Run client mode as the normal Laravel/Artisan user, not root."
    [[ -n "$HOST" ]] || die "--host is required."
    valid_port "$PORT" || die "Invalid SSH port."
    [[ "$PI_USER" =~ ^[A-Za-z_][A-Za-z0-9_.-]*$ ]] || die "Invalid remote username."
    [[ "$HOST" != *[[:space:]]* ]] || die "Host must not contain whitespace."
    [[ "$EXPECTED_FINGERPRINT" == SHA256:* ]] || die "Supply the SHA256 fingerprint read directly on the Pi."

    need ssh; need ssh-keygen; need ssh-keyscan; need sudo
    local user group uid gid key pub known scan temp known_name fingerprint derived
    user="$(id -un)"; group="$(id -gn)"; uid="$(id -u)"; gid="$(id -g)"

    if [[ "$KEY_DIR" == "$DEFAULT_SSH_DIR" ]]; then
        sudo install -d -o root -g "$group" -m 0750 /etc/home-monitoring
    fi
    sudo install -d -o "$uid" -g "$gid" -m 0700 "$KEY_DIR"

    key="$KEY_DIR/raspberry-pi-health"
    pub="$key.pub"
    known="$KEY_DIR/known_hosts"

    if [[ ! -f "$key" ]]; then
        [[ ! -e "$pub" ]] || die "Public key exists without its private key. Move $pub aside first."
        info "Generating the dedicated Ed25519 key for $user"
        ssh-keygen -q -t ed25519 -N "" -f "$key" -C home-monitoring-raspberry-pi-health
    elif [[ ! -f "$pub" ]]; then
        ssh-keygen -y -P "" -f "$key" > "$pub" || die "Could not derive the public key."
    fi
    chmod 0600 "$key"; chmod 0644 "$pub"

    derived="$(ssh-keygen -y -P "" -f "$key" | awk '{print $2}')"
    [[ "$derived" == "$(awk '{print $2}' "$pub")" ]] || die "Private key and public key do not match."

    scan="$(mktemp)"; temp="$(mktemp)"
    trap 'rm -f "$scan" "$temp"' RETURN

    info "Retrieving the Pi ED25519 host key"
    ssh-keyscan -T 5 -p "$PORT" -t ed25519 "$HOST" > "$scan" 2>/dev/null \
        || die "Could not retrieve an ED25519 host key from $HOST:$PORT."
    fingerprint="$(ssh-keygen -lf "$scan" -E sha256 | awk 'NR == 1 {print $2}')"
    [[ -n "$fingerprint" ]] || die "Could not calculate the scanned fingerprint."

    printf 'Fingerprint read directly on Pi: %s\n' "$EXPECTED_FINGERPRINT"
    printf 'Fingerprint retrieved over LAN:  %s\n' "$fingerprint"
    [[ "$fingerprint" == "$EXPECTED_FINGERPRINT" ]] || die "Fingerprint mismatch. known_hosts was not changed."

    known_name="$HOST"
    [[ "$PORT" == 22 ]] || known_name="[$HOST]:$PORT"
    if [[ -f "$known" ]]; then
        cp "$known" "$temp"
        ssh-keygen -R "$known_name" -f "$temp" >/dev/null 2>&1 || true
    else
        : > "$temp"
    fi
    cat "$scan" >> "$temp"
    sudo install -o "$uid" -g "$gid" -m 0600 "$temp" "$known"
    chmod 0700 "$KEY_DIR"

    info "Client-side key and verified known_hosts are ready"
    printf 'Artisan user:  %s\nPrivate key:   %s\nPublic key:    %s\nKnown hosts:   %s\n' "$user" "$key" "$pub" "$known"
    printf '\nCopy the generated public key, this helper and the metrics script to the Pi.\n'
    printf 'Replace <pi-admin-user> with your normal Pi administrator account:\n'
    printf 'scp -P %s -o StrictHostKeyChecking=yes -o UserKnownHostsFile=%q -o GlobalKnownHostsFile=/dev/null \\\n' "$PORT" "$known"
    printf '  %q %q %q <pi-admin-user>@%s:/tmp/\n' "$pub" "$SCRIPT_DIR/$(basename "$0")" "$DEFAULT_METRICS_SCRIPT" "$HOST"
    printf '\nThen run on the Pi:\n'
    printf 'sudo bash /tmp/%s pi --public-key-file /tmp/%s --metrics-script /tmp/%s\n' \
        "$(basename "$0")" "$(basename "$pub")" "$(basename "$DEFAULT_METRICS_SCRIPT")"

    printf '\nAdd these values to Laravel .env:\n'
    printf 'SYSTEM_HEALTH_RASPBERRY_PI_HOST=%s\n' "$HOST"
    printf 'SYSTEM_HEALTH_RASPBERRY_PI_PORT=%s\n' "$PORT"
    printf 'SYSTEM_HEALTH_RASPBERRY_PI_USERNAME=%s\n' "$PI_USER"
    printf 'SYSTEM_HEALTH_RASPBERRY_PI_PRIVATE_KEY_PATH=%s\n' "$key"
    printf 'SYSTEM_HEALTH_RASPBERRY_PI_KNOWN_HOSTS_PATH=%s\n' "$known"
}

pi_mode() {
    [[ "$(id -u)" -eq 0 ]] || die "Pi mode must run as root; use sudo bash."
    [[ -n "$PUBLIC_KEY_FILE" && -f "$PUBLIC_KEY_FILE" ]] || die "--public-key-file is required."
    [[ -f "$METRICS_SCRIPT" ]] || die "Metrics script not found: $METRICS_SCRIPT"
    [[ "$PI_USER" =~ ^[A-Za-z_][A-Za-z0-9_.-]*$ ]] || die "Invalid service username."
    [[ "$PI_HOME" == /* ]] || die "Service home must be an absolute path."

    need python3; need sshd; need systemctl; need ssh-keygen
    need getent; need useradd; need usermod; need chpasswd; need runuser

    local keyline keytype keydata comment group home authdir authfile tmp
    local start end config_tmp backup config_mode
    keyline="$(awk 'NF && $1 !~ /^#/ {print; exit}' "$PUBLIC_KEY_FILE")"
    [[ -n "$keyline" ]] || die "Public-key file is empty."
    read -r keytype keydata comment <<< "$keyline"
    [[ "$keytype" == ssh-ed25519 ]] || die "Only Ed25519 public keys are accepted."
    [[ "$keydata" =~ ^[A-Za-z0-9+/]+={0,2}$ ]] || die "Malformed public-key data."
    ssh-keygen -lf "$PUBLIC_KEY_FILE" >/dev/null 2>&1 || die "Public key validation failed."

    info "Installing native metrics script"
    install -d -o root -g root -m 0755 "$(dirname "$METRICS_DEST")"
    install -o root -g root -m 0755 "$METRICS_SCRIPT" "$METRICS_DEST"

    if ! id "$PI_USER" >/dev/null 2>&1; then
        info "Creating service account $PI_USER"
        useradd --system --user-group --create-home --home-dir "$PI_HOME" --shell /bin/sh "$PI_USER"
        local random_password
        random_password="$(python3 -c 'import secrets; print(secrets.token_urlsafe(48))')"
        printf '%s:%s\n' "$PI_USER" "$random_password" | chpasswd
        unset random_password
    else
        info "Reusing service account $PI_USER"
        usermod --shell /bin/sh "$PI_USER"
    fi

    home="$(getent passwd "$PI_USER" | cut -d: -f6)"
    [[ -n "$home" && "$home" == /* ]] || die "Could not determine service account home."
    group="$(id -gn "$PI_USER")"
    if getent group video >/dev/null 2>&1; then
        usermod -aG video "$PI_USER"
    else
        printf 'WARNING: group video is absent; hardware telemetry may be unavailable.\n' >&2
    fi

    authdir="$home/.ssh"; authfile="$authdir/authorized_keys"
    install -d -o "$PI_USER" -g "$group" -m 0700 "$authdir"
    [[ -f "$authfile" ]] || install -o "$PI_USER" -g "$group" -m 0600 /dev/null "$authfile"

    tmp="$(mktemp)"
    # Replace any existing entry for this exact key (including an older
    # unrestricted entry) before adding the forced-command version.
    awk -v key="$keydata" '{
        for (i = 1; i <= NF; i++) if ($i == key) next
        print
    }' "$authfile" > "$tmp"
    printf 'restrict,command="%s" %s %s %s\n' "$METRICS_DEST" "$keytype" "$keydata" "${comment:-home-monitoring-raspberry-pi-health}" >> "$tmp"
    install -o "$PI_USER" -g "$group" -m 0600 "$tmp" "$authfile"
    rm -f "$tmp"

    [[ -f "$SSHD_CONFIG" ]] || die "sshd configuration not found: $SSHD_CONFIG"
    start="# BEGIN Home Monitoring Raspberry Pi health account (managed)"
    end="# END Home Monitoring Raspberry Pi health account (managed)"
    config_tmp="$(mktemp)"
    backup="$SSHD_CONFIG.bak.$(date +%Y%m%d%H%M%S)"
    config_mode="$(stat -c '%a' "$SSHD_CONFIG")"
    cp -a "$SSHD_CONFIG" "$backup"

    awk -v start="$start" -v end="$end" -v user="$PI_USER" '
        $0 == start { managed = 1; next }
        $0 == end { managed = 0; next }
        managed { next }
        $0 ~ "^[[:space:]]*Match[[:space:]]+User[[:space:]]+" user "[[:space:]]*$" { manual = 1; next }
        manual && /^[[:space:]]*Match[[:space:]]/ { manual = 0 }
        manual { next }
        { print }
    ' "$SSHD_CONFIG" > "$config_tmp"

    cat >> "$config_tmp" <<EOF

$start
Match User $PI_USER
    AuthenticationMethods publickey
    PubkeyAuthentication yes
    PasswordAuthentication no
    KbdInteractiveAuthentication no
    AllowTcpForwarding no
    AllowAgentForwarding no
    X11Forwarding no
    PermitTTY no
    PermitTunnel no
    ForceCommand $METRICS_DEST
$end
EOF
    chown root:root "$config_tmp"; chmod "$config_mode" "$config_tmp"
    if ! sshd -t -f "$config_tmp"; then
        rm -f "$config_tmp"
        die "sshd rejected the proposed config; original config is unchanged. Backup: $backup"
    fi
    install -o root -g root -m "$config_mode" "$config_tmp" "$SSHD_CONFIG"
    rm -f "$config_tmp"
    if ! sshd -t -f "$SSHD_CONFIG"; then
        cp -a "$backup" "$SSHD_CONFIG"
        die "Installed sshd config failed validation; original config restored."
    fi
    if systemctl reload ssh.service >/dev/null 2>&1 || systemctl reload sshd.service >/dev/null 2>&1; then
        :
    else
        cp -a "$backup" "$SSHD_CONFIG"
        die "Could not reload SSH; original config restored."
    fi

    info "Testing the metrics script as the restricted account"
    if ! runuser -u "$PI_USER" -- "$METRICS_DEST" >/dev/null; then
        printf 'WARNING: metrics script failed as %s; check video/device permissions.\n' "$PI_USER" >&2
    fi

    info "Pi-side provisioning completed"
    printf 'Service account: %s\nMetrics command: %s\nAuthorized keys: %s\nSSH backup: %s\n' "$PI_USER" "$METRICS_DEST" "$authfile" "$backup"
    printf '\nVerify this host-key fingerprint on the Pi and supply it to client mode:\n'
    ssh-keygen -lf /etc/ssh/ssh_host_ed25519_key.pub -E sha256
}

case "$MODE" in
    client) client_mode ;;
    pi) pi_mode ;;
    --help|-h) usage ;;
    *) usage; die "Mode must be client or pi." ;;
esac
