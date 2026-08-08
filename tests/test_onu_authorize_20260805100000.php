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

$migration = file_get_contents('C:/laragon/www/NoxRadius/database/migrations/20260805100000_add_vlan_and_authorization_to_subscriber_onu.sql');
check('migration exists', $migration !== false);
check('migration adds vlan', strpos($migration, 'vlan') !== false);
check('migration adds authorized_at', strpos($migration, 'authorized_at') !== false);
check('migration adds authorized_by', strpos($migration, 'authorized_by') !== false);

$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/onu-authorize.php');
check('authorize page exists', $page !== false);
check('authorize page guarded by networks.view', strpos($page, "auth_require_permission('networks.view')") !== false);
check('authorize page posts to onu_authorize', strpos($page, 'onu_authorize.php') !== false);
check('authorize page has subscriber search', strpos($page, 'subscriber_id') !== false && strpos($page, 'search.php') !== false);
check('authorize page search by account id', strpos($page, 'Search subscriber name or account ID') !== false && strpos($page, 'account_id') !== false);
check('authorize page uses dropdown list', strpos($page, 'id="authSubscriberList"') !== false && strpos($page, 'subscriber-option') !== false);
check('authorize page defines BASE_URL in js', strpos($page, 'window.BASE_URL = ') !== false);
check('authorize page has zone field', strpos($page, 'zone_id') !== false);
check('authorize page has vlan field', strpos($page, 'vlan') !== false);
check('authorize page vlan is a select from vlans table', strpos($page, 'FROM vlans WHERE deleted_at IS NULL') !== false && strpos($page, 'id="authVlan"') !== false && strpos($page, 'name="vlan"') !== false);
check('authorize page has plan field', strpos($page, 'plan_id') !== false);
check('authorize page has nap field', strpos($page, 'node_id') !== false);
check('authorize page has port field', strpos($page, 'port_number') !== false);
check('authorize page has note field', strpos($page, 'note') !== false);

$ajax = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/onu_authorize.php');
check('ajax endpoint exists', $ajax !== false);
check('ajax guarded by subscribers.manage', strpos($ajax, "auth_require_permission('subscribers.manage')") !== false);
check('ajax requires csrf', strpos($ajax, 'csrf_require()') !== false);
check('ajax uses json_response', strpos($ajax, 'json_response(') !== false);
check('ajax audits action', strpos($ajax, 'audit_log(') !== false && strpos($ajax, 'Authorized ONU') !== false);
check('ajax validates vlan range', strpos($ajax, '4094') !== false);

$search = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/search.php');
check('search matches by account id', strpos($search, 'termId') !== false && strpos($search, '100000') !== false && strpos($search, 'account_id') !== false);

$waiting = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/waiting-auth.php');
check('waiting-auth has Authorize action', strpos($waiting, 'Authorize') !== false);
check('waiting-auth links to authorize page', strpos($waiting, 'onu-authorize.php') !== false);
check('waiting-auth Action column', strpos($waiting, 'Action') !== false);

// Functional: exercise the authorize flow via the real ajax endpoint (run in a subprocess,
// since json_response() calls exit()).
$bootstrap = 'C:/Users/PON/AppData/Local/Temp/opencode/auth_bootstrap.php';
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
    $state['tag'] = db_fetch_one('SELECT * FROM subscriber_onu');
    $state['sub'] = db_fetch_one('SELECT * FROM subscribers');
    if ($stateFile !== '') { file_put_contents($stateFile, json_encode($state)); }
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
});
$pdo->query('DELETE FROM subscriber_onu');
$pdo->query('DELETE FROM onu_link_status');
$pdo->query('DELETE FROM subscriber_reply');
$pdo->query('DELETE FROM subscriber_check');
$pdo->query('DELETE FROM internet_plan_reply');
$pdo->query('DELETE FROM internet_plan_check');
$pdo->query('DELETE FROM olt_devices');
$pdo->query('DELETE FROM subscribers');
$pdo->query('DELETE FROM internet_plans');
$pdo->query('DELETE FROM zones');
$pdo->query('DELETE FROM nodes');
$pdo->query('DELETE FROM vlans');

