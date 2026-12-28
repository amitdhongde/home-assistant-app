# State Resolution and Measurement Quality

Specification: 0.1.0

## Why resolution is explicit

A physical device may be visible through Home Assistant and MQTT at the same time. The core MUST NOT blindly merge these values or use arrival-time last-write-wins. Provider delivery latency, retained MQTT messages, polling intervals, and provider clocks can make arrival order differ from observation order.

## Source authority

The runtime MUST support configurable source policy at least at these scopes:

1. Tenant + canonical device + capability (most specific).
2. Tenant + canonical device.
3. Tenant-wide default (least specific).

A policy may designate one authoritative provider, an ordered list of fallback providers, a single provider with no fallback, or a conflict mode that marks competing valid values as CONFLICTED.

The most specific matching policy wins.

## Resolution rules

1. Validate the incoming measurement against its schema and capability definition.
2. Reject malformed values, non-finite numbers, and invalid units.
3. Preserve source observation time and runtime receipt time independently.
4. Apply configured source authority.
5. Apply freshness limits configured for that capability.
6. Prevent an older observation from replacing a newer accepted observation from the same authoritative source.
7. Use a fallback only when the primary source is unavailable, invalid, or stale and the policy explicitly permits fallback.
8. If equally authoritative sources disagree and no deterministic policy exists, mark the canonical measurement CONFLICTED. Do not silently choose the latest arrival.

## Quality values

| Quality | Meaning | Project as current valid measurement? |
|---|---|---|
| VALID | Passed validation and freshness policy | Yes |
| STALE | Last known value exceeds configured freshness | No, unless a destination explicitly supports stale semantics |
| INVALID | Source value failed validation or sensor reported invalid | No |
| UNAVAILABLE | No current usable value is available | No |
| CONFLICTED | Equally authoritative values disagree | No |

A quality downgrade MUST NOT erase provenance or the last-known value. The last-known value may be retained for diagnostics, but consumers MUST distinguish it from a current valid value.

## Freshness

Freshness is capability-specific. There is no universal timeout suitable for every sensor. A water-tank level sampled every minute and a mains-powered contact sensor may need different thresholds.

The policy SHOULD consider expected sampling interval, source heartbeat/availability, observation time rather than only receipt time, clock-skew bounds, and whether the source is event-driven or polled.

If observation time is absent, the adapter MUST state that fact and the runtime SHOULD apply a conservative policy. Receipt time MUST NOT be represented as the actual sensor observation time.

## Units and conversion

Measurements MUST carry an explicit unit when the quantity requires one. Conversion MUST be deterministic and tested. Original provider units SHOULD be retained in provenance/diagnostic metadata when conversion occurs.

For water monitoring, initial canonical units are:
- Percentage: %
- Volume: L
- Capacity: L

A percentage MUST be in the inclusive range 0–100. Volume and capacity MUST be finite and non-negative. A volume greater than nominal capacity may be legitimate because of sensor geometry or calibration; the core SHOULD flag it for diagnostics rather than silently clamp it.

## Events and snapshots

Event streams are an optimization for timely updates; a snapshot remains the recovery mechanism after reconnect, event loss, process restart, or detected sequence gap.

After reconnect, a provider adapter SHOULD resynchronize snapshots before declaring its state current.
