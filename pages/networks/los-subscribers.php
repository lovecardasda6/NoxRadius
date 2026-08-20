<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/sms_gateway.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$losRows = db_fetch_all(
    'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip,
            s.id AS subscriber_id, s.first_name, s.last_name, s.suffix,
            s.mobile_number, s.secondary_mobile_number,
            s.node_id, s.latitude AS sub_latitude, s.longitude AS sub_longitude,
            z.id AS zone_id, z.zone_code,
            n.id AS nap_id, n.name AS nap_name,
            n.latitude AS nap_latitude, n.longitude AS nap_longitude,
            n.coverage_m AS nap_coverage_m, n.line_color AS nap_line_color, n.is_active AS nap_active
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     JOIN subscriber_onu so
            ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
            OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
     JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN zones z ON z.id = s.zone_id AND z.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     WHERE ol.state IN ("offline_los", "offline_po", "offline_unknown")
       AND (ol.state = "offline_los" OR LOWER(COALESCE(ol.last_deregist_reason, "")) LIKE "%los%")
     ORDER BY z.zone_code, s.last_name, s.first_name'
);

$losSubscribers = [];
$losMapPoints = [];
$napLosSummary = [];

foreach ($losRows as $row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '') . ($row['suffix'] ? ' ' . $row['suffix'] : ''));
    $subLat = ($row['sub_latitude'] ?? '') !== '' ? (float) $row['sub_latitude'] : null;
    $subLng = ($row['sub_longitude'] ?? '') !== '' ? (float) $row['sub_longitude'] : null;
    $napLat = ($row['nap_latitude'] ?? '') !== '' ? (float) $row['nap_latitude'] : null;
    $napLng = ($row['nap_longitude'] ?? '') !== '' ? (float) $row['nap_longitude'] : null;

    $mapLat = is_finite((float) $subLat) ? $subLat : (is_finite((float) $napLat) ? $napLat : null);
    $mapLng = is_finite((float) $subLng) ? $subLng : (is_finite((float) $napLng) ? $napLng : null);

    if ($mapLat !== null && $mapLng !== null) {
        $losMapPoints[] = [
            'subscriber_id' => (int) $row['subscriber_id'],
            'name' => $name,
            'zone_code' => $row['zone_id'] !== null ? (string) $row['zone_code'] : 'Unassigned',
            'olt_model' => (string) ($row['olt_model'] ?? ''),
            'olt_ip' => (string) ($row['olt_ip'] ?? ''),
            'pon_port' => (int) $row['pon_port'],
            'onu_index' => (int) $row['onu_index'],
            'ont_serial' => $row['ont_serial'] !== null ? (string) $row['ont_serial'] : '',
            'reason' => $row['last_deregist_reason'] !== null ? (string) $row['last_deregist_reason'] : 'Onu Los',
            'latitude' => $mapLat,
            'longitude' => $mapLng,
            'nap_id' => $row['nap_id'] !== null ? (int) $row['nap_id'] : null,
            'nap_name' => $row['nap_name'] !== null ? (string) $row['nap_name'] : null,
            'nap_latitude' => $napLat,
            'nap_longitude' => $napLng,
            'nap_coverage_m' => ($row['nap_coverage_m'] ?? '') !== '' ? (float) $row['nap_coverage_m'] : null,
            'nap_line_color' => $row['nap_line_color'] !== null ? (string) $row['nap_line_color'] : '#2563eb',
        ];
    }

    $losSubscribers[] = [
        'subscriber_id' => (int) $row['subscriber_id'],
        'name' => $name,
        'zone_id' => $row['zone_id'] !== null ? (int) $row['zone_id'] : null,
        'zone_code' => $row['zone_id'] !== null ? (string) $row['zone_code'] : 'Unassigned',
        'state' => (string) ($row['state'] ?? ''),
        'olt_model' => (string) ($row['olt_model'] ?? ''),
        'olt_ip' => (string) ($row['olt_ip'] ?? ''),
        'pon_port' => (int) $row['pon_port'],
        'onu_index' => (int) $row['onu_index'],
        'ont_serial' => $row['ont_serial'] !== null ? (string) $row['ont_serial'] : '',
        'deregist_reason' => $row['last_deregist_reason'] !== null ? (string) $row['last_deregist_reason'] : '',
        'last_change' => (string) ($row['last_change'] ?? ''),
        'mobile_number' => (string) ($row['mobile_number'] ?? ''),
        'secondary_mobile_number' => (string) ($row['secondary_mobile_number'] ?? ''),
        'node_id' => $row['node_id'] !== null ? (int) $row['node_id'] : null,
        'nap_name' => $row['nap_name'] !== null ? (string) $row['nap_name'] : null,
        'latitude' => $mapLat,
        'longitude' => $mapLng,
    ];

    if ($row['nap_id'] !== null) {
        $napKey = (int) $row['nap_id'];
        if (!isset($napLosSummary[$napKey])) {
            $napLosSummary[$napKey] = [
                'nap_id' => $napKey,
                'nap_name' => (string) $row['nap_name'],
                'count' => 0,
                'latitude' => $napLat,
                'longitude' => $napLng,
                'subscriber_ids' => [],
            ];
        }
        $napLosSummary[$napKey]['count']++;
        $napLosSummary[$napKey]['subscriber_ids'][] = (int) $row['subscriber_id'];
    }
}

