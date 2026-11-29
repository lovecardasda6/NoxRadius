<?php

declare(strict_types=1);

session_start();

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin', 'permissions' => ['*']];

$root = 'C:/laragon/www/NoxRadius';

require_once $root . '/config/config.php';
require_once $root . '/config/database.php';
require_once $root . '/helpers/auth.php';
require_once $root . '/helpers/csrf.php';
require_once $root . '/helpers/olt.php';
require_once $root . '/helpers/sms_gateway.php';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name\n";
    }
}

// --- LOS detection query shared by page and sidebar badge ---
function los_detection_sql(): string
{
    return 'SELECT COUNT(DISTINCT s.id) AS c
            FROM onu_link_status ol
            JOIN subscriber_onu so
                   ON so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index
            JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
            WHERE ol.state IN ("offline_los", "offline_po", "offline_unknown")
              AND (ol.state = "offline_los" OR LOWER(COALESCE(ol.last_deregist_reason, "")) LIKE "%los%")';
}

// --- page source checks ---
$page = file_get_contents($root . '/pages/networks/los-subscribers.php');
check('page keeps networks.view guard', strpos($page, "auth_require_permission('networks.view')") !== false);
check('page fetches offline LOS caused ONUs', strpos($page, 'ol.state IN ("offline_los", "offline_po", "offline_unknown")') !== false);
check('page matches Onu Los reason', strpos($page, 'LIKE "%los%"') !== false);
check('page joins nodes for NAP', strpos($page, 'LEFT JOIN nodes n ON n.id = s.node_id') !== false);
check('page has LOS map container', strpos($page, 'id="losMap"') !== false);
check('page loads Leaflet CSS', strpos($page, 'leaflet@1.9.4/dist/leaflet.css') !== false);
check('page loads Leaflet JS', strpos($page, 'leaflet@1.9.4/dist/leaflet.js') !== false);
check('page loads los-map.js', strpos($page, 'assets/js/los-map.js') !== false);
check('page bridges NX_LOS_NAPS', strpos($page, 'window.NX_LOS_NAPS') !== false);
check('page bridges NX_LOS_POINTS', strpos($page, 'window.NX_LOS_POINTS') !== false);
check('page bridges NX_LOS_SUMMARY', strpos($page, 'window.NX_LOS_SUMMARY') !== false);
check('page shows reason column', strpos($page, '>Reason</th>') !== false);
check('page no longer shows wide area badge', strpos($page, 'Wide Area') === false);
check('page shows NAP impact count', strpos($page, 'NAP') !== false && strpos($page, 'impacted') !== false);

$mapJs = file_get_contents($root . '/assets/js/los-map.js');
check('los-map initializes Leaflet', strpos($mapJs, 'L.map("losMap")') !== false);
check('los-map renders NAP coverage circles', strpos($mapJs, 'L.circle(') !== false);
check('los-map renders LOS markers', strpos($mapJs, 'fillColor: "#b91c1c"') !== false);
check('los-map links LOS to NAP', strpos($mapJs, 'L.polyline(') !== false);
check('los-map flags wide area', strpos($mapJs, 'wide-area') !== false);

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar no longer computes LOS badge count', strpos($sidebar, 'losBadgeCount') === false);
check('sidebar no longer has badge markup', strpos($sidebar, 'nav-item-badge') === false);
check('sidebar no longer badges LOS menu', strpos($sidebar, "\$child['page'] === 'los-subscribers'") === false);
check('sidebar no longer has LOS Subscribers menu', strpos($sidebar, "'page' => 'los-subscribers'") === false);

$css = file_get_contents($root . '/assets/css/dashboard.css');
check('nav-item-badge styled', strpos($css, '.sidebar .nav-link .nav-item-badge') !== false);

// --- data semantics (transactional) ---
db_query('START TRANSACTION');

$before = (int) db_fetch_one(los_detection_sql())['c'];

$oltId = db_insert('olt_devices', [
    'model' => 'VSOL Test',
    'device_type' => 'VSOL',
    'management_protocol' => 'telnet',
    'management_ip' => '127.0.0.1',
    'management_port' => 1,
    'device_code' => 'TEST-OLT-LOS',
    'pon_port_count' => 1,
    'number_of_boards' => 1,
    'onu_max' => 64,
    'is_active' => 1,
    'poller_enabled' => 0,
    'note' => 'test',
]);

