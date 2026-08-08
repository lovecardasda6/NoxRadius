<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/db_helper.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';
require_once 'C:/laragon/www/NoxRadius/helpers/onu_alert.php';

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

// ---------------------------------------------------------------------------
// 1. Migration: serial index on onu_link_status
// ---------------------------------------------------------------------------
check(
    'migration file exists',
    is_file('C:/laragon/www/NoxRadius/database/migrations/20260809010000_add_onu_link_status_serial_index.sql')
);
check(
    'migration recorded as applied',
    db_fetch_one('SELECT id FROM migrations WHERE filename = :f', ['f' => '20260809010000_add_onu_link_status_serial_index.sql']) !== null
);
$indexes = array_column(
    DatabaseFactory::get_db_connection()->query('SHOW INDEX FROM onu_link_status')->fetchAll(PDO::FETCH_ASSOC),
    'Key_name'
);
check('onu_link_status has serial index', in_array('idx_link_serial', $indexes, true));

// ---------------------------------------------------------------------------
// 2. Source wiring: serial-first helpers exist
// ---------------------------------------------------------------------------
check('olt helper has by-serial resolver', function_exists('olt_link_status_by_serial'));
check('olt helper has live serial resolver', function_exists('olt_resolve_live_onu_by_serial'));

$oltHelper = file_get_contents('C:/laragon/www/NoxRadius/helpers/olt.php');
check('upsert relocates serial across slots', strpos($oltHelper, 'WHERE olt_id = :olt AND ont_serial = :serial') !== false);

$losPage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/los-subscribers.php');
check('los-subscribers joins by serial first', strpos($losPage, 'so.ont_serial = ol.ont_serial') !== false);

$waitingPage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/waiting-auth.php');
check('waiting-auth joins by serial first', strpos($waitingPage, 'so.ont_serial = ol.ont_serial') !== false);

$alertHelper = file_get_contents('C:/laragon/www/NoxRadius/helpers/onu_alert.php');
check('onu_alert offenders join by serial first', strpos($alertHelper, 'so.ont_serial = ol.ont_serial') !== false);
check('onu_alert resolves recovered by serial', strpos($alertHelper, 'WHERE olt_id = :olt AND ont_serial = :serial') !== false);

$viewPage = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/view.php');
check('subscriber view joins link status by serial', strpos($viewPage, 'ol.ont_serial = so.ont_serial') !== false);

$fetchEndpoint = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/onu_live_fetch.php');
check('live fetch accepts ont_serial', strpos($fetchEndpoint, 'ont_serial') !== false);
check('live fetch resolves serial before fetch', strpos($fetchEndpoint, 'olt_resolve_live_onu_by_serial') !== false);

$infoPage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/onu-info.php');
check('onu-info resolves by serial', strpos($infoPage, 'ol.ont_serial = :serial') !== false);
check('onu-info exposes serial to JS', strpos($infoPage, 'NX_ONU_SERIAL') !== false);
check('onu-info sends serial to live fetch', strpos($infoPage, 'ont_serial: serialQ') !== false);

$authPage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/onu-authorize.php');
check('onu-authorize resolves by serial', strpos($authPage, 'ol.ont_serial = :serial') !== false);

$monitorPage = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('monitoring passes serial to onu-info', strpos($monitorPage, 'ont_serial=') !== false);

// ---------------------------------------------------------------------------
// 3. Behavior: serial-aware upsert + by-serial lookups
// ---------------------------------------------------------------------------
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$tempOltId = db_insert('olt_devices', [
    'model' => 'Serial Test OLT',
    'management_ip' => '10.0.0.1',
    'pon_port_count' => 4,
    'onu_max' => 64,
    'poller_enabled' => 1,
]);
check('temp olt created', (int) $tempOltId > 0);