$napLosSummary = array_values($napLosSummary);
usort($napLosSummary, function ($a, $b) {
    return $b['count'] <=> $a['count'];
});

$losNaps = db_fetch_all(
    'SELECT id, name, type, latitude, longitude, coverage_m, line_color, is_active
     FROM nodes
     WHERE latitude IS NOT NULL AND longitude IS NOT NULL
       AND deleted_at IS NULL
     ORDER BY name'
);

$zoneNapData = [];
$zoneNapRows = db_fetch_all(
    'SELECT n.id, n.name, n.type, n.latitude, n.longitude, n.coverage_m, n.line_color, n.is_active,
            n.zone_id, n.parent_id,
            p.name AS parent_name, p.latitude AS parent_latitude, p.longitude AS parent_longitude
     FROM nodes n
     LEFT JOIN nodes p ON p.id = n.parent_id AND p.deleted_at IS NULL
     WHERE n.zone_id IS NOT NULL
       AND n.latitude IS NOT NULL AND n.longitude IS NOT NULL
       AND n.deleted_at IS NULL
     ORDER BY n.name'
);

$napSubscriberMap = [];
$napSubRows = db_fetch_all(
    'SELECT s.node_id, s.id AS subscriber_id, s.first_name, s.last_name, s.suffix,
            s.status AS subscriber_status, s.port_number, s.latitude, s.longitude,
            ol.state AS link_state
     FROM subscribers s
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     LEFT JOIN onu_link_status ol ON (
         so.ont_serial IS NOT NULL AND ol.ont_serial = so.ont_serial
         AND ol.id = (SELECT ol2.id FROM onu_link_status ol2
                      WHERE ol2.ont_serial = so.ont_serial ORDER BY ol2.last_seen DESC, ol2.id DESC LIMIT 1)
     )
     WHERE s.node_id IS NOT NULL AND s.deleted_at IS NULL'
);
foreach ($napSubRows as $row) {
    $nid = (int) $row['node_id'];
    if (!isset($napSubscriberMap[$nid])) {
        $napSubscriberMap[$nid] = [];
    }
    $hasGps = ($row['latitude'] !== null && $row['latitude'] !== '' && $row['longitude'] !== null && $row['longitude'] !== '');
    $napSubscriberMap[$nid][] = [
        'id' => (int) $row['subscriber_id'],
        'name' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '') . ($row['suffix'] ? ' ' . $row['suffix'] : '')),
        'status' => (string) ($row['subscriber_status'] ?? ''),
        'port_number' => $row['port_number'] !== null ? (string) $row['port_number'] : '',
        'link_state' => $row['link_state'] !== null ? (string) $row['link_state'] : '',
        'latitude' => $hasGps ? (float) $row['latitude'] : null,
        'longitude' => $hasGps ? (float) $row['longitude'] : null,
    ];
}

foreach ($zoneNapRows as $row) {
    $zid = (int) $row['zone_id'];
    $napId = (int) $row['id'];
    if (!isset($zoneNapData[$zid])) {
        $zoneNapData[$zid] = [];
    }
    $zoneNapData[$zid][] = [
        'id' => $napId,
        'name' => (string) $row['name'],
        'type' => (string) $row['type'],
        'latitude' => (float) $row['latitude'],
        'longitude' => (float) $row['longitude'],
        'coverage_m' => ($row['coverage_m'] !== null && $row['coverage_m'] !== '') ? (float) $row['coverage_m'] : null,
        'line_color' => (string) ($row['line_color'] ?: '#2563eb'),
        'is_active' => (int) $row['is_active'] === 1,
        'parent_name' => $row['parent_name'] !== null ? (string) $row['parent_name'] : null,
        'parent_latitude' => ($row['parent_latitude'] !== null && $row['parent_latitude'] !== '') ? (float) $row['parent_latitude'] : null,
        'parent_longitude' => ($row['parent_longitude'] !== null && $row['parent_longitude'] !== '') ? (float) $row['parent_longitude'] : null,
        'subscribers' => $napSubscriberMap[$napId] ?? [],
    ];
}

