<?php
return [
    'cache_store' => env('SYSTEM_HEALTH_CACHE_STORE', 'file'),
    'stale_after_seconds' => max(30, (int) env('SYSTEM_HEALTH_STALE_AFTER_SECONDS', 120)),
    'check_interval_seconds' => max(30, min(60, (int) env('SYSTEM_HEALTH_CHECK_INTERVAL_SECONDS', 60))),
    'history_disk' => env('SYSTEM_HEALTH_HISTORY_DISK', 'local'),
    'history_retention_days' => max(1, (int) env('SYSTEM_HEALTH_HISTORY_RETENTION_DAYS', 30)),
    'timeouts' => [
        'connect_seconds' => max(1, (int) env('SYSTEM_HEALTH_CONNECT_TIMEOUT', 3)),
        'request_seconds' => max(1, (int) env('SYSTEM_HEALTH_REQUEST_TIMEOUT', 5)),
    ],
    'docker' => [
        'api_url' => env('SYSTEM_HEALTH_DOCKER_API_URL'),
        'api_version' => env('SYSTEM_HEALTH_DOCKER_API_VERSION', 'v1.41'),
        'verify_ssl' => (bool) env('SYSTEM_HEALTH_DOCKER_API_VERIFY_SSL', true),
    ],
    'containers' => [
        'home_assistant' => env('SYSTEM_HEALTH_HOME_ASSISTANT_CONTAINER', 'homeassistant'),
        'mosquitto' => env('SYSTEM_HEALTH_MQTT_CONTAINER', 'mosquitto'),
        'database' => env('SYSTEM_HEALTH_DATABASE_CONTAINER'),
    ],
    'mosquitto' => [
        'host' => env('SYSTEM_HEALTH_MQTT_HOST'),
        'port' => (int) env('SYSTEM_HEALTH_MQTT_PORT', 1883),
        'username' => env('SYSTEM_HEALTH_MQTT_USERNAME'),
        'password' => env('SYSTEM_HEALTH_MQTT_PASSWORD'),
        'client_id_prefix' => env('SYSTEM_HEALTH_MQTT_CLIENT_ID_PREFIX', 'home-health-'),
        'health_topic' => env('SYSTEM_HEALTH_MQTT_HEALTH_TOPIC', 'home-monitoring/healthcheck'),
        'qos' => max(0, min(2, (int) env('SYSTEM_HEALTH_MQTT_QOS', 1))),
        'connect_timeout_seconds' => max(1, (int) env('SYSTEM_HEALTH_MQTT_CONNECT_TIMEOUT', 5)),
        'use_tls' => (bool) env('SYSTEM_HEALTH_MQTT_USE_TLS', false),
    ],
    'raspberry_pi' => [
        'node_exporter_url' => env('SYSTEM_HEALTH_NODE_EXPORTER_URL'),
    ],
    'database' => [
        'connection' => env('SYSTEM_HEALTH_DATABASE_CONNECTION'),
        'node_exporter_url' => env('SYSTEM_HEALTH_DATABASE_NODE_EXPORTER_URL'),
    ],
];
