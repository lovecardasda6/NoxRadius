<?php

declare(strict_types=1);

$features = [
    ['icon' => 'bi bi-shield-lock-fill', 'title' => 'RADIUS Authentication & Accounting', 'text' => 'Centralized AAA for PPPoE and hotspot subscribers powered by FreeRadius, with full session accounting and rate limiting.'],
    ['icon' => 'bi bi-diagram-3-fill', 'title' => 'Mikrotik Integration', 'text' => 'Manage Mikrotik routers and BRAS devices — NAT, firewall, queues, and PPPoE interfaces — from one console.'],
    ['icon' => 'bi bi-hdd-stack-fill', 'title' => 'OLT / GPON Monitoring', 'text' => 'Track OLT devices, PON ports, and ONU/ONT status across your fiber network with instant alarm reporting.'],
    ['icon' => 'bi bi-people-fill', 'title' => 'Subscriber Management', 'text' => 'Handle subscriber accounts, service plans, and IP assignments with a clean, searchable management interface.'],
    ['icon' => 'bi bi-life-preserver', 'title' => 'Ticketing System', 'text' => 'Log, assign, and resolve support tickets linked to subscribers, devices, and network alarms.'],
    ['icon' => 'bi bi-bar-chart-fill', 'title' => 'Reports & Analytics', 'text' => 'Bandwidth usage, online sessions, and subscriber growth reports to keep your network in full view.'],
];

$stats = [
    ['value' => '1,284', 'suffix' => '+', 'label' => 'Subscribers Managed'],
    ['value' => '99.9', 'suffix' => '%', 'label' => 'RADIUS Uptime'],
    ['value' => '6', 'suffix' => '', 'label' => 'OLT Devices'],
    ['value' => '14', 'suffix' => '', 'label' => 'Mikrotik Routers'],
];

$architecture = [
    ['icon' => 'bi bi-router-fill', 'role' => 'Access Layer', 'title' => 'ONU / ONT Subscribers', 'text' => 'Customer premises equipment on GPON fiber links.'],
    ['icon' => 'bi bi-hdd-stack-fill', 'role' => 'Distribution', 'title' => 'OLT Devices', 'text' => 'GPON optical line terminals aggregating subscriber PON ports.'],
    ['icon' => 'bi bi-diagram-3-fill', 'role' => 'Aggregation', 'title' => 'Mikrotik BRAS / Routers', 'text' => 'PPPoE termination, queuing, and policy enforcement.'],
    ['icon' => 'bi bi-shield-check-fill', 'role' => 'AAA Core', 'title' => 'FreeRadius Server', 'text' => 'Authentication, authorization, and accounting for all sessions.'],
];

$stack = [
    ['icon' => 'bi bi-code-slash', 'label' => 'PHP 8'],
    ['icon' => 'bi bi-database-fill', 'label' => 'MySQL / SQLite'],
    ['icon' => 'bi bi-shield-fill', 'label' => 'FreeRadius'],
    ['icon' => 'bi bi-diagram-2-fill', 'label' => 'RouterOS API'],
    ['icon' => 'bi bi-hdd-fill', 'label' => 'OLT / GPON'],
    ['icon' => 'bi bi-bootstrap-fill', 'label' => 'Bootstrap 5'],
    ['icon' => 'bi bi-grid-fill', 'label' => 'DataTables'],
    ['icon' => 'bi bi-graph-up-arrow', 'label' => 'Chart.js'],
];

$footerLinks = [
    'Platform' => [
        ['Dashboard', 'index.php'],
        ['Subscribers', 'pages/subscribers/index.php'],
        ['OLT Management', 'pages/olts/index.php'],
        ['Mikrotik Routers', 'pages/routers/index.php'],
        ['Tickets', 'pages/tickets/index.php'],
    ],
    'Resources' => [
        ['Documentation', 'docs/walkthroughs/'],
        ['Change Log', 'docs/feature/changelog/'],
        ['Project Structure', 'project-init/structure.md'],
        ['Repository', 'README.md'],
    ],
];
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="NoxRadius — Centralized management for FreeRadius, Mikrotik, and OLT GPON networks.">
    <title>NoxRadius — FreeRadius · Mikrotik · OLT Centralized Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="#top">
            <span class="brand-icon">N</span>
            <span>NoxRadius</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <i class="bi bi-list"></i>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="#overview">Overview</a></li>
                <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                <li class="nav-item"><a class="nav-link" href="#architecture">Architecture</a></li>
                <li class="nav-item"><a class="nav-link" href="#stack">Tech Stack</a></li>
                <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <button class="icon-btn" data-theme-toggle type="button" aria-label="Toggle theme">
                    <i class="bi bi-moon-stars-fill" data-theme-icon></i>
                </button>
                <a href="pages/subscriber-portal/login.php" class="btn btn-primary btn-sm">
                    <i class="bi bi-person-circle me-1"></i>Subscriber Login
                </a>
                <a href="login.php" class="btn btn-outline-secondary btn-sm">Login</a>
            </div>
        </div>
    </div>
