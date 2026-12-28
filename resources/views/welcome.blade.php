
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#101827">
    <title>Home Assistant | Home Hub</title>

    <style>
        :root {
            --bg: #101827;
            --surface: #192538;
            --surface-light: #202f45;
            --border: rgba(255,255,255,.08);
            --text: #f1f5f9;
            --muted: #94a3b8;
            --blue: #60a5fa;
            --cyan: #22d3ee;
            --green: #34d399;
            --orange: #fbbf24;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background:
                radial-gradient(ellipse at 15% 0%, #1c3655 0%, transparent 42%),
                var(--bg);
            color: var(--text);
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
            min-height: 100vh;
        }

        a { color: inherit; text-decoration: none; }

        .container {
            width: min(1120px, calc(100% - 40px));
            margin: auto;
        }

        header {
            height: 78px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--border);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 19px;
            font-weight: 700;
            letter-spacing: -.5px;
        }

        .brand-icon {
            width: 42px;
            height: 42px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            background: linear-gradient(135deg, #2563eb, #06b6d4);
            font-size: 23px;
        }

        .header-right {
            color: var(--muted);
            font-size: 13px;
        }

        .hero {
            padding: 65px 0 45px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 30px;
        }

        .eyebrow {
            color: var(--cyan);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        h1 {
            font-size: clamp(34px, 5vw, 52px);
            line-height: 1.12;
            letter-spacing: -2px;
            margin: 15px 0;
        }

        h1 span {
            background: linear-gradient(90deg, #60a5fa, #22d3ee);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero p {
            color: var(--muted);
            font-size: 16px;
            line-height: 1.7;
            max-width: 540px;
        }

        .hero-icon {
            width: 150px;
            height: 150px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 40px;
            font-size: 75px;
            background: linear-gradient(145deg, #203c5d, #14263c);
            border: 1px solid rgba(96,165,250,.2);
            box-shadow: 0 20px 70px rgba(0,0,0,.2);
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 25px 0 17px;
        }

        h2 {
            font-size: 18px;
            margin: 0;
            letter-spacing: -.3px;
        }

        .section-heading span {
            color: var(--muted);
            font-size: 12px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 17px;
        }

        .card {
            padding: 23px;
            border: 1px solid var(--border);
            border-radius: 17px;
            background: linear-gradient(145deg, var(--surface), #162235);
            transition: transform .2s, border-color .2s;
            min-height: 190px;
        }

        .card:hover {
            transform: translateY(-4px);
            border-color: rgba(96,165,250,.45);
        }

        .card-icon {
            width: 46px;
            height: 46px;
            border-radius: 13px;
            display: grid;
            place-items: center;
            font-size: 23px;
            margin-bottom: 20px;
        }

        .blue { background: rgba(59,130,246,.16); }
        .cyan { background: rgba(34,211,238,.14); }
        .green { background: rgba(52,211,153,.14); }
        .orange { background: rgba(251,191,36,.14); }
        .purple { background: rgba(167,139,250,.14); }
        .pink { background: rgba(244,114,182,.14); }

        .card h3 {
            font-size: 16px;
            margin: 0 0 8px;
        }

        .card p {
            font-size: 13px;
            line-height: 1.6;
            color: var(--muted);
            margin: 0;
        }

        .status-section {
            margin-top: 38px;
            padding: 24px;
            border: 1px solid var(--border);
            background: rgba(25,37,56,.8);
            border-radius: 17px;
        }

        .status-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 22px;
        }

        .status-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .status-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #64748b;
        }

        .status-item strong {
            display: block;
            font-size: 13px;
            margin-bottom: 4px;
        }

        .status-item small {
            color: var(--muted);
            font-size: 11px;
        }

        footer {
            padding: 38px 0 28px;
            text-align: center;
            color: #64748b;
            font-size: 12px;
        }

        @media(max-width: 760px) {
            .hero { padding: 45px 0 30px; }
            .hero-icon { width: 100px; height: 100px; font-size: 48px; }
            .grid { grid-template-columns: repeat(2, 1fr); }
            .status-grid { grid-template-columns: 1fr; }
        }

        @media(max-width: 480px) {
            .hero-icon { display: none; }
            .grid { grid-template-columns: 1fr; }
            .header-right { font-size: 11px; }
            .card { min-height: 160px; }
        }
    </style>
</head>

<body>

<div class="container">

    <header>
        <div class="brand">
            <div class="brand-icon">⌂</div>
            <span>Home Assistant</span>
        </div>

        <div class="header-right" id="clock">
            Your Smart Home
        </div>
    </header>

    <main>
        <section class="hero">
            <div>
                <div class="eyebrow">Your personal home hub</div>

                <h1>
                    Your home,<br>
                    <span>intelligently connected.</span>
                </h1>

                <p>
                    Welcome to your smart home. A central place to
                    monitor, manage and understand the systems that
                    keep your home running.
                </p>
            </div>

            <a href="{{ route('login') }}" class="hero-icon">⌂</a>
        </section>

        <div class="section-heading">
            <h2>Explore your home</h2>
            <span>Smart home services</span>
        </div>

        <section class="grid">

            <a href="#" class="card">
                <div class="card-icon cyan">💧</div>
                <h3>Water Monitoring</h3>
                <p>
                    Monitor your drinking water, terrace and
                    gardening tanks. Track levels and water usage.
                </p>
            </a>

            <a href="#" class="card">
                <div class="card-icon blue">🏠</div>
                <h3>Home Automation</h3>
                <p>
                    Centralised control and visibility of your
                    connected home devices.
                </p>
            </a>

            <a href="#" class="card">
                <div class="card-icon green">📡</div>
                <h3>IoT Devices</h3>
                <p>
                    Connected sensors, ESP32 controllers and
                    smart devices around your home.
                </p>
            </a>

            <a href="#" class="card">
                <div class="card-icon orange">⚡</div>
                <h3>Energy Management</h3>
                <p>
                    A place for monitoring energy consumption
                    and connected power systems.
                </p>
            </a>

            <a href="#" class="card">
                <div class="card-icon purple">🌐</div>
                <h3>Network & Infrastructure</h3>
                <p>
                    Your home network, Raspberry Pi services,
                    connectivity and infrastructure.
                </p>
            </a>

            <a href="#" class="card">
                <div class="card-icon pink">⚙️</div>
                <h3>System Settings</h3>
                <p>
                    Application configuration, integrations
                    and system administration.
                </p>
            </a>

        </section>

        <section class="status-section">
            <h2>Home infrastructure</h2>

            <div class="status-grid">

                <div class="status-item">
                    <div class="status-dot"></div>
                    <div>
                        <strong>Home Assistant</strong>
                        <small>Status not connected</small>
                    </div>
                </div>

                <div class="status-item">
                    <div class="status-dot"></div>
                    <div>
                        <strong>MQTT Broker</strong>
                        <small>Status not connected</small>
                    </div>
                </div>

                <div class="status-item">
                    <div class="status-dot"></div>
                    <div>
                        <strong>Raspberry Pi</strong>
                        <small>Hosting this application</small>
                    </div>
                </div>

            </div>
        </section>

    </main>

    <footer>
        Home Assistant &nbsp;·&nbsp; Your home, your control.
        <br><br>
        Powered by Laravel
    </footer>

</div>

<script>
    function updateClock() {
        const now = new Date();

        document.getElementById('clock').textContent =
            now.toLocaleDateString(undefined, {
                weekday: 'long',
                day: 'numeric',
                month: 'short'
            }) + ' · ' +
            now.toLocaleTimeString(undefined, {
                hour: '2-digit',
                minute: '2-digit'
            });
    }

    updateClock();
    setInterval(updateClock, 30000);
</script>

</body>
</html>
