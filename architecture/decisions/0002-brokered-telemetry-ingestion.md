# ADR 0002: Brokered Telemetry Ingestion

- Status: Superseded by [ADR 0006](0006-multi-transport-home-assistant-ingress.md)
- Date: 2026-12-29
- Decision owners: Home Monitoring App project

## Context

The original direction isolated automation from application services by allowing selected telemetry to leave the automation zone through a message broker.

## Original decision

1. Production telemetry entered Home Monitoring App through a message transport, initially MQTT with Mosquitto.
2. Home Assistant published selected monitoring telemetry to the broker.
3. Home Monitoring App subscribed only to explicitly permitted monitoring topics.
4. The application did not publish commands to Home Assistant or use the broker as a reverse-control path.
5. The normal production monitoring path did not call Home Assistant REST or WebSocket APIs.
6. Direct MQTT devices and other provider exporters could publish through the same broker.
7. The broker was a transport boundary, not the canonical source of truth or long-term history database.

## Historical consequences

The broker-first design remains a supported ingress option, but it is no longer the exclusive Home Assistant production path. ADR 0006 supersedes the exclusivity of the original decision while retaining its MQTT security and delivery requirements where MQTT is used.
