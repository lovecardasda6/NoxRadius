<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';

auth_require_permission('tickets.view');

$id = (int) ($_GET['id'] ?? 0);

$ticket = db_fetch_one(
    'SELECT t.*, CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            CONCAT(e.first_name, " ", e.last_name) AS assigned_name,
            tm.name AS team_name,
            s.latitude, s.longitude, s.port_number AS nap_port,
            n.name AS nap_name, n.latitude AS node_latitude, n.longitude AS node_longitude,
            n.type AS nap_type, n.coverage_m AS nap_coverage
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL
     LEFT JOIN teams tm ON tm.id = t.team_id AND tm.deleted_at IS NULL
     WHERE t.id = :id AND t.deleted_at IS NULL',
    ['id' => $id]
);

if ($ticket === null) {
    header('Location: index.php');
    exit;
}

$employees = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM employees WHERE deleted_at IS NULL ORDER BY first_name');
$subscribers = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM subscribers WHERE deleted_at IS NULL ORDER BY first_name');

require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/company.php';

// Affected subscribers + their post-repair health: live ONU state from the OLT
// poller (read every page load) alongside the last technician snapshot.
$affectedRows = db_fetch_all(
    'SELECT ts.id AS ts_id, ts.subscriber_id, s.first_name, s.middle_name, s.last_name, s.suffix,
            s.pppoe_username, s.status AS subscriber_status,
            s.latitude, s.longitude, n.latitude AS node_latitude, n.longitude AS node_longitude,
            ts.link_state AS snap_state, ts.link_last_seen AS snap_last_seen,
            ts.link_checked_at AS snap_checked_at, ts.checked_by,
            u.full_name AS checked_by_name
     FROM ticket_subscribers ts
     JOIN subscribers s ON s.id = ts.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     LEFT JOIN users u ON u.id = ts.checked_by
     WHERE ts.ticket_id = :ticket AND ts.deleted_at IS NULL
     ORDER BY ts.id',
    ['ticket' => $id]
);

$affectedIds = array_map('intval', array_column($affectedRows, 'subscriber_id'));
$liveHealth = subscriber_link_health_by_ids($affectedIds);

$healthCounts = ['online' => 0, 'offline' => 0, 'no_data' => 0];
foreach ($affectedRows as &$ar) {
    $ar['subscriber_name'] = subscriber_full_name($ar);
    $ar['account_id'] = subscriber_account_id((int) $ar['subscriber_id']);
    $live = $liveHealth[(int) $ar['subscriber_id']] ?? null;
    $ar['live_state'] = $live !== null && ($live['link_state'] ?? '') !== '' ? (string) $live['link_state'] : '';
    $ar['live_last_seen'] = $live !== null ? (string) ($live['link_last_seen'] ?? '') : '';
    $ar['live_regist'] = $live !== null ? (string) ($live['last_regist_at'] ?? '') : '';
    $ar['live_deregist_reason'] = $live !== null ? (string) ($live['last_deregist_reason'] ?? '') : '';
    $ar['live_serial'] = $live !== null ? (string) (($live['mapped_serial'] ?? '') !== '' ? $live['mapped_serial'] : ($live['live_serial'] ?? '')) : '';
    if ($ar['live_state'] === '') {
        $healthCounts['no_data']++;
    } elseif ($ar['live_state'] === 'online') {
        $healthCounts['online']++;
    } else {
        $healthCounts['offline']++;
    }
}
unset($ar);

// A ticket is a "group repair" when it lists more than one affected subscriber.
// Such tickets show "Group Repair" instead of a single subscriber's name.
$isGroupRepair = count($affectedRows) > 1;
$affectedNames = array_map(fn ($r) => (string) $r['subscriber_name'], $affectedRows);

// "Type" of view: technicians (no tickets.create) get the process-only view; admins get
// the full management view (delete + create shortcut alongside processing).
$canCreate = auth_can('tickets.create');   // admin -> full view
$canProcess = auth_can('tickets.process'); // technician + admin
$canManage = auth_can('tickets.manage');   // admin -> delete

$isAdminType = $canCreate;

$statusBadge = match ($ticket['status']) {
    'open' => 'primary',
    'in_progress' => 'warning',
    'resolved' => 'success',
    'complete' => 'success',
    'closed' => 'secondary',
    default => 'secondary',
};
$priBadge = match ($ticket['priority']) {
    'low' => 'secondary',
    'medium' => 'info',
    'high' => 'warning',
    'urgent' => 'danger',
    default => 'secondary',
};