</nav>

<header class="hero" id="top">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-6 text-center text-lg-start">
                <span class="hero-badge"><i class="bi bi-stars"></i> Centralized Network Management</span>
                <h1>FreeRadius, Mikrotik &amp; OLT — <span class="accent">One Console.</span></h1>
                <p class="lead">
                    NoxRadius is a centralized management platform for internet service providers.
                    It unifies RADIUS authentication, Mikrotik routing, and OLT GPON fiber monitoring
                    into a single, easy-to-operate system.
                </p>
                <div class="d-flex justify-content-center justify-content-lg-start gap-2 flex-wrap">
                    <a href="#features" class="btn btn-primary">Explore Features</a>
                    <a href="#architecture" class="btn btn-outline-secondary">How It Works</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="terminal">
                    <div class="terminal-bar">
                        <span class="terminal-dot bg-danger"></span>
                        <span class="terminal-dot bg-warning"></span>
                        <span class="terminal-dot bg-success"></span>
                        <span class="ms-2">noxradius — network console</span>
                    </div>
                    <div class="terminal-body">
                        <div><span class="tok-green">$</span> nx status --network</div>
                        <div><span class="tok-cyan">RADIUS:</span> online <span class="tok-muted">(312 active sessions)</span></div>
                        <div><span class="tok-cyan">OLT:</span> 6 / 6 online <span class="tok-muted">(GPON OK)</span></div>
                        <div><span class="tok-cyan">MIKROTIK:</span> 14 devices reachable</div>
                        <div><span class="tok-yellow">[info]</span> bandwidth peak 680 Mbps at 14:00</div>
                        <div><span class="tok-green">$</span> nx subscriber show jsmith</div>
                        <div><span class="tok-muted">jsmith</span> &nbsp;<span class="tok-cyan">Fiber 100 Mbps</span> &nbsp;IP 10.10.1.42 &nbsp;<span class="tok-green">[online]</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<section class="stat-strip">
    <div class="container">
        <div class="row g-0">
            <?php foreach ($stats as $stat): ?>
                <div class="col-6 col-md-3">
                    <div class="stat-item">
                        <div class="stat-number"><?= htmlspecialchars($stat['value']) ?><span><?= htmlspecialchars($stat['suffix']) ?></span></div>
                        <div class="stat-label"><?= htmlspecialchars($stat['label']) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="overview">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-6 about-text">
                <span class="section-label">Overview</span>
                <h2>What is NoxRadius?</h2>
                <p>
                    NoxRadius brings together the three pillars of a modern fiber ISP network —
                    <strong>RADIUS services</strong>, <strong>routing infrastructure</strong>, and
                    <strong>fiber access</strong> — under one management umbrella.
                </p>
                <p>
                    Built on a portable PHP stack with MySQL and SQLite support, NoxRadius works on a
                    single server or across a fleet, keeping every subscriber, device, and alarm in sync.
                </p>
                <div class="mt-4">
                    <div class="about-check"><i class="bi bi-check-lg"></i><span>FreeRadius authentication, authorization &amp; accounting</span></div>
                    <div class="about-check"><i class="bi bi-check-lg"></i><span>Mikrotik RouterOS device management &amp; health checks</span></div>
                    <div class="about-check"><i class="bi bi-check-lg"></i><span>OLT / GPON port-level fiber monitoring with alarms</span></div>
                    <div class="about-check"><i class="bi bi-check-lg"></i><span>Subscriber lifecycle, plans, and support ticketing</span></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header fw-bold">Project Structure</div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr><th style="width: 50px;">#</th><th>Path</th><th>Purpose</th></tr>
                                </thead>
                                <tbody>
                                    <tr><td>1</td><td><code>pages/</code></td><td>Module pages (subscribers, OLT, routers, tickets)</td></tr>
                                    <tr><td>2</td><td><code>ajax/</code></td><td>AJAX handlers for module actions</td></tr>
                                    <tr><td>3</td><td><code>config/</code></td><td>App &amp; database configuration</td></tr>
                                    <tr><td>4</td><td><code>database/</code></td><td>Migrations, seeders &amp; schema (append-only)</td></tr>
                                    <tr><td>5</td><td><code>helpers/</code></td><td>Auth, CSRF, validation &amp; DB helpers</td></tr>
                                    <tr><td>6</td><td><code>docs/</code></td><td>Immutable walkthroughs &amp; change history</td></tr>
                                    <tr><td>7</td><td><code>tests/</code></td><td>PHP test scripts</td></tr>
                                    <tr><td>8</td><td><code>templates/</code></td><td>Layouts &amp; partials</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="features" style="background-color: var(--nx-card-bg); border-top: 1px solid var(--nx-border); border-bottom: 1px solid var(--nx-border);">
    <div class="container">
        <div class="text-center">
            <span class="section-label">Features</span>
            <h2>Everything Your ISP Needs</h2>
            <p class="section-sub">A complete toolkit for running and scaling fiber-based internet service operations.</p>
        </div>
        <div class="row g-3">
            <?php foreach ($features as $feature): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="feature-tile">
                        <span class="feature-icon"><i class="<?= htmlspecialchars($feature['icon']) ?>"></i></span>
                        <h5><?= htmlspecialchars($feature['title']) ?></h5>
                        <p><?= htmlspecialchars($feature['text']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="architecture">
    <div class="container">
        <div class="text-center">
            <span class="section-label">Architecture</span>
            <h2>How the Network Flows</h2>
            <p class="section-sub">From subscriber premises to the RADIUS core — one continuous, monitored path.</p>
        </div>
        <div class="row align-items-center g-2">
            <?php foreach ($architecture as $i => $step): ?>
                <?php if ($i > 0): ?>
                    <div class="col-12 col-lg-1 d-none d-lg-flex arch-arrow">
                        <i class="bi bi-arrow-right"></i>
                    </div>
                <?php endif; ?>
                <div class="col-6 col-lg-<?= $i > 0 ? 2 : 3 ?>">
                    <div class="arch-step">
                        <span class="arch-icon"><i class="<?= htmlspecialchars($step['icon']) ?>"></i></span>
                        <span class="arch-role"><?= htmlspecialchars($step['role']) ?></span>
                        <h6><?= htmlspecialchars($step['title']) ?></h6>
                        <p><?= htmlspecialchars($step['text']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="stack" style="background-color: var(--nx-card-bg); border-top: 1px solid var(--nx-border); border-bottom: 1px solid var(--nx-border);">
    <div class="container">
        <div class="text-center">
            <span class="section-label">Tech Stack</span>
            <h2>Built With</h2>
            <p class="section-sub">Portable, standards-based components that run anywhere.</p>
        </div>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <?php foreach ($stack as $item): ?>
                <span class="stack-badge"><i class="<?= htmlspecialchars($item['icon']) ?>"></i> <?= htmlspecialchars($item['label']) ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta-band" id="contact">
    <div class="container">
        <h2>Ready to Run Your Network?</h2>
        <p>Get started with NoxRadius — sign in to the management console or explore the project documentation.</p>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="pages/subscriber-portal/login.php" class="btn btn-light-custom">
                <i class="bi bi-person-circle me-1"></i>Subscriber Login
            </a>
            <a href="login.php" class="btn btn-outline-light-custom">Login to Console</a>
            <a href="docs/walkthroughs/" class="btn btn-outline-light-custom">Read the Docs</a>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="footer-brand">
                    <span class="brand-icon">N</span>
                    <span>NoxRadius</span>
                </div>
                <p class="mb-0">
                    Centralized management for FreeRadius, Mikrotik, and OLT GPON networks.
                    Built for ISPs, by network engineers.
                </p>
            </div>
            <?php foreach ($footerLinks as $heading => $links): ?>
                <div class="col-6 col-lg-4">
                    <h6><?= htmlspecialchars($heading) ?></h6>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($links as $link): ?>
                            <li class="mb-1">
                                <a href="<?= htmlspecialchars($link[1]) ?>"><?= htmlspecialchars($link[0]) ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
            <span>&copy; 2026 NoxRadius. All rights reserved.</span>
            <span>FreeRadius &middot; Mikrotik &middot; OLT</span>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>
</body>
</html>
