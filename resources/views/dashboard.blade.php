@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="dashboard-shell" id="dashboard">
    <div class="sidebar-backdrop" data-sidebar-backdrop></div>

    <aside class="sidebar" data-sidebar aria-label="Main navigation">
        <a class="brand" href="{{ route('home') }}" aria-label="Home Assistant Home Hub">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 40 40" role="img">
                    <path d="M4 18.2 20 5l16 13.2v16.1H24.8V23.4h-9.6v10.9H4z" fill="currentColor"/>
                    <path d="M14.4 10.5h11.2v7.1H14.4z" fill="#b9efff" opacity=".8"/>
                </svg>
            </span>
            <span class="brand__copy">
                <strong>Home Assistant</strong>
                <small>Home Hub</small>
            </span>
        </a>

        <nav class="sidebar-nav" aria-label="Dashboard sections">
            <a class="sidebar-link is-active" href="#" aria-current="page">
                <span class="sidebar-link__icon" aria-hidden="true">▦</span>
                <span>Dashboard</span>
            </a>
            <a class="sidebar-link" href="#water-tanks">
                <span class="sidebar-link__icon" aria-hidden="true">◉</span>
                <span>Tanks</span>
            </a>
            <a class="sidebar-link" href="#devices">
                <span class="sidebar-link__icon" aria-hidden="true">▣</span>
                <span>Devices</span>
            </a>
            <span class="sidebar-link is-disabled" aria-disabled="true" title="Automation controls are not implemented yet">
                <span class="sidebar-link__icon" aria-hidden="true">ϟ</span>
                <span>Automations</span>
                <small class="nav-soon">Soon</small>
            </span>
            <a class="sidebar-link" href="#system-status">
                <span class="sidebar-link__icon" aria-hidden="true">⌁</span>
                <span>Integrations</span>
            </a>
            <a class="sidebar-link" href="#google-home">
                <span class="sidebar-link__icon sidebar-link__icon--google" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path fill="#4285F4" d="M12 2 2 10.2v11.3h7v-7h6v7h7V10.2z"/><path fill="#34A853" d="M2 10.2 12 2l4.2 3.4-10 8.2L2 17z"/><path fill="#FBBC04" d="m16.2 5.4 5.8 4.8v6.1l-10-8.2z"/><path fill="#EA4335" d="m12 2 4.2 3.4-10 8.2L2 10.2z"/></svg>
                </span>
                <span>Google Home</span>
            </a>
            <a class="sidebar-link" href="#system-status">
                <span class="sidebar-link__icon" aria-hidden="true">⚙</span>
                <span>System</span>
            </a>
        </nav>

        <div class="sidebar-health">
            <span class="health-orb health-orb--neutral" aria-hidden="true"></span>
            <div>
                <strong>Portal available</strong>
                <small>Raspberry Pi 5</small>
            </div>
        </div>
        <div class="sidebar-version">HOME HUB <span>·</span> STATIC PREVIEW</div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <button class="mobile-menu-button" type="button" aria-label="Open navigation" aria-expanded="false" data-sidebar-toggle>
                <span></span><span></span><span></span>
            </button>
            <div class="page-heading">
                <span class="eyebrow">Dashboard</span>
                <h1>Home Overview</h1>
                <p>Water, devices and integrations at a glance.</p>
            </div>
            <div class="topbar-widgets">
                <div class="date-widget">
                    <span class="widget-icon" aria-hidden="true">▦</span>
                    <div>
                        <small>Local time</small>
                        <strong data-local-clock>Loading time…</strong>
                    </div>
                </div>
                <div class="environment-widget">
                    <span aria-hidden="true">⌂</span>
                    <div>
                        <strong>Home Hub</strong>
                        <small>Local network</small>
                    </div>
                </div>
            </div>
        </header>

        <div class="preview-notice" role="note">
            <span class="preview-notice__icon" aria-hidden="true">ⓘ</span>
            <span><strong>Preview data:</strong> tank values and chart segments are illustrative. Infrastructure health is populated by configured system checks.</span>
        </div>

        <section class="summary-grid" aria-label="Home summary">
            <article class="summary-card">
                <span class="summary-card__icon summary-card__icon--cyan" aria-hidden="true">◉</span>
                <div>
                    <strong class="summary-card__value">3</strong>
                    <span class="summary-card__label">Water tanks</span>
                    <small>In project scope</small>
                </div>
            </article>
            <article class="summary-card">
                <span class="summary-card__icon summary-card__icon--teal" aria-hidden="true">▣</span>
                <div>
                    <strong class="summary-card__value">2</strong>
                    <span class="summary-card__label">Data sources</span>
                    <small>Home Assistant · MQTT</small>
                </div>
            </article>
            <article class="summary-card">
                <span class="summary-card__icon summary-card__icon--purple" aria-hidden="true">◉</span>
                <div>
                    <strong class="summary-card__value summary-card__value--waiting">— L</strong>
                    <span class="summary-card__label">Total water volume</span>
                    <small>Awaiting live data</small>
                </div>
            </article>
            <article class="summary-card">
                <span class="summary-card__icon summary-card__icon--blue" aria-hidden="true">▥</span>
                <div>
                    <strong class="summary-card__value summary-card__value--waiting">—%</strong>
                    <span class="summary-card__label">Average tank level</span>
                    <small>Awaiting live data</small>
                </div>
            </article>
            <article class="summary-card">
                <span class="summary-card__icon summary-card__icon--amber" aria-hidden="true">♧</span>
                <div>
                    <strong class="summary-card__value summary-card__value--waiting">—</strong>
                    <span class="summary-card__label">Active alerts</span>
                    <small>No alert feed connected</small>
                </div>
            </article>
        </section>

        <section class="primary-grid">
            <section class="panel tanks-panel" id="water-tanks" aria-labelledby="tanks-heading">
                <div class="panel-heading">
                    <div class="panel-title">
                        <span class="panel-title__icon" aria-hidden="true">◉</span>
                        <div>
                            <h2 id="tanks-heading">Water Tanks</h2>
                            <p>Tank level overview</p>
                        </div>
                    </div>
                    <span class="panel-meta">Illustrative preview</span>
                </div>

                <div class="tank-grid">
                    <x-dashboard.tank-card
                        name="Parking Drinking Water Tank"
                        location="Parking · Drinking water"
                        icon="▤"
                        :level="75"
                        :volume="235.5"
                        :capacity="314"
                        status="Sample · Normal"
                        tone="success"
                    />
                    <x-dashboard.tank-card
                        name="Terrace Tank"
                        location="Terrace · Domestic supply"
                        icon="▥"
                        :level="60"
                        :volume="188.4"
                        :capacity="314"
                        status="Sample · Normal"
                        tone="success"
                    />
                    <x-dashboard.tank-card
                        name="Parking Gardening Water Tank"
                        location="Parking · Gardening"
                        icon="♧"
                        :level="28"
                        :volume="87.9"
                        :capacity="314"
                        status="Sample · Low"
                        tone="warning"
                    />
                </div>
                <div class="tank-panel-footnote">
                    <span class="legend-dot legend-dot--cyan"></span>
                    <span>Blue fill represents the percentage shown. Replace preview values with validated sensor measurements when connected.</span>
                </div>
            </section>

            <section class="panel volume-panel" aria-labelledby="volume-heading">
                <div class="panel-heading">
                    <div class="panel-title">
                        <span class="panel-title__icon" aria-hidden="true">▥</span>
                        <div>
                            <h2 id="volume-heading">Water Volume by Tank</h2>
                            <p>Sample distribution</p>
                        </div>
                    </div>
                </div>

                <div class="volume-content">
                    <div class="donut-chart" role="img" aria-label="Illustrative water volume distribution: Parking Drinking 235.5 litres, Terrace 188.4 litres, Parking Gardening 87.9 litres.">
                        <div class="donut-chart__center">
                            <strong>511.8 L</strong>
                            <span>sample total</span>
                        </div>
                    </div>
                    <div class="volume-legend">
                        <div class="volume-legend__item">
                            <span class="legend-swatch legend-swatch--green"></span>
                            <span>Parking Drinking</span>
                            <strong>235.5 L</strong>
                        </div>
                        <div class="volume-legend__item">
                            <span class="legend-swatch legend-swatch--blue"></span>
                            <span>Terrace Tank</span>
                            <strong>188.4 L</strong>
                        </div>
                        <div class="volume-legend__item">
                            <span class="legend-swatch legend-swatch--amber"></span>
                            <span>Parking Gardening</span>
                            <strong>87.9 L</strong>
                        </div>
                    </div>
                </div>
                <div class="chart-note">Preview only · capacity basis: 942 L total</div>
            </section>
        </section>

        <section class="secondary-grid">
            <section class="panel devices-panel" id="devices" aria-labelledby="devices-heading">
                <div class="panel-heading">
                    <div class="panel-title">
                        <span class="panel-title__icon" aria-hidden="true">▣</span>
                        <div>
                            <h2 id="devices-heading">Devices &amp; Sensors</h2>
                            <p>Project components</p>
                        </div>
                    </div>
                    <span class="panel-meta">1 monitor in project</span>
                </div>

                <div class="device-list">
                    <div class="device-row">
                        <span class="device-row__icon">▣</span>
                        <div class="device-row__details">
                            <strong>Water Tank Monitor</strong>
                            <small>ESP32-based controller</small>
                        </div>
                        <span class="state-pill state-pill--muted">Portal link pending</span>
                    </div>
                    <div class="device-row">
                        <span class="device-row__icon device-row__icon--cyan">⌁</span>
                        <div class="device-row__details">
                            <strong>AJ-SR04M</strong>
                            <small>Ultrasonic distance sensor</small>
                        </div>
                        <span class="state-pill state-pill--muted">Sensor source</span>
                    </div>
                    <div class="device-row">
                        <span class="device-row__icon device-row__icon--purple">◉</span>
                        <div class="device-row__details">
                            <strong>Mosquitto MQTT</strong>
                            <small>Telemetry transport</small>
                        </div>
                        <span class="state-pill state-pill--muted">Not queried</span>
                    </div>
                </div>
            </section>

            <section class="panel trend-panel" aria-labelledby="trend-heading">
                <div class="panel-heading">
                    <div class="panel-title">
                        <span class="panel-title__icon" aria-hidden="true">⌁</span>
                        <div>
                            <h2 id="trend-heading">Water Level Trend</h2>
                            <p>Historical measurements</p>
                        </div>
                    </div>
                    <span class="panel-meta">No history yet</span>
                </div>
                <div class="chart-empty">
                    <svg viewBox="0 0 240 112" role="img" aria-label="Empty line chart illustration">
                        <path d="M30 12V92H226" fill="none" stroke="currentColor" stroke-opacity=".28" stroke-width="1.5"/>
                        <path d="M30 32H226M30 52H226M30 72H226" fill="none" stroke="currentColor" stroke-opacity=".12" stroke-dasharray="4 5"/>
                        <path d="M46 73 89 56 132 62 175 37 215 44" fill="none" stroke="#38bdf8" stroke-opacity=".38" stroke-width="2.5" stroke-dasharray="5 6"/>
                        <circle cx="46" cy="73" r="3.5" fill="#38bdf8" fill-opacity=".55"/>
                        <circle cx="89" cy="56" r="3.5" fill="#38bdf8" fill-opacity=".55"/>
                        <circle cx="132" cy="62" r="3.5" fill="#38bdf8" fill-opacity=".55"/>
                        <circle cx="175" cy="37" r="3.5" fill="#38bdf8" fill-opacity=".55"/>
                        <circle cx="215" cy="44" r="3.5" fill="#38bdf8" fill-opacity=".55"/>
                    </svg>
                    <div>
                        <strong>Trend data will appear here</strong>
                        <span>Connect a data provider to start collecting history.</span>
                    </div>
                </div>
            </section>

            <section
                class="panel system-panel"
                id="system-status"
                aria-labelledby="system-heading"
                data-system-health
                data-endpoint="{{ route('api.system.health.index') }}"
                data-refresh-interval="{{ (int) config('systemhealth.check_interval_seconds', 30) * 1000 }}"
            >
                <div class="panel-heading">
                    <div class="panel-title">
                        <span class="panel-title__icon" aria-hidden="true">⌁</span>
                        <div>
                            <h2 id="system-heading">System Status</h2>
                            <p>Infrastructure availability and resource usage</p>
                        </div>
                    </div>
                    <div class="panel-meta system-health-meta">
                        <span class="state-pill state-pill--muted" data-health-overall>Loading</span>
                        <small data-health-updated>Waiting for health data</small>
                    </div>
                </div>

                <div class="status-list">
                    <div class="status-row" data-health-target="home-assistant">
                        <span class="status-row__icon status-row__icon--home" aria-hidden="true">⌂</span>
                        <span class="status-row__name">Home Assistant</span>
                        <span class="state-pill state-pill--muted" data-health-status>Loading</span>
                        <small class="status-row__details" data-health-metrics>Waiting for health data</small>
                    </div>
                    <div class="status-row" data-health-target="mosquitto">
                        <span class="status-row__icon status-row__icon--mqtt" aria-hidden="true">⌁</span>
                        <span class="status-row__name">Mosquitto MQTT Broker</span>
                        <span class="state-pill state-pill--muted" data-health-status>Loading</span>
                        <small class="status-row__details" data-health-metrics>Waiting for health data</small>
                    </div>
                    <div
                        class="status-row status-row--raspberry-pi"
                        data-health-target="raspberry-pi"
                        role="button"
                        tabindex="0"
                        aria-label="Raspberry Pi 5 status. Hover, focus or select to view resource metrics."
                        aria-controls="raspberry-pi-metrics-popover"
                        aria-expanded="false"
                    >
                        <span class="status-row__icon status-row__icon--pi" aria-hidden="true">π</span>
                        <span class="status-row__name">Raspberry Pi 5</span>
                        <span class="state-pill state-pill--muted" data-health-status>Loading</span>
                        <small class="status-row__details" data-health-metrics>Waiting for health data</small>

                        <div class="pi-metrics-popover" id="raspberry-pi-metrics-popover" data-health-popover aria-label="Raspberry Pi 5 resource usage">
                            <div class="pi-metrics-popover__heading">
                                <div>
                                    <strong>Raspberry Pi 5</strong>
                                    <small>Resource usage</small>
                                </div>
                                <small data-health-popover-updated>Waiting for health data</small>
                            </div>

                            <div class="pi-metrics-grid">
                                <article class="pi-metric-tile">
                                    <div class="pi-metric-tile__label"><span aria-hidden="true">▥</span> CPU</div>
                                    <strong class="pi-metric-tile__value" data-health-metric="cpu_percent">—</strong>
                                    <small>Processor utilisation</small>
                                </article>

                                <article class="pi-metric-tile">
                                    <div class="pi-metric-tile__label"><span aria-hidden="true">▤</span> Memory</div>
                                    <strong class="pi-metric-tile__value" data-health-metric="memory_percent">—</strong>
                                    <div class="pi-metric-meter" data-health-metric-meter="memory_percent" hidden>
                                        <span data-health-metric-bar="memory_percent"></span>
                                    </div>
                                </article>

                                <article class="pi-metric-tile">
                                    <div class="pi-metric-tile__label"><span aria-hidden="true">♨</span> CPU temperature</div>
                                    <strong class="pi-metric-tile__value" data-health-metric="cpu_temp_celsius">—</strong>
                                    <small>Processor temperature</small>
                                </article>

                                <article class="pi-metric-tile">
                                    <div class="pi-metric-tile__label"><span aria-hidden="true">▱</span> Disk</div>
                                    <strong class="pi-metric-tile__value" data-health-metric="disk_percent">—</strong>
                                    <div class="pi-metric-meter" data-health-metric-meter="disk_percent" hidden>
                                        <span data-health-metric-bar="disk_percent"></span>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </div>
                    <div class="status-row" data-health-target="database">
                        <span class="status-row__icon status-row__icon--pi" aria-hidden="true">▤</span>
                        <span class="status-row__name">Database</span>
                        <span class="state-pill state-pill--muted" data-health-status>Loading</span>
                        <small class="status-row__details" data-health-metrics>Waiting for health data</small>
                    </div>
                    <div class="status-row" id="google-home">
                        <span class="status-row__icon status-row__icon--google">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#4285F4" d="M12 2 2 10.2v11.3h7v-7h6v7h7V10.2z"/><path fill="#34A853" d="M2 10.2 12 2l4.2 3.4-10 8.2L2 17z"/><path fill="#FBBC04" d="m16.2 5.4 5.8 4.8v6.1l-10-8.2z"/><path fill="#EA4335" d="m12 2 4.2 3.4-10 8.2L2 10.2z"/></svg>
                        </span>
                        <span class="status-row__name">Google Home</span>
                        <span class="state-pill state-pill--muted">Not linked</span>
                    </div>
                </div>
            </section>

            <section class="panel activity-panel" aria-labelledby="activity-heading">
                <div class="panel-heading">
                    <div class="panel-title">
                        <span class="panel-title__icon" aria-hidden="true">☷</span>
                        <div>
                            <h2 id="activity-heading">Recent Activity</h2>
                            <p>Latest system events</p>
                        </div>
                    </div>
                </div>
                <div class="empty-activity">
                    <span aria-hidden="true">◷</span>
                    <strong>No activity recorded</strong>
                    <small>Events will appear when integrations are connected.</small>
                </div>
            </section>

            <section class="panel actions-panel" aria-labelledby="actions-heading">
                <div class="panel-heading">
                    <div class="panel-title">
                        <span class="panel-title__icon" aria-hidden="true">☷</span>
                        <div>
                            <h2 id="actions-heading">Quick Actions</h2>
                            <p>Controls planned for a later phase</p>
                        </div>
                    </div>
                </div>
                <div class="quick-actions">
                    <button class="quick-action" type="button" disabled aria-describedby="actions-heading">
                        <span aria-hidden="true">⟳</span>
                        <strong>Refresh<br>Readings</strong>
                        <small>Coming soon</small>
                    </button>
                    <button class="quick-action" type="button" disabled aria-describedby="actions-heading">
                        <span aria-hidden="true">☁</span>
                        <strong>Sync<br>Google Home</strong>
                        <small>Coming soon</small>
                    </button>
                    <button class="quick-action" type="button" disabled aria-describedby="actions-heading">
                        <span aria-hidden="true">⚙</span>
                        <strong>System<br>Settings</strong>
                        <small>Coming soon</small>
                    </button>
                </div>
            </section>
        </section>

        <footer class="dashboard-footer">
            <span>Home Assistant Home Hub</span>
            <span>Dashboard preview · Powered by Laravel</span>
        </footer>
    </main>
</div>
@endsection

@push('scripts')
    @vite('Modules/SystemHealth/resources/js/system-health.js')
@endpush