$oltId = db_insert('olt_devices', [
    'node_id' => null, 'model' => 'Test OLT AUTH', 'management_ip' => '10.99.0.10',
    'management_port' => 161, 'snmp_version' => '2c', 'snmp_community' => 'public',
    'pon_port_count' => 1, 'onu_max' => 64, 'poller_enabled' => 0, 'note' => '',
]);
$zoneId = db_insert('zones', ['zone_code' => 'TESTZONE', 'zone_description' => 'Test Zone']);
$planId = db_insert('internet_plans', ['name' => 'Test Plan', 'speed' => '25 Mbps', 'monthly_fee' => 999.00, 'description' => '', 'is_active' => 1]);
$nodeId = db_insert('nodes', ['name' => 'Test NAP', 'type' => 'NAP', 'parent_id' => null, 'is_active' => 1, 'note' => '']);
db_insert('vlans', ['vlan_id' => 100, 'name' => 'Test VLAN', 'description' => '', 'created_by' => 1]);
$subscriberId = db_insert('subscribers', [
    'first_name' => 'Authorize', 'middle_name' => '', 'last_name' => 'Test',
    'suffix' => '', 'plan_id' => null, 'node_id' => null, 'port_number' => '',
    'status' => 'active', 'pppoe_username' => 'auth-test-' . getmypid(),
    'radius_password' => 'secret', 'barangay' => 'Test', 'city' => 'Test', 'province' => 'Test',
]);
olt_upsert_link_status([
    'olt_id' => (int) $oltId, 'pon_port' => 1, 'onu_index' => 3,
    'state' => 'wait_auth', 'ont_serial' => 'VSOL-AUTH-001', 'raw_state' => 'Waiting Auth',
], 'test');

$extra = json_decode(file_get_contents($extraFile) ?: '{}', true);
if (!is_array($extra)) { $extra = []; }
$_POST = array_merge([
    'csrf_token' => csrf_token(),
    'olt_id' => (string) $oltId,
    'pon_port' => '1',
    'onu_index' => '3',
    'ont_serial' => 'VSOL-AUTH-001',
    'subscriber_id' => (string) $subscriberId,
    'zone_id' => (string) $zoneId,
    'plan_id' => (string) $planId,
    'node_id' => (string) $nodeId,
], $extra);
include 'C:/laragon/www/NoxRadius/ajax/networks/onu_authorize.php';
BOOT;
file_put_contents($bootstrap, $template);

function run_auth_bootstrap(array $extra = []): array
{
    global $bootstrap;
    $extraFile = 'C:/Users/PON/AppData/Local/Temp/opencode/auth_extra_' . getmypid() . '.json';
    $stateFile = 'C:/Users/PON/AppData/Local/Temp/opencode/auth_state_' . getmypid() . '.json';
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

$res = run_auth_bootstrap([
    'vlan' => '100', 'port_number' => '1', 'note' => 'Authorized by test',
]);
check('ajax returns success', isset($res['response']['success']) && $res['response']['success'] === true);
$tag = $res['state']['tag'] ?? null;
check('subscriber_onu row created', $tag !== null);
check('vlan stored', is_array($tag) && (int) ($tag['vlan'] ?? 0) === 100);
check('authorized_at stored', is_array($tag) && !empty($tag['authorized_at']));
check('authorized_by stored', is_array($tag) && (int) ($tag['authorized_by'] ?? 0) === 1);
check('note stored', is_array($tag) && ($tag['note'] ?? '') === 'Authorized by test');
$sub = $res['state']['sub'] ?? null;
check('subscriber zone updated', is_array($sub) && (int) ($sub['zone_id'] ?? 0) > 0);
check('subscriber plan updated', is_array($sub) && (int) ($sub['plan_id'] ?? 0) > 0);
check('subscriber nap updated', is_array($sub) && (int) ($sub['node_id'] ?? 0) > 0);
check('subscriber port updated', is_array($sub) && ($sub['port_number'] ?? '') === '1');

$res2 = run_auth_bootstrap(['vlan' => '5000']);
check('vlan range validated', isset($res2['response']['success']) && $res2['response']['success'] === false);

echo "\nResult: $pass passed, $fail failed\n";
