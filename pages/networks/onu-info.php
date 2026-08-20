<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/onu_config.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');
$canViewSubscriber = auth_can('subscribers.view');
$canTag = auth_can('subscribers.manage');

$oltId = (int) ($_GET['olt_id'] ?? 0);
$ponPort = (int) ($_GET['pon_port'] ?? 0);
$onuIndex = (int) ($_GET['onu_index'] ?? 0);
$ontSerial = trim((string) ($_GET['ont_serial'] ?? ''));

if ($oltId <= 0 || ($ontSerial === '' && ($ponPort <= 0 || $onuIndex <= 0))) {
    http_response_code(400);
    exit('Invalid OLT / PON / ONU reference.');
}

if ($ontSerial !== '') {
    $onu = db_fetch_one(
        'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip, o.note AS olt_note, o.board_index AS olt_board
         FROM onu_link_status ol
         JOIN olt_devices o ON o.id = ol.olt_id
         WHERE ol.olt_id = :olt AND ol.ont_serial = :serial
         ORDER BY ol.last_seen DESC, ol.id DESC LIMIT 1',
        ['olt' => $oltId, 'serial' => strtoupper($ontSerial)]
    );
} else {
    $onu = db_fetch_one(
        'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip, o.note AS olt_note, o.board_index AS olt_board
         FROM onu_link_status ol
         JOIN olt_devices o ON o.id = ol.olt_id
         WHERE ol.olt_id = :olt AND ol.pon_port = :pon AND ol.onu_index = :onu',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );
}

if ($onu === null) {
    http_response_code(404);
    exit('ONU not found on this OLT. It may have been removed from the device; re-poll to refresh the ONU list.');
}

// Resolve to the ONU's CURRENT slot: the PON port / ONU index can change when
// an ONU is deleted from the OLT and re-added, but the serial is fixed.
$ponPort = (int) $onu['pon_port'];
$onuIndex = (int) $onu['onu_index'];
$ontSerial = (string) ($onu['ont_serial'] ?? '');

$mapping = db_fetch_one(
    'SELECT so.*, s.first_name, s.middle_name, s.last_name, s.suffix, s.phone, s.status,
            s.house_no, s.street, s.subdivision, s.barangay, s.city, s.province,
            z.zone_code, p.name AS plan_name, n.name AS node_name
     FROM subscriber_onu so
     JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN zones z ON z.id = s.zone_id AND z.deleted_at IS NULL
     LEFT JOIN internet_plans p ON p.id = s.plan_id
     LEFT JOIN nodes n ON n.id = s.node_id
     WHERE so.olt_id = :olt
       AND ((:serial IS NOT NULL AND so.ont_serial = :serial)
            OR (so.pon_port = :pon AND so.onu_index = :onu))
     ORDER BY (:serial IS NOT NULL AND so.ont_serial = :serial) DESC
     LIMIT 1',
    ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex, 'serial' => $ontSerial]
);

$config = onu_get_config($oltId, $ponPort, $onuIndex);

$subscriber = $mapping !== null ? subscriber_full_name($mapping) : '';
$subAddress = $mapping !== null
    ? trim(implode(', ', array_filter([
        trim(($mapping['house_no'] ?? '') . ' ' . ($mapping['street'] ?? '')),
        $mapping['subdivision'] ?? '',
        $mapping['barangay'] ?? '',
        $mapping['city'] ?? '',
        $mapping['province'] ?? '',
    ], fn($v) => $v !== '')))
    : '';
$subContact = $mapping !== null ? (string) ($mapping['phone'] ?? '') : '';

