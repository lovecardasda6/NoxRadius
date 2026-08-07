<?php

declare(strict_types=1);

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';
require_once 'C:/laragon/www/NoxRadius/helpers/subscribers.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$pass = 0;
$fail = 0;
function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS: $name\n"; }
    else { $fail++; echo "FAIL: $name\n"; }
}

// --- Migration: unique serial key on subscriber_onu ---
$migration = file_get_contents('C:/laragon/www/NoxRadius/database/migrations/20260807210000_add_unique_serial_to_subscriber_onu.sql');
check('migration exists', $migration !== false);
check('migration adds unique key on ont_serial', strpos($migration, 'UNIQUE KEY') !== false && strpos($migration, 'ont_serial') !== false);

// --- Monitoring page shows Unregistered classification + map link ---
$mon = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('monitoring joins subscriber_onu', strpos($mon, 'subscriber_onu') !== false);
check('monitoring joins subscribers', strpos($mon, 'LEFT JOIN subscribers') !== false);
check('monitoring maps by serial', strpos($mon, 'so.ont_serial = ol.ont_serial') !== false);
check('monitoring has Unregistered badge', strpos($mon, 'bg-unregistered') !== false);
check('monitoring Map button links to onu-info', strpos($mon, 'btn-map-onu') !== false && strpos($mon, 'onu-info.php?olt_id=') !== false);

// --- onu-info matches by serial fallback and offers subscriber search mapping ---
$info = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/onu-info.php');
check('onu-info maps by serial fallback', strpos($info, 'so.ont_serial = :serial') !== false);
check('onu-info wires tag_onu endpoint', strpos($info, 'tag_onu.php') !== false);
check('onu-info sends serial on mapping form', strpos($info, 'ont_serial') !== false && strpos($info, 'mapOnuForm') !== false);
check('onu-info has subscriber search', strpos($info, 'subscribers/search.php') !== false);
check('onu-info search uses DataTable', strpos($info, 'mapSubscriberTable') !== false && strpos($info, '.DataTable(') !== false);

// --- tag_onu allows serial-only mapping when ONU list is wiped ---
$tag = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/tag_onu.php');
check('tag_onu resolves serial from caller', strpos($tag, '$ontSerial === \'\'') !== false);
check('tag_onu checks serial uniqueness', strpos($tag, 'alreadySerial') !== false && strpos($tag, 'This ONT serial is already tagged') !== false);
check('tag_onu stores serial on insert', strpos($tag, "'ont_serial' => \$ontSerial") !== false);

// --- Functional: map by serial even with onu_link_status empty (list wiped) ---
$bootstrap = 'C:/Users/PON/AppData/Local/Temp/opencode/serial_map_bootstrap.php';
$template = <<<'BOOT'
<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
session_start();
require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';
require_once 'C:/laragon/www/NoxRadius/helpers/subscribers.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';
$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
$stateFile = $argv[2] ?? '';
$extraFile = $argv[1] ?? '';
$state = [];
register_shutdown_function(function () use ($pdo, $stateFile, &$state) {
    $state['mapping'] = db_fetch_one('SELECT * FROM subscriber_onu');
    if ($stateFile !== '') { file_put_contents($stateFile, json_encode($state)); }
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
});
$pdo->query('DELETE FROM subscriber_onu');
$pdo->query('DELETE FROM onu_link_status');
$pdo->query('DELETE FROM olt_devices');
$pdo->query('DELETE FROM subscribers');

$oltId = db_insert('olt_devices', [
    'node_id' => null, 'model' => 'VSOL Test', 'management_ip' => '10.99.0.254',
    'management_port' => 23, 'snmp_version' => '', 'snmp_community' => '',
    'pon_port_count' => 1, 'onu_max' => 64, 'poller_enabled' => 0, 'note' => '',
]);
$subscriberId = db_insert('subscribers', [
    'first_name' => 'Serial', 'middle_name' => '', 'last_name' => 'MapTest',
    'suffix' => '', 'plan_id' => null, 'node_id' => null, 'port_number' => '',
    'status' => 'active', 'pppoe_username' => 'serial-map-' . getmypid(),
    'radius_password' => 'secret', 'barangay' => 'Test', 'city' => 'Test', 'province' => 'Test',
]);

$extra = json_decode(file_get_contents($extraFile) ?: '{}', true);
if (!is_array($extra)) { $extra = []; }

// When pre_map is set, simulate an already-existing mapping for the same serial.
if (!empty($extra['pre_map'])) {
    db_insert('subscriber_onu', [
        'subscriber_id' => $subscriberId,
        'olt_id' => $oltId,
        'pon_port' => 1,
        'onu_index' => 3,
        'ont_serial' => 'VSOL-SERIAL-001',
        'created_by' => 1,
    ]);
}

// onu_link_status is EMPTY (list wiped). Map purely by serial.
$_POST = array_merge([
    'csrf_token' => csrf_token(),
    'olt_id' => (string) $oltId,
    'pon_port' => '1',
    'onu_index' => '3',
    'ont_serial' => 'VSOL-SERIAL-001',
    'subscriber_id' => (string) $subscriberId,
], $extra);
include 'C:/laragon/www/NoxRadius/ajax/networks/tag_onu.php';
BOOT;
file_put_contents($bootstrap, $template);

function run_serial_bootstrap(array $extra = []): array
{
    global $bootstrap;
    $extraFile = 'C:/Users/PON/AppData/Local/Temp/opencode/serial_extra_' . getmypid() . '.json';
    $stateFile = 'C:/Users/PON/AppData/Local/Temp/opencode/serial_state_' . getmypid() . '.json';
    file_put_contents($extraFile, json_encode($extra));
    @unlink($stateFile);
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($bootstrap) . ' ' . escapeshellarg($extraFile) . ' ' . escapeshellarg($stateFile) . ' 2>&1';
    $out = shell_exec($cmd);
    $decoded = json_decode((string) $out, true);
    $state = file_exists($stateFile) ? json_decode((string) file_get_contents($stateFile), true) : null;
    @unlink($extraFile);
    @unlink($stateFile);
    return [
        'response' => is_array($decoded) ? $decoded : ['success' => false, 'message' => (string) $out],
        'state' => $state,
    ];
}

// 1. Map by serial with the ONU list wiped -> should succeed.
$res = run_serial_bootstrap([]);
check('serial-only mapping succeeds after list wipe', isset($res['response']['success']) && $res['response']['success'] === true);
$map = $res['state']['mapping'] ?? null;
check('subscriber_onu row created', $map !== null);
check('serial persisted', is_array($map) && ($map['ont_serial'] ?? '') === 'VSOL-SERIAL-001');
check('subscriber linked', is_array($map) && (int) ($map['subscriber_id'] ?? 0) > 0);

// 2. Same serial already mapped -> rejected.
$res2 = run_serial_bootstrap(['pre_map' => true]);
check('duplicate serial mapping rejected', isset($res2['response']['success']) && $res2['response']['success'] === false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
