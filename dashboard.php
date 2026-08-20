<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/company.php';

auth_require();

$user = auth_user();

$activePage = 'dashboard';

$stats = [
    ['label' => 'Total Subscribers', 'value' => '1,284', 'icon' => 'bi bi-people-fill', 'color' => '#2563eb', 'trend' => 'up', 'trendText' => '+3.2% this week'],
    ['label' => 'Online Sessions', 'value' => '312', 'icon' => 'bi bi-wifi', 'color' => '#16a34a', 'trend' => 'up', 'trendText' => '+18 vs yesterday'],
    ['label' => 'OLT Devices', 'value' => '6/6', 'icon' => 'bi bi-hdd-stack-fill', 'color' => '#0891b2', 'trend' => 'up', 'trendText' => 'All online'],
    ['label' => 'Mikrotik Routers', 'value' => '14', 'icon' => 'bi bi-diagram-3-fill', 'color' => '#d97706', 'trend' => 'down', 'trendText' => '1 on maintenance'],
    ['label' => 'Open Tickets', 'value' => '7', 'icon' => 'bi bi-life-preserver', 'color' => '#dc2626', 'trend' => 'down', 'trendText' => '4 unassigned'],
    ['label' => 'Bandwidth Peak', 'value' => '680 Mbps', 'icon' => 'bi bi-speedometer2', 'color' => '#7c3aed', 'trend' => 'up', 'trendText' => 'Today 14:00'],
];

$onlineSessions = [
    ['jsmith', 'Fiber 100 Mbps', '10.10.1.42', 'GPON 1 / 8', 'OLT-A1', '03:42:18', 'Down 62.4 Mbps', 'Up 24.1 Mbps', 'Online'],
    ['mreyes', 'Fiber 200 Mbps', '10.10.2.87', 'GPON 2 / 12', 'OLT-A1', '11:05:52', 'Down 148.9 Mbps', 'Up 52.3 Mbps', 'Online'],
    ['jdelacruz', 'Fiber 50 Mbps', '10.10.3.14', 'GPON 1 / 4', 'OLT-B2', '00:18:07', 'Down 31.2 Mbps', 'Up 12.6 Mbps', 'Online'],
    ['asantos', 'Fiber 100 Mbps', '10.10.1.201', 'GPON 3 / 16', 'OLT-C1', '06:33:44', 'Down 44.8 Mbps', 'Up 18.2 Mbps', 'Online'],
    ['pcastro', 'Business 500 Mbps', '10.10.2.5', 'GPON 1 / 2', 'OLT-A1', '21:12:33', 'Down 302.5 Mbps', 'Up 140.1 Mbps', 'Online'],
    ['lcruz', 'Fiber 50 Mbps', '10.10.4.66', 'GPON 2 / 7', 'OLT-B2', '01:55:21', 'Down 28.9 Mbps', 'Up 9.4 Mbps', 'Stalled'],
    ['mvillegas', 'Fiber 100 Mbps', '10.10.3.150', 'GPON 1 / 22', 'OLT-C1', '08:47:09', 'Down 51.7 Mbps', 'Up 20.8 Mbps', 'Online'],
    ['rgarcia', 'Fiber 200 Mbps', '10.10.1.98', 'GPON 3 / 5', 'OLT-A1', '02:20:56', 'Down 92.3 Mbps', 'Up 35.7 Mbps', 'Online'],
    ['nsalazar', 'Fiber 50 Mbps', '10.10.4.33', 'GPON 2 / 19', 'OLT-B2', '05:14:02', 'Down 24.6 Mbps', 'Up 8.1 Mbps', 'Suspended'],
    ['ebautista', 'Fiber 100 Mbps', '10.10.2.144', 'GPON 1 / 11', 'OLT-A1', '09:58:37', 'Down 46.2 Mbps', 'Up 17.9 Mbps', 'Online'],
    ['kdimapilis', 'Business 500 Mbps', '10.10.3.77', 'GPON 2 / 3', 'OLT-C1', '14:06:29', 'Down 288.4 Mbps', 'Up 131.5 Mbps', 'Online'],
    ['opena', 'Fiber 200 Mbps', '10.10.1.55', 'GPON 3 / 9', 'OLT-A1', '07:31:48', 'Down 101.8 Mbps', 'Up 39.2 Mbps', 'Online'],
];

$alerts = [
    ['level' => 'danger', 'icon' => 'bi bi-exclamation-octagon-fill', 'iconBg' => '#dc2626', 'text' => 'OLT-B2 ONU LOS on PON 2 / Port 7', 'meta' => 'mvillegas connection lost · 2 min ago'],
    ['level' => 'warning', 'icon' => 'bi bi-exclamation-triangle-fill', 'iconBg' => '#d97706', 'text' => 'Mikrotik BRAS-CORE CPU at 88%', 'meta' => 'peak load detected · 11 min ago'],
    ['level' => 'warning', 'icon' => 'bi bi-exclamation-triangle-fill', 'iconBg' => '#d97706', 'text' => 'Bandwidth usage approaching plan cap (200 Mbps)', 'meta' => 'Subscriber kdimapilis · 25 min ago'],
    ['level' => 'info', 'icon' => 'bi bi-info-circle-fill', 'iconBg' => '#0891b2', 'text' => 'RADIUS accounting batch sync completed', 'meta' => '1,240 records · 1 hr ago'],
    ['level' => 'success', 'icon' => 'bi bi-check-circle-fill', 'iconBg' => '#16a34a', 'text' => 'RADIUS server health check OK', 'meta' => 'Auth + Accounting · 1 hr ago'],
    ['level' => 'info', 'icon' => 'bi bi-info-circle-fill', 'iconBg' => '#0891b2', 'text' => 'OLT firmware update queued for OLT-C1', 'meta' => 'Scheduled 02:00 · 3 hrs ago'],
];

