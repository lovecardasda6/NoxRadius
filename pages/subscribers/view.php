<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/payments.php';

auth_require_permission('subscribers.view');

$id = (int) ($_GET['id'] ?? 0);

$s = db_fetch_one(
    'SELECT s.*, b.name AS branch_name, p.name AS plan_name, p.category AS plan_category,
            n.name AS node_name, n.type AS node_type,
            n.latitude AS node_latitude, n.longitude AS node_longitude,
            z.zone_code AS zone_name
     FROM subscribers s
     LEFT JOIN branches b ON b.id = s.branch_id AND b.deleted_at IS NULL
     LEFT JOIN internet_plans p ON p.id = s.plan_id
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     LEFT JOIN zones z ON z.id = s.zone_id AND z.deleted_at IS NULL
     WHERE s.id = :id AND s.deleted_at IS NULL',
    ['id' => $id]
);

if ($s === null) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Subscriber Profile';
$activePage = 'subscribers';

$profileTabs = ['personal', 'network', 'billing', 'monitoring', 'auth', 'tickets', 'documents', 'inventory', 'audit'];
$activeTab = (string) ($_GET['tab'] ?? 'personal');
if (!in_array($activeTab, $profileTabs, true)) {
    $activeTab = 'personal';
}

$fullName = subscriber_full_name($s);
$topbarName = $fullName;
$canManage = auth_can('subscribers.manage');
$ro = $canManage ? '' : ' readonly';
$dis = $canManage ? '' : ' disabled';
$accountId = 100000 + (int) $s['id'];
$gps = '';
if ($s['latitude'] !== null && $s['longitude'] !== null) {
    $gps = rtrim(rtrim((string) $s['latitude'], '0'), '.') . ', ' . rtrim(rtrim((string) $s['longitude'], '0'), '.');
}

$napGps = '';
if (($s['node_latitude'] ?? null) !== null && ($s['node_longitude'] ?? null) !== null) {
    $napGps = rtrim(rtrim((string) $s['node_latitude'], '0'), '.') . ', ' . rtrim(rtrim((string) $s['node_longitude'], '0'), '.');
}

$badge = match ($s['status']) {
    'active' => 'success',
    'suspended' => 'warning',
    'disconnected' => 'danger',
    default => 'secondary',
};

$mapHref = '';
if ($s['latitude'] !== null && $s['longitude'] !== null) {
    $mapHref = BASE_URL . '/pages/live-maps/index.php?focus_lat=' . rawurlencode((string) $s['latitude'])
        . '&focus_lng=' . rawurlencode((string) $s['longitude'])
        . '&focus_name=' . rawurlencode($fullName);
}

$timeline = db_fetch_all(
    'SELECT id, username, action, description, created_at
     FROM audit_logs
     WHERE module = "subscribers" AND description LIKE :p
     ORDER BY id DESC LIMIT 50',
    ['p' => '%' . $fullName . '%']
);

$planCategory = $s['plan_category'] ?? null;
if ($planCategory !== null && $planCategory !== '') {
    $plans = db_fetch_all(
        'SELECT id, name FROM internet_plans
         WHERE deleted_at IS NULL AND is_active = 1 AND category = :category
         ORDER BY name',
        ['category' => $planCategory]
    );
} else {
    $plans = db_fetch_all(
        'SELECT id, name FROM internet_plans
         WHERE deleted_at IS NULL AND is_active = 1
         ORDER BY name'
    );
}

if ($s['plan_id'] !== null) {
    $currentPlan = db_fetch_one(
        'SELECT id, name FROM internet_plans WHERE id = :id AND deleted_at IS NULL',
        ['id' => (int) $s['plan_id']]
    );
    if ($currentPlan !== null) {
        $hasCurrentPlan = false;
        foreach ($plans as $plan) {
            if ((int) $plan['id'] === (int) $currentPlan['id']) {
                $hasCurrentPlan = true;
                break;
            }
        }
        if (!$hasCurrentPlan) {
            $plans[] = $currentPlan;
            usort($plans, static fn (array $a, array $b): int => strcmp((string) $a['name'], (string) $b['name']));
        }
    }
}

$napNodes = db_fetch_all(
    'SELECT id, name, type FROM nodes
     WHERE deleted_at IS NULL AND type IN ("NAP", "Access Point")
     ORDER BY name'
);

$gpsFallbackNode = db_fetch_one(
    'SELECT latitude, longitude FROM nodes
     WHERE deleted_at IS NULL AND latitude IS NOT NULL AND longitude IS NOT NULL
     ORDER BY id LIMIT 1'
);

$nasList = db_fetch_all(
    'SELECT id, nasname, shortname FROM nas
     WHERE deleted_at IS NULL
     ORDER BY nasname'
);

$deviceProfiles = [];
$selectedNasId = (int) ($s['device_nas_id'] ?? 0);
$savedProfileId = (int) ($s['ppp_profile_id'] ?? 0);
$defaultProfileId = 0;
if ($selectedNasId > 0) {
    $deviceProfiles = db_fetch_all(
        'SELECT id, name FROM nas_ppp_profiles
         WHERE nas_id = :id AND deleted_at IS NULL
         ORDER BY name',
        ['id' => $selectedNasId]
    );
    if ($savedProfileId === 0) {
        $defaultProfile = db_fetch_one(
            'SELECT id FROM nas_ppp_profiles
             WHERE nas_id = :id AND name = "default" AND deleted_at IS NULL
             LIMIT 1',
            ['id' => $selectedNasId]
        );
        $defaultProfileId = $defaultProfile !== null ? (int) $defaultProfile['id'] : 0;
    }
}

require_once __DIR__ . '/../../helpers/olt.php';

$onu = db_fetch_one(
    'SELECT so.olt_id, so.pon_port, so.onu_index, so.ont_serial, o.model AS olt_model,
            ol.state AS link_state, ol.raw_state AS link_raw, ol.last_change AS link_changed
     FROM subscriber_onu so
     LEFT JOIN olt_devices o ON o.id = so.olt_id
     LEFT JOIN onu_link_status ol
            ON (
                (so.ont_serial IS NOT NULL
                 AND ol.ont_serial = so.ont_serial
                 AND ol.olt_id = so.olt_id
                 AND ol.id = (
                     SELECT ol2.id
                     FROM onu_link_status ol2
                     WHERE ol2.ont_serial = so.ont_serial
                       AND ol2.olt_id = so.olt_id
                     ORDER BY ol2.last_seen DESC, ol2.id DESC
                     LIMIT 1
                 ))
                OR (so.ont_serial IS NULL AND ol.olt_id = so.olt_id AND ol.pon_port = so.pon_port AND ol.onu_index = so.onu_index)
            )
     WHERE so.subscriber_id = :id',
    ['id' => $id]
);

$planReplyAttrs = [];
$planCheckAttrs = [];
if ($s['plan_id'] !== null) {
    $planReplyAttrs = db_fetch_all(
        'SELECT attribute_name, op, value
         FROM internet_plan_reply
         WHERE internet_plan_id = :id AND deleted_at IS NULL
         ORDER BY id',
        ['id' => (int) $s['plan_id']]
    );
    $planCheckAttrs = db_fetch_all(
        'SELECT attribute_name, op, value
         FROM internet_plan_check
         WHERE internet_plan_id = :id AND deleted_at IS NULL
         ORDER BY id',
        ['id' => (int) $s['plan_id']]
    );
}

$subReplyAttrs = db_fetch_all(
    'SELECT id, attribute_name, op, value, is_removed
     FROM subscriber_reply
     WHERE subscriber_id = :id AND deleted_at IS NULL
     ORDER BY id',
    ['id' => $id]
);

$subCheckAttrs = db_fetch_all(
    'SELECT id, attribute_name, op, value
     FROM subscriber_check
     WHERE subscriber_id = :id AND deleted_at IS NULL
     ORDER BY id',
    ['id' => $id]
);

$removedPlanAttrs = [];
foreach ($subReplyAttrs as $sr) {
    if ((int) $sr['is_removed'] === 1) {
        $removedPlanAttrs[] = $sr['attribute_name'];
    }
}
$activeTickets = db_fetch_all(
    'SELECT t.*
     FROM tickets t
     WHERE t.subscriber_id = :id AND t.deleted_at IS NULL AND t.status NOT IN ("resolved", "closed")
     ORDER BY FIELD(t.priority, "urgent", "high", "medium", "low"), t.created_at DESC',
    ['id' => $id]
);

$allTickets = db_fetch_all(
    'SELECT t.*
     FROM tickets t
     WHERE t.subscriber_id = :id AND t.deleted_at IS NULL
     ORDER BY t.created_at DESC',
    ['id' => $id]
);

$logouts = db_fetch_all(
    'SELECT acctstoptime, acctstarttime, acctsessiontime, acctterminatecause
     FROM radacct
     WHERE username = :u AND acctstoptime IS NOT NULL
     ORDER BY acctstoptime DESC',
    ['u' => $s['pppoe_username']]
);

$authLog = db_fetch_all(
    'SELECT id, username, reply, authdate, class
     FROM radpostauth
     WHERE username = :u AND deleted_at IS NULL
     ORDER BY id DESC
     LIMIT 100',
    ['u' => $s['pppoe_username']]
);

$zones = db_fetch_all('SELECT id, zone_code FROM zones WHERE deleted_at IS NULL ORDER BY zone_code');

$billingPayments = db_fetch_all(
    'SELECT t.id, t.amount, t.date_time, t.payment_mode,
            t.notes, t.status, t.source, t.is_remitted, t.or_number,
            tmi.payment_reference, tmi.provider,
            u.full_name AS paid_to_name
     FROM transactions t
     LEFT JOIN transaction_mode_information tmi ON tmi.transaction_id = t.id
     LEFT JOIN users u ON u.id = t.collector_id AND u.deleted_at IS NULL
     WHERE t.subscriber_id = :id AND t.deleted_at IS NULL
     ORDER BY t.date_time DESC',
    ['id' => $id]
);

$billingPlan = db_fetch_one(
    'SELECT p.name AS plan_name, p.speed AS plan_speed, p.monthly_fee,
            p.category AS plan_category
     FROM internet_plans p
     WHERE p.id = :plan_id AND p.deleted_at IS NULL',
    ['plan_id' => (int) ($s['plan_id'] ?? 0)]
);

$billingExpiration = (string) ($s['expiration_date'] ?? '');
$billingExpForCalc = $billingExpiration !== '' ? $billingExpiration : date('Y-m-d H:i:s');
$billingMonthlyFee = $billingPlan !== null ? round((float) $billingPlan['monthly_fee'], 2) : 0;

$billingPeriodRow = db_fetch_one(
    'SELECT MIN(date_time) AS period_start
     FROM transactions
     WHERE subscriber_id = :id AND deleted_at IS NULL
       AND DATE(date_time) >= DATE_SUB(:exp, INTERVAL 1 MONTH)',
    ['id' => $id, 'exp' => $billingExpForCalc]
);

$billingPeriodStart = $billingPeriodRow !== null && $billingPeriodRow['period_start'] !== null
    ? (string) $billingPeriodRow['period_start']
    : date('Y-m-d H:i:s', strtotime($billingExpForCalc . ' -1 month'));

$billingTotalPaid = (float) db_fetch_one(
    'SELECT COALESCE(SUM(amount), 0) AS total
     FROM transactions
     WHERE subscriber_id = :id AND deleted_at IS NULL
       AND date_time >= :period_start',
    ['id' => $id, 'period_start' => $billingPeriodStart]
)['total'];

$billingTotalPaid = round($billingTotalPaid, 2);
$billingBalance = round($billingMonthlyFee - $billingTotalPaid, 2);
$billingIsPaid = $billingBalance <= 0;

$billingStartDate = !empty($s['billing_start_date']) ? (string) $s['billing_start_date'] : null;
$billingDayOfMonth = !empty($s['billing_day_of_month']) ? (int) $s['billing_day_of_month'] : null;
$billingDayOrdinal = static function (int $day): string {
    $suffix = 'th';
    if ($day % 100 < 11 || $day % 100 > 13) {
        $suffix = match ($day % 10) {
            1 => 'st',
            2 => 'nd',
            3 => 'rd',
            default => 'th',
        };
    }
    return $day . $suffix;
};
$billingNextDate = null;
if ($billingDayOfMonth !== null) {
    $billingToday = new DateTimeImmutable('today');
    $billingMakeDate = static function (DateTimeImmutable $monthStart) use ($billingDayOfMonth): DateTimeImmutable {
        $day = min($billingDayOfMonth, (int) $monthStart->format('t'));
        return $monthStart->setDate((int) $monthStart->format('Y'), (int) $monthStart->format('m'), $day);
    };
    $billingFirstOfMonth = $billingToday->modify('first day of this month');
    $billingCandidate = $billingMakeDate($billingFirstOfMonth);
    if ($billingCandidate < $billingToday) {
        $billingCandidate = $billingMakeDate($billingFirstOfMonth->modify('+1 month'));
    }
    if ($billingStartDate !== null) {
        $billingStart = DateTimeImmutable::createFromFormat('Y-m-d', $billingStartDate);
        if ($billingStart !== false && $billingCandidate < $billingStart) {
            $billingCandidate = $billingStart;
        }
    }
    $billingNextDate = $billingCandidate->format('Y-m-d');
} elseif ($billingStartDate !== null) {
    $billingNextDate = $billingStartDate;
}