$h = function (mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

// Compact GPS display (e.g. "14.5995124, 120.9842224") using the same trimming
// convention as the subscriber view page. Falls back to the subscriber's linked
// NAP/Access Point node coordinates when the subscriber has no GPS of its own.
$gpsText = function (?string $lat, ?string $lng, ?string $nodeLat = null, ?string $nodeLng = null): string {
    if (($lat === null || $lat === '') && ($nodeLat === null || $nodeLat === '')) {
        return '';
    }
    if (($lng === null || $lng === '') && ($nodeLng === null || $nodeLng === '')) {
        return '';
    }
    $lat = ($lat === null || $lat === '') ? $nodeLat : $lat;
    $lng = ($lng === null || $lng === '') ? $nodeLng : $lng;
    return rtrim(rtrim((string) $lat, '0'), '.') . ', ' . rtrim(rtrim((string) $lng, '0'), '.');
};

// Returns [lat, lng] preferring the subscriber's own GPS over its node.
$gpsPair = function (?string $lat, ?string $lng, ?string $nodeLat = null, ?string $nodeLng = null): array {
    $lat = ($lat === null || $lat === '') ? $nodeLat : $lat;
    $lng = ($lng === null || $lng === '') ? $nodeLng : $lng;
    return [$lat, $lng];
};

$employeeMap = [];
$empRows = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM employees WHERE deleted_at IS NULL');
foreach ($empRows as $er) {
    $employeeMap[(int) $er['id']] = $er['name'];
}

$pageTitle = 'Ticket #' . $id;
$activePage = 'ticket-list';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $h($ticket['subject']) ?> - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Tickets</a>
            <span class="text-muted-c small">Ticket #<?= (int) $ticket['id'] ?></span>
        </div>

        <div class="alert alert-<?= $isAdminType ? 'primary' : 'secondary' ?> d-flex align-items-center gap-2 mb-3">
            <i class="bi <?= $isAdminType ? 'bi-shield-lock' : 'bi-wrench-adjustable' ?>"></i>
            <?php if ($isAdminType): ?>
                <strong>Admin view:</strong> full ticket management — you can create, process, and delete tickets.
            <?php else: ?>
                <strong>Technician view:</strong> you can only <em>process</em> this ticket. You cannot create or delete tickets.
            <?php endif; ?>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-life-preserver me-1"></i> <?= $h($ticket['subject']) ?></span>
                <div class="d-flex gap-2">
                    <span class="badge bg-<?= $statusBadge ?>"><?= htmlspecialchars(str_replace('_', ' ', (string) $ticket['status'])) ?></span>
                    <span class="badge bg-<?= $priBadge ?>"><?= htmlspecialchars((string) $ticket['priority']) ?></span>
                    <?php
                    $hasSubGps = $ticket['latitude'] !== null && $ticket['longitude'] !== null;
                    $hasNapGps = $ticket['node_latitude'] !== null && $ticket['node_longitude'] !== null;
                    ?>
                    <?php if ($hasSubGps || $hasNapGps): ?>
                        <button class="btn btn-sm btn-outline-primary" id="showMapBtn"><i class="bi bi-map me-1"></i>Show in Map</button>
                    <?php endif; ?>
                    <?php if ($isAdminType && $canManage): ?>
                        <button class="btn btn-sm btn-outline-danger" id="deleteTicketBtn" data-id="<?= (int) $ticket['id'] ?>" data-subject="<?= $h($ticket['subject']) ?>">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body p-4">
                <dl class="row mb-0">
                    <dt class="col-sm-3"><?= $isGroupRepair ? 'Affected Group' : 'Subscriber' ?></dt>
                    <dd class="col-sm-9">
                        <?php if ($isGroupRepair): ?>
                            <span class="badge bg-primary"><i class="bi bi-people me-1"></i>Group Repair</span>
                            <span class="text-muted-c small ms-2"><?= (int) count($affectedRows) ?> affected subscribers</span>
                            <div class="text-muted-c small mt-1">
                                <?= $h(implode(', ', $affectedNames)) ?>
                            </div>
                        <?php elseif ($ticket['subscriber_id'] !== null): ?>
                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $ticket['subscriber_id'] ?>"><?= $h($ticket['subscriber_name']) ?></a>
                        <?php else: ?>
                            <span class="text-muted-c">—</span>
                        <?php endif; ?>
                    </dd>
                    <?php if (!$isGroupRepair && $ticket['subscriber_id'] !== null): ?>
                        <dt class="col-sm-3">Subscriber GPS</dt>
                        <dd class="col-sm-9">
                            <?php if ($ticket['latitude'] !== null && $ticket['longitude'] !== null): ?>
                                <a href="<?= BASE_URL ?>/pages/live-maps/index.php?focus_lat=<?= rawurlencode((string) $ticket['latitude']) ?>&amp;focus_lng=<?= rawurlencode((string) $ticket['longitude']) ?>&amp;focus_name=<?= rawurlencode((string) $ticket['subscriber_name']) ?>" target="_blank">
                                    <i class="bi bi-geo-alt me-1"></i><?= $h($gpsText((string) $ticket['latitude'], (string) $ticket['longitude'])) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted-c">—</span>
                            <?php endif; ?>
                        </dd>
                    <?php endif; ?>
                    <?php if ($ticket['nap_name'] !== null && $ticket['nap_name'] !== ''): ?>
                        <dt class="col-sm-3">NAP Name</dt>
                        <dd class="col-sm-9">
                            <?php if ($ticket['node_latitude'] !== null && $ticket['node_longitude'] !== null): ?>
                                <a href="<?= BASE_URL ?>/pages/live-maps/index.php?focus_lat=<?= rawurlencode((string) $ticket['node_latitude']) ?>&amp;focus_lng=<?= rawurlencode((string) $ticket['node_longitude']) ?>&amp;focus_name=<?= rawurlencode((string) $ticket['nap_name']) ?>" target="_blank">
                                    <i class="bi bi-hdd-rack me-1"></i><?= $h($ticket['nap_name']) ?>
                                    <span class="badge bg-secondary ms-1"><?= $h($ticket['nap_type'] ?? 'NAP') ?></span>
                                </a>
                            <?php else: ?>
                                <i class="bi bi-hdd-rack me-1"></i><?= $h($ticket['nap_name']) ?>
                                <span class="badge bg-secondary ms-1"><?= $h($ticket['nap_type'] ?? 'NAP') ?></span>
                            <?php endif; ?>
                        </dd>
                        <dt class="col-sm-3">NAP Port</dt>
                        <dd class="col-sm-9"><?= $ticket['nap_port'] !== null && $ticket['nap_port'] !== '' ? $h((string) $ticket['nap_port']) : '<span class="text-muted-c">—</span>' ?></dd>
                        <dt class="col-sm-3">NAP Location</dt>
                        <dd class="col-sm-9">
                            <?php if ($ticket['node_latitude'] !== null && $ticket['node_longitude'] !== null): ?>
                                <a href="<?= BASE_URL ?>/pages/live-maps/index.php?focus_lat=<?= rawurlencode((string) $ticket['node_latitude']) ?>&amp;focus_lng=<?= rawurlencode((string) $ticket['node_longitude']) ?>&amp;focus_name=<?= rawurlencode((string) $ticket['nap_name']) ?>" target="_blank">
                                    <i class="bi bi-geo-alt me-1"></i><?= $h($gpsText((string) $ticket['node_latitude'], (string) $ticket['node_longitude'])) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-muted-c">—</span>
                            <?php endif; ?>
                        </dd>
                    <?php endif; ?>
                    <dt class="col-sm-3">Category</dt>
                    <dd class="col-sm-9"><?= $h($ticket['category']) ?></dd>
                    <dt class="col-sm-3">Type</dt>
                    <dd class="col-sm-9">
                        <span class="badge bg-<?= ($ticket['type'] ?? 'repair') === 'install' ? 'info' : 'secondary' ?>">
                            <?= htmlspecialchars((string) ($ticket['type'] ?? 'repair')) ?>
                        </span>
                    </dd>
                    <?php if (($ticket['type'] ?? 'repair') === 'install'): ?>
                        <dt class="col-sm-3">Contact Person</dt>
                        <dd class="col-sm-9"><?= $h((string) $ticket['contact_person']) === '' ? '<span class="text-muted-c">—</span>' : $h((string) $ticket['contact_person']) ?></dd>
                        <dt class="col-sm-3">Contact Number</dt>
                        <dd class="col-sm-9"><?= $h((string) $ticket['contact_number']) === '' ? '<span class="text-muted-c">—</span>' : $h((string) $ticket['contact_number']) ?></dd>
                        <dt class="col-sm-3">Address</dt>
                        <dd class="col-sm-9"><?= $h((string) $ticket['address']) === '' ? '<span class="text-muted-c">—</span>' : $h((string) $ticket['address']) ?></dd>
                        <?php if (($ticket['location_longitude'] ?? null) !== null && ($ticket['location_latitude'] ?? null) !== null): ?>
                            <dt class="col-sm-3">Location</dt>
                            <dd class="col-sm-9">
                                <code class="small"><?= $h((string) $ticket['location_longitude']) ?>, <?= $h((string) $ticket['location_latitude']) ?></code>
                            </dd>
                        <?php endif; ?>
                        <dt class="col-sm-3">Agent Name</dt>
                        <dd class="col-sm-9"><?= $h((string) $ticket['agent_name']) === '' ? '<span class="text-muted-c">—</span>' : $h((string) $ticket['agent_name']) ?></dd>
                        <dt class="col-sm-3">Remarks</dt>
                        <dd class="col-sm-9"><p class="mb-0 text-pre-wrap"><?= $h((string) $ticket['remarks']) === '' ? '<span class="text-muted-c">—</span>' : nl2br($h((string) $ticket['remarks'])) ?></p></dd>
                    <?php else: ?>
                        <dt class="col-sm-3">Scheduled</dt>
                        <dd class="col-sm-9"><?= $ticket['scheduled_at'] !== null ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['scheduled_at']))) : '<span class="text-muted-c">—</span>' ?></dd>
                    <?php endif; ?>
                    <dt class="col-sm-3">Assigned To</dt>
                    <dd class="col-sm-9">
                        <?php if ($ticket['assigned_to'] !== null): ?>
                            <?= $h($ticket['assigned_name']) ?>
                        <?php elseif ($ticket['team_id'] !== null): ?>
                            <span class="badge bg-primary"><?= $h($ticket['team_name']) ?></span>
                        <?php else: ?>
                            <span class="text-muted-c">Unassigned</span>
                        <?php endif; ?>
                        <?php if ($ticket['team_id'] !== null && $ticket['assigned_to'] !== null): ?>
                            <span class="badge bg-primary ms-1"><?= $h($ticket['team_name']) ?></span>
                        <?php endif; ?>
                    </dd>
                    <dt class="col-sm-3">Created</dt>
                    <dd class="col-sm-9"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['created_at']))) ?></dd>
                    <dt class="col-sm-3">Resolved</dt>
                    <dd class="col-sm-9"><?= $ticket['resolved_at'] !== null ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['resolved_at']))) : '<span class="text-muted-c">—</span>' ?></dd>
                    <?php
                    $teamComp = json_decode((string) ($ticket['team_composition'] ?? ''), true);
                    if (is_array($teamComp) && count($teamComp) > 0):
                    ?>
                        <dt class="col-sm-3">Team Composition</dt>
                        <dd class="col-sm-9">
                            <?php foreach ($teamComp as $m):
                                $empId = (int) ($m['employee_id'] ?? 0);
                                $empName = $employeeMap[$empId] ?? ($m['name'] ?? 'Employee #' . $empId);
                            ?>
                                <div><span class="fw-semibold"><?= htmlspecialchars($empName) ?></span> <span class="text-muted-c">· <?= htmlspecialchars($m['role'] ?? '') ?></span></div>
                            <?php endforeach; ?>
                        </dd>
                    <?php endif; ?>
                    <?php if (($ticket['close_notes'] ?? '') !== ''): ?>
                        <dt class="col-sm-3">QoS Notes</dt>
                        <dd class="col-sm-9"><p class="mb-0 text-pre-wrap"><?= nl2br($h((string) $ticket['close_notes'])) ?></p></dd>
                    <?php endif; ?>
                    <?php if (($ticket['technician_rating'] ?? null) !== null): ?>
                        <dt class="col-sm-3">Technician Rating</dt>
                        <dd class="col-sm-9">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="bi bi-star-fill" style="color:<?= $i <= (int) $ticket['technician_rating'] ? '#f59e0b' : '#d1d5db' ?>;"></i>
                            <?php endfor; ?>
                        </dd>
                    <?php endif; ?>
                    <dt class="col-sm-3">Description</dt>
                    <dd class="col-sm-9"><p class="mb-0 text-pre-wrap"><?= nl2br($h((string) $ticket['description'])) ?></p></dd>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span>
                    <i class="bi bi-people me-1"></i> Affected Subscribers &amp; Post-Repair Health
                    <span class="badge text-bg-secondary ms-1"><?= (int) count($affectedRows) ?></span>
                </span>
                <span class="d-flex align-items-center gap-2">
                    <span class="text-muted-c small">
                        <span class="badge bg-success"><?= (int) $healthCounts['online'] ?> online</span>
                        <span class="badge bg-warning text-dark"><?= (int) $healthCounts['offline'] ?> offline</span>
                        <span class="badge bg-secondary"><?= (int) $healthCounts['no_data'] ?> no data</span>
                    </span>
                    <?php if ($canProcess && count($affectedRows) > 0): ?>
                        <button class="btn btn-sm btn-primary" id="checkHealthBtn">
                            <i class="bi bi-activity me-1"></i> Check Health
                        </button>
                    <?php endif; ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="affectedSubscribersTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Subscriber</th>
                                <th>Current Status</th>
                                <th>Last Seen</th>
                                <th>Last Health Check</th>
                                <th>Checked By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($affectedRows) === 0): ?>
                                <tr class="no-rows">
                                    <td colspan="6" class="text-center text-muted-c py-3">No affected subscribers added to this ticket.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($affectedRows as $ar): ?>
                                    <tr>
                                        <td></td>
                                        <td class="fw-semibold">
                                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $ar['subscriber_id'] ?>"><?= $h($ar['subscriber_name']) ?></a>
                                            <div class="text-muted-c small"><?= $h($ar['account_id']) ?> <?= $ar['pppoe_username'] !== '' && $ar['pppoe_username'] !== null ? '&middot; ' . $h((string) $ar['pppoe_username']) : '' ?></div>
                                            <?php
                                                [$subGpsLat, $subGpsLng] = $gpsPair(
                                                    $ar['latitude'] === null ? null : (string) $ar['latitude'],
                                                    $ar['longitude'] === null ? null : (string) $ar['longitude'],
                                                    $ar['node_latitude'] === null ? null : (string) $ar['node_latitude'],
                                                    $ar['node_longitude'] === null ? null : (string) $ar['node_longitude']
                                                );
                                            ?>
                                            <?php if ($subGpsLat !== null && $subGpsLng !== null): ?>
                                                <div class="text-muted-c small">
                                                    <a href="<?= BASE_URL ?>/pages/live-maps/index.php?focus_lat=<?= rawurlencode((string) $subGpsLat) ?>&amp;focus_lng=<?= rawurlencode((string) $subGpsLng) ?>&amp;focus_name=<?= rawurlencode((string) $ar['subscriber_name']) ?>" target="_blank" class="text-decoration-none">
                                                        <i class="bi bi-geo-alt me-1"></i><?= $h($gpsText($subGpsLat, $subGpsLng)) ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (trim((string) $ar['live_serial']) !== ''): ?>
                                                <div class="text-muted-c small"><code><?= $h((string) $ar['live_serial']) ?></code></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($ar['live_state'] === ''): ?>
                                                <span class="badge bg-secondary" title="No polled link status for this subscriber's ONU yet. Poll the OLT from Monitoring to refresh.">No data</span>
                                            <?php else: ?>
                                                <span class="badge" style="background-color: <?= olt_state_color($ar['live_state']) ?>;" title="<?= $h(olt_state_label($ar['live_state'])) ?>"><?= $h(olt_state_label($ar['live_state'])) ?></span>
                                                <?php if ($ar['live_state'] !== 'online' && $ar['live_deregist_reason'] !== ''): ?>
                                                    <div class="small mt-1"><?= olt_deregist_badge($ar['live_deregist_reason']) ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $ar['live_last_seen'] !== '' ? $h(date('d/m/Y H:i', strtotime($ar['live_last_seen']))) : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                        <td>
                                            <?php if ($ar['snap_checked_at'] !== null): ?>
                                                <div><?= $h(date('d/m/Y H:i', strtotime((string) $ar['snap_checked_at']))) ?></div>
                                                <?php if ($ar['snap_state'] !== null && $ar['snap_state'] !== ''): ?>
                                                    <span class="badge" style="background-color: <?= olt_state_color((string) $ar['snap_state']) ?>;"><?= $h(olt_state_label((string) $ar['snap_state'])) ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No data</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted-c">Not checked yet</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $ar['checked_by_name'] !== null && $ar['checked_by_name'] !== '' ? $h((string) $ar['checked_by_name']) : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card-body py-2 border-top">
                    <div class="text-muted-c small">
                        <i class="bi bi-info-circle me-1"></i>
                        Live status comes from the OLT poller. "Check Health" records the current status of every affected subscriber so the technician can verify the accounts hit by the outage are back online after the repair.
                    </div>
                </div>
            </div>
        </div>

        <?php if ($canProcess): ?>
            <div class="card">
                <div class="card-header">
                    <span><i class="bi bi-tools me-1"></i> Process Ticket</span>
                </div>
                <div class="card-body p-4">
                    <form id="processForm" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" id="ticketId" value="<?= (int) $ticket['id'] ?>">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <?php foreach (['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $val => $label): ?>
                                        <option value="<?= $val ?>" <?= $ticket['status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="priority" class="form-label">Priority</label>
                                <select class="form-select" id="priority" name="priority">
                                    <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'] as $val => $label): ?>
                                        <option value="<?= $val ?>" <?= $ticket['priority'] === $val ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="assigned_to" class="form-label">Assign To</label>
                                <select class="form-select" id="assigned_to" name="assigned_to">
                                    <option value="">— Unassigned —</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= (int) $emp['id'] ?>" <?= (int) $ticket['assigned_to'] === (int) $emp['id'] ? 'selected' : '' ?>><?= $h($emp['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">Work / Resolution Notes</label>
                                <textarea class="form-control" id="description" name="description" rows="3"><?= $h((string) $ticket['description']) ?></textarea>
                                <div class="form-text" id="descriptionCounter">0 / 1000</div>
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" class="btn btn-primary" id="processSaveBtn"><i class="bi bi-check2"></i> Process Ticket</button>
                            <?php if ($isAdminType && $canCreate): ?>
                                <a href="new.php" class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> New Ticket</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<div id="nxToast"></div>

<div class="modal fade" id="ticketMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered ticket-map-dialog">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title"><i class="bi bi-map me-1"></i> Ticket Location Map</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div id="ticketMap" style="height:450px;"></div>
            </div>
            <div class="modal-footer py-1">
                <small class="text-muted-c">
                    <i class="bi bi-pin-map-fill text-warning me-1"></i>Subscriber
                    <i class="bi bi-hdd-rack text-primary ms-3 me-1"></i>NAP
                </small>
            </div>
        </div>
    </div>
</div>

<style>
    .ticket-map-dialog { max-width: 50vw; }
    @media (max-width: 767.98px) {
        .ticket-map-dialog { max-width: 100vw; margin: 0; }
        .ticket-map-dialog .modal-content { border-radius: 0; height: 100vh; }
        .ticket-map-dialog .modal-body { flex: 1; }
        .ticket-map-dialog .modal-body #ticketMap { height: 100%; }
        .ticket-map-dialog .modal-content { display: flex; flex-direction: column; }
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_TICKET = <?= json_encode(['id' => (int) $ticket['id'], 'isAdminType' => $isAdminType]) ?>;
    window.NX_MAP_DATA = {
        subGps: <?= $hasSubGps ? json_encode(['lat' => (float) $ticket['latitude'], 'lng' => (float) $ticket['longitude'], 'name' => $ticket['subscriber_name'] ?? 'Subscriber']) : 'null' ?>,
        napGps: <?= $hasNapGps ? json_encode(['lat' => (float) $ticket['node_latitude'], 'lng' => (float) $ticket['node_longitude'], 'name' => $ticket['nap_name'] ?? 'NAP']) : 'null' ?>
    };
    initCrud('ticket');
</script>
<script>
    $(function () {
        $("#affectedSubscribersTable").each(function () {
            var table = $(this);
            if ($.fn.DataTable && table.find("tbody tr.no-rows").length === 0) {
                table.DataTable({
                    pageLength: 10,
                    lengthChange: false,
                    order: [[1, "asc"]],
                    columnDefs: [{ orderable: false, targets: [0, 2, 3, 4, 5] }],
                    language: {
                        info: "Showing _START_ to _END_ of _TOTAL_ affected subscribers",
                        infoEmpty: "Showing 0 to 0 of 0 affected subscribers",
                        infoFiltered: "(filtered from _MAX_ total affected subscribers)"
                    },
                    drawCallback: function () {
                        var api = this.api();
                        api.column(0, { order: "applied" }).nodes().each(function (cell, i) {
                            cell.innerHTML = api.page.info().start + i + 1;
                        });
                    }
                });
            }
        });

        $("#checkHealthBtn").on("click", function () {
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/tickets/subscriber_health.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: window.NX_TICKET.id },
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        CRUD.toast("success", res.message || "Health check recorded.");
                        setTimeout(function () { location.reload(); }, 800);
                    } else {
                        CRUD.toast("error", (res && res.message) || "Failed to run health check.");
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    CRUD.toast("error", "Failed to run health check.");
                    btn.prop("disabled", false);
                });
        });

        var ticketMap = null;
        $("#ticketMapModal").on("shown.bs.modal", function () {
            if (ticketMap) {
                ticketMap.invalidateSize();
            }
        });
        $("#showMapBtn").on("click", function () {
            var modal = new bootstrap.Modal(document.getElementById("ticketMapModal"));
            modal.show();
            setTimeout(function () {
                if (ticketMap) {
                    ticketMap.invalidateSize();
                } else {
                    ticketMap = L.map("ticketMap");
                    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                        maxZoom: 19,
                        attribution: "&copy; OpenStreetMap contributors"
                    }).addTo(ticketMap);
                }
                ticketMap.eachLayer(function (layer) {
                    if (layer instanceof L.Marker || layer instanceof L.Polyline) {
                        ticketMap.removeLayer(layer);
                    }
                });
                var bounds = [];
                var d = window.NX_MAP_DATA || {};
                if (d.subGps) {
                    var subIcon = L.divIcon({
                        className: "nx-map-pin",
                        html: '<i class="bi bi-pin-map-fill" style="font-size:1.8rem;color:#f59e0b;filter:drop-shadow(0 1px 3px rgba(0,0,0,.5));"></i>',
                        iconSize: [28, 36],
                        iconAnchor: [14, 36],
                        popupAnchor: [0, -32]
                    });
                    L.marker([d.subGps.lat, d.subGps.lng], { icon: subIcon })
                        .bindPopup('<div class="fw-semibold">' + escHtml(d.subGps.name) + '</div><div class="small text-muted-c">Subscriber Location</div><div class="small"><strong>Coords:</strong> ' + d.subGps.lat.toFixed(7) + ', ' + d.subGps.lng.toFixed(7) + '</div>', { minWidth: 180 })
                        .addTo(ticketMap);
                    bounds.push([d.subGps.lat, d.subGps.lng]);
                }
                if (d.napGps) {
                    var napIcon = L.divIcon({
                        className: "nap-square",
                        html: '<div style="width:16px;height:16px;background:#2563eb;border:2px solid #fff;border-radius:3px;box-shadow:0 1px 4px rgba(0,0,0,.45);"></div>',
                        iconSize: [16, 16],
                        iconAnchor: [8, 8]
                    });
                    L.marker([d.napGps.lat, d.napGps.lng], { icon: napIcon })
                        .bindPopup('<div class="fw-semibold">' + escHtml(d.napGps.name) + '</div><div class="small text-muted-c">NAP Location</div><div class="small"><strong>Coords:</strong> ' + d.napGps.lat.toFixed(7) + ', ' + d.napGps.lng.toFixed(7) + '</div>', { minWidth: 180 })
                        .addTo(ticketMap);
                    bounds.push([d.napGps.lat, d.napGps.lng]);
                }
                if (d.subGps && d.napGps) {
                    L.polyline([[d.subGps.lat, d.subGps.lng], [d.napGps.lat, d.napGps.lng]], {
                        color: "#ef4444",
                        weight: 2.5,
                        opacity: 0.8,
                        dashArray: "8,6"
                    }).addTo(ticketMap);
                }
                if (bounds.length === 1) {
                    ticketMap.setView(bounds[0], 16);
                } else if (bounds.length > 1) {
                    ticketMap.fitBounds(bounds, { padding: [50, 50] });
                }
            }, 200);
        });

        function escHtml(str) {
            if (str === null || str === undefined) return "";
            return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }
    });
</script>
</body>
</html>