$napLosCountMap = [];
foreach ($napLosSummary as $nap) {
    $napLosCountMap[$nap['nap_id']] = $nap['count'];
}

$wideAreaCount = 0;
foreach ($napLosSummary as $nap) {
    if ($nap['count'] >= 2) {
        $wideAreaCount++;
    }
}

$losByZone = [];

foreach ($losSubscribers as $sub) {
    $zoneKey = $sub['zone_id'] ?? 0;
    if (!isset($losByZone[$zoneKey])) {
        $losByZone[$zoneKey] = [
            'zone_id' => $sub['zone_id'],
            'zone_code' => $sub['zone_code'],
            'subscribers' => [],
            'recipients' => [],
        ];
    }
    $losByZone[$zoneKey]['subscribers'][] = $sub;

    foreach (['mobile_number', 'secondary_mobile_number'] as $field) {
        $raw = (string) ($sub[$field] ?? '');
        if ($raw === '') {
            continue;
        }
        $phone = sms_normalize_phone($raw);
        if (preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
            $losByZone[$zoneKey]['recipients'][$phone] = true;
        }
    }
}

usort($losByZone, function ($a, $b) {
    return strcmp($a['zone_code'], $b['zone_code']);
});

foreach ($losByZone as $zoneKey => $zone) {
    $losByZone[$zoneKey]['recipients'] = array_keys($zone['recipients']);
}

$canSms = auth_can('sms_gateway.manage');
$smsGatewayConfigured = sms_gateway_config() !== null;

$canCreateTicket = auth_can('tickets.create');

$smsTemplates = array_values(array_filter(sms_templates_list(), function ($t) {
    return (int) $t['is_active'] === 1;
}));

$zoneBlastInfo = [];
$subscriberSmsStatus = [];

foreach ($losByZone as $zoneKey => $zone) {
    $lastBlast = sms_blast_latest($zone['zone_code']);
    $zoneBlastInfo[$zoneKey] = $lastBlast;

    $sentMap = $lastBlast !== null
        ? sms_sent_after_for_phones($zone['recipients'], (string) $lastBlast['sent_at'])
        : [];

    foreach ($zone['subscribers'] as $sub) {
        $sentAt = null;
        foreach (['mobile_number', 'secondary_mobile_number'] as $field) {
            $phone = sms_normalize_phone((string) ($sub[$field] ?? ''));
            if ($phone !== '' && isset($sentMap[$phone])) {
                $sentAt = (string) $sentMap[$phone];
                break;
            }
        }
        $subscriberSmsStatus[$sub['subscriber_id']] = $sentAt;
    }
}

