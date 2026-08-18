<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

tech_require();

$id = (int) ($_GET['id'] ?? 0);

$ticket = db_fetch_one(
    'SELECT t.*, CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            CONCAT(e.first_name, " ", e.last_name) AS assigned_name,
            tm.name AS team_name,
            s.latitude, s.longitude, s.port_number AS nap_port,
            s.node_id AS subscriber_node_id,
            n.name AS nap_name, n.latitude AS node_latitude, n.longitude AS node_longitude
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN nodes n ON n.id = s.node_id AND n.deleted_at IS NULL
     LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL
     LEFT JOIN teams tm ON tm.id = t.team_id AND tm.deleted_at IS NULL
     WHERE t.id = :id AND t.deleted_at IS NULL',
    ['id' => $id]
);

if ($ticket === null) {
    header('Location: tickets.php');
    exit;
}

$affectedRows = db_fetch_all(
    'SELECT ts.id AS ts_id, ts.subscriber_id, s.first_name, s.middle_name, s.last_name, s.suffix,
            s.pppoe_username, s.status AS subscriber_status,
            s.latitude, s.longitude, s.port_number, s.general_address, s.mobile_number,
            n.latitude AS node_latitude, n.longitude AS node_longitude, n.name AS node_name,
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

$isGroupRepair = count($affectedRows) > 1;

$napList = db_fetch_all(
    'SELECT id, name FROM nodes WHERE deleted_at IS NULL AND is_active = 1 AND type IN ("NAP", "Access Point") ORDER BY name'
);

$h = function (mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$gpsText = function (?string $lat, ?string $lng, ?string $nodeLat = null, ?string $nodeLng = null): string {
    if (($lat === null || $lat === '') && ($nodeLat === null || $nodeLat === '')) {
        return '';
    }
    $lat = ($lat === null || $lat === '') ? $nodeLat : $lat;
    $lng = ($lng === null || $lng === '') ? $nodeLng : $lng;
    return rtrim(rtrim((string) $lat, '0'), '.') . ', ' . rtrim(rtrim((string) $lng, '0'), '.');
};

$gpsPair = function (?string $lat, ?string $lng, ?string $nodeLat = null, ?string $nodeLng = null): array {
    $lat = ($lat === null || $lat === '') ? $nodeLat : $lat;
    $lng = ($lng === null || $lng === '') ? $nodeLng : $lng;
    return [$lat, $lng];
};

$statusBadge = match ($ticket['status']) {
    'open' => 'primary',
    'in_progress' => 'warning',
    'resolved' => 'success',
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