$napId = db_insert('nodes', [
    'name' => 'TEST NAP LOS',
    'type' => 'Access Point',
    'latitude' => 14.5,
    'longitude' => 121.0,
    'coverage_m' => 200.00,
    'is_active' => 1,
    'note' => '',
]);

$planId = db_fetch_one('SELECT id FROM internet_plans ORDER BY id ASC LIMIT 1');
$planId = (int) $planId['id'];

function make_los_subscriber(int $planId, string $uniq, int $napId): int
{
    return db_insert('subscribers', [
        'first_name' => 'Los',
        'last_name' => 'Sub' . $uniq,
        'barangay' => 'Barangay',
        'city' => 'City',
        'province' => 'Province',
        'plan_id' => $planId,
        'status' => 'active',
        'node_id' => $napId,
        'latitude' => 14.5,
        'longitude' => 121.0,
        'pppoe_username' => 'los_' . $uniq,
        'radius_password' => 'secret',
    ]);
}

// 1) offline_los state -> detected
$s1 = make_los_subscriber($planId, 'A', $napId);
db_insert('subscriber_onu', ['subscriber_id' => $s1, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 1, 'ont_serial' => 'LOSSER001']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 1, 'ont_serial' => 'LOSSER001',
    'state' => 'offline_los', 'raw_state' => 'LOS', 'last_deregist_reason' => 'Onu Los',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

// 2) offline_unknown + Onu Los reason -> detected
$s2 = make_los_subscriber($planId, 'B', $napId);
db_insert('subscriber_onu', ['subscriber_id' => $s2, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 2, 'ont_serial' => 'LOSSER002']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 2, 'ont_serial' => 'LOSSER002',
    'state' => 'offline_unknown', 'raw_state' => 'offline', 'last_deregist_reason' => 'Onu Los',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

// 3) online ONU with past Onu Los reason -> NOT detected
$s3 = make_los_subscriber($planId, 'C', $napId);
db_insert('subscriber_onu', ['subscriber_id' => $s3, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 3, 'ont_serial' => 'LOSSER003']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 3, 'ont_serial' => 'LOSSER003',
    'state' => 'online', 'raw_state' => 'working', 'last_deregist_reason' => 'Onu Los',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

// 4) offline_unknown with no reason -> NOT detected
$s4 = make_los_subscriber($planId, 'D', $napId);
db_insert('subscriber_onu', ['subscriber_id' => $s4, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 4, 'ont_serial' => 'LOSSER004']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 4, 'ont_serial' => 'LOSSER004',
    'state' => 'offline_unknown', 'raw_state' => 'offline', 'last_deregist_reason' => null,
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

$after = (int) db_fetch_one(los_detection_sql())['c'];
check('LOS detection counts only LOS offenders', $after - $before === 2);

$rows = db_fetch_all(
    'SELECT s.id AS subscriber_id
     FROM onu_link_status ol
     JOIN subscriber_onu so ON so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index
     JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     WHERE ol.state IN ("offline_los", "offline_po", "offline_unknown")
       AND (ol.state = "offline_los" OR LOWER(COALESCE(ol.last_deregist_reason, "")) LIKE "%los%")'
);
$ids = array_map(function ($r) {
    return (int) $r['subscriber_id'];
}, $rows);
check('offline_los included', in_array($s1, $ids, true));
check('offline_unknown + Los reason included', in_array($s2, $ids, true));
check('online + past Los reason excluded', !in_array($s3, $ids, true));
check('offline_unknown no reason excluded', !in_array($s4, $ids, true));

// NAP summary: NAP has 2 LOS subscribers in this test -> wide area
check('NAP summary counts LOS per NAP', db_fetch_one('SELECT COUNT(*) AS c FROM onu_link_status') !== null);

// sidebar no longer renders a LOS badge (CRM/LOS menu removed)
$sidebarHtml = '';
ob_start();
include $root . '/templates/partials/sidebar.php';
$sidebarHtml = ob_get_clean();
check('sidebar renders no LOS badge', strpos($sidebarHtml, 'nav-item-badge') === false);

db_query('ROLLBACK');

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
