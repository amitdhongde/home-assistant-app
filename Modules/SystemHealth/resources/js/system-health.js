const panel = document.querySelector('[data-system-health]');

if (panel) {
    const endpoint = panel.dataset.endpoint;
    const refreshInterval = Number(panel.dataset.refreshInterval) || 30_000;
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

    const formatPercentage = (value) => {
        if (typeof value !== 'number' || !Number.isFinite(value)) {
            return null;
        }

        return value.toFixed(1) + '%';
    };

    const renderStatus = (element, status) => {
        const presentation = statusPresentation[status] ?? statusPresentation.unknown;
        element.className = 'state-pill ' + presentation.className;
        element.textContent = presentation.label;
    };

    const renderMetrics = (element, metrics = {}) => {
        const values = [
            ['CPU', formatPercentage(metrics.cpu_percent)],
            ['Memory', formatPercentage(metrics.memory_percent)],
            ['Disk', formatPercentage(metrics.disk_percent)],
        ].filter(([, value]) => value !== null);

        element.textContent = values.length > 0
            ? values.map(([label, value]) => label + ' ' + value).join(' · ')
            : 'Resource metrics unavailable';
    };

    const renderTarget = (target) => {
        const row = targets.get(target.id);

        if (!row) {
            return;
        }

        const statusElement = row.querySelector('[data-health-status]');
        const metricsElement = row.querySelector('[data-health-metrics]');

        if (statusElement) {
            renderStatus(statusElement, target.status);
        }

        if (metricsElement) {
            renderMetrics(metricsElement, target.metrics);
        }

        row.dataset.status = target.status;
        row.title = target.message ?? '';
    };

    const renderSnapshot = (snapshot) => {
        (snapshot.targets ?? []).forEach(renderTarget);

        const overallElement = panel.querySelector('[data-health-overall]');
        const updatedElement = panel.querySelector('[data-health-updated]');

        if (overallElement) {
            renderStatus(overallElement, snapshot.overall_status);
        }

        if (updatedElement) {
            updatedElement.textContent = snapshot.checked_at
                ? 'Updated ' + new Intl.DateTimeFormat(undefined, {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                }).format(new Date(snapshot.checked_at))
                : 'Awaiting first scheduled check';
        }
    };

    const renderUnavailable = () => {
        const overallElement = panel.querySelector('[data-health-overall]');
        const updatedElement = panel.querySelector('[data-health-updated]');

        if (overallElement) {
            renderStatus(overallElement, 'unknown');
        }

        if (updatedElement) {
            updatedElement.textContent = 'Health API unavailable';
        }

        targets.forEach((row) => {
            const statusElement = row.querySelector('[data-health-status]');
            const metricsElement = row.querySelector('[data-health-metrics]');

            if (statusElement) {
                renderStatus(statusElement, 'unknown');
            }

            if (metricsElement) {
                metricsElement.textContent = 'Unable to retrieve health data';
            }
        });
    };

    let requestInProgress = false;

    const refresh = async () => {
        if (requestInProgress || document.visibilityState === 'hidden' || !endpoint) {
            return;
        }

        requestInProgress = true;

        try {
            const response = await fetch(endpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('Health API returned HTTP ' + response.status);
            }

            renderSnapshot(await response.json());
        } catch (error) {
            console.error('Unable to refresh system health.', error);
            renderUnavailable();
        } finally {
            requestInProgress = false;
        }
    };

    refresh();

    window.setInterval(refresh, refreshInterval);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            refresh();
        }
    });
}