$pageTitle = 'LOS Subscribers';
$activePage = 'los-subscribers';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOS Subscribers - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        #losMap {
            height: 100%;
            width: 100%;
            z-index: 1;
        }
        #losMapModal .modal-dialog {
            width: 50vw;
            max-width: 50vw;
            height: 50vh;
            max-height: 50vh;
            margin: auto;
        }
        #losMapModal .modal-content {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        #losMapModal .modal-body {
            flex: 1 1 auto;
            padding: 0;
            overflow: hidden;
            position: relative;
        }
        #losMapModal #losMap {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
        }
        @media (max-width: 767.98px) {
            #losMapModal .modal-dialog {
                width: 100vw;
                max-width: 100vw;
                height: 100vh;
                max-height: 100vh;
                margin: 0;
            }
        }
        .leaflet-popup-content {
            font-family: 'Inter', sans-serif;
            font-size: 0.85rem;
        }
        .leaflet-popup-content .los-name {
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        .nap-marker {
            border: 2px solid #fff;
            border-radius: 50%;
            box-shadow: 0 1px 5px rgba(0, 0, 0, 0.45);
        }
        .nap-marker.inactive {
            opacity: 0.55;
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Subscribers with an active LOS alarm (fiber cut / no optical signal), grouped by zone</span>
            <div class="d-flex gap-2">
                <?php if (count($losMapPoints) > 0 || count($losNaps) > 0): ?>
                    <button type="button" class="btn btn-sm btn-primary" id="openMapBtn">
                        <i class="bi bi-map me-1"></i> Open in Map
                    </button>
                <?php endif; ?>
                <button class="btn btn-sm btn-outline-primary" id="refreshBtn">
                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                </button>
            </div>
        </div>

        <div class="card mb-3" id="napSummaryCard">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-map me-1"></i> LOS by NAP</span>
                <?php if (count($napLosSummary) > 0): ?>
                    <span class="badge bg-danger ms-1"><?= count($napLosSummary) ?> NAP<?= count($napLosSummary) !== 1 ? 's' : '' ?> impacted</span>
                <?php endif; ?>
            </div>
            <div class="card-body p-2">
                <?php if (count($napLosSummary) === 0): ?>
                    <p class="text-muted-c mb-0">No NAPs mapped and no LOS subscribers located.</p>
                <?php else: ?>
                    <div class="row g-2">
                        <?php foreach ($napLosSummary as $nap): ?>
                            <div class="col-6 col-md-4 col-xl-3">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="fw-semibold small text-truncate me-2"><?= htmlspecialchars($nap['nap_name']) ?></span>
                                        <span class="text-muted-c small"><?= $nap['count'] ?></span>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <?php if ($nap['latitude'] !== null && $nap['longitude'] !== null): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary flex-fill btn-view-nap"
                                                    data-nap-id="<?= (int) $nap['nap_id'] ?>"
                                                    title="Open the map at this NAP">
                                                <i class="bi bi-geo-alt"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($canCreateTicket): ?>
                                            <?php $napDesc = 'Repair - LOS in NAP ' . $nap['nap_name'] . ' (' . $nap['count'] . ' subscriber' . ($nap['count'] !== 1 ? 's' : '') . ')'; ?>
                                            <a class="btn btn-sm btn-outline-danger flex-fill"
                                               href="<?= BASE_URL ?>/pages/tickets/new.php?affected=<?= implode(',', $nap['subscriber_ids']) ?>&desc=<?= rawurlencode($napDesc) ?>"
                                               title="Create a repair ticket for all LOS subscribers in this NAP">
                                                <i class="bi bi-tools"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-2 col-md-3">
                <div class="card mb-3">
                    <div class="card-header">
                        <span><i class="bi bi-collection me-1"></i> Zones</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="d-flex flex-column gap-2">
                            <div class="stat-tile monitor-tile zone-tile active" data-zone="">
                                <div class="stat-body">
                                    <div class="stat-value"><?= count($losSubscribers) ?></div>
                                    <div class="stat-label">All Zones</div>
                                </div>
                            </div>
                            <?php foreach ($losByZone as $zoneKey => $zone): ?>
                                <?php
                                    $totalRecipients = count($zone['recipients']);
                                    $lastBlast = $zoneBlastInfo[$zoneKey] ?? null;
                                    $lastBlastJson = $lastBlast !== null ? json_encode([
                                        'sent_at' => (string) $lastBlast['sent_at'],
                                        'sent_by' => $lastBlast['sent_by_name'] !== null ? (string) $lastBlast['sent_by_name'] : null,
                                    ], JSON_UNESCAPED_UNICODE) : null;
                                    $zoneSubIds = array_map(fn($zs) => (int) $zs['subscriber_id'], $zone['subscribers']);
                                    $zoneDesc = 'Repair - LOS in Zone ' . $zone['zone_code'] . ' (' . count($zone['subscribers']) . ' subscriber' . (count($zone['subscribers']) !== 1 ? 's' : '') . ')';
                                ?>
                                <div class="stat-tile monitor-tile zone-tile" data-zone="<?= htmlspecialchars($zone['zone_code']) ?>">
                                    <div class="stat-body">
                                        <div class="stat-value"><?= count($zone['subscribers']) ?></div>
                                        <div class="stat-label"><?= htmlspecialchars($zone['zone_code']) ?></div>
                                        <div class="d-flex gap-1 align-items-center justify-content-between mt-2 pt-2 border-top">
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary py-0 px-2 btn-zone-map"
                                                    data-zone-id="<?= $zone['zone_id'] !== null ? (int) $zone['zone_id'] : '' ?>"
                                                    data-zone="<?= htmlspecialchars($zone['zone_code']) ?>"
                                                    title="Show NAPs in this zone on map">
                                                <i class="bi bi-map"></i>
                                            </button>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-secondary py-0 px-2 los-blast"
                                                    data-zone="<?= htmlspecialchars($zone['zone_code']) ?>"
                                                    data-zone-id="<?= $zone['zone_id'] !== null ? (int) $zone['zone_id'] : '' ?>"
                                                    data-recipients="<?= htmlspecialchars(json_encode($zone['recipients'])) ?>"
                                                    <?= $lastBlastJson !== null ? 'data-last-blast="' . htmlspecialchars($lastBlastJson, ENT_QUOTES) . '"' : '' ?>
                                                    <?= !$canSms || $totalRecipients === 0 || !$smsGatewayConfigured ? 'disabled' : '' ?>
                                                    title="<?= !$canSms ? 'No SMS permission' : ($totalRecipients === 0 ? 'No valid phone numbers' : (!$smsGatewayConfigured ? 'SMS gateway not configured' : 'Blast SMS to this zone')) ?>">
                                                <i class="bi bi-chat-dots"></i>
                                            </button>
                                            <?php if ($canCreateTicket): ?>
                                                <a class="btn btn-sm btn-outline-danger py-0 px-2"
                                                   href="<?= BASE_URL ?>/pages/tickets/new.php?affected=<?= implode(',', $zoneSubIds) ?>&desc=<?= rawurlencode($zoneDesc) ?>"
                                                   title="Create a repair ticket for all LOS subscribers in this zone">
                                                    <i class="bi bi-tools"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-10 col-md-9">
                <div class="card">
            <div class="card-header">
                <span><i class="bi bi-exclamation-triangle me-1"></i> LOS Subscribers</span>
                <?php if (count($losSubscribers) > 0): ?>
                    <span class="badge bg-danger ms-1"><?= count($losSubscribers) ?> subscriber<?= count($losSubscribers) !== 1 ? 's' : '' ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="losTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Subscriber</th>
                                <th>Zone</th>
                                <th>OLT</th>
                                <th>PON / ONU</th>
                                <th>ONT Serial</th>
                                <th>Reason</th>
                                <th>Last Change</th>
                                <th>SMS</th>
                                <?php if ($canCreateTicket): ?>
                                    <th style="width: 100px;">Ticket</th>
                                <?php endif; ?>
                                <th style="width: 110px;">Locate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($losSubscribers as $i => $sub): ?>
                                <tr data-zone="<?= htmlspecialchars($sub['zone_code']) ?>">
                                    <td></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $sub['subscriber_id'] ?>"><?= htmlspecialchars($sub['name']) ?></a>
                                    </td>
                                    <td><span class="badge text-bg-light border"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($sub['zone_code']) ?></span></td>
                                    <td>
                                        <?= htmlspecialchars($sub['olt_model']) ?>
                                        <?php if ($sub['olt_ip'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($sub['olt_ip']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $sub['pon_port'] ?> / <?= $sub['onu_index'] ?></td>
                                    <td><?= $sub['ont_serial'] !== '' ? htmlspecialchars($sub['ont_serial']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td>
                                        <?php if ($sub['state'] === 'offline_los'): ?>
                                            <span class="badge text-bg-danger">Onu Los</span>
                                        <?php elseif ($sub['deregist_reason'] !== ''): ?>
                                            <span class="badge text-bg-danger"><?= htmlspecialchars($sub['deregist_reason']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted-c">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($sub['last_change']) ?></td>
                                    <td>
                                        <?php $smsSentAt = $subscriberSmsStatus[$sub['subscriber_id']] ?? null; ?>
                                        <?php if ($smsSentAt !== null): ?>
                                            <span class="badge text-bg-success" title="SMS sent <?= htmlspecialchars($smsSentAt) ?>"><i class="bi bi-check-lg me-1"></i>Sent</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-light border text-muted-c">No SMS</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canCreateTicket): ?>
                                        <td>
                                            <?php $subDesc = 'Repair - LOS for ' . $sub['name'] . ' (ONT ' . $sub['ont_serial'] . ', PON ' . $sub['pon_port'] . '/' . $sub['onu_index'] . ')'; ?>
                                            <a class="btn btn-sm btn-outline-danger btn-sm d-inline-flex align-items-center gap-1"
                                               href="<?= BASE_URL ?>/pages/tickets/new.php?affected=<?= (int) $sub['subscriber_id'] ?>&desc=<?= rawurlencode($subDesc) ?>"
                                               title="Create a repair ticket for this subscriber">
                                                <i class="bi bi-tools"></i> Ticket
                                            </a>
                                        </td>
                                    <?php endif; ?>
                                    <td>
                                        <?php if ($sub['latitude'] !== null && $sub['longitude'] !== null): ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-primary btn-locate"
                                                    data-lat="<?= $sub['latitude'] ?>"
                                                    data-lng="<?= $sub['longitude'] ?>"
                                                    data-name="<?= htmlspecialchars($sub['name'], ENT_QUOTES) ?>"
                                                    data-subscriber="<?= (int) $sub['subscriber_id'] ?>"
                                                    title="Locate on map">
                                                <i class="bi bi-geo-alt-fill me-1"></i> Locate
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted-c small">No coords</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($losSubscribers) === 0): ?>
                                <tr><td colspan="<?= $canCreateTicket ? 11 : 10 ?>" class="text-center text-muted-c py-4">No LOS alarms mapped to subscribers.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<div class="modal fade" id="blastModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="blastForm">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-chat-dots me-1"></i>Blast SMS — <span id="blastZoneName" class="text-danger"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="blastLastSent" class="alert alert-warning py-2 small d-none"></div>
                <div class="mb-3">
                    <label class="form-label" for="blastRecipients">Recipients <span class="text-muted-c small">(one per line)</span></label>
                    <textarea class="form-control font-monospace" id="blastRecipients" rows="6" required></textarea>
                </div>
                <div class="mb-1">
                    <label class="form-label" for="blastTemplate">Use Template</label>
                    <select class="form-select" id="blastTemplate">
                        <option value="">— Select a template —</option>
                        <?php foreach ($smsTemplates as $t): ?>
                            <option value="<?= (int) $t['id'] ?>" data-body="<?= htmlspecialchars($t['body'], ENT_QUOTES) ?>"><?= htmlspecialchars($t['template_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-1 mt-3">
                    <label class="form-label" for="blastMessage">Message</label>
                    <textarea class="form-control" id="blastMessage" rows="4" maxlength="160" required></textarea>
                </div>
                <div class="d-flex justify-content-end">
                    <span class="text-muted-c small" id="blastCharCount">0 / 160</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-send me-1"></i>Send Blast</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="losMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="modal-title"><i class="bi bi-map me-1"></i> LOS Map by NAP</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="losMap"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="zoneMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header py-2">
                <span class="modal-title"><i class="bi bi-map me-1"></i> <span id="zoneMapTitle">Zone Map</span></span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div id="zoneNapMap" style="height: 60vh; width: 100%;"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.NX_LOS_NAPS = <?= json_encode($losNaps, JSON_UNESCAPED_UNICODE) ?>;
    window.NX_LOS_POINTS = <?= json_encode($losMapPoints, JSON_UNESCAPED_UNICODE) ?>;
    window.NX_LOS_SUMMARY = <?= json_encode($napLosCountMap) ?>;
    window.NX_ZONE_NAPS = <?= json_encode($zoneNapData, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="../../assets/js/los-map.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;

    $(function () {
        var hasRows = <?= count($losSubscribers) > 0 ? 'true' : 'false' ?>;
        var zoneFilter = '';

        $.fn.dataTable.ext.search.push(function (settings, searchData, dataIndex) {
            if (!zoneFilter) return true;
            var node = settings.aoData[dataIndex].nTr;
            return $(node).attr('data-zone') === zoneFilter;
        });

        if (hasRows) {
            var table = $("#losTable").DataTable({
                columnDefs: [{ orderable: false, targets: 0 }],
                order: [[1, "asc"]]
            });
            table.on("order.dt search.dt", function () {
                table.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                    cell.innerHTML = i + 1;
                });
            }).draw();

            $(".zone-tile").on("click", function () {
                var $tile = $(this);
                zoneFilter = $tile.data("zone") || '';
                $(".zone-tile").removeClass("active");
                $tile.addClass("active");
                table.draw();
            });
        }

        $("#refreshBtn").on("click", function () {
            location.reload();
        });

        $(document).on("click", ".btn-locate", function () {
            var $btn = $(this);
            var lat = parseFloat($btn.data("lat"));
            var lng = parseFloat($btn.data("lng"));
            if (isNaN(lat) || isNaN(lng)) {
                nxToast("warning", "No coordinates for this subscriber.");
                return;
            }
            if (window.NXLosMap && typeof window.NXLosMap.locate === "function") {
                window.NXLosMap.locate(String($btn.data("subscriber")));
            } else {
                nxToast("error", "Map is not ready. Please refresh the page.");
            }
        });

        var losMapModal = null;
        var pendingNapFocus = null;
        var losMapFirstOpen = true;

        function openLosMap(napId) {
            pendingNapFocus = napId || null;
            if (losMapModal === null) {
                losMapModal = new bootstrap.Modal(document.getElementById("losMapModal"));
            }
            losMapModal.show();
        }

        $("#openMapBtn").on("click", function () {
            openLosMap();
        });

        $("#losMapModal").on("shown.bs.modal", function () {
            if (window.NXLosMap && typeof window.NXLosMap.resize === "function") {
                window.NXLosMap.resize(losMapFirstOpen);
            }
            losMapFirstOpen = false;
            setTimeout(function () {
                if (pendingNapFocus && window.NXLosMap && typeof window.NXLosMap.focusNap === "function") {
                    window.NXLosMap.focusNap(pendingNapFocus);
                }
                pendingNapFocus = null;
            }, 350);
        });

        $(document).on("click", ".btn-view-nap", function () {
            openLosMap(String($(this).data("nap-id")));
        });

        function nxToast(icon, title) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
        }

        var blastModal = new bootstrap.Modal(document.getElementById("blastModal"));

        var blastZoneName = '';
        var blastZoneId = '';
        var lastBlastInfo = null;

        $(".los-blast").on("click", function () {
            var $btn = $(this);
            blastZoneName = $btn.data("zone");
            blastZoneId = $btn.data("zone-id") || '';
            lastBlastInfo = $btn.data("last-blast") || null;
            $("#blastZoneName").text(blastZoneName);
            $("#blastRecipients").val($btn.data("recipients").join("\n"));
            $("#blastTemplate").val("");
            $("#blastMessage").val("");
            $("#blastCharCount").text("0 / 160");

            var $lastSent = $("#blastLastSent");
            if (lastBlastInfo) {
                var msg = "A blast was already sent to this zone on <strong>" + (lastBlastInfo.sent_at || "") + "</strong>";
                if (lastBlastInfo.sent_by) {
                    msg += " by <strong>" + lastBlastInfo.sent_by + "</strong>";
                }
                $lastSent.removeClass("d-none").html(msg + ".");
            } else {
                $lastSent.addClass("d-none").html("");
            }

            blastModal.show();
        });

        $("#blastTemplate").on("change", function () {
            $("#blastMessage").val($(this).find("option:selected").data("body") || "").trigger("input");
        });

        $("#blastMessage").on("input", function () {
            $("#blastCharCount").text($(this).val().length + " / 160");
        });

        function doBlastSend() {
            var recipients = $("#blastRecipients").val().trim();
            var message = $("#blastMessage").val().trim();

            if (recipients === "") {
                nxToast("error", "Recipients are required.");
                return;
            }
            if (message === "") {
                nxToast("error", "Message is required.");
                return;
            }

            $.ajax({
                url: BASE_URL + "/ajax/sms-gateway/send.php",
                method: "POST",
                dataType: "json",
                headers: { "X-Requested-With": "XMLHttpRequest" },
                data: {
                    csrf_token: window.NX_CSRF,
                    recipients: recipients,
                    message: message,
                    blast_zone: blastZoneName,
                    blast_zone_id: blastZoneId
                },
                beforeSend: function () {
                    $("#blastForm button[type=submit]").prop("disabled", true);
                },
                success: function (res) {
                    if (res.success) {
                        nxToast("success", res.message);
                        blastModal.hide();
                    } else {
                        nxToast("error", res.message);
                    }
                },
                error: function () {
                    nxToast("error", "Request failed. Please try again.");
                },
                complete: function () {
                    $("#blastForm button[type=submit]").prop("disabled", false);
                }
            });
        }

        $("#blastForm").off("submit").on("submit", function (e) {
            e.preventDefault();

            if (lastBlastInfo) {
                var html = "A blast was already sent to this zone on <strong>" + (lastBlastInfo.sent_at || "") + "</strong>";
                if (lastBlastInfo.sent_by) {
                    html += " by <strong>" + lastBlastInfo.sent_by + "</strong>";
                }
                html += ".<br><br>Send another blast anyway?";

                Swal.fire({
                    title: "Blast already sent?",
                    html: html,
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonColor: "#dc2626",
                    confirmButtonText: "Yes, send again",
                    cancelButtonText: "Cancel"
                }).then(function (result) {
                    if (result.isConfirmed) {
                        doBlastSend();
                    }
                });
                return;
            }

            doBlastSend();
        });

        var zoneMapModal = null;
        var zoneMap = null;
        var zoneMapLayer = null;
        var linkColors = { online: '#16a34a', offline_po: '#9ca3af', offline_los: '#dc2626', wait_auth: '#d97706', offline_unknown: '#f97316' };

        function renderZoneMap(zoneId, zoneCode) {
            var naps = (window.NX_ZONE_NAPS || {})[zoneId] || [];
            if (naps.length === 0) {
                nxToast("info", "No NAPs with GPS coordinates found in Zone " + zoneCode + ".");
                return;
            }
            $("#zoneMapTitle").text("Zone " + zoneCode + " \u2014 NAPs");
            if (zoneMapModal === null) {
                zoneMapModal = new bootstrap.Modal(document.getElementById("zoneMapModal"));
            }
            zoneMapModal.show();

            setTimeout(function () {
                if (zoneMap === null) {
                    zoneMap = L.map("zoneNapMap");
                    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(zoneMap);
                }
                if (zoneMapLayer) {
                    zoneMapLayer.remove();
                }
                zoneMapLayer = L.layerGroup().addTo(zoneMap);

                var bounds = [];
                naps.forEach(function (nap) {
                    var napLat = parseFloat(nap.latitude);
                    var napLng = parseFloat(nap.longitude);
                    if (isNaN(napLat) || isNaN(napLng)) return;

                    var active = nap.is_active;
                    var lineColor = nap.line_color || "#2563eb";
                    var markerColor = active ? "#2563eb" : "#dc2626";
                    var subCount = nap.subscribers ? nap.subscribers.length : 0;

                    var napPopup =
                        '<div style="font-family:Inter,sans-serif;font-size:0.85rem;max-width:280px;">' +
                        '<div style="font-weight:700;font-size:0.95rem;margin-bottom:4px;">' + escHtml(nap.name) + '</div>' +
                        '<div><strong>Type:</strong> ' + escHtml(nap.type) + '</div>' +
                        (nap.parent_name ? '<div><strong>Parent:</strong> ' + escHtml(nap.parent_name) + '</div>' : '') +
                        '<div><strong>Coverage:</strong> ' + (nap.coverage_m ? nap.coverage_m + ' m' : '\u2014') + '</div>' +
                        '<div><strong>Status:</strong> <span class="badge bg-' + (active ? 'success' : 'secondary') + '">' + (active ? 'Active' : 'Inactive') + '</span></div>' +
                        '<div><strong>Coords:</strong> ' + napLat.toFixed(6) + ', ' + napLng.toFixed(6) + '</div>' +
                        '<div style="margin-top:4px;"><strong>Subscribers:</strong> ' + subCount + '</div>' +
                        '</div>';

                    var napMarker = L.circleMarker([napLat, napLng], {
                        radius: 10,
                        color: "#fff",
                        weight: 2.5,
                        fillColor: markerColor,
                        fillOpacity: active ? 0.9 : 0.4
                    }).bindPopup(napPopup, { minWidth: 200 }).addTo(zoneMapLayer);

                    var pLat = parseFloat(nap.parent_latitude);
                    var pLng = parseFloat(nap.parent_longitude);
                    if (nap.parent_name && !isNaN(pLat) && !isNaN(pLng)) {
                        L.polyline([[napLat, napLng], [pLat, pLng]], {
                            color: lineColor,
                            weight: 2.5,
                            opacity: active ? 0.85 : 0.4
                        }).addTo(zoneMapLayer);
                        bounds.push([pLat, pLng]);
                    }

                    var coverage = parseFloat(nap.coverage_m);
                    if (!isNaN(coverage) && coverage > 0) {
                        L.circle([napLat, napLng], {
                            radius: coverage,
                            color: markerColor,
                            weight: 1,
                            fillColor: markerColor,
                            fillOpacity: active ? 0.08 : 0.04
                        }).addTo(zoneMapLayer);
                    }

                    bounds.push([napLat, napLng]);

                    if (nap.subscribers && nap.subscribers.length > 0) {
                        nap.subscribers.forEach(function (sub) {
                            var subLat = parseFloat(sub.latitude);
                            var subLng = parseFloat(sub.longitude);
                            if (isNaN(subLat) || isNaN(subLng)) return;

                            var stateLabel = sub.link_state || '';
                            var dotColor = linkColors[stateLabel] || '#6b7280';

                            var subPopup =
                                '<div style="font-family:Inter,sans-serif;font-size:0.85rem;max-width:250px;">' +
                                '<div style="font-weight:600;margin-bottom:3px;">' +
                                '<a href="' + BASE_URL + '/pages/subscribers/view.php?id=' + sub.id + '" target="_blank" style="text-decoration:none;color:#1d4ed8;">' + escHtml(sub.name) + '</a>' +
                                '</div>' +
                                (sub.port_number ? '<div><strong>Port:</strong> ' + escHtml(sub.port_number) + '</div>' : '') +
                                '<div><strong>NAP:</strong> ' + escHtml(nap.name) + '</div>' +
                                '<div><strong>Status:</strong> <span class="badge" style="background:' + dotColor + ';color:#fff;">' + escHtml(stateLabel || sub.status) + '</span></div>' +
                                '</div>';

                            L.circleMarker([subLat, subLng], {
                                radius: 5,
                                color: "#fff",
                                weight: 1.5,
                                fillColor: dotColor,
                                fillOpacity: 0.9
                            }).bindPopup(subPopup, { minWidth: 180 }).addTo(zoneMapLayer);

                            L.polyline([[subLat, subLng], [napLat, napLng]], {
                                color: dotColor,
                                weight: 1.5,
                                opacity: 0.7,
                                dashArray: '4,4'
                            }).addTo(zoneMapLayer);

                            bounds.push([subLat, subLng]);
                        });
                    }
                });

                setTimeout(function () {
                    zoneMap.invalidateSize();
                    if (bounds.length > 1) {
                        zoneMap.fitBounds(bounds, { padding: [40, 40] });
                    } else if (bounds.length === 1) {
                        zoneMap.setView(bounds[0], 14);
                    }
                }, 200);
            }, 300);
        }

        function escHtml(str) {
            if (str === null || str === undefined) return "";
            return String(str).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        $(document).on("click", ".btn-zone-map", function () {
            var zoneId = String($(this).data("zone-id"));
            var zoneCode = String($(this).data("zone"));
            if (!zoneId) {
                nxToast("info", "Zone not assigned.");
                return;
            }
            renderZoneMap(zoneId, zoneCode);
        });

        setTimeout(function () {
            location.reload();
        }, 60000);
    });
</script>
</body>
</html>