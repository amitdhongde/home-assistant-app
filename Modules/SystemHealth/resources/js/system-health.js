const panel = document.querySelector('[data-system-health]');

if (panel) {
    const endpoint = panel.dataset.endpoint;
    const refreshInterval = Math.max(10_000, Number(panel.dataset.refreshInterval) || 30_000);
    const targets = new Map(
        Array.from(panel.querySelectorAll('[data-health-target]')).map((element) => [
            element.dataset.healthTarget,
            element,
        ]),
    );

    const statusPresentation = {
        online: { label: 'Online', className: 'state-pill--success' },
        offline: { label: 'Offline', className: 'state-pill--danger' },
        degraded: { label: 'Degraded', className: 'state-pill--warning' },
        unknown: { label: 'Unknown', className: 'state-pill--muted' },
        stale: { label: 'Stale', className: 'state-pill--warning' },
    };

    const formatPercentage = (value) => (
        typeof value === 'number' && Number.isFinite(value) ? value.toFixed(1) + '%' : null
    );

    const formatBytes = (value) => {
        if (typeof value !== 'number' || !Number.isFinite(value)) return null;
        const units = ['B', 'KB', 'MB', 'GB', 'TB'];
        let amount = value;
        let unit = 0;
        while (amount >= 1024 && unit < units.length - 1) {
            amount /= 1024;
            unit += 1;
        }
        return amount.toFixed(unit === 0 ? 0 : 1) + ' ' + units[unit];
    };

    const formatTime = (value) => {
        if (!value) return 'Not checked';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return 'Unknown check time';
        return 'Checked ' + new Intl.DateTimeFormat(undefined, {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        }).format(date);
    };

    const renderStatus = (element, status) => {
        if (!element) return;
        const presentation = statusPresentation[status] ?? statusPresentation.unknown;
        element.className = 'state-pill ' + presentation.className;
        element.textContent = presentation.label;
    };

    const renderMetrics = (target, element) => {
        if (!element) return;

        const metrics = target.metrics || {};
        const values = [
            ['CPU', formatPercentage(metrics.cpu_percent)],
            ['Memory', formatPercentage(metrics.memory_percent)],
            ['Disk', formatPercentage(metrics.disk_percent)],
            ['Temp', typeof metrics.temperature_celsius === 'number'
                ? metrics.temperature_celsius.toFixed(1) + ' °C'
                : null],
        ].filter(([, value]) => value !== null);

        if (values.length === 0 && typeof metrics.memory_used_bytes === 'number') {
            values.push(['Memory used', formatBytes(metrics.memory_used_bytes)]);
        }

        if (typeof target.response_time_ms === 'number') {
            values.push(['Response', target.response_time_ms + ' ms']);
        }

        const details = [formatTime(target.checked_at), ...values.map(([label, value]) => label + ' ' + value)];
        element.textContent = details.join(' · ');
    };

    const renderTarget = (target) => {
        const row = targets.get(target.id);
        if (!row) return;

        renderStatus(row.querySelector('[data-health-status]'), target.status);
        renderMetrics(target, row.querySelector('[data-health-metrics]'));
        row.dataset.status = target.status;
        row.title = target.message ?? '';
    };

    const renderSnapshot = (snapshot) => {
        (snapshot.targets ?? []).forEach(renderTarget);
        renderStatus(panel.querySelector('[data-health-overall]'), snapshot.overall_status);

        const updated = panel.querySelector('[data-health-updated]');
        if (updated) updated.textContent = formatTime(snapshot.checked_at);
    };

    const renderUnavailable = (message) => {
        renderStatus(panel.querySelector('[data-health-overall]'), 'unknown');

        const updated = panel.querySelector('[data-health-updated]');
        if (updated) updated.textContent = message;

        targets.forEach((row) => {
            renderStatus(row.querySelector('[data-health-status]'), 'unknown');
            const metrics = row.querySelector('[data-health-metrics]');
            if (metrics) metrics.textContent = message;
        });
    };

    let requestInProgress = false;

    const refresh = async () => {
        if (requestInProgress || document.visibilityState === 'hidden' || !endpoint) return;
        requestInProgress = true;

        try {
            const response = await fetch(endpoint, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            });

            if (response.status === 401 || response.status === 419) {
                throw new Error('Sign in to view infrastructure health.');
            }
            if (!response.ok) throw new Error('Health API returned HTTP ' + response.status);

            renderSnapshot(await response.json());
        } catch (error) {
            const message = error instanceof Error ? error.message : 'Unable to retrieve health data.';
            console.error('Unable to refresh system health.', error);
            renderUnavailable(message);
        } finally {
            requestInProgress = false;
        }
    };

    refresh();
    window.setInterval(refresh, refreshInterval);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refresh();
    });
}
