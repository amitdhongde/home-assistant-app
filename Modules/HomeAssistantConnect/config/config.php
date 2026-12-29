<?php

return [
    'account_scope' => env('HOMEASSISTANT_ACCOUNT_SCOPE'),

    'rest' => [
        'enabled' => env('HA_CONNECT_REST_ENABLED', false),
        'base_url' => env('HOMEASSISTANT_URL'),
        'access_token' => env('HOMEASSISTANT_ACCESS_TOKEN'),
        'timeout' => (int) env('HA_CONNECT_REST_TIMEOUT', 15),
        'verify_ssl' => (bool) env('HA_CONNECT_REST_VERIFY_SSL', true),
        'snapshot_chunk_size' => (int) env('HA_CONNECT_REST_SNAPSHOT_CHUNK_SIZE', 50),
    ],

    'websocket' => [
        'enabled' => env('HA_CONNECT_WEBSOCKET_ENABLED', false),
        'url' => env('HOMEASSISTANT_WEBSOCKET_URL'),
        'access_token' => env('HOMEASSISTANT_ACCESS_TOKEN'),
        'connect_timeout_seconds' => (int) env('HA_CONNECT_WEBSOCKET_CONNECT_TIMEOUT', 15),
        'verify_ssl' => (bool) env('HA_CONNECT_WEBSOCKET_VERIFY_SSL', true),
        'reconnect_delay_seconds' => (int) env('HA_CONNECT_WEBSOCKET_RECONNECT_DELAY', 5),
    ],

    'mqtt' => [
        'enabled' => env('HA_CONNECT_MQTT_ENABLED', false),
        'host' => env('HA_CONNECT_MQTT_HOST'),
        'port' => (int) env('HA_CONNECT_MQTT_PORT', 1883),
        'username' => env('HA_CONNECT_MQTT_USERNAME'),
        'password' => env('HA_CONNECT_MQTT_PASSWORD'),
        'client_id' => env('HA_CONNECT_MQTT_CLIENT_ID', 'homeassistant-connect'),
        'topics' => array_filter(array_map('trim', explode(',', (string) env('HA_CONNECT_MQTT_TOPICS', '')))),
        'qos' => (int) env('HA_CONNECT_MQTT_QOS', 1),
        'connect_timeout_seconds' => (int) env('HA_CONNECT_MQTT_CONNECT_TIMEOUT', 10),
        'keep_alive_interval_seconds' => (int) env('HA_CONNECT_MQTT_KEEP_ALIVE_INTERVAL', 10),
        'use_tls' => (bool) env('HA_CONNECT_MQTT_USE_TLS', false),
    ],

    /*
     * This is an inbound provider queue populated by an external publisher
     * or bridge. It is distinct from Laravel's internal queue connection.
     */
    'sqs' => [
        'enabled' => env('HA_CONNECT_SQS_ENABLED', false),
        'queue_url' => env('HA_CONNECT_SQS_QUEUE_URL'),
        'region' => env('HA_CONNECT_SQS_REGION'),
        'wait_time_seconds' => (int) env('HA_CONNECT_SQS_WAIT_TIME_SECONDS', 10),
        'max_number_of_messages' => (int) env('HA_CONNECT_SQS_MAX_MESSAGES', 10),
    ],
];
