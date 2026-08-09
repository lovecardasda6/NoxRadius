<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/subscribers.php';
require_once __DIR__ . '/../helpers/olt.php';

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

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$root = __DIR__ . '/..';

$page = file_get_contents($root . '/pages/subscribers/index.php');

check('page requires olt helper', strpos($page, "helpers/olt.php") !== false);
check('page has Link Status column', strpos($page, 'Link Status</th>') !== false);
check('page has # column first', strpos($page, '<th style="width: 50px;">#</th>') !== false);
check('page joins subscriber_onu', strpos($page, 'LEFT JOIN subscriber_onu so') !== false);
check('page maps by ont serial', strpos($page, 'ol.ont_serial = so.ont_serial') !== false);
check('page picks freshest row per serial', strpos($page, 'MAX(last_seen) AS max_seen') !== false && strpos($page, 'MAX(id) AS max_id') !== false);
check('page renders olt_state_label', strpos($page, 'olt_state_label((string) $linkState') !== false);
check('page renders olt_state_color', strpos($page, 'olt_state_color((string) $linkState') !== false);
check('page has no-ont fallback', strpos($page, 'No ONT') !== false);
check('page has unknown fallback', strpos($page, 'Unknown') !== false);
check('page shows ont serial in row', strpos($page, 'style="word-break: break-all;"') !== false);

check('olt_state_label online', olt_state_label('online') === 'Online');
check('olt_state_label power outage', olt_state_label('offline_po') === 'Offline · Power');
check('olt_state_label los', olt_state_label('offline_los') === 'Offline · LOS');
check('olt_state_label unknown', olt_state_label('offline_unknown') === 'Offline');
check('olt_state_color online', olt_state_color('online') === '#16a34a');
check('olt_state_color power outage', olt_state_color('offline_po') === '#6b7280');
check('olt_state_color los', olt_state_color('offline_los') === '#dc2626');

db_query('START TRANSACTION');

$tempOltId = db_insert('olt_devices', [
    'model' => 'Test OLT',
    'management_ip' => '10.0.0.1',
    'pon_port_count' => 4,
    'onu_max' => 64,
    'poller_enabled' => 1,
]);
check('temp olt created', (int) $tempOltId > 0);

$planId = (int) (db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'] ?? 0);
check('plan exists for test', $planId > 0);

$uniq = 'LINK' . date('YmdHis');

$subId = db_insert('subscribers', [
    'first_name' => 'Link',
    'last_name' => 'Status Test',
    'barangay' => 'Test Barangay',
    'city' => 'Test City',
    'province' => 'Test Province',
    'client_type' => 'Residential',
    'plan_id' => $planId,
    'status' => 'active',
    'pppoe_username' => $uniq . '_sub',
    'radius_password' => '1234567890',
]);
check('subscriber created', (int) $subId > 0);

$noMapSubId = db_insert('subscribers', [
    'first_name' => 'No',
    'last_name' => 'Mapping',
    'barangay' => 'Test Barangay',
    'city' => 'Test City',
    'province' => 'Test Province',
    'client_type' => 'Residential',
    'plan_id' => $planId,
    'status' => 'active',
    'pppoe_username' => $uniq . '_nomap',
    'radius_password' => '1234567890',
]);
check('no-map subscriber created', (int) $noMapSubId > 0);

db_insert('subscriber_onu', [
    'subscriber_id' => $subId,
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 1,
    'ont_serial' => 'TESTONU0001',
]);

$firstId = db_insert('onu_link_status', [
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 1,
    'ont_serial' => 'TESTONU0001',
    'state' => 'offline_los',
    'raw_state' => 'LOS',
    'last_seen' => date('Y-m-d H:i:s'),
    'source' => 'poller',
]);

$secondId = db_insert('onu_link_status', [
    'olt_id' => $tempOltId,
    'pon_port' => 2,
    'onu_index' => 1,
    'ont_serial' => 'TESTONU0001',
    'state' => 'offline_po',
    'raw_state' => 'Dying Gasp',
    'last_seen' => date('Y-m-d H:i:s'),
    'source' => 'poller',
]);

check('two link rows inserted', (int) $firstId > 0 && (int) $secondId > 0 && (int) $secondId > (int) $firstId);

$mapped = db_fetch_one(
    'SELECT s.id, so.ont_serial, ol.state AS link_state
     FROM subscribers s
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     LEFT JOIN (
         SELECT ls.ont_serial, ls.state
         FROM onu_link_status ls
         INNER JOIN (
             SELECT ont_serial, MAX(last_seen) AS max_seen
             FROM onu_link_status
             WHERE ont_serial IS NOT NULL AND ont_serial <> \'\'
             GROUP BY ont_serial
         ) lm ON lm.ont_serial = ls.ont_serial AND lm.max_seen = ls.last_seen
         INNER JOIN (
             SELECT ont_serial, last_seen, MAX(id) AS max_id
             FROM onu_link_status
             WHERE ont_serial IS NOT NULL AND ont_serial <> \'\'
             GROUP BY ont_serial, last_seen
         ) lt ON lt.ont_serial = ls.ont_serial AND lt.last_seen = ls.last_seen AND lt.max_id = ls.id
     ) ol ON ol.ont_serial = so.ont_serial
     WHERE s.id = :id',
    ['id' => $subId]
);
check('serial map found', $mapped !== null && $mapped['ont_serial'] === 'TESTONU0001');
check('latest per serial wins', $mapped !== null && $mapped['link_state'] === 'offline_po');
check('power outage reason maps', $mapped !== null && olt_state_label((string) $mapped['link_state']) === 'Offline · Power');

$noMap = db_fetch_one(
    'SELECT s.id, so.ont_serial, ol.state AS link_state
     FROM subscribers s
     LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
     LEFT JOIN (
         SELECT ls.ont_serial, ls.state
         FROM onu_link_status ls
         INNER JOIN (
             SELECT ont_serial, MAX(last_seen) AS max_seen
             FROM onu_link_status
             WHERE ont_serial IS NOT NULL AND ont_serial <> \'\'
             GROUP BY ont_serial
         ) lm ON lm.ont_serial = ls.ont_serial AND lm.max_seen = ls.last_seen
         INNER JOIN (
             SELECT ont_serial, last_seen, MAX(id) AS max_id
             FROM onu_link_status
             WHERE ont_serial IS NOT NULL AND ont_serial <> \'\'
             GROUP BY ont_serial, last_seen
         ) lt ON lt.ont_serial = ls.ont_serial AND lt.last_seen = ls.last_seen AND lt.max_id = ls.id
     ) ol ON ol.ont_serial = so.ont_serial
     WHERE s.id = :id',
    ['id' => $noMapSubId]
);
check('unmapped subscriber has null link', $noMap !== null && $noMap['ont_serial'] === null && $noMap['link_state'] === null);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