$authRows = db_fetch_all(
    'SELECT DATE(authdate) AS d,
            COUNT(*) AS total,
            SUM(CASE WHEN reply LIKE "Access-Accept%" THEN 1 ELSE 0 END) AS accepted
     FROM radpostauth
     WHERE deleted_at IS NULL
       AND authdate >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
     GROUP BY DATE(authdate)
     ORDER BY d ASC'
);

$authByDay = [];
foreach ($authRows as $authRow) {
    $authByDay[(string) $authRow['d']] = [
        'total' => (int) $authRow['total'],
        'accepted' => (int) $authRow['accepted'],
    ];
}

$authLabels = [];
$authAccepted = [];
$authTotal = [];
$authPeak = ['date' => '—', 'count' => 0];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime('-' . $i . ' days'));
    $accepted = $authByDay[$d]['accepted'] ?? 0;
    $total = $authByDay[$d]['total'] ?? 0;
    $authLabels[] = date('d M', strtotime($d));
    $authAccepted[] = $accepted;
    $authTotal[] = $total;
    if ($accepted > $authPeak['count']) {
        $authPeak = ['date' => date('d M', strtotime($d)), 'count' => $accepted];
    }
}

$authChart = [
    'labels' => $authLabels,
    'accepted' => $authAccepted,
    'total' => $authTotal,
];

?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="row g-3 mb-3">
            <?php foreach ($stats as $stat): ?>
                <div class="col-6 col-md-4 col-xl-2">
                    <div class="stat-tile">
                        <div class="stat-icon" style="background-color: <?= htmlspecialchars($stat['color']) ?>;">
                            <i class="<?= htmlspecialchars($stat['icon']) ?>"></i>
                        </div>
                        <div class="stat-body">
                            <div class="stat-value"><?= htmlspecialchars($stat['value']) ?></div>
                            <div class="stat-label"><?= htmlspecialchars($stat['label']) ?></div>
                            <div class="stat-trend">
                                <span class="<?= $stat['trend'] === 'up' ? 'up' : 'down' ?>">
                                    <i class="bi bi-<?= $stat['trend'] === 'up' ? 'arrow-up-right' : 'arrow-down-right' ?>"></i>
                                    <?= htmlspecialchars($stat['trendText']) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-lg-8">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span>Bandwidth Usage (24h)</span>
                        <span class="text-muted-c small">Mbps</span>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartBandwidth"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="card h-100">
                    <div class="card-header">Subscribers by Plan</div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartPlans"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12">
                <div class="card h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span>Authentication Sessions per Day</span>
                        <span class="text-muted-c small">
                            Last 14 days &middot; Peak: <strong><?= htmlspecialchars((string) $authPeak['date']) ?> (<?= (int) $authPeak['count'] ?>)</strong>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="chartAuth"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span>Active RADIUS Sessions</span>
                        <a href="pages/sessions/index.php" class="small">View all</a>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive">
                            <table id="onlineTable" class="table table-hover align-middle mb-0 w-100">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Username</th>
                                        <th>Plan</th>
                                        <th>IP Address</th>
                                        <th>PON Port</th>
                                        <th>OLT</th>
                                        <th>Uptime</th>
                                        <th>Download</th>
                                        <th>Upload</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($onlineSessions as $session): ?>
                                        <tr>
                                            <td></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($session[0]) ?></td>
                                            <td><?= htmlspecialchars($session[1]) ?></td>
                                            <td><?= htmlspecialchars($session[2]) ?></td>
                                            <td><?= htmlspecialchars($session[3]) ?></td>
                                            <td><?= htmlspecialchars($session[4]) ?></td>
                                            <td><?= htmlspecialchars($session[5]) ?></td>
                                            <td><?= htmlspecialchars($session[6]) ?></td>
                                            <td><?= htmlspecialchars($session[7]) ?></td>
                                            <td>
                                                <?php $status = strtolower($session[8]); ?>
                                                <span class="small">
                                                    <span class="status-dot bg-<?= $status === 'online' ? 'success' : ($status === 'stalled' ? 'warning' : 'danger') ?>"></span>
                                                    <?= htmlspecialchars($session[8]) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span>Recent Alerts</span>
                        <a href="pages/tickets/index.php" class="small">Tickets</a>
                    </div>
                    <div class="card-body p-4">
                        <ul class="alert-list">
                            <?php foreach ($alerts as $alert): ?>
                                <li>
                                    <span class="alert-icon" style="background-color: <?= htmlspecialchars($alert['iconBg']) ?>;">
                                        <i class="<?= htmlspecialchars($alert['icon']) ?>"></i>
                                    </span>
                                    <div>
                                        <div class="alert-text"><?= htmlspecialchars($alert['text']) ?></div>
                                        <div class="alert-meta"><?= htmlspecialchars($alert['meta']) ?></div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    window.NX_AUTH_CHART = <?= json_encode($authChart) ?>;
</script>
<script src="assets/js/dashboard.js"></script>
</body>
</html>
