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

// --- page source checks ---
$page = file_get_contents($root . '/pages/networks/high-readings.php');
check('page keeps networks.view guard', strpos($page, "auth_require_permission('networks.view')") !== false);
check('page loads onu_link_status optical rows', strpos($page, 'FROM onu_link_status ol') !== false);
check('page joins subscriber_onu for mapping', strpos($page, 'JOIN subscriber_onu so') !== false);
check('page joins zones', strpos($page, 'LEFT JOIN zones z') !== false);
check('page joins nodes for NAP', strpos($page, 'LEFT JOIN nodes n ON n.id = s.node_id') !== false);
check('page filters non-empty onu_rx in SQL', strpos($page, 'ol.onu_rx IS NOT NULL AND ol.onu_rx <> ""') !== false);
check('page applies -23 dBm threshold', strpos($page, '-23.0') !== false);
check('page has high reading table', strpos($page, 'id="hrTable"') !== false);
check('page has ONU Rx column', strpos($page, '>ONU Rx</th>') !== false);
check('page has OLT Rx column', strpos($page, '>OLT Rx</th>') !== false);
check('page shows warning badge for high reading', strpos($page, 'bg-warning text-dark') !== false);
check('page supports create ticket action', strpos($page, "auth_can('tickets.create')") !== false);

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar has High Readings menu', strpos($sidebar, "'high-readings'") !== false);
check('sidebar links to high-readings page', strpos($sidebar, 'pages/networks/high-readings.php') !== false);
check('sidebar High Readings under Main section', strpos($sidebar, "'high-readings'") !== false && strpos($sidebar, "'monitoring'") !== false);

// --- data semantics (transactional) ---
db_query('START TRANSACTION');

$oltId = db_insert('olt_devices', [
    'model' => 'VSOL HR Test',
    'device_type' => 'VSOL',
    'management_protocol' => 'telnet',
    'management_ip' => '127.0.0.1',
    'management_port' => 1,
    'device_code' => 'TEST-OLT-HR',
    'pon_port_count' => 1,
    'number_of_boards' => 1,
    'onu_max' => 64,
    'is_active' => 1,
    'poller_enabled' => 0,
    'note' => 'test',
]);

$planId = (int) db_fetch_one('SELECT id FROM internet_plans ORDER BY id ASC LIMIT 1')['id'];

function make_hr_subscriber(int $planId, string $uniq): int
{
    return db_insert('subscribers', [
        'first_name' => 'High',
        'last_name' => 'Sub' . $uniq,
        'barangay' => 'Barangay',
        'city' => 'City',
        'province' => 'Province',
        'plan_id' => $planId,
        'status' => 'active',
        'node_id' => null,
        'latitude' => 14.5,
        'longitude' => 121.0,
        'pppoe_username' => 'hr_' . $uniq,
        'radius_password' => 'secret',
    ]);
}

// 1) ONU Rx -20 dBm (> -23) -> HIGH reading
$s1 = make_hr_subscriber($planId, 'A');
db_insert('subscriber_onu', ['subscriber_id' => $s1, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 1, 'ont_serial' => 'HRTEST001']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 1, 'ont_serial' => 'HRTEST001',
    'state' => 'online', 'raw_state' => 'working', 'onu_rx' => '-20.00', 'olt_rx' => '-30.00',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

// 2) ONU Rx -28 dBm (<= -23) -> NOT high
$s2 = make_hr_subscriber($planId, 'B');
db_insert('subscriber_onu', ['subscriber_id' => $s2, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 2, 'ont_serial' => 'HRTEST002']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 2, 'ont_serial' => 'HRTEST002',
    'state' => 'online', 'raw_state' => 'working', 'onu_rx' => '-28.00', 'olt_rx' => '-30.00',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

// 3) ONU Rx -23.00 exactly -> boundary NOT high (strict >)
$s3 = make_hr_subscriber($planId, 'C');
db_insert('subscriber_onu', ['subscriber_id' => $s3, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 3, 'ont_serial' => 'HRTEST003']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 3, 'ont_serial' => 'HRTEST003',
    'state' => 'online', 'raw_state' => 'working', 'onu_rx' => '-23.00', 'olt_rx' => '-30.00',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

// 4) ONU Rx empty -> ignored
$s4 = make_hr_subscriber($planId, 'D');
db_insert('subscriber_onu', ['subscriber_id' => $s4, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 4, 'ont_serial' => 'HRTEST004']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 4, 'ont_serial' => 'HRTEST004',
    'state' => 'online', 'raw_state' => 'working', 'onu_rx' => '', 'olt_rx' => '',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

// 5) Non-numeric onu_rx -> ignored
$s5 = make_hr_subscriber($planId, 'E');
db_insert('subscriber_onu', ['subscriber_id' => $s5, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 5, 'ont_serial' => 'HRTEST005']);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 5, 'ont_serial' => 'HRTEST005',
    'state' => 'online', 'raw_state' => 'working', 'onu_rx' => 'N/A', 'olt_rx' => 'N/A',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

$rows = db_fetch_all(
    'SELECT ol.onu_rx, s.id AS subscriber_id
     FROM onu_link_status ol
     JOIN subscriber_onu so ON so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index
     JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     WHERE ol.onu_rx IS NOT NULL AND ol.onu_rx <> ""'
);

$high = [];
foreach ($rows as $row) {
    $rx = trim((string) $row['onu_rx']);
    if ($rx === '' || !is_numeric($rx)) {
        continue;
    }
    if ((float) $rx > -23.0) {
        $high[(int) $row['subscriber_id']] = $rx;
    }
}

check('above -23 counted (-20)', isset($high[$s1]) && $high[$s1] === '-20.00');
check('below -23 excluded (-28)', !isset($high[$s2]));
check('exactly -23 excluded (strict >)', !isset($high[$s3]));
check('empty onu_rx excluded', !isset($high[$s4]));
check('non-numeric onu_rx excluded', !isset($high[$s5]));

db_query('ROLLBACK');

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