$h = function (mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$row = function (string $label, string $value): string {
    $value = $value === '' ? '—' : $value;
    return '<div class="col-md-4 mb-3">
                <div class="text-muted-c small text-uppercase">' . htmlspecialchars($label) . '</div>
                <div class="fw-medium">' . $value . '</div>
            </div>';
};
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($fullName) ?> - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <?php if ($canManage): ?>
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <?php endif; ?>
    <style>
        @keyframes spin { to { transform: rotate(360deg); } }
        .spin { display: inline-block; animation: spin 0.7s linear infinite; }
        #gpsPinMap { height: 420px; width: 100%; z-index: 1; border-radius: 6px; }
        .gps-pin-marker-div { background: transparent; border: none; }
        .gps-pin-marker-div i { font-size: 34px; line-height: 34px; color: #dc2626; text-shadow: 0 2px 4px rgba(0,0,0,.45); }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Subscriber profile</span>
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Subscribers
            </a>
        </div>

        <div class="row g-3">
            <div class="col-3">
                <div class="row g-3">
                    <div class="col-12">

        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3 pb-3 border-bottom">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3">
                        <i class="bi bi-person-fill fs-4 text-primary"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h4 class="mb-0"><?= htmlspecialchars($fullName) ?></h4>
                            <span class="badge bg-<?= $badge ?>"><?= htmlspecialchars(strtoupper($s['status'])) ?></span>
                        </div>
                        <div class="text-muted-c small">Account ID: <?= $accountId ?></div>
                    </div>
                </div>
                <div class="profile-stats">
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">Client Type</div>
                                <div class="fw-semibold"><?= htmlspecialchars($s['client_type']) ?></div>
                            </div>
                            <?php if ($canManage): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-quick" data-field="client_type"><i class="bi bi-pencil"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">Internet Plan</div>
                                <div class="fw-semibold"><?= htmlspecialchars($s['plan_name'] ?? '—') ?></div>
                            </div>
                            <?php if ($canManage): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-quick" data-field="plan"><i class="bi bi-pencil"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">Plan Type</div>
                                <div>
                                    <?php if ($s['plan_category'] !== null && $s['plan_category'] !== ''): ?>
                                        <span class="badge bg-<?= $s['plan_category'] === 'Prepaid' ? 'info' : 'primary' ?>"><?= htmlspecialchars($s['plan_category']) ?></span>
                                    <?php else: ?>
                                        <span class="fw-semibold">—</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">Zone</div>
                                <div class="fw-semibold"><?= htmlspecialchars($s['zone_name'] ?? '—') ?></div>
                            </div>
                            <?php if ($canManage): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-quick" data-field="zone"><i class="bi bi-pencil"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">Expiration</div>
                                <div class="fw-semibold"><?= $s['expiration_date'] !== null && $s['expiration_date'] !== '' ? $h(date('d/m/Y H:i', strtotime((string) $s['expiration_date']))) : 'N/A' ?></div>
                            </div>
                            <?php if ($canManage): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary btn-quick" data-field="expiration"><i class="bi bi-pencil"></i></button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">Branch</div>
                                <div class="fw-semibold"><?= htmlspecialchars($s['branch_name'] ?? '—') ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">GPS Coordinate</div>
                                <?php if ($mapHref !== ''): ?>
                                    <a href="<?= $h($mapHref) ?>" target="_blank" rel="noopener" title="Open in Live Maps">
                                        <i class="bi bi-map"></i> <?= htmlspecialchars($gps) ?>
                                    </a>
                                <?php else: ?>
                                    <div class="fw-semibold small">—</div>
                                <?php endif; ?>
                            </div>
                            <?php if ($canManage): ?>
                                <span class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-danger" id="btnPinGps" title="Pin location on map"><i class="bi bi-pin-map me-1"></i>Pin</button>
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-quick" data-field="location"><i class="bi bi-pencil"></i></button>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">NAP Name</div>
                                <div class="fw-semibold"><?= ($s['node_name'] ?? '') !== '' ? htmlspecialchars(($s['node_type'] !== '' ? $s['node_type'] . ' — ' : '') . $s['node_name']) : '<span class="text-muted-c">—</span>' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">NAP Location</div>
                                <?php if ($napGps !== ''): ?>
                                    <div class="fw-semibold small"><code><?= htmlspecialchars($napGps) ?></code></div>
                                <?php else: ?>
                                    <div class="fw-semibold small">—</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">NAP Port #</div>
                                <div class="fw-semibold"><?= ($s['port_number'] ?? '') !== '' ? htmlspecialchars($s['port_number']) : '<span class="text-muted-c">—</span>' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="profile-stat mb-3">
                        <div class="d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="text-muted-c small text-uppercase">Last Logoff</div>
                                <?php if (count($logouts) > 0): ?>
                                    <div class="fw-semibold"><?= $h(date('d/m/Y H:i', strtotime((string) $logouts[0]['acctstoptime']))) ?></div>
                                <?php else: ?>
                                    <div class="fw-semibold small">—</div>
                                <?php endif; ?>
                            </div>
                            <?php if (count($logouts) > 0): ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary btn-logout-history" title="View logout history">
                                    <i class="bi bi-clock-history"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="row align-items-center mt-3 pt-3 border-top">
                    <div class="col-md-12">
                        <span class="text-muted-c small">Created: <strong><?= $h(date('d/m/Y H:i', strtotime((string) $s['created_at']))) ?></strong></span>
                        <span class="text-muted-c small"> | Updated: <strong><?= $s['updated_at'] !== null ? $h(date('d/m/Y H:i', strtotime((string) $s['updated_at']))) : '—' ?></strong></span>
                    </div>
                </div>
            </div>
        </div>

            </div>

            <div class="col-12">
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-life-preserver"></i> Active Tickets (<?= count($activeTickets) ?>)</div>
                    <?php if (count($activeTickets) === 0): ?>
                        <div class="card-body text-muted-c small">No active tickets.</div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($activeTickets as $ticket): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <div class="fw-semibold small"><a href="<?= BASE_URL ?>/pages/tickets/view.php?id=<?= (int) $ticket['id'] ?>"><?= htmlspecialchars($ticket['subject']) ?></a></div>
                                            <div class="d-flex gap-1 mt-1 flex-wrap">
                                                <?php $sb = match ($ticket['status']) { 'open' => 'primary', 'in_progress' => 'warning', 'resolved' => 'success', 'closed' => 'secondary', default => 'secondary' }; ?>
                                                <span class="badge bg-<?= $sb ?>"><?= htmlspecialchars(str_replace('_', ' ', $ticket['status'])) ?></span>
                                                <?php $pb = match ($ticket['priority']) { 'low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger', default => 'secondary' }; ?>
                                                <span class="badge bg-<?= $pb ?>"><?= htmlspecialchars($ticket['priority']) ?></span>
                                            </div>
                                            <div class="text-muted-c small mt-1"><?= htmlspecialchars(date('d/m/Y', strtotime((string) $ticket['created_at']))) ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
                </div>
            </div>

            <div class="col-9">
        <?php $rechargeAmount = $billingIsPaid ? 0 : max(0, $billingBalance); ?>
        <div class="card mb-3">
            <div class="card-body py-2 px-3">
                <div class="row g-2 text-center">
                    <div class="col-3">
                        <div class="text-muted-c" style="font-size:.65rem;">MONTHLY FEE</div>
                        <div class="fw-bold text-primary" style="font-size:.9rem;">₱<?= number_format($billingMonthlyFee, 2) ?></div>
                    </div>
                    <div class="col-3">
                        <div class="text-muted-c" style="font-size:.65rem;">TOTAL PAID</div>
                        <div class="fw-bold text-success" style="font-size:.9rem;">₱<?= number_format($billingTotalPaid, 2) ?></div>
                    </div>
                    <div class="col-3">
                        <div class="text-muted-c" style="font-size:.65rem;">BALANCE DUE</div>
                        <div class="fw-bold <?= $billingIsPaid ? 'text-success' : 'text-danger' ?>" style="font-size:.9rem;">₱<?= number_format($billingBalance, 2) ?></div>
                    </div>
                    <div class="col-3">
                        <div class="text-muted-c" style="font-size:.65rem;">RECHARGE</div>
                        <div class="fw-bold text-warning" style="font-size:.9rem;">₱<?= number_format($rechargeAmount, 2) ?></div>
                    </div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'personal' ? ' active' : '' ?>" id="tab-personal" data-bs-toggle="tab" data-bs-target="#pane-personal" type="button" role="tab">Personal Info</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'network' ? ' active' : '' ?>" id="tab-network" data-bs-toggle="tab" data-bs-target="#pane-network" type="button" role="tab">Network / Radius</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'billing' ? ' active' : '' ?>" id="tab-billing" data-bs-toggle="tab" data-bs-target="#pane-billing" type="button" role="tab">Billing</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'monitoring' ? ' active' : '' ?>" id="tab-monitoring" data-bs-toggle="tab" data-bs-target="#pane-monitoring" type="button" role="tab">Monitoring</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'auth' ? ' active' : '' ?>" id="tab-auth" data-bs-toggle="tab" data-bs-target="#pane-auth" type="button" role="tab">Authentication Log</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'tickets' ? ' active' : '' ?>" id="tab-tickets" data-bs-toggle="tab" data-bs-target="#pane-tickets" type="button" role="tab">Tickets</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'documents' ? ' active' : '' ?>" id="tab-documents" data-bs-toggle="tab" data-bs-target="#pane-documents" type="button" role="tab">Documents &amp; Files</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'inventory' ? ' active' : '' ?>" id="tab-inventory" data-bs-toggle="tab" data-bs-target="#pane-inventory" type="button" role="tab">Inventory / Equipment</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link<?= $activeTab === 'audit' ? ' active' : '' ?>" id="tab-audit" data-bs-toggle="tab" data-bs-target="#pane-audit" type="button" role="tab">Audit Timeline</button>
            </li>
        </ul>

        <div class="tab-content" id="profileTabsContent">
            <div class="tab-pane fade<?= $activeTab === 'personal' ? ' show active' : '' ?>" id="pane-personal" role="tabpanel" tabindex="0">
                <form id="profilePersonalForm" method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">

                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-person-lines-fill"></i> Primary Details</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" value="<?= $h($s['first_name']) ?>"<?= $ro ?> required>
                                </div>
                                <div class="col-md-4">
                                    <label for="middle_name" class="form-label">Middle Name</label>
                                    <input type="text" class="form-control" id="middle_name" name="middle_name" value="<?= $h($s['middle_name']) ?>"<?= $ro ?>>
                                </div>
                                <div class="col-md-4">
                                    <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" value="<?= $h($s['last_name']) ?>"<?= $ro ?> required>
                                </div>
                                <div class="col-md-4">
                                    <label for="suffix" class="form-label">Extension</label>
                                    <input type="text" class="form-control" id="suffix" name="suffix" value="<?= $h($s['suffix']) ?>" placeholder="e.g. Jr, Sr"<?= $ro ?>>
                                </div>
                                <div class="col-md-4">
                                    <label for="gender" class="form-label">Gender</label>
                                    <select class="form-select" id="gender" name="gender"<?= $dis ?>>
                                        <option value="">Select Gender...</option>
                                        <?php foreach (subscriber_genders() as $g): ?>
                                            <option value="<?= $h($g) ?>" <?= $s['gender'] === $g ? 'selected' : '' ?>><?= $h($g) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="client_type" class="form-label">Client Type <span class="text-danger">*</span></label>
                                    <select class="form-select" id="client_type" name="client_type"<?= $dis ?> required>
                                        <?php foreach (subscriber_client_types() as $ct): ?>
                                            <option value="<?= $h($ct) ?>" <?= $s['client_type'] === $ct ? 'selected' : '' ?>><?= $h($ct) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="country" class="form-label">Country</label>
                                    <input type="text" class="form-control" id="country" name="country" value="<?= $h($s['country']) ?>"<?= $ro ?>>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-envelope"></i> Contact Information</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" value="<?= $h($s['email']) ?>"<?= $ro ?>>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="text" class="form-control" id="phone" name="phone" value="<?= $h($s['phone']) ?>" placeholder="e.g. 0917 123 4567"<?= $ro ?>>
                                </div>
                                <div class="col-md-6">
                                    <label for="mobile_number" class="form-label">Mobile Number</label>
                                    <input type="text" class="form-control" id="mobile_number" name="mobile_number" value="<?= $h($s['mobile_number']) ?>" placeholder="e.g. 0917 123 4567"<?= $ro ?>>
                                </div>
                                <div class="col-md-6">
                                    <label for="secondary_mobile_number" class="form-label">Secondary Mobile Number</label>
                                    <input type="text" class="form-control" id="secondary_mobile_number" name="secondary_mobile_number" value="<?= $h($s['secondary_mobile_number']) ?>" placeholder="e.g. 0917 123 4567"<?= $ro ?>>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-geo-alt"></i> Installation Address</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="latitude" class="form-label">Latitude</label>
                                    <input type="text" class="form-control" id="latitude" name="latitude" value="<?= $h($s['latitude'] ?? '') ?>" placeholder="e.g. 14.5995"<?= $ro ?>>
                                </div>
                                <div class="col-md-6">
                                    <label for="longitude" class="form-label">Longitude</label>
                                    <input type="text" class="form-control" id="longitude" name="longitude" value="<?= $h($s['longitude'] ?? '') ?>" placeholder="e.g. 120.9842"<?= $ro ?>>
                                </div>
                                <?php if ($canManage): ?>
                                <div class="col-12">
                                    <button type="button" class="btn btn-sm btn-outline-danger" id="btnPinGpsForm"><i class="bi bi-pin-map me-1"></i>Pin on Map</button>
                                    <span class="form-text ms-2">Pick the exact pin location on the map, then Save.</span>
                                </div>
                                <?php endif; ?>
                                <div class="col-12">
                                    <label for="general_address" class="form-label">General Address</label>
                                    <input type="text" class="form-control" id="general_address" name="general_address" value="<?= $h($s['general_address']) ?>"<?= $ro ?>>
                                </div>
                                <div class="col-md-4">
                                    <label for="house_no" class="form-label">House/Block/Lot No.</label>
                                    <input type="text" class="form-control" id="house_no" name="house_no" value="<?= $h($s['house_no']) ?>"<?= $ro ?>>
                                </div>
                                <div class="col-md-4">
                                    <label for="street" class="form-label">Street</label>
                                    <input type="text" class="form-control" id="street" name="street" value="<?= $h($s['street']) ?>"<?= $ro ?>>
                                </div>
                                <div class="col-md-4">
                                    <label for="subdivision" class="form-label">Subdivision/Village</label>
                                    <input type="text" class="form-control" id="subdivision" name="subdivision" value="<?= $h($s['subdivision']) ?>"<?= $ro ?>>
                                </div>
                                <div class="col-md-4">
                                    <label for="barangay" class="form-label">Barangay <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="barangay" name="barangay" value="<?= $h($s['barangay']) ?>"<?= $ro ?> required>
                                </div>
                                <div class="col-md-4">
                                    <label for="city" class="form-label">City/Municipality <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="city" name="city" value="<?= $h($s['city']) ?>"<?= $ro ?> required>
                                </div>
                                <div class="col-md-4">
                                    <label for="province" class="form-label">Province <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="province" name="province" value="<?= $h($s['province']) ?>"<?= $ro ?> required>
                                </div>
                                <div class="col-12">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control" id="notes" name="notes" rows="3"<?= $ro ?>><?= $h($s['notes']) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-info-circle"></i> Additional Information</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="date_of_birth" class="form-label">Date of Birth</label>
                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?= $h($s['date_of_birth'] ?? '') ?>"<?= $ro ?>>
                                </div>
                                <div class="col-md-8">
                                    <label for="place_of_birth" class="form-label">Place of Birth</label>
                                    <input type="text" class="form-control" id="place_of_birth" name="place_of_birth" value="<?= $h($s['place_of_birth']) ?>"<?= $ro ?>>
                                </div>
                                <div class="col-12">
                                    <label for="additional_notes" class="form-label">Additional Notes</label>
                                    <textarea class="form-control" id="additional_notes" name="additional_notes" rows="3" placeholder="Any additional notes about this subscriber..."<?= $ro ?>><?= $h($s['additional_notes']) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($canManage): ?>
                        <div class="d-flex justify-content-end mb-4">
                            <button type="submit" class="btn btn-primary" id="profileSaveBtn">
                                <i class="bi bi-check-lg"></i> Save Personal Information
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'network' ? ' show active' : '' ?>" id="pane-network" role="tabpanel" tabindex="0">
                <form id="networkForm" method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
                    <input type="hidden" name="field" value="network">
                    <input type="hidden" name="removed_attrs" id="removed_attrs" value="<?= htmlspecialchars(implode(',', $removedPlanAttrs)) ?>">
                    <input type="hidden" name="removed_check_attrs" id="removed_check_attrs" value="">
                    <div class="card mb-4">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-shield-lock"></i> Network / Radius</span>
                            <?php if ($canManage): ?>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnPushRadius" title="Push this subscriber's RADIUS configuration (radcheck/radreply)">
                                    <i class="bi bi-upload"></i> Push to Radcheck/radreply
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label for="ntw_auth_type" class="form-label">Authentication Type <span class="text-danger">*</span></label>
                                    <select class="form-select" id="ntw_auth_type" name="auth_type"<?= $dis ?>>
                                        <option value="pppoe"<?= (($s['auth_type'] ?? 'pppoe') === 'pppoe') ? ' selected' : '' ?>>PPPoE (username + password)</option>
                                        <option value="ipoe"<?= (($s['auth_type'] ?? 'pppoe') === 'ipoe') ? ' selected' : '' ?>>IPoE (device MAC address)</option>
                                    </select>
                                    <div class="form-text">PPPoE authenticates with a username and password. IPoE authenticates with the device MAC address.</div>
                                </div>
                                <div class="col-md-4">
                                    <label for="ntw_simultaneous_use" class="form-label">Simultaneous Use</label>
                                    <input type="number" class="form-control" id="ntw_simultaneous_use" name="simultaneous_use" min="0" step="1" value="<?= (int) $s['simultaneous_use'] ?>"<?= $ro ?>>
                                    <div class="form-text">Allowed concurrent sessions</div>
                                </div>
                                <?= $row('Status', htmlspecialchars(ucfirst($s['status']))) ?>
                            </div>
                            <div class="row g-3 mt-1" id="ntw_pppoe_fields">
                                <div class="col-md-5">
                                    <label for="ntw_auth_field" class="form-label">Authentication Field <span class="text-danger">*</span></label>
                                    <select class="form-select" id="ntw_auth_field" name="auth_field"<?= $dis ?>>
                                        <option value="radius"<?= (($s['auth_field'] ?? 'radius') === 'radius') ? ' selected' : '' ?>>Radius Server</option>
                                        <option value="device"<?= (($s['auth_field'] ?? 'radius') === 'device') ? ' selected' : '' ?>>In-Device Secret</option>
                                    </select>
                                    <div class="form-text">Radius Server authenticates against RADIUS. In-Device Secret injects the PPP secret directly into the NAS device.</div>
                                </div>
                                <div class="col-md-7<?= (($s['auth_field'] ?? 'radius') === 'device') ? '' : ' d-none' ?>" id="ntw_device_nas_field">
                                    <label for="ntw_device_nas_id" class="form-label">Select NAS <span class="text-danger">*</span></label>
                                    <select class="form-select" id="ntw_device_nas_id" name="device_nas_id"<?= $dis ?>>
                                        <option value="">— Select NAS —</option>
                                        <?php foreach ($nasList as $nas): ?>
                                            <option value="<?= (int) $nas['id'] ?>"<?= ((int) ($s['device_nas_id'] ?? 0) === (int) $nas['id']) ? ' selected' : '' ?>>
                                                <?= htmlspecialchars($nas['nasname']) ?><?= $nas['shortname'] !== null && $nas['shortname'] !== '' ? ' (' . htmlspecialchars($nas['shortname']) . ')' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="form-text">Target NAS device for direct PPP secret injection (requires login credentials set on the NAS).</div>
                                    <div class="mt-3<?= $selectedNasId > 0 ? '' : ' d-none' ?>" id="ntw_device_profile_field">
                                        <label for="ntw_device_profile_id" class="form-label">Select Profile</label>
                                        <select class="form-select" id="ntw_device_profile_id" name="ppp_profile_id"<?= $dis ?>>
                                            <option value="">— Select Profile —</option>
                                            <?php foreach ($deviceProfiles as $p): ?>
                                                <option value="<?= (int) $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>"<?= (((int) ($s['ppp_profile_id'] ?? 0) === (int) $p['id']) || ($defaultProfileId !== 0 && (int) $p['id'] === $defaultProfileId)) ? ' selected' : '' ?>>
                                                    <?= htmlspecialchars($p['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text">PPP profile on the selected NAS to use when injecting the secret.</div>
                                    </div>
                                    <div class="mt-3">
                                        <label for="ntw_device_command" class="form-label">Command to Execute</label>
                                        <textarea class="form-control font-monospace text-danger" id="ntw_device_command" readonly rows="3" style="white-space: pre-wrap; resize: none;" placeholder="Auto-generated RouterOS command"></textarea>
                                        <div class="form-text">Read-only preview of the command pushed to the NAS when this subscriber is saved.</div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="ntw_pppoe_username" class="form-label">PPPoE/Hotspot Username <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="ntw_pppoe_username" name="pppoe_username" value="<?= $h($s['pppoe_username']) ?>" autocomplete="off"<?= $ro ?> required>
                                                <?php if ($canManage): ?>
                                                    <button type="button" class="btn btn-outline-secondary" id="btnRegenUsername" title="Regenerate username"><i class="bi bi-arrow-repeat"></i></button>
                                                <?php endif; ?>
                                            </div>
                                            <div class="form-text">Used for PPPoE / Hotspot authentication.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="ntw_radius_password" class="form-label">Radius Password <span class="text-danger">*</span></label>
                                            <div class="input-group">
                                                <input type="text" class="form-control" id="ntw_radius_password" name="radius_password" value="<?= $h($s['radius_password']) ?>" autocomplete="off"<?= $ro ?> required>
                                                <?php if ($canManage): ?>
                                                    <button type="button" class="btn btn-outline-secondary" id="btnRegenPin" title="Regenerate password"><i class="bi bi-arrow-repeat"></i></button>
                                                <?php endif; ?>
                                            </div>
                                            <div class="form-text">RADIUS password / 10-digit PIN.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-3 mt-1 d-none" id="ntw_ipoe_fields">
                                <div class="col-md-5">
                                    <label for="ntw_mac_address" class="form-label">Device MAC Address <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="ntw_mac_address" name="mac_address" value="<?= $h($s['mac_address'] ?? '') ?>" placeholder="AA:BB:CC:DD:EE:FF" autocomplete="off"<?= $ro ?>>
                                    <div class="form-text">Used for IPoE / MAC-based authentication. Format: AA:BB:CC:DD:EE:FF</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-cash-coin"></i> Internet Plan</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="network_plan_id" class="form-label">Internet Plan</label>
                                    <select class="form-select" id="network_plan_id" name="plan_id"<?= $dis ?>>
                                        <option value="">No Plan Assigned</option>
                                        <?php foreach ($plans as $plan): ?>
                                            <option value="<?= (int) $plan['id'] ?>"<?= (int) $s['plan_id'] === (int) $plan['id'] ? ' selected' : '' ?>><?= htmlspecialchars($plan['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 d-flex align-items-end">
                                    <?php if ($s['plan_id'] !== null): ?>
                                        <span class="badge text-bg-primary mb-3"><i class="bi bi-wifi me-1"></i><?= htmlspecialchars((string) $s['plan_name']) ?></span>
                                        <?php if ($s['plan_category'] !== null && $s['plan_category'] !== ''): ?>
                                            <span class="badge <?= $s['plan_category'] === 'Prepaid' ? 'text-bg-info' : 'text-bg-primary' ?> mb-3 ms-2"><?= htmlspecialchars($s['plan_category']) ?></span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge text-bg-secondary mb-3">No plan assigned</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-12 d-flex align-items-center justify-content-between">
                                    <span class="fw-semibold small"><i class="bi bi-list-check me-1"></i>Radius Reply Attributes</span>
                                    <?php if ($canManage && $s['plan_id'] !== null): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" id="btnSyncFromPlan" title="Re-populate reply and check attributes from the current Internet Plan">
                                            <i class="bi bi-arrow-repeat"></i> Sync from Plan
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle mb-2" id="subReplyTable">
                                            <thead>
                                                <tr>
                                                    <th style="width: 4%">#</th>
                                                    <th style="width: 32%">Attribute</th>
                                                    <th style="width: 12%">op</th>
                                                    <th style="width: 38%">Value</th>
                                                    <th style="width: 8%">Source</th>
                                                    <th style="width: 6%"></th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="addSubReplyRow"><i class="bi bi-plus-lg"></i> Add Attribute</button>
                                    <div class="form-text mt-2">
                                        Attributes from the selected Internet Plan are filled in automatically and can be removed for this subscriber.
                                        Add extra attributes for this subscriber as needed. A subscriber row with the same attribute overrides the plan value.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-lock"></i> RADIUS Checks (radcheck)</div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <span class="fw-semibold small"><i class="bi bi-list-check me-1"></i>Check Attributes</span>
                                </div>
                                <div class="col-12">
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle mb-2" id="subCheckTable">
                                            <thead>
                                                <tr>
                                                    <th style="width: 4%">#</th>
                                                    <th style="width: 32%">Attribute</th>
                                                    <th style="width: 12%">op</th>
                                                    <th style="width: 38%">Value</th>
                                                    <th style="width: 8%">Source</th>
                                                    <th style="width: 6%"></th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                        </table>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" id="addSubCheckRow"><i class="bi bi-plus-lg"></i> Add Attribute</button>
                                    <div class="form-text mt-2">
                                        Extra radcheck attributes for this subscriber (e.g. Max-Daily-Session, Expiration).
                                        A subscriber row with the same attribute overrides the plan check or auto-generated check (Cleartext-Password, Simultaneous-Use, Auth-Type).
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-diagram-3"></i> Network Mapping (NAP / ONT)</span>
                            <?php if ($onu !== null && $onu['link_state'] !== null): ?>
                                <span class="badge ms-2" style="background-color: <?= olt_state_color((string) $onu['link_state']) ?>;">
                                    <?= htmlspecialchars(olt_state_label((string) $onu['link_state'])) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="network_node_name" class="form-label">Network Access Point (NAP)</label>
                                    <div class="position-relative">
                                        <input type="text" class="form-control" id="network_node_name" placeholder="Type to search or click to choose..." autocomplete="off"<?= $ro ?>>
                                        <input type="hidden" id="network_node_id" name="node_id" value="">
                                        <ul class="list-group position-absolute w-100 d-none" id="networkNodeList" style="z-index:1050;max-height:220px;overflow-y:auto;"></ul>
                                    </div>
                                </div>
                                <?php if (count($napNodes) === 0): ?>
                                    <div class="col-12">
                                        <div class="form-text">No NAP / Access Point nodes yet. Add one under Networks &rsaquo; Nodes.</div>
                                    </div>
                                <?php endif; ?>
                                <div class="col-md-6">
                                    <label for="network_ont_serial" class="form-label">ONT Serial</label>
                                    <input type="text" class="form-control" id="network_ont_serial" name="ont_serial" placeholder="e.g. VSOLTEST0001" value="<?= $onu !== null ? htmlspecialchars((string) ($onu['ont_serial'] ?? '')) : '' ?>"<?= $ro ?>>
                                    <div class="form-text">Used to match OLT dying-gasp / LOS alarms to this subscriber.</div>
                                </div>
                                <div class="col-md-6">
                                    <label for="network_port_number" class="form-label">NAP Port #</label>
                                    <input type="text" class="form-control" id="network_port_number" name="port_number" placeholder="e.g. 1, 2A, 3-B" value="<?= htmlspecialchars((string) ($s['port_number'] ?? '')) ?>"<?= $ro ?>>
                                    <div class="form-text">The port number assigned to this subscriber on the NAP.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($canManage): ?>
                        <div class="d-flex justify-content-end gap-2 mb-4">
                            <button type="button" class="btn btn-primary" id="networkSavePushBtn">
                                <i class="bi bi-upload"></i> <span id="networkSavePushLabel">Save Network Details &amp; Push</span>
                            </button>
                            <button type="submit" class="btn btn-success" id="networkSaveBtn">
                                <i class="bi bi-check-lg"></i> Save Network Details
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'billing' ? ' show active' : '' ?>" id="pane-billing" role="tabpanel" tabindex="0">
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-calendar-event me-1"></i> Billing Schedule</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="text-muted-c small text-uppercase">Start Billing Date</div>
                                <div class="fw-semibold" id="billingStartDateDisplay"><?= $billingStartDate !== null ? $h(date('M j, Y', strtotime($billingStartDate))) : '<span class="text-muted-c">Not set</span>' ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted-c small text-uppercase">Billing Date</div>
                                <div class="fw-semibold" id="billingDayDisplay"><?= $billingDayOfMonth !== null ? 'Every ' . $h($billingDayOrdinal($billingDayOfMonth)) . ' day of the month' : '<span class="text-muted-c">Not set</span>' ?></div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted-c small text-uppercase">Next Billing Date</div>
                                <div class="fw-semibold" id="billingNextDateDisplay"><?= $billingNextDate !== null ? $h(date('M j, Y', strtotime($billingNextDate))) : '<span class="text-muted-c">Not set</span>' ?></div>
                            </div>
                        </div>
                        <?php if ($canManage): ?>
                            <div class="d-flex flex-wrap gap-2 mt-3">
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddBillingStartDate" data-bs-toggle="modal" data-bs-target="#billingStartModal">
                                    <i class="bi bi-calendar-plus me-1"></i><?= $billingStartDate !== null ? 'Edit Start Billing Date' : 'Add Start Billing Date' ?>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="btnBillingDay" data-bs-toggle="modal" data-bs-target="#billingDayModal">
                                    <i class="bi bi-calendar2-week me-1"></i><?= $billingDayOfMonth !== null ? 'Billing Date: Every ' . $h($billingDayOrdinal($billingDayOfMonth)) . ' Day' : 'Billing Date: Every nth Day of the Month' ?>
                                </button>
                            </div>
                        <?php endif; ?>
                        <div class="form-text mt-2">The billing day repeats every month (days beyond a month's length fall on its last day). If the start date is in the future, it is used as the first billing date.</div>
                    </div>
                </div>
                <div class="card mb-4">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-receipt me-1"></i> Transactions</span>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-outline-success btn-send-soa" data-subscriber-id="<?= (int) $s['id'] ?>">
                                <i class="bi bi-envelope me-1"></i>Send SOA
                            </button>
                            <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>/pages/finance/soa.php?subscriber_id=<?= (int) $s['id'] ?>" target="_blank">
                                <i class="bi bi-file-earmark-text me-1"></i>Statement of Account
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:50px;">#</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>OR #</th>
                                        <th>Source</th>
                                        <th>Mode</th>
                                        <th>Reference</th>
                                        <th>Paid To</th>
                                        <th>Status</th>
                                        <th style="width:140px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($billingPayments) === 0): ?>
                                        <tr>
                                            <td colspan="10" class="text-center text-muted-c py-4">No transactions recorded yet.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($billingPayments as $i => $bp): ?>
                                            <?php
                                            $bpDate = strtotime((string) $bp['date_time']);
                                            $bpStatus = (string) ($bp['status'] ?? 'collected');
                                            $bpIsPaid = in_array($bpStatus, ['confirmed', 'remitted'], true);
                                            $bpSource = (string) ($bp['source'] ?? '');
                                            $bpPaidTo = trim((string) ($bp['paid_to_name'] ?? ''));
                                            $bpMode = (string) ($bp['payment_mode'] ?? 'cash');
                                            ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><?= $bpDate !== false ? date('M j, Y g:i A', $bpDate) : htmlspecialchars((string) $bp['date_time']) ?></td>
                                                <td class="fw-semibold">₱<?= number_format((float) $bp['amount'], 2) ?></td>
                                                <td>
                                                    <?php $orNum = (string) ($bp['or_number'] ?? ''); ?>
                                                    <?php if ($orNum !== ''): ?>
                                                        <code><?= htmlspecialchars($orNum) ?></code>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($bpSource === 'office'): ?>
                                                        <span class="badge bg-info text-dark">In Office</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">By Technician</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-capitalize"><?= htmlspecialchars(str_replace('ecash', 'E-Cash', $bpMode)) ?></td>
                                                <td>
                                                    <?php if ((string) ($bp['payment_reference'] ?? '') !== ''): ?>
                                                        <code><?= htmlspecialchars($bp['payment_reference']) ?></code>
                                                    <?php else: ?>
                                                        <span class="text-muted-c">—</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $bpPaidTo !== '' ? htmlspecialchars($bpPaidTo) : '<span class="text-muted-c">—</span>' ?></td>
                                                <td>
                                                    <?php if ($bpIsPaid): ?>
                                                        <span class="badge bg-success">Paid</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex gap-1">
                                                        <a href="<?= BASE_URL ?>/pages/finance/soa.php?subscriber_id=<?= (int) $s['id'] ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="View Statement of Account">
                                                            <i class="bi bi-file-earmark-text"></i>
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-outline-success btn-send-payment-soa"
                                                            data-subscriber-id="<?= (int) $s['id'] ?>"
                                                            data-payment-id="<?= (int) $bp['id'] ?>"
                                                            data-payment-source="<?= htmlspecialchars($bpSource) ?>"
                                                            title="Send SOA for this payment">
                                                            <i class="bi bi-envelope"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'monitoring' ? ' show active' : '' ?>" id="pane-monitoring" role="tabpanel" tabindex="0">
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-activity"></i> Monitoring</div>
                    <div class="card-body text-muted-c">No data yet.</div>
                </div>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'auth' ? ' show active' : '' ?>" id="pane-auth" role="tabpanel" tabindex="0">
                <div class="card mb-4">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-shield-check me-1"></i> Authentication Log</span>
                        <span class="text-muted-c small">RADIUS post-auth attempts for <code><?= htmlspecialchars($s['pppoe_username']) ?></code></span>
                    </div>
                    <?php if (count($authLog) === 0): ?>
                        <div class="card-body text-muted-c">No authentication attempts recorded for this subscriber yet.</div>
                    <?php else: ?>
                        <div class="card-body p-4">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:50px;">#</th>
                                            <th>Date &amp; Time</th>
                                            <th>Username</th>
                                            <th>Result</th>
                                            <th>Class</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($authLog as $i => $auth): ?>
                                            <?php
                                            $authDate = preg_replace('/\.\d+$/', '', (string) $auth['authdate']);
                                            $authTs = strtotime($authDate);
                                            $authDateStr = $authTs !== false ? date('d/m/Y H:i:s', $authTs) : $h($auth['authdate']);
                                            $isAccept = str_contains((string) $auth['reply'], 'Accept');
                                            ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td><?= $authDateStr ?></td>
                                                <td><?= htmlspecialchars($auth['username']) ?></td>
                                                <td>
                                                    <span class="badge bg-<?= $isAccept ? 'success' : 'danger' ?>"><?= htmlspecialchars($auth['reply']) ?></span>
                                                </td>
                                                <td><?= $auth['class'] !== null && $auth['class'] !== '' ? htmlspecialchars($auth['class']) : '—' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'tickets' ? ' show active' : '' ?>" id="pane-tickets" role="tabpanel" tabindex="0">
                <div class="card mb-4">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-life-preserver me-1"></i> Tickets (<?= count($allTickets) ?>)</span>
                        <?php if ($canManage): ?>
                            <a href="<?= BASE_URL ?>/pages/tickets/new.php?subscriber_id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> New Ticket</a>
                        <?php endif; ?>
                    </div>
                    <?php if (count($allTickets) === 0): ?>
                        <div class="card-body text-muted-c">No tickets for this subscriber.</div>
                    <?php else: ?>
                        <div class="card-body p-4">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:50px;">#</th>
                                            <th>Subject</th>
                                            <th>Status</th>
                                            <th>Priority</th>
                                            <th>Category</th>
                                            <th>Created</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($allTickets as $i => $ticket): ?>
                                            <tr>
                                                <td><?= $i + 1 ?></td>
                                                <td class="fw-semibold"><?= htmlspecialchars($ticket['subject']) ?></td>
                                                <td>
                                                    <?php $sb = match ($ticket['status']) { 'open' => 'primary', 'in_progress' => 'warning', 'resolved' => 'success', 'closed' => 'secondary', default => 'secondary' }; ?>
                                                    <span class="badge bg-<?= $sb ?>"><?= htmlspecialchars(str_replace('_', ' ', $ticket['status'])) ?></span>
                                                </td>
                                                <td>
                                                    <?php $pb = match ($ticket['priority']) { 'low' => 'secondary', 'medium' => 'info', 'high' => 'warning', 'urgent' => 'danger', default => 'secondary' }; ?>
                                                    <span class="badge bg-<?= $pb ?>"><?= htmlspecialchars($ticket['priority']) ?></span>
                                                </td>
                                                <td><?= htmlspecialchars($ticket['category']) ?></td>
                                                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $ticket['created_at']))) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'documents' ? ' show active' : '' ?>" id="pane-documents" role="tabpanel" tabindex="0">
                <?php
                $subscriberDocs = db_fetch_all(
                    'SELECT sd.*, t.subject AS ticket_subject
                     FROM subscriber_documents sd
                     LEFT JOIN tickets t ON t.id = sd.ticket_id AND t.deleted_at IS NULL
                     WHERE sd.subscriber_id = :sid AND sd.deleted_at IS NULL
                     ORDER BY sd.created_at DESC',
                    ['sid' => (int) $s['id']]
                );
                ?>
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-folder2"></i> Documents &amp; Files</div>
                    <div class="card-body">
                        <?php if (empty($subscriberDocs)): ?>
                            <div class="text-muted-c">No data yet.</div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($subscriberDocs as $doc): ?>
                                    <div class="col-sm-6 col-lg-4">
                                        <div class="card h-100">
                                            <a href="#" class="text-decoration-none" onclick="event.preventDefault(); window.open(this.href, '_blank'); var img = this.querySelector('img'); if(img){ document.getElementById('docModalImg').src = img.src; document.getElementById('docModalLabel').textContent = <?= json_encode($doc['file_name']) ?>; new bootstrap.Modal(document.getElementById('docModal')).show(); }" data-bs-toggle="modal" data-bs-target="#docModal">
                                                <img src="<?= htmlspecialchars((string) $doc['image_data']) ?>" class="card-img-top object-fit-cover" style="max-height:180px;" alt="<?= htmlspecialchars((string) $doc['file_name']) ?>">
                                            </a>
                                            <div class="card-body py-2 px-3">
                                                <div class="small fw-semibold text-truncate"><?= htmlspecialchars((string) $doc['file_name']) ?></div>
                                                <div class="text-muted-c small">
                                                    <span class="badge bg-<?= $doc['document_type'] === 'application_form' ? 'info' : 'secondary' ?>"><?= htmlspecialchars((string) $doc['document_type']) ?></span>
                                                    <?php if (($doc['ticket_subject'] ?? '') !== ''): ?>
                                                        <span class="ms-1">Ticket #<?= (int) $doc['ticket_id'] ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted-c small"><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $doc['created_at']))) ?></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="docModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header py-2">
                            <h6 class="modal-title" id="docModalLabel">Document</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body text-center p-0">
                            <img id="docModalImg" src="" class="img-fluid" alt="Document">
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'inventory' ? ' show active' : '' ?>" id="pane-inventory" role="tabpanel" tabindex="0">
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-box-seam"></i> Inventory / Equipment</div>
                    <div class="card-body text-muted-c">No data yet.</div>
                </div>
            </div>

            <div class="tab-pane fade<?= $activeTab === 'audit' ? ' show active' : '' ?>" id="pane-audit" role="tabpanel" tabindex="0">
                <div class="card mb-4">
                    <div class="card-header"><i class="bi bi-clock-history"></i> Audit Timeline</div>
                    <div class="card-body p-4">
                        <?php if (count($timeline) === 0): ?>
                            <div class="text-muted-c p-3">No activity recorded yet.</div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($timeline as $log): ?>
                                    <?php
                                    $actionBadge = match ($log['action']) {
                                        'add' => 'success',
                                        'update' => 'info',
                                        'delete' => 'danger',
                                        default => 'secondary',
                                    };
                                    ?>
                                    <li class="list-group-item d-flex align-items-start gap-3">
                                        <span class="badge bg-<?= $actionBadge ?> mt-1"><?= htmlspecialchars(ucfirst($log['action'])) ?></span>
                                        <div class="flex-grow-1">
                                            <div><?= htmlspecialchars($log['description']) ?></div>
                                            <div class="text-muted-c small">
                                                by <?= htmlspecialchars($log['username']) ?> &middot; <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $log['created_at']))) ?>
                                            </div>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<div class="modal fade" id="quickEditModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="quickEditForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <input type="hidden" name="field" id="qe_field" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="quickEditTitle">Quick Edit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="qe-group" data-qe="expiration">
                    <div class="mb-2">
                        <label for="qe_expiration_date" class="form-label">Expiration Date &amp; Time</label>
                        <input type="datetime-local" step="60" class="form-control" id="qe_expiration_date" name="expiration_date">
                    </div>
                    <div class="form-text">A Network Access Point (NAP) and Port Number must be set first under the Network / Radius tab. Leave the expiration date empty to clear (reverts status to pending).</div>
                </div>
                <div class="qe-group d-none" data-qe="plan">
                    <label for="qe_plan_id" class="form-label">Internet Plan</label>
                    <select class="form-select" id="qe_plan_id" name="plan_id">
                        <option value="">Select Plan...</option>
                        <?php foreach ($plans as $plan): ?>
                            <option value="<?= (int) $plan['id'] ?>"><?= htmlspecialchars((string) $plan['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="qe-group d-none" data-qe="zone">
                    <label for="qe_zone_id" class="form-label">Zone</label>
                    <select class="form-select" id="qe_zone_id" name="zone_id">
                        <option value="">No Zone</option>
                        <?php foreach ($zones as $zone): ?>
                            <option value="<?= (int) $zone['id'] ?>"><?= htmlspecialchars((string) $zone['zone_code']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="qe-group d-none" data-qe="client_type">
                    <label for="qe_client_type" class="form-label">Client Type</label>
                    <select class="form-select" id="qe_client_type" name="client_type">
                        <?php foreach (subscriber_client_types() as $ct): ?>
                            <option value="<?= htmlspecialchars($ct) ?>"><?= htmlspecialchars($ct) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="qe-group d-none" data-qe="location">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="qe_latitude" class="form-label">Latitude</label>
                            <input type="text" class="form-control" id="qe_latitude" name="latitude" placeholder="e.g. 14.5995">
                        </div>
                        <div class="col-md-6">
                            <label for="qe_longitude" class="form-label">Longitude</label>
                            <input type="text" class="form-control" id="qe_longitude" name="longitude" placeholder="e.g. 120.9842">
                        </div>
                    </div>
                    <div class="form-text">Leave both empty to clear.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="quickEditSaveBtn">Save</button>
            </div>
        </form>
    </div>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="billingStartModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="billingStartForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <input type="hidden" name="field" value="billing_start_date">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-calendar-plus me-1"></i> Start Billing Date</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label for="billingStartDateInput" class="form-label">Start Billing Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control" id="billingStartDateInput" name="billing_start_date" required>
                <div class="form-text">Billing for this subscriber starts on this date.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger me-auto d-none" id="btnClearBillingStartDate"><i class="bi bi-trash me-1"></i>Clear</button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="billingStartSaveBtn">Save Start Date</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="billingDayModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="billingDayForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <input type="hidden" name="field" value="billing_day_of_month">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-calendar2-week me-1"></i> Billing Date — Every nth Day of the Month</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <label for="billingDayInput" class="form-label">Billing Day of the Month (1–31) <span class="text-danger">*</span></label>
                <input type="number" class="form-control" id="billingDayInput" name="billing_day_of_month" min="1" max="31" step="1" required placeholder="e.g. 15">
                <div class="form-text">The bill is generated every month on this day. Days beyond a month's length fall on its last day (e.g. 31 → Feb 28/29).</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger me-auto d-none" id="btnClearBillingDay"><i class="bi bi-trash me-1"></i>Clear</button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="billingDaySaveBtn">Save Billing Day</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($canManage): ?>
<div class="modal fade" id="gpsPinModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-pin-map me-1"></i> Pin Subscriber Location on Map</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="gpsPinError" class="alert alert-danger d-none" role="alert"></div>
                <p class="form-text mt-0">Click the map to drop the pin, then drag the pin to adjust the exact location.</p>
                <div id="gpsPinMap"></div>
                <div class="row g-2 mt-2 align-items-end">
                    <div class="col-md-5">
                        <label for="gpsPinLat" class="form-label mb-1">Selected Latitude</label>
                        <input type="text" class="form-control" id="gpsPinLat" readonly>
                    </div>
                    <div class="col-md-5">
                        <label for="gpsPinLng" class="form-label mb-1">Selected Longitude</label>
                        <input type="text" class="form-control" id="gpsPinLng" readonly>
                    </div>
                    <div class="col-md-2">
                        <span class="form-text d-block pb-1" id="gpsPinCoords">Click the map to drop the pin</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger me-auto d-none" id="btnClearGpsPin"><i class="bi bi-trash me-1"></i>Clear Pin</button>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnUseGpsPin" disabled><i class="bi bi-pin-map me-1"></i>Use This Pin</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="logoutHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-clock-history me-1"></i> Logout History</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if (count($logouts) === 0): ?>
                    <div class="text-muted-c p-3">No logout records yet.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width:50px;">#</th>
                                    <th>Logout Date &amp; Time</th>
                                    <th>Session Start</th>
                                    <th>Duration</th>
                                    <th>Terminate Cause</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logouts as $i => $lg): ?>
                                    <tr>
                                        <td><?= $i + 1 ?></td>
                                        <td class="fw-semibold"><?= $h(date('d/m/Y H:i', strtotime((string) $lg['acctstoptime']))) ?></td>
                                        <td><?= $h(date('d/m/Y H:i', strtotime((string) $lg['acctstarttime']))) ?></td>
                                        <td><?= $lg['acctsessiontime'] !== null ? $h(gmdate('H:i:s', (int) $lg['acctsessiontime'])) : '—' ?></td>
                                        <td><?= $h(str_replace('-', ' ', (string) $lg['acctterminatecause'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="executePppModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary bg-black text-white py-2">
                <h5 class="modal-title font-monospace fs-6 d-flex align-items-center">
                    <i class="bi bi-terminal-fill text-warning me-2"></i> RouterOS CLI Terminal — PPP Execution
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 font-monospace" id="pppTerminalBody" style="min-height: 280px; max-height: 480px; overflow-y: auto; color: #00ff66; font-size: 0.85rem; line-height: 1.5; background-color: #0b0f19 !important;">
                <div id="pppTerminalOutput"></div>
            </div>
            <div class="modal-footer border-secondary bg-black py-2 d-flex justify-content-between">
                <div id="pppTerminalStatus" class="badge text-bg-secondary font-monospace">
                    <i class="bi bi-hourglass-split me-1"></i> Ready
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-warning" id="btnReExecutePpp">
                        <i class="bi bi-arrow-repeat me-1"></i> Re-Run Command
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-light" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<?php if ($canManage): ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<?php endif; ?>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    var previousPppoeUsername = <?= json_encode((string) ($s['pppoe_username'] ?? '')) ?>;

    $(function () {
        var subData = {
            expiration: <?= json_encode($s['expiration_date'] ?? null) ?>,
            plan_id: <?= json_encode((int) $s['plan_id']) ?>,
            zone_id: <?= json_encode($s['zone_id']) ?>,
            client_type: <?= json_encode($s['client_type']) ?>,
            latitude: <?= json_encode($s['latitude']) ?>,
            longitude: <?= json_encode($s['longitude']) ?>,
            billing_start_date: <?= json_encode($s['billing_start_date'] ?? null) ?>,
            billing_day_of_month: <?= json_encode($s['billing_day_of_month'] ?? null) ?>,
            node_id: <?= json_encode($s['node_id']) ?>,
            port_number: <?= json_encode($s['port_number']) ?>,
            node_name: <?= json_encode($s['node_name']) ?>,
            node_latitude: <?= json_encode($s['node_latitude'] ?? null) ?>,
            node_longitude: <?= json_encode($s['node_longitude'] ?? null) ?>,
            fallback_latitude: <?= json_encode($gpsFallbackNode['latitude'] ?? null) ?>,
            fallback_longitude: <?= json_encode($gpsFallbackNode['longitude'] ?? null) ?>,
            first_name: <?= json_encode($s['first_name']) ?>,
            middle_name: <?= json_encode($s['middle_name']) ?>,
            last_name: <?= json_encode($s['last_name']) ?>,
            node_type: <?= json_encode($s['node_type']) ?>,
            naps: <?= json_encode($napNodes, JSON_UNESCAPED_UNICODE) ?>,
            planReplyAttrs: <?= json_encode($planReplyAttrs, JSON_UNESCAPED_UNICODE) ?>,
            planCheckAttrs: <?= json_encode($planCheckAttrs, JSON_UNESCAPED_UNICODE) ?>,
            subReplyAttrs: <?= json_encode($subReplyAttrs, JSON_UNESCAPED_UNICODE) ?>,
            subCheckAttrs: <?= json_encode($subCheckAttrs, JSON_UNESCAPED_UNICODE) ?>,
            removedPlanAttrs: <?= json_encode($removedPlanAttrs, JSON_UNESCAPED_UNICODE) ?>,
            removedPlanCheckAttrs: []
        };

        function reloadWithTab() {
            var active = "personal";
            $("#profileTabs .nav-link.active").each(function () {
                var id = $(this).attr("id");
                if (id && id.indexOf("tab-") === 0) {
                    active = id.slice(4);
                }
            });
            window.location.href = "view.php?id=" + <?= (int) $s['id'] ?> + "&tab=" + encodeURIComponent(active);
        }

        function renderNapList(filter) {
            var list = $("#networkNodeList").empty();
            var q = (filter || "").toLowerCase();
            $.each(subData.naps, function (i, n) {
                var text = n.type + " — " + n.name;
                if (q && text.toLowerCase().indexOf(q) === -1) {
                    return;
                }
                $("<li>").addClass("list-group-item list-group-item-action nap-option").text(text)
                    .attr("data-id", String(n.id)).appendTo(list);
            });
            if (list.children().length === 0) {
                list.addClass("d-none");
            } else {
                list.removeClass("d-none");
            }
        }

        $(".btn-quick").on("click", function () {
            var field = $(this).data("field");
            $("#qe_field").val(field);
            $(".qe-group").addClass("d-none");
            $('.qe-group[data-qe="' + field + '"]').removeClass("d-none");
            var titles = {
                expiration: "Change Expiration Date",
                plan: "Change Internet Plan",
                zone: "Change Zone",
                client_type: "Change Client Type",
                location: "Change Location"
            };
            $("#quickEditTitle").text(titles[field] || "Quick Edit");
            if (field === "expiration") {
                var exp = subData.expiration || "";
                if (exp) {
                    var m = exp.match(/^(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2})/);
                    if (m) {
                        exp = m[1] + "T" + m[2];
                    } else {
                        var d = exp.match(/^(\d{4}-\d{2}-\d{2})/);
                        if (d) {
                            exp = d[1] + "T00:00";
                        }
                    }
                }
                $("#qe_expiration_date").val(exp);
            }
            if (field === "plan") {
                $("#qe_plan_id").val(subData.plan_id ? String(subData.plan_id) : "");
            }
            if (field === "zone") {
                $("#qe_zone_id").val(subData.zone_id ? String(subData.zone_id) : "");
            }
            if (field === "client_type") {
                $("#qe_client_type").val(subData.client_type || "");
            }
            if (field === "location") {
                $("#qe_latitude").val(subData.latitude == null ? "" : subData.latitude);
                $("#qe_longitude").val(subData.longitude == null ? "" : subData.longitude);
            }
            $("#quickEditModal").modal("show");
        });

        $(".btn-logout-history").on("click", function () {
            $("#logoutHistoryModal").modal("show");
        });

        $(".btn-send-soa").on("click", function () {
            var $btn = $(this);
            var subscriberId = $btn.data("subscriber-id");

            Swal.fire({
                title: "Send SOA via Email?",
                html: "The Statement of Account will be generated and sent to the subscriber's registered email address.",
                icon: "info",
                showCancelButton: true,
                confirmButtonColor: "#16a34a",
                confirmButtonText: "Send Now",
                cancelButtonText: "Cancel"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $btn.prop("disabled", true).html('<i class="bi bi-hourglass-split me-1"></i>Sending…');
                $.ajax({
                    url: "../../ajax/finance/send_soa.php",
                    method: "POST",
                    data: {
                        csrf_token: window.NX_CSRF || "",
                        subscriber_id: subscriberId
                    },
                    dataType: "json"
                })
                    .done(function (res) {
                        if (res && res.success) {
                            Swal.fire({ icon: "success", title: res.message || "SOA sent!", toast: true, position: "top-end", timer: 3000, showConfirmButton: false, timerProgressBar: true });
                        } else {
                            Swal.fire({ icon: "error", title: (res && res.message) || "Failed to send SOA.", toast: true, position: "top-end", timer: 3000, showConfirmButton: false });
                        }
                        $btn.prop("disabled", false).html('<i class="bi bi-envelope me-1"></i>Send SOA');
                    })
                    .fail(function (xhr) {
                        var msg = "Request failed. Please try again.";
                        try { if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message; } catch(e) {}
                        Swal.fire({ icon: "error", title: msg, toast: true, position: "top-end", timer: 3000, showConfirmButton: false });
                        $btn.prop("disabled", false).html('<i class="bi bi-envelope me-1"></i>Send SOA');
                    });
            });
        });

        $(".btn-send-payment-soa").on("click", function () {
            var $btn = $(this);
            var subscriberId = $btn.data("subscriber-id");
            var paymentId = $btn.data("payment-id");
            var paymentSource = $btn.data("payment-source");

            Swal.fire({
                title: "Send SOA for this payment?",
                html: "A Statement of Account for payment <strong>#" + paymentId + "</strong> will be generated and sent to the subscriber's registered email address.",
                icon: "info",
                showCancelButton: true,
                confirmButtonColor: "#16a34a",
                confirmButtonText: "Send Now",
                cancelButtonText: "Cancel"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $btn.prop("disabled", true).html('<i class="bi bi-hourglass-split"></i>');
                $.ajax({
                    url: "../../ajax/finance/send_soa_payment.php",
                    method: "POST",
                    data: {
                        csrf_token: window.NX_CSRF || "",
                        subscriber_id: subscriberId,
                        payment_id: paymentId,
                        payment_source: paymentSource
                    },
                    dataType: "json"
                })
                    .done(function (res) {
                        if (res && res.success) {
                            Swal.fire({ icon: "success", title: res.message || "SOA sent!", toast: true, position: "top-end", timer: 3000, showConfirmButton: false, timerProgressBar: true });
                        } else {
                            Swal.fire({ icon: "error", title: (res && res.message) || "Failed to send SOA.", toast: true, position: "top-end", timer: 3000, showConfirmButton: false });
                        }
                        $btn.prop("disabled", false).html('<i class="bi bi-envelope"></i>');
                    })
                    .fail(function (xhr) {
                        var msg = "Request failed. Please try again.";
                        try { if (xhr.responseJSON && xhr.responseJSON.message) msg = xhr.responseJSON.message; } catch(e) {}
                        Swal.fire({ icon: "error", title: msg, toast: true, position: "top-end", timer: 3000, showConfirmButton: false });
                        $btn.prop("disabled", false).html('<i class="bi bi-envelope"></i>');
                    });
            });
        });

        $("#network_node_name").on("focus", function () {
            renderNapList($(this).val());
        });

        $("#network_node_name").on("input", function () {
            var val = $(this).val();
            var matched = "";
            $.each(subData.naps, function (i, n) {
                var text = n.type + " — " + n.name;
                if (text === val) {
                    matched = String(n.id);
                }
            });
            $("#network_node_id").val(matched);
            renderNapList(val);
        });

        $("#network_node_name").on("keydown", function (e) {
            if (e.key === "Escape") {
                $("#networkNodeList").addClass("d-none");
            }
        });

        $("#networkNodeList").on("mousedown", ".nap-option", function (e) {
            e.preventDefault();
            $("#network_node_id").val(String($(this).data("id")));
            $("#network_node_name").val($(this).text());
            $("#networkNodeList").addClass("d-none");
        });

        $(document).on("mousedown", function (e) {
            if (!$(e.target).closest("#network_node_name").length && !$(e.target).closest("#networkNodeList").length) {
                $("#networkNodeList").addClass("d-none");
            }
        });

        $("#quickEditForm").on("submit", function (e) {
            e.preventDefault();
            var btn = $("#quickEditSaveBtn");
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/subscribers/quick_update.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        $("#quickEditModal").modal("hide");
                        Swal.fire({ icon: "success", title: res.message || "Saved!", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        setTimeout(reloadWithTab, 700);
                    } else {
                        Swal.fire({ icon: "error", title: (res && res.message) || "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    btn.prop("disabled", false);
                });
        });

        <?php if ($canManage): ?>
        // ---------------------------------------------------------- GPS pin picker
        // Modes: "save" (header GPS Coordinate button) saves immediately via
        // quick_update.php field=location; "form" (Installation Address
        // button) only fills the latitude/longitude inputs for the profile
        // Save.
        var gpsPinMap = null;
        var gpsPinMarker = null;
        var gpsPinLatLng = null;
        var gpsPinMode = "save";

        function gpsPinFormat(value) {
            return parseFloat(Number(value).toFixed(7)).toString();
        }

        function gpsPinReadout() {
            if (!gpsPinLatLng) {
                $("#gpsPinCoords").text("Click the map to drop the pin");
                $("#gpsPinLat").val("");
                $("#gpsPinLng").val("");
                return;
            }
            var lat = gpsPinFormat(gpsPinLatLng.lat);
            var lng = gpsPinFormat(gpsPinLatLng.lng);
            $("#gpsPinCoords").text(lat + ", " + lng);
            $("#gpsPinLat").val(lat);
            $("#gpsPinLng").val(lng);
            $("#btnUseGpsPin").prop("disabled", false);
        }

        function gpsPinSet(latlng) {
            gpsPinLatLng = latlng;
            if (!gpsPinMap) return;
            if (!gpsPinMarker) {
                gpsPinMarker = L.marker(latlng, {
                    icon: L.divIcon({
                        className: "gps-pin-marker-div",
                        html: '<i class="bi bi-geo-alt-fill"></i>',
                        iconSize: [34, 34],
                        iconAnchor: [17, 32]
                    }),
                    draggable: true,
                    keyboard: false
                }).addTo(gpsPinMap);
                gpsPinMarker.on("drag", function () {
                    gpsPinLatLng = gpsPinMarker.getLatLng();
                    gpsPinReadout();
                });
                gpsPinMarker.on("dragend", function () {
                    gpsPinLatLng = gpsPinMarker.getLatLng();
                    gpsPinReadout();
                });
            } else {
                gpsPinMarker.setLatLng(latlng);
            }
            gpsPinReadout();
        }

        function gpsPinInitMap() {
            if (gpsPinMap || typeof L === "undefined") return;
            gpsPinMap = L.map("gpsPinMap");
            L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(gpsPinMap);
            gpsPinMap.on("click", function (e) {
                gpsPinSet(e.latlng);
            });
        }

        function gpsPinCurrentCoords() {
            var lat = gpsPinMode === "form" ? $("#latitude").val() : (subData.latitude == null ? "" : subData.latitude);
            var lng = gpsPinMode === "form" ? $("#longitude").val() : (subData.longitude == null ? "" : subData.longitude);
            lat = parseFloat(lat);
            lng = parseFloat(lng);
            if (!isNaN(lat) && !isNaN(lng)) return L.latLng(lat, lng);
            return null;
        }

        function openGpsPinModal(mode) {
            gpsPinMode = mode;
            $("#gpsPinError").addClass("d-none").text("");
            $("#btnUseGpsPin").prop("disabled", true);
            $("#btnClearGpsPin").toggleClass("d-none", !(mode === "save" && subData.latitude != null && subData.longitude != null));
            $("#gpsPinModal").modal("show");
            setTimeout(function () {
                if (typeof L === "undefined") {
                    $("#gpsPinError").removeClass("d-none").text("Map library failed to load. Check your connection and try again.");
                    return;
                }
                gpsPinInitMap();
                if (!gpsPinMap) return;
                gpsPinMap.invalidateSize();
                var own = gpsPinCurrentCoords();
                var center = own;
                var zoom = 16;
                if (!center) {
                    var nodeLat = parseFloat(subData.node_latitude);
                    var nodeLng = parseFloat(subData.node_longitude);
                    if (!isNaN(nodeLat) && !isNaN(nodeLng)) {
                        center = L.latLng(nodeLat, nodeLng);
                        zoom = 15;
                    } else if (!isNaN(parseFloat(subData.fallback_latitude)) && !isNaN(parseFloat(subData.fallback_longitude))) {
                        center = L.latLng(parseFloat(subData.fallback_latitude), parseFloat(subData.fallback_longitude));
                        zoom = 14;
                    } else {
                        center = L.latLng(12.8797, 121.774);
                        zoom = 6;
                    }
                }
                gpsPinMap.setView(center, zoom);
                gpsPinLatLng = null;
                if (gpsPinMarker) {
                    gpsPinMap.removeLayer(gpsPinMarker);
                    gpsPinMarker = null;
                }
                if (own) {
                    gpsPinSet(own);
                } else {
                    gpsPinReadout();
                }
            }, 350);
        }

        function gpsPinSave(lat, lng, done) {
            $.ajax({
                url: "../../ajax/subscribers/quick_update.php",
                method: "POST",
                data: {
                    csrf_token: window.NX_CSRF || "",
                    id: <?= (int) $s['id'] ?>,
                    field: "location",
                    latitude: lat,
                    longitude: lng
                },
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        done(true, res.message || "Location saved!");
                    } else {
                        done(false, (res && res.message) || "Failed to save pin.");
                    }
                })
                .fail(function () {
                    done(false, "Failed to save pin. Please try again.");
                });
        }

        $("#btnUseGpsPin").on("click", function () {
            if (!gpsPinLatLng) return;
            var lat = gpsPinFormat(gpsPinLatLng.lat);
            var lng = gpsPinFormat(gpsPinLatLng.lng);
            if (gpsPinMode === "form") {
                $("#latitude").val(lat);
                $("#longitude").val(lng);
                $("#qe_latitude").val(lat);
                $("#qe_longitude").val(lng);
                subData.latitude = lat;
                subData.longitude = lng;
                $("#gpsPinModal").modal("hide");
                Swal.fire({ icon: "success", title: "Pin set at " + lat + ", " + lng + ". Click Save to store it.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                return;
            }
            var btn = $(this);
            btn.prop("disabled", true);
            $("#gpsPinError").addClass("d-none");
            gpsPinSave(lat, lng, function (ok, message) {
                btn.prop("disabled", false);
                if (ok) {
                    $("#gpsPinModal").modal("hide");
                    Swal.fire({ icon: "success", title: message, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    setTimeout(reloadWithTab, 700);
                } else {
                    $("#gpsPinError").removeClass("d-none").text(message);
                }
            });
        });

        $("#btnClearGpsPin").on("click", function () {
            Swal.fire({
                title: "Clear the GPS pin?",
                text: "This removes the subscriber's saved latitude and longitude.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Clear Pin",
                cancelButtonText: "Cancel"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                gpsPinSave("", "", function (ok, message) {
                    if (ok) {
                        $("#gpsPinModal").modal("hide");
                        Swal.fire({ icon: "success", title: message, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        setTimeout(reloadWithTab, 700);
                    } else {
                        $("#gpsPinError").removeClass("d-none").text(message);
                    }
                });
            });
        });

        $("#btnPinGps").on("click", function () {
            openGpsPinModal("save");
        });

        $("#btnPinGpsForm").on("click", function () {
            openGpsPinModal("form");
        });

        // ---------------------------------------------------------- billing schedule
        function submitBillingField(formSelector, modalSelector, saveBtnSelector) {
            var form = $(formSelector);
            var btn = $(saveBtnSelector);
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/subscribers/quick_update.php",
                method: "POST",
                data: form.serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        $(modalSelector).modal("hide");
                        Swal.fire({ icon: "success", title: res.message || "Saved!", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        setTimeout(reloadWithTab, 700);
                    } else {
                        Swal.fire({ icon: "error", title: (res && res.message) || "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    btn.prop("disabled", false);
                });
        }

        function clearBillingField(field, valueKey, modalSelector, titleText) {
            Swal.fire({
                title: titleText,
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Clear",
                cancelButtonText: "Cancel"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                var data = {
                    csrf_token: window.NX_CSRF || "",
                    id: <?= (int) $s['id'] ?>,
                    field: field
                };
                data[valueKey] = "";
                $.ajax({
                    url: "../../ajax/subscribers/quick_update.php",
                    method: "POST",
                    data: data,
                    dataType: "json"
                })
                    .done(function (res) {
                        if (res && res.success) {
                            $(modalSelector).modal("hide");
                            Swal.fire({ icon: "success", title: res.message || "Cleared!", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                            setTimeout(reloadWithTab, 700);
                        } else {
                            Swal.fire({ icon: "error", title: (res && res.message) || "Failed to clear.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        }
                    })
                    .fail(function () {
                        Swal.fire({ icon: "error", title: "Failed to clear.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    });
            });
        }

        $("#billingStartModal").on("shown.bs.modal", function () {
            $("#billingStartDateInput").val(subData.billing_start_date || "");
            $("#btnClearBillingStartDate").toggleClass("d-none", !subData.billing_start_date);
            $("#billingStartDateInput").focus();
        });

        $("#billingStartForm").on("submit", function (e) {
            e.preventDefault();
            if (!$("#billingStartDateInput").val()) {
                Swal.fire({ icon: "warning", title: "Please choose a start billing date.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                return;
            }
            submitBillingField("#billingStartForm", "#billingStartModal", "#billingStartSaveBtn");
        });

        $("#btnClearBillingStartDate").on("click", function () {
            clearBillingField("billing_start_date", "billing_start_date", "#billingStartModal", "Clear the start billing date?");
        });

        $("#billingDayModal").on("shown.bs.modal", function () {
            $("#billingDayInput").val(subData.billing_day_of_month == null ? "" : subData.billing_day_of_month);
            $("#btnClearBillingDay").toggleClass("d-none", subData.billing_day_of_month == null);
            $("#billingDayInput").focus();
        });

        $("#billingDayForm").on("submit", function (e) {
            e.preventDefault();
            var day = parseInt($("#billingDayInput").val(), 10);
            if (isNaN(day) || day < 1 || day > 31) {
                Swal.fire({ icon: "warning", title: "Billing day must be between 1 and 31.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                return;
            }
            submitBillingField("#billingDayForm", "#billingDayModal", "#billingDaySaveBtn");
        });

        $("#btnClearBillingDay").on("click", function () {
            clearBillingField("billing_day_of_month", "billing_day_of_month", "#billingDayModal", "Clear the billing day?");
        });
        <?php endif; ?>

        if (subData.node_id && subData.node_name) {
            $("#network_node_id").val(String(subData.node_id));
            $("#network_node_name").val((subData.node_type ? subData.node_type + " — " : "") + subData.node_name);
        }

        function genUsername() {
            var base = ((subData.first_name || "") + (subData.middle_name ? subData.middle_name.charAt(0) : "") + (subData.last_name || "")).toLowerCase().replace(/[^a-z0-9]/g, "");
            return base || "subscriber";
        }
        function genPin(len) {
            len = len || 10;
            var out = String(Math.floor(Math.random() * 9) + 1);
            for (var i = 1; i < len; i++) {
                out += Math.floor(Math.random() * 10);
            }
            return out;
        }
        $("#btnRegenUsername").on("click", function () {
            $("#ntw_pppoe_username").val(genUsername());
        });
        $("#btnRegenPin").on("click", function () {
            $("#ntw_radius_password").val(genPin(10));
        });

        function syncAuthField() {
            var isPppoe = $("#ntw_auth_type").val() === "pppoe";
            var isDevice = isPppoe && $("#ntw_auth_field").val() === "device";
            $("#ntw_device_nas_field").toggleClass("d-none", !isDevice);
            $("#ntw_device_nas_id").prop("required", isDevice);
            if (!isDevice || !$("#ntw_device_nas_id").val()) {
                $("#ntw_device_profile_field").addClass("d-none");
            }
            $("#networkSavePushLabel").text(isDevice ? "Save Network Details & Push & Execute PPP Command" : "Save Network Details & Push");
            $("#networkSavePushBtn").toggleClass("btn-warning", isDevice).toggleClass("btn-primary", !isDevice);
        }
        $("#ntw_auth_field").on("change", syncAuthField);

        function loadNasProfiles(nasId, selectedId) {
            var profileField = $("#ntw_device_profile_field");
            var sel = $("#ntw_device_profile_id");
            if (!nasId) {
                sel.html('<option value="">— Select Profile —</option>');
                profileField.addClass("d-none");
                return;
            }
            $.ajax({
                url: "../../ajax/subscribers/nas_profiles.php",
                method: "POST",
                data: { nas_id: nasId, csrf_token: window.NX_CSRF },
                dataType: "json"
            })
                .done(function (res) {
                    var opts = '<option value="">— Select Profile —</option>';
                    if (res && res.success && res.profiles) {
                        $.each(res.profiles, function (i, p) {
                            var picked = "";
                            if (selectedId !== null && selectedId !== undefined && String(selectedId) === String(p.id)) {
                                picked = " selected";
                            } else if ((selectedId === null || selectedId === undefined) && String(p.name).toLowerCase() === "default") {
                                picked = " selected";
                            }
                            opts += '<option value="' + p.id + '" data-name="' + esc(p.name) + '"' + picked + '>' + esc(p.name) + '</option>';
                        });
                    }
                    sel.html(opts);
                    profileField.removeClass("d-none");
                    updateDeviceCommand();
                })
                .fail(function () {
                    sel.html('<option value="">— Select Profile —</option>');
                    profileField.addClass("d-none");
                });
        }
        $("#ntw_device_nas_id").on("change", function () {
            loadNasProfiles($(this).val(), null);
        });

        function updateDeviceCommand() {
            var profileId = $("#ntw_device_profile_id").val();
            var profileName = profileId ? ($("#ntw_device_profile_id option:selected").data("name") || "") : "";
            var user = $("#ntw_pppoe_username").val().trim();
            var pass = $("#ntw_radius_password").val().trim();
            var esc = function (s) {
                return String(s).replace(/\\/g, "\\\\").replace(/"/g, '\\"').replace(/\$/g, "\\$");
            };
            var u = esc(user || "<username>");
            var p = esc(pass || "<password>");
            var d = esc(profileName || "default");
            var cmd;
            if (previousPppoeUsername && previousPppoeUsername !== user) {
                var old = esc(previousPppoeUsername);
                cmd = '/ppp secret set [find name="' + old + '"] name="' + u + '" password="' + p + '" profile="' + d + '"';
            } else {
                cmd = ':if ([:len [/ppp secret find name="' + u + '"]] > 0) do={/ppp secret set [find name="' + u + '"] password="' + p + '" profile="' + d + '"} else={/ppp secret add name="' + u + '" password="' + p + '" profile="' + d + '"}';
            }
            var cmdEl = $("#ntw_device_command");
            cmdEl.val(cmd);
            cmdEl.height("auto");
            cmdEl.height(Math.min(cmdEl[0].scrollHeight, 240));
        }
        $("#ntw_pppoe_username, #ntw_radius_password, #ntw_device_profile_id").on("change input keyup", updateDeviceCommand);
        $("#btnRegenUsername, #btnRegenPin").on("click", updateDeviceCommand);
        updateDeviceCommand();

        function syncAuthFields() {
            var isIpoe = $("#ntw_auth_type").val() === "ipoe";
            $("#ntw_pppoe_fields").toggleClass("d-none", isIpoe);
            $("#ntw_ipoe_fields").toggleClass("d-none", !isIpoe);
            if (isIpoe) {
                $("#ntw_pppoe_username").prop("required", false);
                $("#ntw_radius_password").prop("required", false);
                $("#ntw_auth_field").prop("required", false);
                $("#ntw_device_nas_id").prop("required", false);
                $("#networkSavePushLabel").text("Save Network Details & Push");
                $("#networkSavePushBtn").removeClass("btn-warning").addClass("btn-primary");
            } else {
                $("#ntw_pppoe_username").prop("required", true);
                $("#ntw_radius_password").prop("required", true);
                $("#ntw_auth_field").prop("required", true);
                syncAuthField();
            }
        }
        $("#ntw_auth_type").on("change", syncAuthFields);
        syncAuthFields();

        function esc(s) {
            return String(s == null ? "" : s)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
        function planReplyRowHtml(attr, op, value) {
            return '<tr data-source="plan" data-attr="' + esc(attr) + '">' +
                '<td></td>' +
                '<td><input type="text" class="form-control form-control-sm" value="' + esc(attr) + '" readonly disabled></td>' +
                '<td><input type="text" class="form-control form-control-sm" value="' + esc(op) + '" readonly disabled></td>' +
                '<td><input type="text" class="form-control form-control-sm" value="' + esc(value) + '" readonly disabled></td>' +
                '<td><span class="badge bg-primary">Plan</span></td>' +
                '<td><button type="button" class="btn btn-sm btn-outline-danger remove-plan-reply-row" title="Remove plan attribute for this subscriber"><i class="bi bi-trash"></i></button></td>' +
                '</tr>';
        }
        function subReplyRowHtml(attr, op, value) {
            var ops = ["=", ":=", "==", "+="];
            var opOpts = "";
            for (var i = 0; i < ops.length; i++) {
                opOpts += '<option value="' + ops[i] + '"' + (ops[i] === op ? " selected" : "") + ">" + ops[i] + "</option>";
            }
            return '<tr data-source="subscriber">' +
                '<td></td>' +
                '<td><input type="text" class="form-control form-control-sm reply-attr" name="attr_attribute[]" placeholder="Attribute name" value="' + esc(attr) + '"></td>' +
                '<td><select class="form-select form-select-sm reply-op" name="attr_op[]">' + opOpts + "</select></td>" +
                '<td><input type="text" class="form-control form-control-sm reply-value" name="attr_value[]" placeholder="Value" value="' + esc(value) + '"></td>' +
                '<td><span class="badge bg-secondary">Subscriber</span></td>' +
                '<td><button type="button" class="btn btn-sm btn-outline-danger remove-sub-reply-row" title="Remove row"><i class="bi bi-trash"></i></button></td>' +
                "</tr>";
        }
        function renumberReplyRows() {
            $("#subReplyTable tbody tr").each(function (i) {
                $(this).children(":first").text(i + 1);
            });
        }
        function isPlanAttrRemoved(attr) {
            return subData.removedPlanAttrs.indexOf(attr) !== -1;
        }
        function renderPlanReplyRows(tbody) {
            $.each(subData.planReplyAttrs, function (i, a) {
                if (isPlanAttrRemoved(a.attribute_name)) {
                    return;
                }
                tbody.append(planReplyRowHtml(a.attribute_name, a.op, a.value));
            });
        }
        function renderSubReplyTable() {
            var tbody = $("#subReplyTable tbody").empty();
            renderPlanReplyRows(tbody);
            $.each(subData.subReplyAttrs, function (i, a) {
                if ((Number(a.is_removed) || 0) === 1) {
                    return;
                }
                tbody.append(subReplyRowHtml(a.attribute_name, a.op, a.value));
            });
            renumberReplyRows();
        }
        function removePlanReplyRow(attr) {
            if (!isPlanAttrRemoved(attr)) {
                subData.removedPlanAttrs.push(attr);
            }
            $("#removed_attrs").val(subData.removedPlanAttrs.join(","));
            $("#subReplyTable tbody tr[data-source='plan'][data-attr='" + attr + "']").remove();
            renumberReplyRows();
        }
        $("#addSubReplyRow").on("click", function () {
            $("#subReplyTable tbody").append(subReplyRowHtml("", "=", ""));
            renumberReplyRows();
        });
        $(document).on("click", ".remove-sub-reply-row", function () {
            $(this).closest("tr").remove();
            renumberReplyRows();
        });
        $(document).on("click", ".remove-plan-reply-row", function () {
            removePlanReplyRow($(this).closest("tr").data("attr"));
        });
        $("#network_plan_id").on("change", function () {
            var planId = $(this).val();
            $("#subReplyTable tbody tr[data-source='plan']").remove();
            $("#subCheckTable tbody tr[data-source='plan']").remove();
            if (!planId) {
                subData.planReplyAttrs = [];
                subData.planCheckAttrs = [];
                renumberReplyRows();
                renumberCheckRows();
                return;
            }
            $.ajax({
                url: "../../ajax/subscribers/plan_attributes.php",
                method: "GET",
                data: { plan_id: planId },
                dataType: "json"
            })
                .done(function (res) {
                    subData.planReplyAttrs = (res && res.success && (res.reply_attributes || res.attributes)) ? (res.reply_attributes || res.attributes) : [];
                    subData.planCheckAttrs = (res && res.success && res.check_attributes) ? res.check_attributes : [];

                    var replyTbody = $("#subReplyTable tbody");
                    var subReplyRows = replyTbody.find("tr[data-source='subscriber']");
                    replyTbody.empty();
                    renderPlanReplyRows(replyTbody);
                    subReplyRows.appendTo(replyTbody);
                    renumberReplyRows();

                    var checkTbody = $("#subCheckTable tbody");
                    var subCheckRows = checkTbody.find("tr[data-source='subscriber']");
                    checkTbody.empty();
                    renderPlanCheckRows(checkTbody);
                    subCheckRows.appendTo(checkTbody);
                    renumberCheckRows();
                })
                .fail(function () {
                    subData.planReplyAttrs = [];
                    subData.planCheckAttrs = [];
                    renumberReplyRows();
                    renumberCheckRows();
                });
        });
        renderSubReplyTable();

        function planCheckRowHtml(attr, op, value) {
            return '<tr data-source="plan" data-attr="' + esc(attr) + '">' +
                '<td></td>' +
                '<td><input type="text" class="form-control form-control-sm" value="' + esc(attr) + '" readonly disabled></td>' +
                '<td><input type="text" class="form-control form-control-sm" value="' + esc(op) + '" readonly disabled></td>' +
                '<td><input type="text" class="form-control form-control-sm" value="' + esc(value) + '" readonly disabled></td>' +
                '<td><span class="badge bg-primary">Plan</span></td>' +
                '<td><button type="button" class="btn btn-sm btn-outline-danger remove-plan-check-row" title="Remove plan check attribute for this subscriber"><i class="bi bi-trash"></i></button></td>' +
                '</tr>';
        }
        function isPlanCheckAttrRemoved(attr) {
            return (subData.removedPlanCheckAttrs || []).indexOf(attr) !== -1;
        }
        function renderPlanCheckRows(tbody) {
            $.each(subData.planCheckAttrs || [], function (i, a) {
                if (isPlanCheckAttrRemoved(a.attribute_name)) {
                    return;
                }
                tbody.append(planCheckRowHtml(a.attribute_name, a.op, a.value));
            });
        }
        function subCheckRowHtml(attr, op, value) {
            var ops = ["=", ":=", "==", "+=", "!=", ">=", ">", "<=", "<"];
            var opOpts = "";
            for (var i = 0; i < ops.length; i++) {
                opOpts += '<option value="' + ops[i] + '"' + (ops[i] === op ? " selected" : "") + ">" + ops[i] + "</option>";
            }
            return '<tr data-source="subscriber">' +
                '<td></td>' +
                '<td><input type="text" class="form-control form-control-sm check-attr" name="check_attribute[]" placeholder="Attribute name" value="' + esc(attr) + '"></td>' +
                '<td><select class="form-select form-select-sm check-op" name="check_op[]">' + opOpts + "</select></td>" +
                '<td><input type="text" class="form-control form-control-sm check-value" name="check_value[]" placeholder="Value" value="' + esc(value) + '"></td>' +
                '<td><span class="badge bg-secondary">Subscriber</span></td>' +
                '<td><button type="button" class="btn btn-sm btn-outline-danger remove-sub-check-row" title="Remove row"><i class="bi bi-trash"></i></button></td>' +
                "</tr>";
        }
        function renumberCheckRows() {
            $("#subCheckTable tbody tr").each(function (i) {
                $(this).children(":first").text(i + 1);
            });
        }
        function renderSubCheckTable() {
            var tbody = $("#subCheckTable tbody").empty();
            renderPlanCheckRows(tbody);
            $.each(subData.subCheckAttrs, function (i, a) {
                tbody.append(subCheckRowHtml(a.attribute_name, a.op, a.value));
            });
            renumberCheckRows();
        }
        function removePlanCheckRow(attr) {
            if (!subData.removedPlanCheckAttrs) subData.removedPlanCheckAttrs = [];
            if (!isPlanCheckAttrRemoved(attr)) {
                subData.removedPlanCheckAttrs.push(attr);
            }
            $("#removed_check_attrs").val(subData.removedPlanCheckAttrs.join(","));
            $("#subCheckTable tbody tr[data-source='plan'][data-attr='" + attr + "']").remove();
            renumberCheckRows();
        }
        $("#addSubCheckRow").on("click", function () {
            $("#subCheckTable tbody").append(subCheckRowHtml("", "=", ""));
            renumberCheckRows();
        });
        $(document).on("click", ".remove-sub-check-row", function () {
            $(this).closest("tr").remove();
            renumberCheckRows();
        });
        $(document).on("click", ".remove-plan-check-row", function () {
            removePlanCheckRow($(this).closest("tr").data("attr"));
        });
        renderSubCheckTable();

        // Sync from Plan button — re-fetches the current plan's reply+check attrs and re-renders both tables.
        $("#btnSyncFromPlan").on("click", function () {
            var planId = $("#network_plan_id").val();
            if (!planId) {
                Swal.fire({ icon: "info", title: "No Internet Plan selected.", toast: true, position: "top-end", timer: 2000, showConfirmButton: false });
                return;
            }
            var btn = $(this);
            btn.prop("disabled", true).find("i").addClass("spin");
            $.ajax({
                url: "../../ajax/subscribers/plan_attributes.php",
                method: "GET",
                data: { plan_id: planId },
                dataType: "json"
            })
                .done(function (res) {
                    subData.planReplyAttrs = (res && res.success && (res.reply_attributes || res.attributes)) ? (res.reply_attributes || res.attributes) : [];
                    subData.planCheckAttrs = (res && res.success && res.check_attributes) ? res.check_attributes : [];
                    subData.removedPlanAttrs = [];
                    subData.removedPlanCheckAttrs = [];
                    $("#removed_attrs").val("");
                    $("#removed_check_attrs").val("");

                    var replyTbody = $("#subReplyTable tbody");
                    var subReplyRows = replyTbody.find("tr[data-source='subscriber']");
                    replyTbody.empty();
                    renderPlanReplyRows(replyTbody);
                    subReplyRows.appendTo(replyTbody);
                    renumberReplyRows();

                    var checkTbody = $("#subCheckTable tbody");
                    var subCheckRows = checkTbody.find("tr[data-source='subscriber']");
                    checkTbody.empty();
                    renderPlanCheckRows(checkTbody);
                    subCheckRows.appendTo(checkTbody);
                    renumberCheckRows();

                    Swal.fire({ icon: "success", title: "Plan attributes synced.", toast: true, position: "top-end", timer: 1800, showConfirmButton: false });
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to fetch plan attributes.", toast: true, position: "top-end", timer: 2000, showConfirmButton: false });
                })
                .always(function () {
                    btn.prop("disabled", false).find("i").removeClass("spin");
                });
        });

        $("#networkForm").on("submit", function (e) {
            e.preventDefault();
            var btn = $("#networkSaveBtn");
            if (btn.length) {
                btn.prop("disabled", true);
            }
            $.ajax({
                url: "../../ajax/subscribers/quick_update.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        Swal.fire({ icon: "success", title: res.message || "Network details saved!", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        setTimeout(reloadWithTab, 700);
                    } else {
                        Swal.fire({ icon: "error", title: (res && res.message) || "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        if (btn.length) {
                            btn.prop("disabled", false);
                        }
                    }
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to save network details.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    if (btn.length) {
                        btn.prop("disabled", false);
                    }
                });
        });

        function appendTerminalLine(html) {
            var out = $("#pppTerminalOutput");
            out.append(html);
            var body = $("#pppTerminalBody");
            if (body.length && body[0]) {
                body.scrollTop(body[0].scrollHeight);
            }
        }

        function runSavePushExecute() {
            var nasId = $("#ntw_device_nas_id").val();
            var nasName = $("#ntw_device_nas_id option:selected").text().trim();
            var cmd = $("#ntw_device_command").val();

            if (!nasId) {
                Swal.fire({ icon: "warning", title: "Please select a NAS device first.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false });
                return;
            }

            var modalEl = document.getElementById("executePppModal");
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();

            $("#pppTerminalOutput").empty();
            $("#pppTerminalStatus").attr("class", "badge text-bg-info font-monospace").html('<i class="bi bi-spinner spin me-1"></i> Executing...');
            $("#btnReExecutePpp").prop("disabled", true);

            var ts = new Date().toLocaleTimeString();
            appendTerminalLine('<div class="text-secondary mb-1">[' + ts + '] [SYSTEM] Initializing RouterOS CLI session...</div>');
            appendTerminalLine('<div class="text-info mb-1">[' + ts + '] [TARGET] NAS Device: <span class="text-white">' + esc(nasName) + '</span></div>');
            appendTerminalLine('<div class="text-secondary mb-1">[' + ts + '] [SAVE] Persisting subscriber network details...</div>');

            var data = $("#networkForm").serialize();

            $.ajax({
                url: "../../ajax/subscribers/quick_update.php",
                method: "POST",
                data: data,
                dataType: "json"
            })
                .done(function (res) {
                    var ts2 = new Date().toLocaleTimeString();
                    if (res && res.success) {
                        appendTerminalLine('<div class="text-success mb-1">[' + ts2 + '] [SAVE] Subscriber network profile saved successfully.</div>');
                        var prevUser = (res.previous_pppoe_username || "").trim();
                        var newUser = ($("#ntw_pppoe_username").val() || "").trim();
                        appendTerminalLine('<div class="text-info mb-1">[' + ts2 + '] [RENAME] Previous PPPoE Username: <span class="text-white">' + esc(prevUser || "(none)") + '</span></div>');
                        appendTerminalLine('<div class="text-info mb-1">[' + ts2 + '] [RENAME] New PPPoE Username: <span class="text-white">' + esc(newUser) + '</span></div>');
                        if (prevUser && prevUser !== newUser) {
                            appendTerminalLine('<div class="text-warning mb-1">[' + ts2 + '] [RENAME] Username changed from "' + esc(prevUser) + '" to "' + esc(newUser) + '" — the old NAS secret will be found and renamed to the new record.</div>');
                        }
                        appendTerminalLine('<div class="text-warning mb-1">[' + ts2 + '] [PUSH] Pushing RADIUS configuration to radcheck/radreply...</div>');

                        var pushData = data + "&previous_pppoe_username=" + encodeURIComponent(res.previous_pppoe_username || "");

                        $.ajax({
                            url: "../../ajax/subscribers/radius_push.php",
                            method: "POST",
                            data: pushData,
                            dataType: "json",
                            timeout: 90000
                        })
                            .done(function (res2) {
                                var ts3 = new Date().toLocaleTimeString();
                                if (res2 && res2.success) {
                                    appendTerminalLine('<div class="text-success mb-1">[' + ts3 + '] [PUSH] RADIUS configuration pushed successfully.</div>');
                                    appendTerminalLine('<div class="text-warning mb-1">[' + ts3 + '] [COMMAND] <span class="text-white font-monospace fw-bold">' + esc(cmd) + '</span></div>');
                                    appendTerminalLine('<div class="text-info mb-2">[' + ts3 + '] [CONNECTING] Dispatching CLI command over login protocol...</div>');

                                    $.ajax({
                                        url: "../../ajax/subscribers/execute_ppp.php",
                                        method: "POST",
                                        data: pushData,
                                        dataType: "json",
                                        timeout: 90000
                                    })
                                        .done(function (res3) {
                                            var ts4 = new Date().toLocaleTimeString();
                                            if (res3 && res3.success) {
                                                appendTerminalLine('<div class="text-success fw-bold mt-2">[' + ts4 + '] <i class="bi bi-check-circle-fill me-1"></i> [SUCCESS] ' + esc(res3.message || "PPP command executed on NAS successfully!") + '</div>');
                                                if (res3.output) {
                                                    appendTerminalLine('<div class="p-2 my-2 border-start border-success border-3 text-light bg-dark font-monospace"><pre class="m-0" style="color: #00ff66; white-space: pre-wrap;">' + esc(res3.output) + '</pre></div>');
                                                } else {
                                                    appendTerminalLine('<div class="ps-3 text-muted-c my-1 small">Return status: 0 (Secret created / profile associated).</div>');
                                                }
                                                $("#pppTerminalStatus").attr("class", "badge text-bg-success font-monospace").html('<i class="bi bi-check-circle me-1"></i> Execution Successful');
                                            } else {
                                                var err3 = (res3 && res3.message) || "Failed to execute PPP command on NAS.";
                                                appendTerminalLine('<div class="text-danger fw-bold mt-2">[' + ts4 + '] <i class="bi bi-x-circle-fill me-1"></i> [ERROR] ' + esc(err3) + '</div>');
                                                if (res3 && res3.output) {
                                                    appendTerminalLine('<div class="p-2 my-2 border-start border-danger border-3 text-warning bg-dark font-monospace"><pre class="m-0 text-warning" style="white-space: pre-wrap;">' + esc(res3.output) + '</pre></div>');
                                                }
                                                $("#pppTerminalStatus").attr("class", "badge text-bg-danger font-monospace").html('<i class="bi bi-exclamation-triangle me-1"></i> Execution Failed');
                                            }
                                        })
                                        .fail(function () {
                                            var ts4 = new Date().toLocaleTimeString();
                                            appendTerminalLine('<div class="text-danger fw-bold mt-2">[' + ts4 + '] <i class="bi bi-x-circle-fill me-1"></i> [ERROR] Network request failed while executing the PPP command.</div>');
                                            $("#pppTerminalStatus").attr("class", "badge text-bg-danger font-monospace").html('<i class="bi bi-exclamation-triangle me-1"></i> Request Error');
                                        })
                                        .always(function () {
                                            $("#btnReExecutePpp").prop("disabled", false);
                                        });
                                } else {
                                    var err2 = (res2 && res2.message) || "Failed to push RADIUS configuration.";
                                    appendTerminalLine('<div class="text-danger fw-bold mt-2">[' + ts3 + '] <i class="bi bi-x-circle-fill me-1"></i> [ERROR] [PUSH] ' + esc(err2) + '</div>');
                                    if (res2 && res2.output) {
                                        appendTerminalLine('<div class="p-2 my-2 border-start border-danger border-3 text-warning bg-dark font-monospace"><pre class="m-0 text-warning" style="white-space: pre-wrap;">' + esc(res2.output) + '</pre></div>');
                                    }
                                    $("#pppTerminalStatus").attr("class", "badge text-bg-danger font-monospace").html('<i class="bi bi-exclamation-triangle me-1"></i> Push Failed');
                                    $("#btnReExecutePpp").prop("disabled", false);
                                }
                            })
                            .fail(function () {
                                var ts3 = new Date().toLocaleTimeString();
                                appendTerminalLine('<div class="text-danger fw-bold mt-2">[' + ts3 + '] <i class="bi bi-x-circle-fill me-1"></i> [ERROR] Network request failed while pushing RADIUS configuration.</div>');
                                $("#pppTerminalStatus").attr("class", "badge text-bg-danger font-monospace").html('<i class="bi bi-exclamation-triangle me-1"></i> Push Error');
                                $("#btnReExecutePpp").prop("disabled", false);
                            });
                    } else {
                        appendTerminalLine('<div class="text-danger fw-bold mt-2">[' + ts2 + '] <i class="bi bi-x-circle-fill me-1"></i> [ERROR] Failed to save subscriber network details: ' + esc((res && res.message) || "Validation failed") + '</div>');
                        $("#pppTerminalStatus").attr("class", "badge text-bg-danger font-monospace").html('<i class="bi bi-exclamation-triangle me-1"></i> Save Failed');
                        $("#btnReExecutePpp").prop("disabled", false);
                    }
                })
                .fail(function () {
                    var ts2 = new Date().toLocaleTimeString();
                    appendTerminalLine('<div class="text-danger fw-bold mt-2">[' + ts2 + '] <i class="bi bi-x-circle-fill me-1"></i> [ERROR] Network request failed while saving details.</div>');
                    $("#pppTerminalStatus").attr("class", "badge text-bg-danger font-monospace").html('<i class="bi bi-exclamation-triangle me-1"></i> Save Error');
                    $("#btnReExecutePpp").prop("disabled", false);
                });
        }

        $("#btnReExecutePpp").on("click", function () {
            runSavePushExecute();
        });

        $("#networkSavePushBtn").on("click", function () {
            if ($("#ntw_auth_type").val() === "pppoe" && $("#ntw_auth_field").val() === "device") {
                runSavePushExecute();
                return;
            }
            var data = $("#networkForm").serialize();
            var btn = $("#networkSavePushBtn");
            var saveBtn = $("#networkSaveBtn");
            btn.prop("disabled", true);
            if (saveBtn.length) {
                saveBtn.prop("disabled", true);
            }
            $.ajax({
                url: "../../ajax/subscribers/quick_update.php",
                method: "POST",
                data: data,
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        var pushData = data + "&previous_pppoe_username=" + encodeURIComponent(res.previous_pppoe_username || "");
                        $.ajax({
                            url: "../../ajax/subscribers/radius_push.php",
                            method: "POST",
                            data: pushData,
                            dataType: "json"
                        })
                            .done(function (res2) {
                                if (res2 && res2.success) {
                                    var title2 = res2.message || "Network details saved and RADIUS configuration pushed!";
                                    if (res2.device_command) {
                                        title2 = (res2.device_command.indexOf("profile=default") !== -1 ? "RADIUS pushed, PPP secret sent to NAS (default profile)." : "RADIUS pushed, PPP secret sent to NAS.");
                                    }
                                    Swal.fire({ icon: "success", title: title2, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                                    setTimeout(reloadWithTab, 700);
                                } else {
                                    Swal.fire({ icon: "error", title: (res2 && res2.message) || "Saved but failed to push RADIUS configuration.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                                    btn.prop("disabled", false);
                                    if (saveBtn.length) {
                                        saveBtn.prop("disabled", false);
                                    }
                                }
                            })
                            .fail(function () {
                                Swal.fire({ icon: "error", title: "Saved but failed to push RADIUS configuration.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                                btn.prop("disabled", false);
                                if (saveBtn.length) {
                                    saveBtn.prop("disabled", false);
                                }
                            });
                    } else {
                        Swal.fire({ icon: "error", title: (res && res.message) || "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        btn.prop("disabled", false);
                        if (saveBtn.length) {
                            saveBtn.prop("disabled", false);
                        }
                    }
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to save network details.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    btn.prop("disabled", false);
                    if (saveBtn.length) {
                        saveBtn.prop("disabled", false);
                    }
                });
        });

        $("#btnPushRadius").on("click", function () {
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/subscribers/radius_push.php",
                method: "POST",
                data: $("#networkForm").serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        Swal.fire({ icon: "success", title: res.message || "RADIUS configuration pushed!", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    } else {
                        Swal.fire({ icon: "error", title: (res && res.message) || "Failed to push RADIUS configuration.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    }
                    btn.prop("disabled", false);
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to push RADIUS configuration.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    btn.prop("disabled", false);
                });
        });

        $("#profilePersonalForm").on("submit", function (e) {
            e.preventDefault();
            var btn = $("#profileSaveBtn");
            if (btn.length) {
                btn.prop("disabled", true);
            }
            $.ajax({
                url: "../../ajax/subscribers/save_profile.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        Swal.fire({ icon: "success", title: res.message || "Personal information saved!", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        setTimeout(reloadWithTab, 700);
                    } else {
                        Swal.fire({ icon: "error", title: (res && res.message) || "Failed to save.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                        if (btn.length) {
                            btn.prop("disabled", false);
                        }
                    }
                })
                .fail(function () {
                    Swal.fire({ icon: "error", title: "Failed to save personal information.", toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
                    if (btn.length) {
                        btn.prop("disabled", false);
                    }
                });
        });
    });
</script>
</body>
</html>