$pageTitle = 'ONU Information';
$activePage = 'monitoring';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONU Information - <?= htmlspecialchars(company_name()) ?></title>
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
            <div>
                <a class="btn btn-sm btn-outline-secondary me-2" href="<?= BASE_URL ?>/pages/main/monitoring.php">
                    <i class="bi bi-arrow-left me-1"></i> Monitoring
                </a>
                <span class="text-muted-c small">OLT <?= htmlspecialchars($onu['olt_model']) ?> — PON <?= (int) $onu['pon_port'] ?> / ONU <?= (int) $onu['onu_index'] ?></span>
            </div>
            <?php if ($canManage): ?>
                <button class="btn btn-primary" id="pushConfigBtn">
                    <i class="bi bi-cloud-upload me-1"></i> Push Configuration
                </button>
            <?php endif; ?>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <span><i class="bi bi-hdd-stack-fill me-1"></i> ONU Information</span>
                <span class="badge ms-1" style="background-color: <?= olt_state_color((string) $onu['state']) ?>;"><?= htmlspecialchars(olt_state_label((string) $onu['state'])) ?></span>
                <?php if (!empty($config['last_pushed_at'])): ?>
                    <span class="text-muted-c small ms-2">Last pushed: <?= htmlspecialchars($config['last_pushed_at']) ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h6 class="text-muted-c text-uppercase mb-3">ONU Identity</h6>
                        <dl class="row mb-0 info-grid">
                            <dt class="col-sm-5">OLT</dt>
                            <dd class="col-sm-7"><?= htmlspecialchars($onu['olt_model']) ?> <span class="text-muted-c small">(<?= htmlspecialchars($onu['olt_ip']) ?>)</span></dd>

                            <dt class="col-sm-5">Board</dt>
                            <dd class="col-sm-7"><?= (int) $onu['olt_board'] ?></dd>

                            <dt class="col-sm-5">Port</dt>
                            <dd class="col-sm-7"><?= (int) $onu['pon_port'] ?></dd>

                            <dt class="col-sm-5">ONU</dt>
                            <dd class="col-sm-7">gpon-onu_1/<?= (int) $onu['olt_board'] ?>/<?= (int) $onu['pon_port'] ?>/<?= (int) $onu['onu_index'] ?>:<?= (int) $onu['onu_index'] ?></dd>

                            <dt class="col-sm-5">GPON channel</dt>
                            <dd class="col-sm-7">GPON</dd>

                            <dt class="col-sm-5">SN</dt>
                            <dd class="col-sm-7"><code><?= htmlspecialchars((string) ($onu['ont_serial'] ?? '—')) ?></code></dd>

                            <dt class="col-sm-5">ONU external ID</dt>
                            <dd class="col-sm-7"><code><?= htmlspecialchars((string) ($onu['ont_serial'] ?? '—')) ?></code></dd>

                            <dt class="col-sm-5">ONU type</dt>
                            <dd class="col-sm-7"><?= $config['onu_type'] !== null ? htmlspecialchars($config['onu_type']) : '<span class="text-muted-c">—</span>' ?></dd>

                            <dt class="col-sm-5">Configuration Preset</dt>
                            <dd class="col-sm-7">
                                <?php if ($canManage): ?>
                                    <input type="text" class="form-control form-control-sm cfg-input" id="cfgPreset" value="<?= htmlspecialchars((string) ($config['config_preset'] ?? '')) ?>" placeholder="None">
                                <?php else: ?>
                                    <?= $config['config_preset'] !== null ? htmlspecialchars($config['config_preset']) : '<span class="text-muted-c">None</span>' ?>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-5">Authorization date</dt>
                            <dd class="col-sm-7"><?= $mapping !== null && $mapping['authorized_at'] !== null ? htmlspecialchars($mapping['authorized_at']) : '<span class="text-muted-c">—</span>' ?></dd>
                        </dl>
                    </div>
                    <div class="col-lg-6">
                        <h6 class="text-muted-c text-uppercase mb-3">Subscriber
                            <?php if ($mapping !== null && $canViewSubscriber): ?>
                                <a class="btn btn-sm btn-outline-primary ms-2" href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $mapping['subscriber_id'] ?>">
                                    <i class="bi bi-person-badge me-1"></i> View profile
                                </a>
                            <?php endif; ?>
                        </h6>
                        <?php if ($mapping === null && $canTag): ?>
                            <form class="map-onu-form mb-3" id="mapOnuForm">
                                <?= csrf_field() ?>
                                <input type="hidden" name="olt_id" id="mapOltId" value="<?= (int) $oltId ?>">
                                <input type="hidden" name="pon_port" id="mapPonPort" value="<?= (int) $ponPort ?>">
                                <input type="hidden" name="onu_index" id="mapOnuIndex" value="<?= (int) $onuIndex ?>">
                                <input type="hidden" name="subscriber_id" id="mapSubscriberId" value="">
                                <input type="hidden" name="ont_serial" id="mapOntSerial" value="<?= htmlspecialchars((string) ($onu['ont_serial'] ?? ''), ENT_QUOTES) ?>">
                                <label for="mapSubscriberSearch" class="form-label">Map this ONU to a subscriber</label>
                                <div class="input-group mb-2">
                                    <input type="text" class="form-control" id="mapSubscriberSearch" placeholder="Type subscriber name or account ID..." autocomplete="off">
                                    <button class="btn btn-outline-secondary" type="button" id="mapSubscriberClear" title="Clear search"><i class="bi bi-x-lg"></i></button>
                                </div>
                                <div class="table-responsive mb-2">
                                    <table class="table table-hover align-middle mb-0 w-100" id="mapSubscriberTable">
                                        <thead>
                                            <tr>
                                                <th style="width: 50px;">#</th>
                                                <th>Name</th>
                                                <th>Account ID</th>
                                                <th>PPPoE</th>
                                                <th>Status</th>
                                                <th style="width: 90px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                                <div class="form-text mb-2" id="mapSubscriberCurrent">Type to search for a subscriber.</div>
                            </form>
                        <?php endif; ?>
                        <dl class="row mb-0 info-grid">
                            <dt class="col-sm-5">Name</dt>
                            <dd class="col-sm-7">
                                <?php if ($mapping !== null): ?>
                                    <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $mapping['subscriber_id'] ?>"><?= htmlspecialchars($subscriber) ?></a>
                                <?php else: ?>
                                    <span class="text-muted-c">Unmapped</span>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-5">Zone</dt>
                            <dd class="col-sm-7"><?= $mapping !== null && $mapping['zone_code'] !== null ? htmlspecialchars($mapping['zone_code']) : '<span class="text-muted-c">None</span>' ?></dd>

                            <dt class="col-sm-5">Splitter</dt>
                            <dd class="col-sm-7"><?= $mapping !== null && $mapping['node_name'] !== null ? htmlspecialchars($mapping['node_name']) : '<span class="text-muted-c">None</span>' ?></dd>

                            <dt class="col-sm-5">Plan</dt>
                            <dd class="col-sm-7"><?= $mapping !== null && $mapping['plan_name'] !== null ? htmlspecialchars($mapping['plan_name']) : '<span class="text-muted-c">—</span>' ?></dd>

                            <dt class="col-sm-5">Address / comment</dt>
                            <dd class="col-sm-7"><?= $subAddress !== '' ? htmlspecialchars($subAddress) : '<span class="text-muted-c">None</span>' ?></dd>

                            <dt class="col-sm-5">Contact</dt>
                            <dd class="col-sm-7"><?= $subContact !== '' ? htmlspecialchars($subContact) : '<span class="text-muted-c">None</span>' ?></dd>

                            <dt class="col-sm-5">VLAN (mapped)</dt>
                            <dd class="col-sm-7"><?= $mapping !== null && $mapping['vlan'] !== null ? (int) $mapping['vlan'] : '<span class="text-muted-c">—</span>' ?></dd>

                            <dt class="col-sm-5">Subscriber status</dt>
                            <dd class="col-sm-7"><?= $mapping !== null ? htmlspecialchars(ucfirst($mapping['status'])) : '<span class="text-muted-c">—</span>' ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3" id="liveOltInfoCard">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-activity me-1"></i> Live OLT Info</span>
                <span class="text-muted-c small" id="liveOltInfoMeta">Fetching from OLT…</span>
            </div>
            <div class="card-body" id="liveOltInfoBody">
                <div class="text-center text-muted-c py-3" id="liveOltInfoLoading">
                    <span class="spinner-border spinner-border-sm me-2" role="status"></span> Contacting OLT…
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <ul class="nav nav-tabs onu-tabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabStatus" type="button" role="tab">Status</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabTraffic" type="button" role="tab">Traffic / Signal</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSpeed" type="button" role="tab">Speed profiles</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabEth" type="button" role="tab">Ethernet ports</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabWifi" type="button" role="tab">WiFi</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabCatv" type="button" role="tab">CATV</button>
                    </li>
                </ul>
                <div class="tab-content p-4">

                    <div class="tab-pane fade show active" id="tabStatus" role="tabpanel">
                        <dl class="row mb-0 info-grid">
                            <dt class="col-sm-4 col-md-3">Status</dt>
                            <dd class="col-sm-8 col-md-9">
                                <span class="badge" style="background-color: <?= olt_state_color((string) $onu['state']) ?>;"><?= htmlspecialchars(olt_state_label((string) $onu['state'])) ?></span>
                                <?php if ($onu['last_seen'] !== null): ?>
                                    <span class="text-muted-c small">(<?= htmlspecialchars($onu['last_seen']) ?>)</span>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-4 col-md-3">ONU/OLT Rx signal</dt>
                            <dd class="col-sm-8 col-md-9">
                                <?php if ($config['rx_signal'] !== null || $config['olt_rx_signal'] !== null): ?>
                                    <?= $config['rx_signal'] !== null ? htmlspecialchars((string) $config['rx_signal']) . ' dBm' : '—' ?>
                                    /
                                    <?= $config['olt_rx_signal'] !== null ? htmlspecialchars((string) $config['olt_rx_signal']) . ' dBm' : '—' ?>
                                    <?php if ($config['distance'] !== null): ?>(<?= (int) $config['distance'] ?>m)<?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted-c">Not available</span>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-4 col-md-3">TR069 Profile</dt>
                            <dd class="col-sm-8 col-md-9">
                                <?php if ($canManage): ?>
                                    <input type="text" class="form-control form-control-sm cfg-input" id="cfgTr069" value="<?= htmlspecialchars((string) ($config['tr069_profile'] ?? '')) ?>" placeholder="Inactive">
                                <?php else: ?>
                                    <?= $config['tr069_profile'] !== null ? htmlspecialchars($config['tr069_profile']) : '<span class="text-muted-c">Inactive</span>' ?>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-4 col-md-3">Mgmt IP</dt>
                            <dd class="col-sm-8 col-md-9">
                                <?php if ($canManage): ?>
                                    <input type="text" class="form-control form-control-sm cfg-input" id="cfgMgmtIp" value="<?= htmlspecialchars((string) ($config['mgmt_ip'] ?? '')) ?>" placeholder="Inactive">
                                <?php else: ?>
                                    <?= $config['mgmt_ip'] !== null ? '<code>' . htmlspecialchars($config['mgmt_ip']) . '</code>' : '<span class="text-muted-c">Inactive</span>' ?>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-4 col-md-3">Attached VLANs</dt>
                            <dd class="col-sm-8 col-md-9">
                                <?php if ($canManage): ?>
                                    <input type="number" class="form-control form-control-sm cfg-input" id="cfgVlan" min="1" max="4094" value="<?= $config['attached_vlan'] !== null ? (int) $config['attached_vlan'] : '' ?>" placeholder="500">
                                <?php else: ?>
                                    <?= $config['attached_vlan'] !== null ? (int) $config['attached_vlan'] : '<span class="text-muted-c">—</span>' ?>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-4 col-md-3">ONU mode</dt>
                            <dd class="col-sm-8 col-md-9">
                                <?php if ($canManage): ?>
                                    <select class="form-select form-select-sm cfg-input" id="cfgOnuMode">
                                        <option value="">— Select mode —</option>
                                        <option value="Router" <?= (($config['onu_mode'] ?? '') === 'Router') ? 'selected' : '' ?>>Router</option>
                                        <option value="Bridge" <?= (($config['onu_mode'] ?? '') === 'Bridge') ? 'selected' : '' ?>>Bridge</option>
                                    </select>
                                <?php else: ?>
                                    <?= ($config['onu_mode'] ?? null) !== null ? htmlspecialchars((string) $config['onu_mode']) : '<span class="text-muted-c">—</span>' ?>
                                <?php endif; ?>
                            </dd>

                            <dt class="col-sm-4 col-md-3">WAN setup</dt>
                            <dd class="col-sm-8 col-md-9">
                                <?php if ($canManage): ?>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <label class="form-label small text-muted-c mb-1">WAN mode</label>
                                            <select class="form-select form-select-sm cfg-input" id="cfgWanMode">
                                                <option value="">—</option>
                                                <option value="PPPoE" <?= (($config['wan_mode'] ?? '') === 'PPPoE') ? 'selected' : '' ?>>PPPoE</option>
                                                <option value="DHCP" <?= (($config['wan_mode'] ?? '') === 'DHCP') ? 'selected' : '' ?>>DHCP</option>
                                                <option value="Static" <?= (($config['wan_mode'] ?? '') === 'Static') ? 'selected' : '' ?>>Static</option>
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small text-muted-c mb-1">WAN VLAN</label>
                                            <input type="number" min="1" max="4094" class="form-control form-control-sm cfg-input" id="cfgWanVlan" value="<?= $config['wan_vlan'] !== null ? (int) $config['wan_vlan'] : '' ?>" placeholder="500">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small text-muted-c mb-1">PPPoE username</label>
                                            <input type="text" class="form-control form-control-sm cfg-input" id="cfgWanUsername" value="<?= htmlspecialchars((string) ($config['wan_username'] ?? '')) ?>" placeholder="username@isp">
                                        </div>
                                        <div class="col-6">
                                            <label class="form-label small text-muted-c mb-1">PPPoE password</label>
                                            <input type="password" class="form-control form-control-sm cfg-input" id="cfgWanPassword" value="<?= htmlspecialchars((string) ($config['wan_password'] ?? '')) ?>" placeholder="••••••••">
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <?php if (($config['wan_mode'] ?? null) !== null): ?>
                                        <?= htmlspecialchars((string) $config['wan_mode']) ?>
                                        <?php if (($config['wan_vlan'] ?? null) !== null): ?> / VLAN <?= (int) $config['wan_vlan'] ?><?php endif; ?>
                                        <?php if (($config['wan_username'] ?? null) !== null): ?> / <?= htmlspecialchars((string) $config['wan_username']) ?><?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted-c">Not configured</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </dd>
                        </dl>
                    </div>

                    <div class="tab-pane fade" id="tabTraffic" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <h6 class="text-muted-c text-uppercase mb-3">Traffic / Signal</h6>
                                <dl class="row mb-0 info-grid">
                                    <dt class="col-sm-6">1310nm OLT Rx for ONU</dt>
                                    <dd class="col-sm-6"><?= $config['olt_rx_signal'] !== null ? htmlspecialchars((string) $config['olt_rx_signal']) . ' dBm' : '<span class="text-muted-c">—</span>' ?></dd>

                                    <dt class="col-sm-6">ONU Rx signal</dt>
                                    <dd class="col-sm-6"><?= $config['rx_signal'] !== null ? htmlspecialchars((string) $config['rx_signal']) . ' dBm' : '<span class="text-muted-c">—</span>' ?></dd>

                                    <dt class="col-sm-6">Distance</dt>
                                    <dd class="col-sm-6"><?= $config['distance'] !== null ? (int) $config['distance'] . ' m' : '<span class="text-muted-c">—</span>' ?></dd>
                                </dl>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted-c text-uppercase mb-3">Signal Setup</h6>
                                <div class="row g-3">
                                    <div class="col-6">
                                        <label class="form-label">ONU Rx signal (dBm)</label>
                                        <input type="number" step="0.01" class="form-control form-control-sm cfg-input" id="cfgRxSignal" value="<?= $config['rx_signal'] !== null ? htmlspecialchars((string) $config['rx_signal']) : '' ?>">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">OLT Rx signal (dBm)</label>
                                        <input type="number" step="0.01" class="form-control form-control-sm cfg-input" id="cfgOltRxSignal" value="<?= $config['olt_rx_signal'] !== null ? htmlspecialchars((string) $config['olt_rx_signal']) : '' ?>">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label">Distance (m)</label>
                                        <input type="number" min="0" class="form-control form-control-sm cfg-input" id="cfgDistance" value="<?= $config['distance'] !== null ? (int) $config['distance'] : '' ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tabSpeed" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="text-muted-c small">Speed profiles / service ports</span>
                            <?php if ($canManage): ?>
                                <button class="btn btn-sm btn-outline-primary" id="addServicePortBtn"><i class="bi bi-plus-lg me-1"></i> Add service port</button>
                            <?php endif; ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 w-100" id="servicePortTable">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Service-port ID</th>
                                        <th>CVLAN</th>
                                        <th>User-VLAN</th>
                                        <th>Download</th>
                                        <th>Upload</th>
                                        <?php if ($canManage): ?><th style="width: 70px;">Remove</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($config['service_ports']) === 0): ?>
                                        <tr class="no-rows"><td colspan="<?= $canManage ? 7 : 6 ?>" class="text-center text-muted-c py-3">No service ports configured.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($config['service_ports'] as $i => $sp): ?>
                                        <tr>
                                            <td class="row-num"><?= $i + 1 ?></td>
                                            <td><input class="form-control form-control-sm svc-port-id" value="<?= htmlspecialchars((string) ($sp['service_port_id'] ?? '')) ?>" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td><input type="number" min="1" max="4094" class="form-control form-control-sm svc-cvlan" value="<?= $sp['cvlan'] !== null ? (int) $sp['cvlan'] : '' ?>" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td><input type="number" min="1" max="4094" class="form-control form-control-sm svc-user-vlan" value="<?= $sp['user_vlan'] !== null ? (int) $sp['user_vlan'] : '' ?>" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td><input class="form-control form-control-sm svc-download" value="<?= htmlspecialchars((string) ($sp['download'] ?? '')) ?>" placeholder="100M" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td><input class="form-control form-control-sm svc-upload" value="<?= htmlspecialchars((string) ($sp['upload'] ?? '')) ?>" placeholder="100M" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <?php if ($canManage): ?>
                                                <td class="text-center"><button class="icon-btn text-danger btn-remove-row" title="Remove"><i class="bi bi-trash"></i></button></td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tabEth" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="text-muted-c small">Ethernet ports</span>
                            <?php if ($canManage): ?>
                                <button class="btn btn-sm btn-outline-primary" id="addEthPortBtn"><i class="bi bi-plus-lg me-1"></i> Add ethernet port</button>
                            <?php endif; ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 w-100" id="ethPortTable">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Port</th>
                                        <th>Admin state</th>
                                        <th>Mode</th>
                                        <th>DHCP</th>
                                        <?php if ($canManage): ?><th style="width: 70px;">Remove</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($config['ethernet_ports']) === 0): ?>
                                        <tr class="no-rows"><td colspan="<?= $canManage ? 6 : 5 ?>" class="text-center text-muted-c py-3">No ethernet ports configured.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($config['ethernet_ports'] as $i => $ep): ?>
                                        <tr>
                                            <td class="row-num"><?= $i + 1 ?></td>
                                            <td><input class="form-control form-control-sm eth-port" value="<?= htmlspecialchars((string) ($ep['port_name'] ?? '')) ?>" placeholder="eth_0/1" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td>
                                                <select class="form-select form-select-sm eth-admin" <?= $canManage ? '' : 'disabled' ?>>
                                                    <option value="Enabled" <?= (($ep['admin_state'] ?? 'Enabled') === 'Enabled') ? 'selected' : '' ?>>Enabled</option>
                                                    <option value="Disabled" <?= (($ep['admin_state'] ?? '') === 'Disabled') ? 'selected' : '' ?>>Disabled</option>
                                                </select>
                                            </td>
                                            <td><input class="form-control form-control-sm eth-mode" value="<?= htmlspecialchars((string) ($ep['port_mode'] ?? '')) ?>" placeholder="LAN" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td><input class="form-control form-control-sm eth-dhcp" value="<?= htmlspecialchars((string) ($ep['dhcp'] ?? '')) ?>" placeholder="From ONU" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <?php if ($canManage): ?>
                                                <td class="text-center"><button class="icon-btn text-danger btn-remove-row" title="Remove"><i class="bi bi-trash"></i></button></td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tabWifi" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <span class="text-muted-c small">WiFi SSIDs</span>
                            <?php if ($canManage): ?>
                                <button class="btn btn-sm btn-outline-primary" id="addWifiBtn"><i class="bi bi-plus-lg me-1"></i> Add new SSID</button>
                            <?php endif; ?>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 w-100" id="wifiTable">
                                <thead>
                                    <tr>
                                        <th style="width: 50px;">#</th>
                                        <th>Band</th>
                                        <th>Port</th>
                                        <th>Admin state</th>
                                        <th>Mode</th>
                                        <th>SSID</th>
                                        <th>DHCP</th>
                                        <?php if ($canManage): ?><th style="width: 70px;">Remove</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($config['wifi_ssids']) === 0): ?>
                                        <tr class="no-rows"><td colspan="<?= $canManage ? 8 : 7 ?>" class="text-center text-muted-c py-3">No WiFi SSIDs configured.</td></tr>
                                    <?php endif; ?>
                                    <?php foreach ($config['wifi_ssids'] as $i => $wf): ?>
                                        <tr>
                                            <td class="row-num"><?= $i + 1 ?></td>
                                            <td>
                                                <select class="form-select form-select-sm wifi-band" <?= $canManage ? '' : 'disabled' ?>>
                                                    <option value="2.4 GHz" <?= (($wf['band'] ?? '') === '2.4 GHz') ? 'selected' : '' ?>>2.4 GHz</option>
                                                    <option value="5 GHz" <?= (($wf['band'] ?? '') === '5 GHz') ? 'selected' : '' ?>>5 GHz</option>
                                                </select>
                                            </td>
                                            <td><input class="form-control form-control-sm wifi-port" value="<?= htmlspecialchars((string) ($wf['port_name'] ?? '')) ?>" placeholder="wifi_0/1" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td>
                                                <select class="form-select form-select-sm wifi-admin" <?= $canManage ? '' : 'disabled' ?>>
                                                    <option value="Enabled" <?= (($wf['admin_state'] ?? 'Enabled') === 'Enabled') ? 'selected' : '' ?>>Enabled</option>
                                                    <option value="Disabled" <?= (($wf['admin_state'] ?? '') === 'Disabled') ? 'selected' : '' ?>>Disabled</option>
                                                </select>
                                            </td>
                                            <td><input class="form-control form-control-sm wifi-mode" value="<?= htmlspecialchars((string) ($wf['port_mode'] ?? '')) ?>" placeholder="LAN" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td><input class="form-control form-control-sm wifi-ssid" value="<?= htmlspecialchars((string) ($wf['ssid'] ?? '')) ?>" placeholder="SSID" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <td><input class="form-control form-control-sm wifi-dhcp" value="<?= htmlspecialchars((string) ($wf['dhcp'] ?? '')) ?>" placeholder="No control" <?= $canManage ? '' : 'disabled' ?>></td>
                                            <?php if ($canManage): ?>
                                                <td class="text-center"><button class="icon-btn text-danger btn-remove-row" title="Remove"><i class="bi bi-trash"></i></button></td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tabCatv" role="tabpanel">
                        <div class="text-center text-muted-c py-4"><i class="bi bi-tv me-1"></i> Not supported by ONU-Type</div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_OLT_ID = <?= (int) $oltId ?>;
    window.NX_PON_PORT = <?= (int) $ponPort ?>;
    window.NX_ONU_INDEX = <?= (int) $onuIndex ?>;
    window.NX_ONU_SERIAL = <?= json_encode($ontSerial) ?>;
    window.NX_CAN_MANAGE = <?= $canManage ? 'true' : 'false' ?>;
    window.NX_CAN_TAG = <?= $canTag ? 'true' : 'false' ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;

    $(function () {
        function nxToast(icon, title) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
        }

        function escapeHtml(str) {
            return String(str == null ? "" : str)
                .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        function escapeAttr(str) {
            return escapeHtml(str).replace(/`/g, "&#096;");
        }

        function removeRowBtn() {
            $(".btn-remove-row").off("click").on("click", function () {
                var $row = $(this).closest("tr");
                $row.remove();
                renumber();
            });
        }

        function renumber() {
            $(".row-num").each(function (i) {
                $(this).text(i + 1);
            });
        }

        function emptyRowTd($table) {
            var $tbody = $table.find("tbody");
            $tbody.find("tr.no-rows").remove();
        }

        function addServicePort() {
            var $tbody = $("#servicePortTable tbody");
            emptyRowTd($("#servicePortTable"));
            var cols = NX_CAN_MANAGE ? 7 : 6;
            var row = '<tr>';
            row += '<td class="row-num"></td>';
            row += '<td><input class="form-control form-control-sm svc-port-id" placeholder="1"></td>';
            row += '<td><input type="number" min="1" max="4094" class="form-control form-control-sm svc-cvlan" placeholder="CVLAN"></td>';
            row += '<td><input type="number" min="1" max="4094" class="form-control form-control-sm svc-user-vlan" placeholder="User VLAN"></td>';
            row += '<td><input class="form-control form-control-sm svc-download" placeholder="100M"></td>';
            row += '<td><input class="form-control form-control-sm svc-upload" placeholder="100M"></td>';
            if (NX_CAN_MANAGE) { row += '<td class="text-center"><button class="icon-btn text-danger btn-remove-row" title="Remove"><i class="bi bi-trash"></i></button></td>'; }
            row += '</tr>';
            $tbody.append(row);
            renumber();
            removeRowBtn();
        }

        function addEthPort() {
            var $tbody = $("#ethPortTable tbody");
            emptyRowTd($("#ethPortTable"));
            var row = '<tr>';
            row += '<td class="row-num"></td>';
            row += '<td><input class="form-control form-control-sm eth-port" placeholder="eth_0/1"></td>';
            row += '<td><select class="form-select form-select-sm eth-admin"><option value="Enabled" selected>Enabled</option><option value="Disabled">Disabled</option></select></td>';
            row += '<td><input class="form-control form-control-sm eth-mode" placeholder="LAN"></td>';
            row += '<td><input class="form-control form-control-sm eth-dhcp" placeholder="From ONU"></td>';
            if (NX_CAN_MANAGE) { row += '<td class="text-center"><button class="icon-btn text-danger btn-remove-row" title="Remove"><i class="bi bi-trash"></i></button></td>'; }
            row += '</tr>';
            $tbody.append(row);
            renumber();
            removeRowBtn();
        }

        function addWifi() {
            var $tbody = $("#wifiTable tbody");
            emptyRowTd($("#wifiTable"));
            var row = '<tr>';
            row += '<td class="row-num"></td>';
            row += '<td><select class="form-select form-select-sm wifi-band"><option value="2.4 GHz" selected>2.4 GHz</option><option value="5 GHz">5 GHz</option></select></td>';
            row += '<td><input class="form-control form-control-sm wifi-port" placeholder="wifi_0/1"></td>';
            row += '<td><select class="form-select form-select-sm wifi-admin"><option value="Enabled" selected>Enabled</option><option value="Disabled">Disabled</option></select></td>';
            row += '<td><input class="form-control form-control-sm wifi-mode" placeholder="LAN"></td>';
            row += '<td><input class="form-control form-control-sm wifi-ssid" placeholder="SSID"></td>';
            row += '<td><input class="form-control form-control-sm wifi-dhcp" placeholder="No control"></td>';
            if (NX_CAN_MANAGE) { row += '<td class="text-center"><button class="icon-btn text-danger btn-remove-row" title="Remove"><i class="bi bi-trash"></i></button></td>'; }
            row += '</tr>';
            $tbody.append(row);
            renumber();
            removeRowBtn();
        }

        removeRowBtn();

        if (window.NX_CAN_TAG && $("#mapOnuForm").length) {
            var mapDt = $("#mapSubscriberTable").DataTable({
                pageLength: 10,
                lengthChange: false,
                searching: false,
                ordering: false,
                info: false,
                paging: false,
                language: { emptyTable: "Type to search for a subscriber." }
            });

            var mapSearchTimer = null;

            function mapClearSearch() {
                clearTimeout(mapSearchTimer);
                $("#mapSubscriberSearch").val("");
                $("#mapSubscriberId").val("");
                $("#mapSubscriberCurrent").text("Type to search for a subscriber.");
                mapDt.clear().draw();
            }

            function mapLoadSubscribers(term) {
                $.getJSON(BASE_URL + "/ajax/subscribers/search.php", { term: term }, function (data) {
                    mapDt.clear();
                    (data || []).forEach(function (item) {
                        mapDt.row.add([
                            "",
                            '<a href="' + BASE_URL + "/pages/subscribers/view.php?id=" + item.id + '">' + escapeHtml(item.name) + "</a>",
                            escapeHtml(String(item.account_id)),
                            item.pppoe_username ? escapeHtml(item.pppoe_username) : '<span class="text-muted-c">—</span>',
                            item.status ? '<span class="badge ' + (item.status === "active" ? "bg-success" : "bg-warning text-dark") + '">' + escapeHtml(item.status) + "</span>" : '<span class="text-muted-c">—</span>',
                            '<button type="button" class="btn btn-sm btn-outline-primary btn-map-row" data-id="' + item.id + '" data-name="' + escapeAttr(item.name) + '"><i class="bi bi-person-plus me-1"></i>Map</button>'
                        ]);
                    });
                    mapDt.draw();
                    if (!data || data.length === 0) {
                        $("#mapSubscriberCurrent").text("No matching subscriber found.");
                    } else {
                        $("#mapSubscriberCurrent").text(data.length + " subscriber(s) found. Click Map to tag this ONU.");
                    }
                }).fail(function () {
                    $("#mapSubscriberCurrent").text("Search failed. Please try again.");
                });
            }

            $("#mapSubscriberTable tbody").on("click", ".btn-map-row", function () {
                var id = $(this).data("id");
                var name = $(this).data("name");
                $("#mapSubscriberId").val(id);
                $("#mapSubscriberCurrent").text("Selected: " + name);
                $("#mapOnuForm").submit();
            });

            $("#mapSubscriberSearch").on("input", function () {
                var term = $(this).val().trim();
                if (term === "") {
                    mapClearSearch();
                    return;
                }
                clearTimeout(mapSearchTimer);
                $("#mapSubscriberCurrent").text("Searching...");
                mapSearchTimer = setTimeout(function () {
                    mapLoadSubscribers(term);
                }, 350);
            });

            $("#mapSubscriberClear").on("click", mapClearSearch);

            $("#mapOnuForm").on("submit", function (e) {
                e.preventDefault();
                var $btn = $("#mapOnuForm button[type=submit]");
                if (!$("#mapSubscriberId").val()) {
                    nxToast("error", "Select a subscriber from the list.");
                    return;
                }
                $.ajax({
                    url: BASE_URL + "/ajax/networks/tag_onu.php",
                    method: "POST",
                    data: $(this).serialize(),
                    dataType: "json"
                })
                    .done(function (res) {
                        if (res && res.success) {
                            nxToast("success", res.message);
                            setTimeout(function () { location.reload(); }, 900);
                        } else {
                            nxToast("error", (res && res.message) || "Failed to map ONU.");
                        }
                    })
                    .fail(function () {
                        nxToast("error", "Map request failed. Please try again.");
                    });
            });
        }

        $("#addServicePortBtn").on("click", addServicePort);
        $("#addEthPortBtn").on("click", addEthPort);
        $("#addWifiBtn").on("click", addWifi);

        function collectRows($table, classes) {
            var out = [];
            $table.find("tbody tr:not(.no-rows)").each(function () {
                var row = {};
                classes.forEach(function (c) {
                    row[c.cls] = c.sel ? $(this).find(c.sel).val() : $(this).find("input." + c.cls).val();
                }, this);
                out.push(row);
            });
            return out;
        }

        function collectPayload() {
            var payload = {
                olt_id: NX_OLT_ID,
                pon_port: NX_PON_PORT,
                onu_index: NX_ONU_INDEX,
                onu_type: "",
                config_preset: $("#cfgPreset").val() || "",
                tr069_profile: $("#cfgTr069").val() || "",
                mgmt_ip: $("#cfgMgmtIp").val() || "",
                attached_vlan: $("#cfgVlan").val() || "",
                onu_mode: $("#cfgOnuMode").val() || "",
                wan_mode: $("#cfgWanMode").val() || "",
                wan_vlan: $("#cfgWanVlan").val() || "",
                wan_username: $("#cfgWanUsername").val() || "",
                wan_password: $("#cfgWanPassword").val() || "",
                rx_signal: $("#cfgRxSignal").val() || "",
                olt_rx_signal: $("#cfgOltRxSignal").val() || "",
                distance: $("#cfgDistance").val() || "",
                service_ports: [],
                ethernet_ports: [],
                wifi_ssids: []
            };

            $("#servicePortTable tbody tr:not(.no-rows)").each(function () {
                payload.service_ports.push({
                    service_port_id: $(this).find(".svc-port-id").val() || "",
                    cvlan: $(this).find(".svc-cvlan").val() || "",
                    user_vlan: $(this).find(".svc-user-vlan").val() || "",
                    download: $(this).find(".svc-download").val() || "",
                    upload: $(this).find(".svc-upload").val() || ""
                });
            });

            $("#ethPortTable tbody tr:not(.no-rows)").each(function () {
                payload.ethernet_ports.push({
                    port_name: $(this).find(".eth-port").val() || "",
                    admin_state: $(this).find(".eth-admin").val() || "Enabled",
                    port_mode: $(this).find(".eth-mode").val() || "",
                    dhcp: $(this).find(".eth-dhcp").val() || ""
                });
            });

            $("#wifiTable tbody tr:not(.no-rows)").each(function () {
                payload.wifi_ssids.push({
                    band: $(this).find(".wifi-band").val() || "",
                    port_name: $(this).find(".wifi-port").val() || "",
                    admin_state: $(this).find(".wifi-admin").val() || "Enabled",
                    port_mode: $(this).find(".wifi-mode").val() || "",
                    ssid: $(this).find(".wifi-ssid").val() || "",
                    dhcp: $(this).find(".wifi-dhcp").val() || ""
                });
            });

            return payload;
        }

        $("#pushConfigBtn").on("click", function () {
            var $btn = $(this);
            $btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/onu_config_push.php",
                method: "POST",
                dataType: "json",
                headers: { "X-Requested-With": "XMLHttpRequest", "X-CSRF-Token": window.NX_CSRF, "Content-Type": "application/json" },
                data: JSON.stringify(collectPayload()),
                success: function (res) {
                    if (res.success) {
                        nxToast("success", res.message);
                        setTimeout(function () { location.reload(); }, 900);
                    } else {
                        nxToast("error", res.message);
                    }
                },
                error: function () {
                    nxToast("error", "Push request failed. Please try again.");
                },
                complete: function () {
                    $btn.prop("disabled", false);
                }
            });
        });

        function renderLiveError(msg) {
            $("#liveOltInfoMeta").text("Unavailable");
            $("#liveOltInfoBody").html(
                '<div class="alert alert-warning mb-0 py-2 small"><i class="bi bi-exclamation-triangle me-1"></i> ' + escapeHtml(msg || "Live detail unavailable.") + '</div>'
            );
        }

        function renderDetailBlock(title, parsed, raw) {
            var $block = $('<div class="mb-3"></div>');
            $block.append('<h6 class="text-muted-c text-uppercase mb-2">' + escapeHtml(title) + '</h6>');
            if (parsed && parsed.fields && Object.keys(parsed.fields).length > 0) {
                var $dl = $('<dl class="row mb-1 info-grid"></dl>');
                Object.keys(parsed.fields).forEach(function (key) {
                    var val = parsed.fields[key];
                    $dl.append('<dt class="col-sm-4 col-md-3">' + escapeHtml(key) + '</dt>');
                    $dl.append('<dd class="col-sm-8 col-md-9">' + (val === "" ? '<span class="text-muted-c">—</span>' : escapeHtml(val)) + '</dd>');
                });
                $block.append($dl);
            } else {
                $block.append('<p class="text-muted-c small mb-1">No fields parsed — see raw output below.</p>');
            }
            $block.append(
                '<button type="button" class="btn btn-sm btn-link px-0 text-muted-c raw-toggle"><i class="bi bi-chevron-down me-1"></i> Raw output</button>' +
                '<pre class="bg-dark text-light rounded p-3 small raw-output d-none">' + escapeHtml(raw || "") + '</pre>'
            );
            return $block;
        }

        function renderLiveResult(res) {
            $("#liveOltInfoMeta").text("Fetched " + new Date().toLocaleTimeString());
            var $body = $("#liveOltInfoBody").empty();
            var $grid = $('<div class="row g-4"></div>');
            var $col1 = $('<div class="col-lg-6"></div>');
            var $col2 = $('<div class="col-lg-6"></div>');
            $col1.append(renderDetailBlock("Timestamp", res.time_stamp, res.time_stamp_raw));
            $col2.append(renderDetailBlock("Optical Info", res.optical_info, res.optical_info_raw));
            $grid.append($col1).append($col2);
            $body.append($grid);
            $body.on("click", ".raw-toggle", function () {
                var $pre = $(this).next("pre.raw-output");
                $pre.toggleClass("d-none");
                $(this).find("i").toggleClass("bi-chevron-down bi-chevron-up");
            });
        }

        function loadLiveOltInfo() {
            var serialQ = window.NX_ONU_SERIAL ? window.NX_ONU_SERIAL : "";
            $.ajax({
                url: "../../ajax/networks/onu_live_fetch.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF, olt_id: NX_OLT_ID, pon_port: NX_PON_PORT, onu_index: NX_ONU_INDEX, ont_serial: serialQ },
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        renderLiveResult(res);
                    } else {
                        renderLiveError(res && res.message);
                    }
                })
                .fail(function () {
                    renderLiveError("Could not reach the OLT. The device may be offline.");
                });
        }

        loadLiveOltInfo();
    });
</script>
</body>
</html>