$planId = (int) (db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'] ?? 0);
check('plan exists for test', $planId > 0);

$uniq = 'SER' . date('YmdHis');
$serialA = 'SERA' . $uniq;
$serialB = 'SERB' . $uniq;

$subId = db_insert('subscribers', [
    'first_name' => 'Serial',
    'last_name' => 'Mapping Test',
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

db_insert('subscriber_onu', [
    'subscriber_id' => $subId,
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 1,
    'ont_serial' => $serialA,
]);

olt_upsert_link_status([
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 1,
    'ont_serial' => $serialA,
    'state' => 'offline_los',
    'raw_state' => 'LOS',
], 'test');

$atA = db_fetch_one('SELECT * FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 1', ['olt' => $tempOltId]);
check('upsert creates row at index A', $atA !== null && $atA['ont_serial'] === $serialA);
check('serial resolver finds row at index A', olt_link_status_by_serial($tempOltId, strtolower($serialA)) !== null);

olt_upsert_link_status([
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 2,
    'ont_serial' => $serialA,
    'state' => 'online',
    'raw_state' => 'Working',
], 'test');

$atB = db_fetch_one('SELECT * FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 2', ['olt' => $tempOltId]);
$staleA = db_fetch_one('SELECT * FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 1', ['olt' => $tempOltId]);
$serialCount = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM onu_link_status WHERE olt_id = :olt AND ont_serial = :s', ['olt' => $tempOltId, 's' => $serialA])['c'] ?? 0);
check('serial moved to index B', $atB !== null && $atB['ont_serial'] === $serialA && $atB['state'] === 'online');
check('stale row at index A removed', $staleA === null);
check('exactly one row per serial', $serialCount === 1);
check('by-serial resolver follows move', olt_link_status_by_serial($tempOltId, $serialA) !== null && (int) olt_link_status_by_serial($tempOltId, $serialA)['onu_index'] === 2);

olt_upsert_link_status([
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 2,
    'ont_serial' => $serialB,
    'state' => 'offline_po',
    'raw_state' => 'Dying Gasp',
], 'test');

$slotB = db_fetch_one('SELECT * FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 2', ['olt' => $tempOltId]);
$serialACount = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM onu_link_status WHERE olt_id = :olt AND ont_serial = :s', ['olt' => $tempOltId, 's' => $serialA])['c'] ?? 0);
check('new serial takes over the slot', $slotB !== null && $slotB['ont_serial'] === $serialB);
check('displaced serial has no stale row', $serialACount === 0);

// same-slot re-upsert with same state does not bump last_change
$before = db_fetch_one('SELECT last_change FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 2', ['olt' => $tempOltId]);
sleep(1);
olt_upsert_link_status([
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 2,
    'ont_serial' => $serialB,
    'state' => 'offline_po',
], 'test');
$after = db_fetch_one('SELECT last_change FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 2', ['olt' => $tempOltId]);
check('same-state upsert keeps last_change', $before !== null && $after !== null && $before['last_change'] === $after['last_change']);

// ---------------------------------------------------------------------------
// 4. Serial-first subscriber join survives a PON/ONU change
// ---------------------------------------------------------------------------
olt_upsert_link_status([
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 1,
    'ont_serial' => $serialA,
    'state' => 'offline_los',
    'raw_state' => 'LOS',
], 'test');

$moved = db_fetch_one(
    'SELECT so.subscriber_id, ol.pon_port, ol.onu_index
     FROM onu_link_status ol
     JOIN subscriber_onu so
            ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
            OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
     WHERE ol.olt_id = :olt AND ol.state = "offline_los"',
    ['olt' => $tempOltId]
);
check('serial-first join matches after move', $moved !== null && (int) $moved['subscriber_id'] === (int) $subId && (int) $moved['onu_index'] === 1);

// no-serial fallback still works
$subNoSerial = db_insert('subscribers', [
    'first_name' => 'No',
    'last_name' => 'Serial',
    'barangay' => 'Test Barangay',
    'city' => 'Test City',
    'province' => 'Test Province',
    'client_type' => 'Residential',
    'plan_id' => $planId,
    'status' => 'active',
    'pppoe_username' => $uniq . '_noserial',
    'radius_password' => '1234567890',
]);
db_insert('subscriber_onu', [
    'subscriber_id' => $subNoSerial,
    'olt_id' => $tempOltId,
    'pon_port' => 3,
    'onu_index' => 1,
]);
olt_upsert_link_status([
    'olt_id' => $tempOltId,
    'pon_port' => 3,
    'onu_index' => 1,
    'state' => 'offline_unknown',
    'raw_state' => 'Offline',
], 'test');

$fallback = db_fetch_one(
    'SELECT so.subscriber_id
     FROM onu_link_status ol
     JOIN subscriber_onu so
            ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
            OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
     WHERE ol.olt_id = :olt AND ol.pon_port = 3 AND ol.onu_index = 1',
    ['olt' => $tempOltId]
);
check('pon/onu fallback join still works', $fallback !== null && (int) $fallback['subscriber_id'] === (int) $subNoSerial);

// ---------------------------------------------------------------------------
// 5. Open alerts resolve by serial when the ONU moves slot
// ---------------------------------------------------------------------------
$alertId = db_insert('onu_alerts', [
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 1,
    'ont_serial' => $serialA,
    'state' => 'offline_los',
    'message' => 'serial-mapping test alert',
    'status' => 'open',
    'sent_at' => date('Y-m-d H:i:s'),
]);
check('open alert created', (int) $alertId > 0);

// serial now online at index 2
olt_upsert_link_status([
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 2,
    'ont_serial' => $serialA,
    'state' => 'online',
    'raw_state' => 'Working',
], 'test');

onu_alert_resolve_recovered();

$resolvedAlert = db_fetch_one('SELECT status FROM onu_alerts WHERE id = :id', ['id' => $alertId]);
check('open alert resolved after serial recovered at new slot', $resolvedAlert !== null && $resolvedAlert['status'] === 'resolved');

// still-offline serial must NOT resolve its alert (serial B is present and offline)
olt_upsert_link_status([
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 1,
    'ont_serial' => $serialB,
    'state' => 'offline_po',
    'raw_state' => 'Dying Gasp',
], 'test');

$alertId2 = db_insert('onu_alerts', [
    'olt_id' => $tempOltId,
    'pon_port' => 1,
    'onu_index' => 1,
    'ont_serial' => $serialB,
    'state' => 'offline_po',
    'message' => 'serial-mapping test alert 2',
    'status' => 'open',
    'sent_at' => date('Y-m-d H:i:s'),
]);
onu_alert_resolve_recovered();
$stillOpen = db_fetch_one('SELECT status FROM onu_alerts WHERE id = :id', ['id' => $alertId2]);
check('still-offline serial alert stays open', $stillOpen !== null && $stillOpen['status'] === 'open');

// ---------------------------------------------------------------------------
// 6. Live serial resolution picks the current slot
// ---------------------------------------------------------------------------
class FakeVsolDriverForSerialTest
{
    public function poll(): array
    {
        return [
            ['pon_port' => 1, 'onu_index' => 3, 'ont_serial' => 'FAKESERIAL01', 'raw_state' => 'Working', 'state' => 'online'],
            ['pon_port' => 1, 'onu_index' => 9, 'ont_serial' => 'FAKESERIAL02', 'raw_state' => 'LOS', 'state' => 'offline_los'],
        ];
    }
}

$oltRow = ['id' => $tempOltId, 'management_ip' => '10.99.0.254', 'device_type' => 'VSOL', 'management_protocol' => 'telnet'];
$live = olt_resolve_live_onu_by_serial($oltRow, 'fakeserial01', new FakeVsolDriverForSerialTest());
check('live resolver matches serial case-insensitively', $live !== null && (int) $live['pon_port'] === 1 && (int) $live['onu_index'] === 3);
$liveNone = olt_resolve_live_onu_by_serial($oltRow, 'NOSUCHSERIAL', new FakeVsolDriverForSerialTest());
check('live resolver returns null for unknown serial', $liveNone === null);

$pdo->rollBack();

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
