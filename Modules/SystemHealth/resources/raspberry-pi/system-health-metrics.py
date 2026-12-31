#!/usr/bin/env python3
"""Read-only native Raspberry Pi/Linux metrics for Home Monitoring SystemHealth."""

import json
import os
import re
import shutil
import subprocess
import sys
from datetime import datetime, timezone
from pathlib import Path


def read_cpu_counters():
    line = Path("/proc/stat").read_text(encoding="ascii").splitlines()[0]
    fields = line.split()
    if not fields or fields[0] != "cpu" or len(fields) < 5:
        raise RuntimeError("Aggregate CPU counters are unavailable.")

    counters = [int(value) for value in fields[1:]]
    total = sum(counters[:8])
    idle = counters[3] + (counters[4] if len(counters) > 4 else 0)
    return total, idle


def read_meminfo():
    values = {}
    for line in Path("/proc/meminfo").read_text(encoding="ascii").splitlines():
        key, separator, value = line.partition(":")
        if not separator:
            continue
        fields = value.strip().split()
        if fields:
            values[key] = int(fields[0]) * (1024 if len(fields) > 1 and fields[1] == "kB" else 1)

    required = ("MemTotal", "MemAvailable", "SwapTotal", "SwapFree")
    if any(key not in values for key in required):
        raise RuntimeError("Required memory counters are unavailable.")

    return values


def run_vcgencmd(binary, *arguments):
    if not binary:
        return None

    try:
        result = subprocess.run(
            [binary, *arguments],
            check=True,
            capture_output=True,
            text=True,
            timeout=3,
            env={**os.environ, "LC_ALL": "C"},
        )
        return result.stdout.strip()
    except (OSError, subprocess.SubprocessError):
        return None


def parse_temperature(output):
    if not output:
        return None
    match = re.search(r"temp=([+-]?\d+(?:\.\d+)?)", output)
    return float(match.group(1)) if match else None


def read_sysfs_cpu_temperature():
    path = Path("/sys/class/thermal/thermal_zone0/temp")
    try:
        return int(path.read_text(encoding="ascii").strip()) / 1000.0
    except (OSError, ValueError):
        return None


def collect():
    cpu_total, cpu_idle = read_cpu_counters()
    memory = read_meminfo()
    disk = shutil.disk_usage("/")
    filesystem = os.statvfs("/")
    load_averages = os.getloadavg()

    if filesystem.f_files <= 0:
        raise RuntimeError("Root filesystem inode counters are unavailable.")

    uptime_fields = Path("/proc/uptime").read_text(encoding="ascii").split()
    if not uptime_fields:
        raise RuntimeError("System uptime is unavailable.")

    vcgencmd = shutil.which("vcgencmd")
    cpu_temperature = parse_temperature(run_vcgencmd(vcgencmd, "measure_temp"))
    if cpu_temperature is None:
        cpu_temperature = read_sysfs_cpu_temperature()

    pmic_temperature = parse_temperature(run_vcgencmd(vcgencmd, "measure_temp", "pmic"))
    throttled_output = run_vcgencmd(vcgencmd, "get_throttled")
    throttled_match = re.search(r"throttled=(0x[0-9a-fA-F]+)", throttled_output or "")
    throttled_flags = int(throttled_match.group(1), 16) if throttled_match else None

    return {
        "schema_version": 1,
        "sampled_at": datetime.now(timezone.utc).isoformat(),
        "cpu_total_jiffies": cpu_total,
        "cpu_idle_jiffies": cpu_idle,
        "cpu_cores": os.cpu_count() or 1,
        "cpu_load_1m": load_averages[0],
        "cpu_load_5m": load_averages[1],
        "cpu_load_15m": load_averages[2],
        "memory_total_bytes": memory["MemTotal"],
        "memory_available_bytes": memory["MemAvailable"],
        "swap_total_bytes": memory["SwapTotal"],
        "swap_free_bytes": memory["SwapFree"],
        "disk_total_bytes": disk.total,
        "disk_used_bytes": disk.used,
        "disk_free_bytes": disk.free,
        "inode_total": filesystem.f_files,
        "inode_free": filesystem.f_ffree,
        "uptime_seconds": float(uptime_fields[0]),
        "cpu_temp_celsius": cpu_temperature,
        "pmic_temp_celsius": pmic_temperature,
        "vcgencmd_available": bool(vcgencmd),
        "throttled_flags": throttled_flags,
    }


def main():
    try:
        print(json.dumps(collect(), separators=(",", ":"), allow_nan=False))
        return 0
    except Exception as error:
        print("Raspberry Pi metrics collection failed: " + str(error), file=sys.stderr)
        return 1


if __name__ == "__main__":
    raise SystemExit(main())
