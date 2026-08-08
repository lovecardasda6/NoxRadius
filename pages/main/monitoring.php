<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');
$canTag = auth_can('subscribers.manage');
$canViewSubscriber = auth_can('subscribers.view');

$olts = db_fetch_all(
    'SELECT * FROM olt_devices
     WHERE deleted_at IS NULL
     ORDER BY id'
);

// Authorized: ACTIVE subscriber accounts only (suspended / disconnected accounts
// are simply not shown), each with the ONU information
// polled from the OLT mapped onto the subscriber profile. The mapping resolves a
// SINGLE current polled row (onu_link_status) per subscriber using BOTH identities:
//  - the ONT serial (fixed on the device, serial-first), and
//  - the ONU serial / PON-ONU slot as the tiebreaker and fallback when no serial
//    is stored.
// The correlated subquery picks the one polled row for the subscriber's serial —
// preferring the row at the mapped PON/ONU slot (the ONU's current slot) and
// otherwise the most recently seen one — so stale case-variant duplicate rows can
// never produce duplicate subscriber rows. The mapped row carries the live state,
// the optical info (ONU_Rx / OLT_Rx) and the Dying Gasp deregist reason.
$authorizedSubscribers = db_fetch_all(
    'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix,
            s.status, s.pppoe_username,
            so.id AS so_id, so.olt_id AS mapped_olt_id, so.pon_port AS mapped_pon_port,
            so.onu_index AS mapped_onu_index, so.ont_serial AS mapped_serial, so.authorized_at,
            ol.olt_id AS live_olt_id, ol.pon_port AS live_pon_port, ol.onu_index AS live_onu_index,
            ol.ont_serial AS live_serial,
            ol.state AS link_state, ol.raw_state AS link_raw,
            ol.last_seen AS link_last_seen, ol.last_change AS link_last_change,
            ol.last_regist_at, ol.last_deregist_at, ol.last_deregist_reason,
            ol.alive_time, ol.onu_rx, ol.olt_rx,
            o.device_code, o.device_type, o.model AS olt_model, o.management_ip AS olt_ip
     FROM subscribers s
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     LEFT JOIN onu_link_status ol ON (
            (so.ont_serial IS NOT NULL
             AND ol.ont_serial = so.ont_serial
             AND ol.olt_id = IFNULL(so.olt_id, ol.olt_id)
             AND ol.id = (
                 SELECT ol2.id
                 FROM onu_link_status ol2
                 WHERE ol2.ont_serial = so.ont_serial
                   AND ol2.olt_id = IFNULL(so.olt_id, ol2.olt_id)
                 ORDER BY
                        (ol2.olt_id = so.olt_id AND ol2.pon_port = so.pon_port AND ol2.onu_index = so.onu_index) DESC,
                        ol2.last_seen DESC,
                        ol2.id DESC
                 LIMIT 1
             ))
            OR (so.ont_serial IS NULL AND so.olt_id IS NOT NULL
                AND ol.olt_id = so.olt_id AND ol.pon_port = so.pon_port AND ol.onu_index = so.onu_index)
     )
     LEFT JOIN olt_devices o ON o.id = IFNULL(so.olt_id, ol.olt_id)
     WHERE s.deleted_at IS NULL AND s.status = "active"
     ORDER BY s.last_name, s.first_name, s.id'
);

$authorizedCount = count($authorizedSubscribers);
$authorizedOnline = 0;
$authorizedAlerts = 0;
$authorizedNoOlt = 0;
$authorizedNoLink = 0;
foreach ($authorizedSubscribers as &$sub) {
    $sub['full_name'] = subscriber_full_name($sub);
    $sub['account_id'] = 'ACCT-' . (100000 + (int) $sub['id']);
    $state = (string) ($sub['link_state'] ?? '');
    if ($sub['so_id'] === null) {
        $authorizedNoOlt++;
    } elseif ($state === '') {
        $authorizedNoLink++;
    } elseif ($state === 'online') {
        $authorizedOnline++;
    } else {
        $authorizedAlerts++;
    }
}
unset($sub);

