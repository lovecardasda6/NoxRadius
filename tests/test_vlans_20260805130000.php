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

$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/vlans.php');
check('vlans page exists', $page !== false);
check('vlans page guarded by networks.view', strpos($page, "auth_require_permission('networks.view')") !== false);
check('vlans page has add button', strpos($page, 'id="addVlanBtn"') !== false);
check('vlans page has # column', strpos($page, '<th style="width: 50px;">#</th>') !== false);
check('vlans page has VLAN ID column', strpos($page, '<th>VLAN ID</th>') !== false);
check('vlans page has Name column', strpos($page, '<th>Name</th>') !== false);
check('vlans page has Description column', strpos($page, '<th>Description</th>') !== false);
check('vlans page has Created column', strpos($page, '<th>Created</th>') !== false);
check('vlans page has Actions column', strpos($page, '<th style="width: 100px;">Actions</th>') !== false);
check('vlans page has vlansTable', strpos($page, 'id="vlansTable"') !== false);
check('vlans page modal has vlan_id field', strpos($page, 'id="vlan_number"') !== false && strpos($page, 'name="vlan_id"') !== false);
check('vlans page vlan input range', strpos($page, 'min="1" max="4094"') !== false);
check('vlans page modal has name field', strpos($page, 'id="vlan_name"') !== false && strpos($page, 'name="name"') !== false);
check('vlans page modal has description field', strpos($page, 'id="vlan_description"') !== false && strpos($page, 'name="description"') !== false);
check('vlans page edit prefills', strpos($page, 'data-vlan-number') !== false && strpos($page, 'tr.data("vlan-number")') !== false);
check('vlans page add clears form', strpos($page, '$("#vlanForm")[0].reset()') !== false);

$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/vlan_save.php');
check('vlan_save requires manage', strpos($save, "auth_require_permission('networks.manage')") !== false);
check('vlan_save requires csrf', strpos($save, 'csrf_require()') !== false);
check('vlan_save validates vlan range', strpos($save, 'VLAN ID must be between 1 and 4094') !== false);
check('vlan_save validates name length', strpos($save, '100 characters or fewer') !== false);
check('vlan_save checks duplicate', strpos($save, 'VLAN ID already exists') !== false);
check('vlan_save audits', strpos($save, "audit_log('vlans'") !== false);

$delete = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/vlan_delete.php');
check('vlan_delete requires manage', strpos($delete, "auth_require_permission('networks.manage')") !== false);
check('vlan_delete requires csrf', strpos($delete, 'csrf_require()') !== false);
check('vlan_delete soft deletes', strpos($delete, "soft_delete('vlans'") !== false);
check('vlan_delete audits', strpos($delete, "audit_log('vlans'") !== false);

$sidebar = file_get_contents('C:/laragon/www/NoxRadius/templates/partials/sidebar.php');
check('sidebar has VLANs', strpos($sidebar, "'label' => 'VLANs'") !== false);
check('sidebar links vlans.php', strpos($sidebar, 'vlans.php') !== false);
check('sidebar gates by permission', strpos($sidebar, "'page' => 'vlans'") !== false && strpos($sidebar, "'permission' => 'networks.view'") !== false);

// Functional: create, duplicate, range, delete via the real endpoints (subprocess,
// since json_response() calls exit()).
$bootstrap = 'C:/Users/PON/AppData/Local/Temp/opencode/vlan_bootstrap.php';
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
$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
$stateFile = $argv[1] ?? '';
$state = [];
register_shutdown_function(function () use ($pdo, $stateFile, &$state) {
    $state['vlan'] = db_fetch_one('SELECT * FROM vlans WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 1');
    $state['all'] = db_fetch_all('SELECT * FROM vlans ORDER BY id');
    $state['deleted'] = db_fetch_one('SELECT * FROM vlans WHERE deleted_at IS NOT NULL ORDER BY id DESC LIMIT 1');
    if ($stateFile !== '') { file_put_contents($stateFile, json_encode($state)); }
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
});
$pdo->query('DELETE FROM vlans');

$op = $argv[3] ?? 'save';
$extra = json_decode(file_get_contents($argv[2] ?? '') ?: '{}', true);
if (!is_array($extra)) { $extra = []; }

if ($op === 'delete') {
    $vlanId = db_insert('vlans', ['vlan_id' => 55, 'name' => 'To Delete', 'description' => '', 'created_by' => 1]);
    $_POST = ['csrf_token' => csrf_token(), 'id' => (string) $vlanId];
    include 'C:/laragon/www/NoxRadius/ajax/networks/vlan_delete.php';
}

if ($op === 'dup') {
    db_insert('vlans', ['vlan_id' => 10, 'name' => 'Existing VLAN', 'description' => '', 'created_by' => 1]);
}

$_POST = array_merge([
    'csrf_token' => csrf_token(),
    'vlan_id' => '10',
    'name' => 'Management VLAN',
    'description' => 'Core network management',
], $extra);
include 'C:/laragon/www/NoxRadius/ajax/networks/vlan_save.php';
BOOT;
file_put_contents($bootstrap, $template);

function run_vlan_bootstrap(string $op, array $extra = []): array
{
    global $bootstrap;
    $extraFile = 'C:/Users/PON/AppData/Local/Temp/opencode/vlan_extra_' . getmypid() . '.json';
    $stateFile = 'C:/Users/PON/AppData/Local/Temp/opencode/vlan_state_' . getmypid() . '.json';
    file_put_contents($extraFile, json_encode($extra));
    @unlink($stateFile);
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($bootstrap) . ' ' . escapeshellarg($stateFile) . ' ' . escapeshellarg($extraFile) . ' ' . escapeshellarg($op) . ' 2>&1';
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

$res = run_vlan_bootstrap('save');
check('vlan create succeeds', isset($res['response']['success']) && $res['response']['success'] === true);
$v = $res['state']['vlan'] ?? null;
check('vlan_id stored', is_array($v) && (int) ($v['vlan_id'] ?? 0) === 10);
check('vlan name stored', is_array($v) && ($v['name'] ?? '') === 'Management VLAN');
check('vlan created_by set', is_array($v) && (int) ($v['created_by'] ?? 0) === 1);

$res2 = run_vlan_bootstrap('dup');
check('duplicate vlan rejected', isset($res2['response']['success']) && $res2['response']['success'] === false);

$res3 = run_vlan_bootstrap('save', ['vlan_id' => '5000']);
check('vlan range validated', isset($res3['response']['success']) && $res3['response']['success'] === false);

$res4 = run_vlan_bootstrap('delete');
check('vlan delete succeeds', isset($res4['response']['success']) && $res4['response']['success'] === true);
check('vlan soft deleted', is_array($res4['state']['deleted'] ?? null) && !empty($res4['state']['deleted']['deleted_at']));

echo "\nResult: $pass passed, $fail failed\n";