// Unauthorized: ONLY polled ONU devices whose ONT serial is NOT mapped to any
// subscriber's ONT serial (subscriber_onu). Mapped ONUs — whether active,
// suspended or disconnected — are represented in the Authorized tab or the
// subscriber profile, never here. The tab is hidden entirely when every polled
// serial is mapped. Kept per OLT so each device can be expanded / polled
// individually.
$oltsWithOnus = [];
$oltTotals = ['online' => 0, 'alerts' => 0, 'unregistered' => 0, 'total' => 0];
$unauthorizedTotal = 0;
foreach ($olts as $olt) {
    $oltId = (int) $olt['id'];
    $onus = db_fetch_all(
        'SELECT ol.*,
                so.id AS so_id, so.subscriber_id, so.ont_serial AS mapped_serial,
                s.first_name, s.middle_name, s.last_name, s.suffix, s.status AS subscriber_status
         FROM onu_link_status ol
         LEFT JOIN subscriber_onu so ON
                (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
                OR (ol.ont_serial IS NULL
                    AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
         LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
         WHERE ol.olt_id = :olt
         ORDER BY ol.pon_port, ol.onu_index',
        ['olt' => $oltId]
    );

    foreach ($onus as $onu) {
        $state = (string) $onu['state'];
        if ($state === 'online') {
            $oltTotals['online']++;
        } else {
            $oltTotals['alerts']++;
        }
        if ($onu['subscriber_id'] === null) {
            $oltTotals['unregistered']++;
        }
        $oltTotals['total']++;
    }

    $summary = ['online' => 0, 'alerts' => 0, 'unregistered' => 0, 'total' => 0];
    $unauthorizedOnus = [];
    foreach ($onus as $onu) {
        if ($onu['subscriber_id'] !== null) {
            continue; // serial is mapped to a subscriber's ONT serial
        }
        $state = (string) $onu['state'];
        if ($state === 'online') {
            $summary['online']++;
        } else {
            $summary['alerts']++;
        }
        $summary['unregistered']++;
        $onu['subscriber_name'] = '';
        $unauthorizedOnus[] = $onu;
        $summary['total']++;
    }
    $unauthorizedTotal += $summary['total'];
    if ($summary['total'] > 0) {
        $oltsWithOnus[] = ['olt' => $olt, 'onus' => $unauthorizedOnus, 'summary' => $summary];
    }
}

$pageTitle = 'Monitoring';
$activePage = 'monitoring';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring - NoxRadius</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">ONUs connected to the OLT(s) — live link status from the network</span>
            <span class="d-flex align-items-center gap-2">
                <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>/pages/networks/waiting-auth.php">
                    <i class="bi bi-shield-exclamation me-1"></i> Waiting Auth
                </a>
                <?php if ($canManage): ?>
                    <button class="btn btn-primary" id="pollAllBtn">
                        <i class="bi bi-arrow-repeat me-1"></i> Poll All OLTs
                    </button>
                <?php endif; ?>
            </span>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #2563eb;"><i class="bi bi-hdd-stack-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= count($olts) ?></div>
                        <div class="stat-label">OLT Devices</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-router"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['total'] ?></div>
                        <div class="stat-label">Total ONUs</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-check-circle-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['online'] ?></div>
                        <div class="stat-label">Online</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['alerts'] ?></div>
                        <div class="stat-label">Alerts (offline / LOS)</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #7c3aed;"><i class="bi bi-person-x-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $oltTotals['unregistered'] ?></div>
                        <div class="stat-label">Unregistered ONUs</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #0891b2;"><i class="bi bi-person-check-fill"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $authorizedCount ?></div>
                        <div class="stat-label">Authorized Accounts</div>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs onu-tabs mb-3" id="monitorTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tabAuthorizedBtn" type="button" role="tab" data-tab="authorized">
                    <i class="bi bi-person-check me-1"></i> Authorized
                    <span class="badge text-bg-success ms-1"><?= (int) $authorizedCount ?></span>
                </button>
            </li>
            <?php if ($unauthorizedTotal > 0): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tabUnauthorizedBtn" type="button" role="tab" data-tab="unauthorized">
                        <i class="bi bi-person-x me-1"></i> Unauthorized
                        <span class="badge bg-unregistered ms-1"><?= (int) $unauthorizedTotal ?></span>
                    </button>
                </li>
            <?php endif; ?>
        </ul>

        <div id="sectionAuthorized">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <span><i class="bi bi-person-check me-1"></i> Authorized Subscriber Accounts
                        <span class="badge text-bg-success ms-1"><?= (int) $authorizedCount ?></span>
                    </span>
                    <span class="text-muted-c small">
                        <span class="badge bg-success"><?= (int) $authorizedOnline ?> online</span>
                        <span class="badge bg-warning text-dark"><?= (int) $authorizedAlerts ?> alerts</span>
                        <span class="badge bg-secondary"><?= (int) $authorizedNoLink ?> no data</span>
                        <span class="badge bg-secondary-subtle text-secondary border"><?= (int) $authorizedNoOlt ?> no ONU</span>
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 w-100" id="authorizedTable">
                            <thead>
                                <tr>
                                    <th style="width: 50px;">#</th>
                                    <th>Account ID</th>
                                    <th>Subscriber</th>
                                    <th>Status</th>
                                    <th>OLT</th>
                                    <th>PON / ONU</th>
                                    <th>Serial</th>
                                    <th>ONU Status</th>
                                    <th>Last Regist</th>
                                    <th>Last Deregist</th>
                                    <th>Deregist Reason</th>
                                    <th>Alive Time</th>
                                    <th>ONU Rx</th>
                                    <th>OLT Rx</th>
                                    <th style="width: 120px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($authorizedCount === 0): ?>
                                    <tr class="no-rows"><td colspan="15" class="text-center text-muted-c py-3">No active subscriber accounts.</td></tr>
                                <?php endif; ?>
                                <?php foreach ($authorizedSubscribers as $sub): ?>
                                    <?php
                                    $mapped = $sub['so_id'] !== null;
                                    $linkState = (string) ($sub['link_state'] ?? '');
                                    $hasLink = $linkState !== '';
                                    $ontSerial = trim((string) ($sub['mapped_serial'] ?? ''));
                                    $serialToShow = $ontSerial !== '' ? $ontSerial : trim((string) ($sub['live_serial'] ?? ''));
                                    $oltLabel = '';
                                    $oltSub = '';
                                    if ($mapped && $sub['mapped_olt_id'] !== null) {
                                        $oltLabel = (string) ($sub['device_code'] !== '' ? $sub['device_code'] : $sub['olt_model']);
                                        $oltSub = (string) ($sub['olt_ip'] ?? '');
                                    }
                                    $livePon = $hasLink && (int) ($sub['live_pon_port'] ?? 0) > 0 ? (int) $sub['live_pon_port'] : null;
                                    $liveOnu = $hasLink && (int) ($sub['live_onu_index'] ?? 0) > 0 ? (int) $sub['live_onu_index'] : null;
                                    $hasLiveSlot = $hasLink && (int) $sub['live_olt_id'] > 0 && $livePon !== null && $liveOnu !== null;
                                    $statusBadge = $sub['status'] === 'active' ? 'bg-success' : 'bg-warning text-dark';
                                    ?>
                                    <tr data-account-id="<?= (int) $sub['id'] ?>" data-subscriber-status="<?= htmlspecialchars((string) $sub['status'], ENT_QUOTES) ?>">
                                        <td></td>
                                        <td class="text-muted-c"><?= htmlspecialchars($sub['account_id']) ?></td>
                                        <td class="fw-semibold">
                                            <?php if ($canViewSubscriber): ?>
                                                <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $sub['id'] ?>"><?= htmlspecialchars($sub['full_name']) ?></a>
                                            <?php else: ?>
                                                <?= htmlspecialchars($sub['full_name']) ?>
                                            <?php endif; ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($sub['pppoe_username']) ?></div>
                                        </td>
                                        <td><span class="badge <?= $statusBadge ?>"><?= htmlspecialchars(ucfirst((string) $sub['status'])) ?></span></td>
                                        <td>
                                            <?php if ($oltLabel !== ''): ?>
                                                <?= htmlspecialchars($oltLabel) ?>
                                                <?php if ($oltSub !== ''): ?><div class="text-muted-c small"><?= htmlspecialchars($oltSub) ?></div><?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted-c">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td title="<?= $livePon !== null ? 'Current PON / ONU index reported by the OLT poll' : ($mapped ? 'Mapped PON / ONU index' : '') ?>">
                                            <?php if ($livePon !== null && $liveOnu !== null): ?>
                                                <?= $livePon ?> / <?= $liveOnu ?>
                                                <?php if ($mapped && $sub['mapped_pon_port'] !== null && $sub['mapped_onu_index'] !== null && ((int) $sub['mapped_pon_port'] !== $livePon || (int) $sub['mapped_onu_index'] !== $liveOnu)): ?>
                                                    <div class="text-muted-c small">mapped <?= (int) $sub['mapped_pon_port'] ?> / <?= (int) $sub['mapped_onu_index'] ?></div>
                                                <?php endif; ?>
                                            <?php elseif ($mapped && $sub['mapped_pon_port'] !== null && $sub['mapped_onu_index'] !== null): ?>
                                                <?= (int) $sub['mapped_pon_port'] ?> / <?= (int) $sub['mapped_onu_index'] ?>
                                            <?php else: ?>
                                                <span class="text-muted-c">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $serialToShow !== '' ? '<code>' . htmlspecialchars($serialToShow) . '</code>' : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                        <td>
                                            <?php if (!$mapped): ?>
                                                <span class="badge bg-secondary-subtle text-secondary border" title="No ONU is mapped to this subscriber.">No ONT</span>
                                            <?php elseif (!$hasLink): ?>
                                                <span class="badge bg-secondary" title="No polled link status for this ONU yet. Poll the OLT to refresh.">Unknown</span>
                                            <?php else: ?>
                                                <span class="badge" style="background-color: <?= olt_state_color($linkState) ?>;" title="<?= htmlspecialchars(olt_state_label($linkState)) ?><?= ($sub['link_raw'] ?? '') !== '' ? ' · raw: ' . htmlspecialchars((string) $sub['link_raw']) : '' ?>"><?= htmlspecialchars(olt_state_label($linkState)) ?></span>
                                                <?php if (($sub['link_raw'] ?? '') !== ''): ?>
                                                    <span class="text-muted-c small">(<?= htmlspecialchars((string) $sub['link_raw']) ?>)</span>
                                                <?php endif; ?>
                                                <?php if ($linkState !== 'online' && ($sub['last_deregist_reason'] ?? '') !== ''): ?>
                                                    <div class="small mt-1"><?= olt_deregist_badge((string) $sub['last_deregist_reason']) ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if ($hasLink && $sub['link_last_seen'] !== null): ?>
                                                <div class="text-muted-c small"><?= htmlspecialchars((string) $sub['link_last_seen']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $hasLink && $sub['last_regist_at'] !== null ? htmlspecialchars((string) $sub['last_regist_at']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $hasLink && $sub['last_deregist_at'] !== null ? htmlspecialchars((string) $sub['last_deregist_at']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $hasLink && $sub['last_deregist_reason'] !== null && $sub['last_deregist_reason'] !== '' ? olt_deregist_badge((string) $sub['last_deregist_reason']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td><?= $hasLink && $sub['alive_time'] !== null ? htmlspecialchars((string) $sub['alive_time']) : '<span class="text-muted-c">—</span>' ?></td>
                                        <td>
                                            <?= $hasLink && $sub['onu_rx'] !== null && $sub['onu_rx'] !== '' ? '<code>' . htmlspecialchars((string) $sub['onu_rx']) . ' dBm</code>' : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                        <td>
                                            <?= $hasLink && $sub['olt_rx'] !== null && $sub['olt_rx'] !== '' ? '<code>' . htmlspecialchars((string) $sub['olt_rx']) . ' dBm</code>' : '<span class="text-muted-c">—</span>' ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <?php if ($canViewSubscriber): ?>
                                                    <a class="icon-btn btn-view" href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $sub['id'] ?>" title="View subscriber profile">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if ($hasLiveSlot): ?>
                                                    <a class="icon-btn btn-view-onu" href="../../pages/networks/onu-info.php?olt_id=<?= (int) $sub['live_olt_id'] ?>&pon_port=<?= (int) $sub['live_pon_port'] ?>&onu_index=<?= (int) $sub['live_onu_index'] ?><?= $serialToShow !== '' ? '&ont_serial=' . rawurlencode($serialToShow) : '' ?>" title="View ONU info on the OLT">
                                                        <i class="bi bi-hdd-stack"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div id="sectionUnauthorized" class="d-none">
            <?php if (count($oltsWithOnus) === 0): ?>
                <div class="card">
                    <div class="card-body text-center text-muted-c py-5">
                        <i class="bi bi-hdd-stack" style="font-size: 2rem;"></i>
                        <p class="mt-2 mb-0">Every polled ONU serial is mapped to a subscriber's ONT serial.</p>
                    </div>
                </div>
            <?php endif; ?>

            <?php foreach ($oltsWithOnus as $entry): ?>
                <?php $olt = $entry['olt']; $onus = $entry['onus']; $summary = $entry['summary']; ?>
                <div class="card mb-4 olt-card" id="oltCard-<?= (int) $olt['id'] ?>">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span>
                            <i class="bi bi-hdd-stack-fill me-1"></i>
                            <?= htmlspecialchars((string) ($olt['device_code'] !== '' ? $olt['device_code'] : $olt['model'])) ?>
                            <span class="badge ms-1 text-bg-secondary"><?= htmlspecialchars($olt['device_type']) ?></span>
                            <span class="text-muted-c small ms-2"><?= htmlspecialchars($olt['model']) ?> · <code><?= htmlspecialchars($olt['management_ip']) ?></code></span>
                        </span>
                        <span class="d-flex align-items-center gap-2">
                            <span class="text-muted-c small">
                                <span class="badge bg-success"><?= $summary['online'] ?> online</span>
                                <span class="badge bg-warning text-dark"><?= $summary['alerts'] ?> alerts</span>
                                <span class="badge bg-unregistered"><?= $summary['unregistered'] ?> unregistered</span>
                            </span>
                            <?php if ($canManage): ?>
                                <button class="btn btn-sm btn-outline-primary btn-poll-olt" data-id="<?= (int) $olt['id'] ?>" title="Poll this OLT now">
                                    <i class="bi bi-arrow-repeat"></i> Poll
                                </button>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 w-100 olt-onu-table" id="onuTable-<?= (int) $olt['id'] ?>"
                                   data-olt-id="<?= (int) $olt['id'] ?>">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>PON</th>
                                        <th>ONU</th>
                                        <th>Serial</th>
                                        <th>Subscriber</th>
                                        <th>State</th>
                                        <th>Last Regist</th>
                                        <th>Last Deregist</th>
                                        <th>Deregist Reason</th>
                                        <th>Alive Time</th>
                                        <th>ONU Rx</th>
                                        <th>OLT Rx</th>
                                        <th style="width: 120px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($onus) === 0): ?>
                                        <tr class="no-rows"><td colspan="13" class="text-center text-muted-c py-3">All ONUs on this OLT are mapped to a subscriber.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($onus as $onu): ?>
                                        <tr class="onu-row"
                                            data-olt-id="<?= (int) $olt['id'] ?>"
                                            data-pon-port="<?= (int) $onu['pon_port'] ?>"
                                            data-onu-index="<?= (int) $onu['onu_index'] ?>"
                                            data-ont-serial="<?= htmlspecialchars((string) ($onu['ont_serial'] ?? ''), ENT_QUOTES) ?>"
                                            data-state="<?= htmlspecialchars((string) $onu['state'], ENT_QUOTES) ?>"
                                            data-mapped="<?= $onu['subscriber_id'] !== null ? '1' : '0' ?>">
                                            <td></td>
                                            <td><?= (int) $onu['pon_port'] ?></td>
                                            <td><?= (int) $onu['onu_index'] ?></td>
                                            <td><code><?= htmlspecialchars((string) ($onu['ont_serial'] ?? '—')) ?></code></td>
                                            <td>
                                                <?php if ($onu['subscriber_id'] !== null): ?>
                                                    <?php if ($canViewSubscriber): ?>
                                                        <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $onu['subscriber_id'] ?>"><?= htmlspecialchars((string) $onu['subscriber_name']) ?></a>
                                                    <?php else: ?>
                                                        <?= htmlspecialchars((string) $onu['subscriber_name']) ?>
                                                    <?php endif; ?>
                                                    <?php
                                                    $sBadge = match ((string) ($onu['subscriber_status'] ?? '')) {
                                                        'active' => 'bg-success',
                                                        'suspended' => 'bg-warning text-dark',
                                                        'disconnected' => 'bg-danger',
                                                        default => 'bg-secondary',
                                                    };
                                                    ?>
                                                    <span class="badge <?= $sBadge ?> ms-1"><?= htmlspecialchars(ucfirst((string) $onu['subscriber_status'])) ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-unregistered">Unregistered</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge" style="background-color: <?= olt_state_color((string) $onu['state']) ?>;"><?= htmlspecialchars(olt_state_label((string) $onu['state'])) ?></span>
                                                <?php if ($onu['raw_state'] !== null && $onu['raw_state'] !== ''): ?>
                                                    <span class="text-muted-c small">(<?= htmlspecialchars($onu['raw_state']) ?>)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $onu['last_regist_at'] !== null ? htmlspecialchars($onu['last_regist_at']) : '<span class="text-muted-c">—</span>' ?></td>
                                            <td><?= $onu['last_deregist_at'] !== null ? htmlspecialchars($onu['last_deregist_at']) : '<span class="text-muted-c">—</span>' ?></td>
                                            <td><?= $onu['last_deregist_reason'] !== null && $onu['last_deregist_reason'] !== '' ? olt_deregist_badge((string) $onu['last_deregist_reason']) : '<span class="text-muted-c">—</span>' ?></td>
                                            <td><?= $onu['alive_time'] !== null ? htmlspecialchars($onu['alive_time']) : '<span class="text-muted-c">—</span>' ?></td>
                                            <td>
                                                <?= $onu['onu_rx'] !== null && $onu['onu_rx'] !== '' ? '<code>' . htmlspecialchars($onu['onu_rx']) . ' dBm</code>' : '<span class="text-muted-c">—</span>' ?>
                                            </td>
                                            <td>
                                                <?= $onu['olt_rx'] !== null && $onu['olt_rx'] !== '' ? '<code>' . htmlspecialchars($onu['olt_rx']) . ' dBm</code>' : '<span class="text-muted-c">—</span>' ?>
                                            </td>
                                            <td>
                                                <?php if ($onu['subscriber_id'] !== null): ?>
                                                    <div class="d-flex gap-1">
                                                        <a class="icon-btn btn-view-onu"
                                                           href="../../pages/networks/onu-info.php?olt_id=<?= (int) $olt['id'] ?>&pon_port=<?= (int) $onu['pon_port'] ?>&onu_index=<?= (int) $onu['onu_index'] ?><?= ($onu['ont_serial'] ?? '') !== '' ? '&ont_serial=' . rawurlencode((string) $onu['ont_serial']) : '' ?>"
                                                           title="View ONU info">
                                                            <i class="bi bi-hdd-stack"></i>
                                                        </a>
                                                        <?php if ($canViewSubscriber): ?>
                                                            <a class="icon-btn btn-view" href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $onu['subscriber_id'] ?>" title="View subscriber profile">
                                                                <i class="bi bi-eye"></i>
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <?php if ($canTag): ?>
                                                        <button type="button" class="btn btn-sm btn-outline-primary btn-map-onu"
                                                                data-olt-id="<?= (int) $olt['id'] ?>"
                                                                data-pon-port="<?= (int) $onu['pon_port'] ?>"
                                                                data-onu-index="<?= (int) $onu['onu_index'] ?>"
                                                                data-ont-serial="<?= htmlspecialchars((string) ($onu['ont_serial'] ?? ''), ENT_QUOTES) ?>"
                                                                title="Map this ONU to a subscriber profile using its ONT serial">
                                                            <i class="bi bi-person-plus"></i> Map
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted-c small">Unregistered</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</main>

<div class="modal fade" id="tagModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="tagForm">
            <?= csrf_field() ?>
            <input type="hidden" name="olt_id" id="tagOltId" value="">
            <input type="hidden" name="pon_port" id="tagPonPort" value="">
            <input type="hidden" name="onu_index" id="tagOnuIndex" value="">
            <input type="hidden" name="subscriber_id" id="tagSubscriberId" value="">
            <input type="hidden" name="ont_serial" id="tagOntSerial" value="">
            <div class="modal-header">
                <h5 class="modal-title">Map ONU to Subscriber</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Connected ONU</label>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="small"><i class="bi bi-hdd-stack me-1"></i>PON <span id="tagPonLabel"></span> / ONU <span id="tagOnuLabel"></span></div>
                        <div class="small text-muted-c" id="tagSerialLabel"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="tagSubscriberSearch" class="form-label">Subscriber <span class="text-danger">*</span></label>
                    <div class="autocomplete-wrap">
                        <input type="text" class="form-control" id="tagSubscriberSearch" placeholder="Type to search a subscriber..." list="tagSubscriberDatalist" autocomplete="off">
                        <datalist id="tagSubscriberDatalist"></datalist>
                    </div>
                    <div class="form-text" id="tagSubscriberCurrent">No subscriber selected.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Map Subscriber</button>
            </div>
        </form>
    </div>
</div>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_CAN_MANAGE = <?= $canManage ? 'true' : 'false' ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;

    $(function () {
        function nxToast(icon, title) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 3000, showConfirmButton: false, timerProgressBar: true });
        }

        var currentMonitorTab = "authorized";

        // Authorized: subscriber-centric table
        var authorizedDt = null;
        $("#authorizedTable").each(function () {
            var table = $(this);
            if ($.fn.DataTable && table.find("tbody tr.no-rows").length === 0) {
                authorizedDt = table.DataTable({
                    pageLength: 10,
                    lengthChange: false,
                    order: [[2, "asc"]],
                    columnDefs: [{ orderable: false, targets: [0, 14] }],
                    language: {
                        info: "Showing _START_ to _END_ of _TOTAL_ subscribers",
                        infoEmpty: "Showing 0 to 0 of 0 subscribers",
                        infoFiltered: "(filtered from _MAX_ total subscribers)"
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

        // Unauthorized: per-OLT ONU tables
        $(".olt-onu-table").each(function () {
            var table = $(this);
            if ($.fn.DataTable && table.find("tbody tr.no-rows").length === 0) {
                table.DataTable({
                    pageLength: 10,
                    lengthChange: false,
                    order: [[1, "asc"], [2, "asc"]],
                    columnDefs: [{ orderable: false, targets: [0, 6, 8, 9, 10, 12] }],
                    language: {
                        info: "Showing _START_ to _END_ of _TOTAL_ ONUs",
                        infoEmpty: "Showing 0 to 0 of 0 ONUs",
                        infoFiltered: "(filtered from _MAX_ total ONUs)"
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

        function applyMonitorTab(tab) {
            currentMonitorTab = tab;
            $("#monitorTabs .nav-link").removeClass("active").filter("[data-tab='" + tab + "']").addClass("active");
            if (tab === "authorized") {
                $("#sectionAuthorized").removeClass("d-none");
                $("#sectionUnauthorized").addClass("d-none");
                if (authorizedDt) {
                    try { authorizedDt.columns.adjust(); } catch (e) { /* not initialised */ }
                }
            } else {
                $("#sectionAuthorized").addClass("d-none");
                $("#sectionUnauthorized").removeClass("d-none");
                $(".olt-onu-table").each(function () {
                    var table = $(this);
                    if ($.fn.DataTable && table.find("tbody tr.no-rows").length === 0) {
                        try { table.DataTable().columns.adjust(); } catch (e) { /* not initialised */ }
                    }
                });
            }
        }

        $("#monitorTabs .nav-link").on("click", function () {
            applyMonitorTab($(this).data("tab"));
        });

        function pollOlt(id, btn) {
            if (btn) { btn.prop("disabled", true); }
            $.ajax({
                url: "../../ajax/networks/olt_poll.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: id, simulate: 0 },
                dataType: "json"
            })
                .done(function (res) {
                    nxToast(res && res.success ? "success" : "error", (res && res.message) || "Poll finished.");
                    setTimeout(function () { location.reload(); }, 900);
                })
                .fail(function () {
                    nxToast("error", "Poll request failed.");
                    if (btn) { btn.prop("disabled", false); }
                });
        }

        $(".btn-poll-olt").on("click", function () {
            pollOlt($(this).data("id"), $(this));
        });

        $("#pollAllBtn").on("click", function () {
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/olt_poll_all.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF },
                dataType: "json"
            })
                .done(function (res) {
                    nxToast(res && res.success ? "success" : "error", (res && res.message) || "Poll finished.");
                    setTimeout(function () { location.reload(); }, 900);
                })
                .fail(function () {
                    nxToast("error", "Poll all request failed.");
                    btn.prop("disabled", false);
                });
        });

        $(".onu-row").on("click", function (e) {
            if ($(e.target).closest("button, a").length > 0) { return; }
            var oltId = $(this).data("olt-id");
            var ponPort = $(this).data("pon-port");
            var onuIndex = $(this).data("onu-index");
            var ontSerial = $(this).data("ont-serial") || "";
            if (oltId && ponPort && onuIndex) {
                var serialQ = ontSerial ? "&ont_serial=" + encodeURIComponent(ontSerial) : "";
                window.location.href = "../../pages/networks/onu-info.php?olt_id=" + oltId + "&pon_port=" + ponPort + "&onu_index=" + onuIndex + serialQ;
            }
        });

        // --- Map to subscriber by ONT serial ---
        var tagModal = new bootstrap.Modal(document.getElementById("tagModal"));
        var tagSubscriberMap = {};

        function tagToast(icon, title, cb) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true }).then(cb);
        }

        function tagResolve(term) {
            var m = tagSubscriberMap[term.toLowerCase().trim()];
            if (m) {
                $("#tagSubscriberId").val(m.id);
                $("#tagSubscriberCurrent").text("Selected: " + m.name + (m.pppoe_username ? " (" + m.pppoe_username + ")" : ""));
            } else {
                $("#tagSubscriberId").val("");
                $("#tagSubscriberCurrent").text("No subscriber selected.");
            }
        }

        $(".olt-onu-table").on("click", ".btn-map-onu", function () {
            var $btn = $(this);
            $("#tagOltId").val($btn.data("olt-id"));
            $("#tagPonPort").val($btn.data("pon-port"));
            $("#tagOnuIndex").val($btn.data("onu-index"));
            $("#tagOntSerial").val($btn.data("ont-serial") || "");
            $("#tagPonLabel").text($btn.data("pon-port"));
            $("#tagOnuLabel").text($btn.data("onu-index"));
            $("#tagSerialLabel").text($btn.data("ont-serial") ? ("ONT: " + $btn.data("ont-serial")) : "");
            $("#tagSubscriberSearch").val("");
            $("#tagSubscriberId").val("");
            $("#tagSubscriberDatalist").empty();
            $("#tagSubscriberCurrent").text("No subscriber selected.");
            tagModal.show();
        });

        $("#tagSubscriberSearch").on("input", function () {
            var term = $(this).val().trim();
            if (term === "") {
                $("#tagSubscriberId").val("");
                $("#tagSubscriberCurrent").text("No subscriber selected.");
                return;
            }
            $.getJSON(window.BASE_URL + "/ajax/subscribers/search.php", { term: term }, function (data) {
                tagSubscriberMap = {};
                var $dl = $("#tagSubscriberDatalist").empty();
                (data || []).forEach(function (item) {
                    tagSubscriberMap[item.name.toLowerCase()] = item;
                    $dl.append('<option value="' + item.name + '">' + item.name + " (" + item.pppoe_username + ")</option>");
                });
            });
        });

        $("#tagSubscriberSearch").on("change", function () {
            tagResolve($(this).val());
        });

        $("#tagForm").on("submit", function (e) {
            e.preventDefault();
            var $btn = $("#tagForm button[type=submit]");
            if (!$("#tagSubscriberId").val()) {
                tagToast("error", "Select a subscriber from the list.");
                return;
            }
            $btn.prop("disabled", true);
            $.ajax({
                url: window.BASE_URL + "/ajax/networks/tag_onu.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        tagModal.hide();
                        tagToast("success", res.message, function () { location.reload(); });
                    } else {
                        tagToast("error", (res && res.message) || "Failed to map.");
                        $btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    tagToast("error", "Request failed. Please try again.");
                    $btn.prop("disabled", false);
                });
        });
    });
</script>
</body>
</html>
