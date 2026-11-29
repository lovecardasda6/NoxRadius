<?php

declare(strict_types=1);

/**
 * Regression test: NAP box and NAP port on the Unauthorized ONU detail page.
 *
 * Run: php tests/test_unauthorized_onu_nap_fields_20261129_140826.php
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
session_start();

$root = dirname(__DIR__);

require_once $root . '/bootstrap.php';
require_once $root . '/helpers/olt.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'full_name' => 'Administrator',
    'role' => 'admin',
    'permissions' => ['*'],
];

$pass = 0;
$fail = 0;

function nap_check(bool $ok, string $name): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS: {$name}\n";
    } else {
        $fail++;
        echo "FAIL: {$name}\n";
    }
}

function nap_has(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

$pagePath = $root . '/pages/networks/unauthorized-onu-view.php';
$ajaxPath = $root . '/ajax/networks/unauthorized_onu_tag.php';
$page = (string) file_get_contents($pagePath);
$ajax = (string) file_get_contents($ajaxPath);

// --- Page surface --------------------------------------------------------

nap_check(nap_has($page, 'type IN ("NAP", "Access Point")'), 'page loads NAP / Access Point nodes');
nap_check(nap_has($page, 's.node_id'), 'page selects the subscriber NAP');
nap_check(nap_has($page, 's.port_number'), 'page selects the subscriber NAP port');
nap_check(nap_has($page, 'n.name AS nap_name'), 'page joins the NAP name');
nap_check(nap_has($page, 'NAP Box'), 'page has a NAP Box field');
nap_check(nap_has($page, 'NAP Port'), 'page has a NAP Port field');
nap_check(nap_has($page, 'id="viewTagNapNode"'), 'tag form has a NAP select');
nap_check(nap_has($page, 'name="node_id"'), 'tag form posts node_id');
nap_check(nap_has($page, 'id="viewTagNapPort"'), 'tag form has a NAP port input');
nap_check(nap_has($page, 'name="port_number"'), 'tag form posts port_number');
nap_check((bool) preg_match('/name="node_id"[^>]*required/', $page), 'NAP select is required');
nap_check((bool) preg_match('/name="port_number"[^>]*required/', $page), 'NAP port is required');
nap_check(nap_has($page, 'Select the NAP box this ONU is inserted into.'), 'page validates the NAP selection client-side');
nap_check(nap_has($page, 'Enter the NAP port number.'), 'page validates the NAP port client-side');

// --- List page tag modal (same endpoint) ---------------------------------

$listPage = (string) file_get_contents($root . '/pages/networks/unauthorized-onu.php');
nap_check(nap_has($listPage, 'type IN ("NAP", "Access Point")'), 'list page loads NAP nodes for the tag modal');
nap_check(nap_has($listPage, 'id="tagNapNode"') && nap_has($listPage, 'name="node_id"'), 'list modal posts node_id');
nap_check(nap_has($listPage, 'id="tagNapPort"') && nap_has($listPage, 'name="port_number"'), 'list modal posts port_number');
nap_check((bool) preg_match('/name="node_id"[^>]*required/', $listPage), 'list modal NAP select is required');
nap_check((bool) preg_match('/name="port_number"[^>]*required/', $listPage), 'list modal NAP port is required');
nap_check(nap_has($listPage, '$("#tagNapNode").val("")'), 'list modal resets NAP fields');

// --- Endpoint surface ----------------------------------------------------

nap_check(nap_has($ajax, "auth_require_permission('subscribers.manage')"), 'endpoint keeps subscribers.manage guard');
nap_check(nap_has($ajax, 'csrf_require()'), 'endpoint keeps CSRF guard');
nap_check(nap_has($ajax, "'node_id'"), 'endpoint reads node_id');
nap_check(nap_has($ajax, "'port_number'"), 'endpoint reads port_number');
nap_check(nap_has($ajax, 'type IN ("NAP", "Access Point")'), 'endpoint validates the NAP node type');
nap_check(nap_has($ajax, "'node_id' => \$nodeId"), 'endpoint writes the subscriber NAP');
nap_check(nap_has($ajax, "'port_number' => \$portNumber"), 'endpoint writes the subscriber NAP port');
nap_check(nap_has($ajax, 'audit_update_columns($subUpdate)'), 'endpoint records the subscriber update audit columns');
nap_check(nap_has($ajax, "'nap_name' => \$nap['name']"), 'endpoint audits the NAP name');
nap_check(
    substr_count($ajax, "'port_number' => \$portNumber") >= 2,
    'endpoint audits the NAP port'
);

// --- Render: tagged and untagged -----------------------------------------

$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();

try {
    $pdo->exec('DELETE FROM subscriber_onu');

    $nodeId = db_insert('nodes', [
        'name' => 'NAP RENDER BOX',
        'type' => 'NAP',
        'parent_id' => null,
        'ports' => 8,
        'is_active' => 1,
        'note' => '',
    ]);
    $oltId = db_insert('olt_devices', [
        'node_id' => null,
        'model' => 'Test OLT NAP VIEW',
        'management_ip' => '10.99.0.11',
        'management_port' => 161,
        'snmp_version' => '2c',
        'snmp_community' => 'public',
        'pon_port_count' => 1,
        'onu_max' => 64,
        'poller_enabled' => 0,
        'note' => '',
    ]);
    olt_upsert_link_status([
        'olt_id' => (int) $oltId,
        'pon_port' => 8,
        'onu_index' => 8,
        'state' => 'online',
        'ont_serial' => 'NAP-VIEW-001',
    ], 'test');
    $subscriberId = db_insert('subscribers', [
        'first_name' => 'Nap',
        'middle_name' => '',
        'last_name' => 'Render',
        'suffix' => '',
        'plan_id' => null,
        'node_id' => null,
        'port_number' => '',
        'status' => 'active',
        'pppoe_username' => 'nap-view-' . getmypid(),
        'radius_password' => 'secret',
        'barangay' => 'Test',
        'city' => 'Test',
        'province' => 'Test',
    ]);
    $tagId = db_insert('subscriber_onu', [
        'subscriber_id' => (int) $subscriberId,
        'olt_id' => (int) $oltId,
        'pon_port' => 8,
        'onu_index' => 8,
        'ont_serial' => 'NAP-VIEW-001',
        'created_by' => 1,
    ]);
    db_update('subscribers', ['node_id' => $nodeId, 'port_number' => '5'], 'id = :id', ['id' => $subscriberId]);

    $_GET = [
        'olt_id' => (string) $oltId,
        'pon_port' => '8',
        'onu_index' => '8',
        'ont_serial' => 'NAP-VIEW-001',
    ];

    ob_start();
    include $pagePath;
    $taggedHtml = (string) ob_get_clean();

    nap_check(nap_has($taggedHtml, 'NAP RENDER BOX'), 'tagged view shows the NAP box name');
    nap_check(
        (bool) preg_match('/NAP Port<\/label>\s*<div class="fw-semibold">5<\/div>/', $taggedHtml),
        'tagged view shows the NAP port'
    );
    nap_check(!nap_has($taggedHtml, 'id="viewTagForm"'), 'tagged view does not offer the tag form');

    $pdo->exec('DELETE FROM subscriber_onu WHERE id = ' . (int) $tagId);

    ob_start();
    include $pagePath;
    $untaggedHtml = (string) ob_get_clean();

    nap_check(nap_has($untaggedHtml, 'id="viewTagForm"'), 'untagged view offers the tag form');
    nap_check(nap_has($untaggedHtml, 'NAP RENDER BOX'), 'tag form lists the NAP box');
    nap_check(nap_has($untaggedHtml, 'Not set'), 'untagged view marks NAP fields as not set');
    nap_check((bool) preg_match('/name="node_id"[^>]*required/', $untaggedHtml), 'rendered NAP select is required');
    nap_check((bool) preg_match('/name="port_number"[^>]*required/', $untaggedHtml), 'rendered NAP port is required');
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

// --- Functional: exercise the real endpoint ------------------------------

$bootstrap = 'C:/Users/PON/AppData/Local/Temp/opencode/nap_tag_bootstrap_' . getmypid() . '.php';
$template = <<<'BOOT'
<?php
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
session_start();
require_once 'C:/laragon/www/NoxRadius/bootstrap.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'full_name' => 'Administrator',
    'role' => 'admin',
    'permissions' => ['*'],
];
$_SESSION['csrf_token'] = 'nap-tag-test-token';

$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();

$stateFile = $argv[2] ?? '';
$extraFile = $argv[1] ?? '';
$state = [];

register_shutdown_function(function () use ($pdo, $stateFile, &$state) {
    $state['sub'] = db_fetch_one('SELECT id, node_id, port_number, mac_address FROM subscribers ORDER BY id DESC LIMIT 1');
    $state['tag'] = db_fetch_one('SELECT * FROM subscriber_onu ORDER BY id DESC LIMIT 1');
    $state['audit'] = db_fetch_one("SELECT * FROM audit_logs WHERE description LIKE '%NAP SUBPROC%' ORDER BY id DESC LIMIT 1");
    if ($stateFile !== '') {
        file_put_contents($stateFile, json_encode($state));
    }
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

// Seed only new rows. Existing subscribers are referenced by transactions,
// so parent rows must not be deleted even inside the rolled-back transaction.
$oltId = db_insert('olt_devices', [
    'node_id' => null,
    'model' => 'Test OLT NAP TAG',
    'management_ip' => '10.99.0.12',
    'management_port' => 161,
    'snmp_version' => '2c',
    'snmp_community' => 'public',
    'pon_port_count' => 1,
    'onu_max' => 64,
    'poller_enabled' => 0,
    'note' => '',
]);
$nodeId = db_insert('nodes', [
    'name' => 'NAP SUBPROC',
    'type' => 'NAP',
    'parent_id' => null,
    'ports' => 8,
    'is_active' => 1,
    'note' => '',
]);
$otherNodeId = db_insert('nodes', [
    'name' => 'NOT A NAP',
    'type' => 'Splitter',
    'parent_id' => null,
    'ports' => 8,
    'is_active' => 1,
    'note' => '',
]);
$subscriberId = db_insert('subscribers', [
    'first_name' => 'Nap',
    'middle_name' => '',
    'last_name' => 'Endpoint',
    'suffix' => '',
    'plan_id' => null,
    'node_id' => null,
    'port_number' => '',
    'status' => 'active',
    'pppoe_username' => 'nap-endpoint-' . getmypid(),
    'radius_password' => 'secret',
    'barangay' => 'Test',
    'city' => 'Test',
    'province' => 'Test',
]);
olt_upsert_link_status([
    'olt_id' => (int) $oltId,
    'pon_port' => 9,
    'onu_index' => 9,
    'state' => 'online',
    'ont_serial' => 'NAP-TAG-001',
], 'test');

$extra = json_decode((string) file_get_contents($extraFile), true);
if (!is_array($extra)) {
    $extra = [];
}

$state['node_id'] = (int) $nodeId;
$state['other_node_id'] = (int) $otherNodeId;

$_POST = array_merge([
    'csrf_token' => 'nap-tag-test-token',
    'olt_id' => (string) $oltId,
    'pon_port' => '9',
    'onu_index' => '9',
    'ont_serial' => 'NAP-TAG-001',
    'subscriber_id' => (string) $subscriberId,
    'node_id' => (string) $nodeId,
    'port_number' => '4',
], $extra);

include 'C:/laragon/www/NoxRadius/ajax/networks/unauthorized_onu_tag.php';
BOOT;
file_put_contents($bootstrap, $template);

function run_nap_tag_bootstrap(array $extra = []): array
{
    global $bootstrap;
    $extraFile = 'C:/Users/PON/AppData/Local/Temp/opencode/nap_extra_' . getmypid() . '.json';
    $stateFile = 'C:/Users/PON/AppData/Local/Temp/opencode/nap_state_' . getmypid() . '.json';
    file_put_contents($extraFile, json_encode($extra));
    @unlink($stateFile);

    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($bootstrap) . ' '
        . escapeshellarg($extraFile) . ' ' . escapeshellarg($stateFile) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    $decoded = json_decode($out, true);
    $state = file_exists($stateFile) ? json_decode((string) file_get_contents($stateFile), true) : null;

    @unlink($extraFile);
    @unlink($stateFile);

    return [
        'response' => is_array($decoded) ? $decoded : ['success' => false, 'message' => $out],
        'state' => is_array($state) ? $state : [],
    ];
}

$res = run_nap_tag_bootstrap();
$sub = $res['state']['sub'] ?? null;
$tag = $res['state']['tag'] ?? null;
$audit = $res['state']['audit'] ?? null;
$nodeId = (int) ($res['state']['node_id'] ?? 0);
$otherNodeId = (int) ($res['state']['other_node_id'] ?? 0);

nap_check(($res['response']['success'] ?? false) === true, 'endpoint tags with NAP and port supplied');
nap_check(nap_has((string) ($res['response']['message'] ?? ''), 'NAP SUBPROC port 4'), 'response names the NAP and port');
nap_check(is_array($tag) && trim((string) ($tag['ont_serial'] ?? '')) === 'NAP-TAG-001', 'subscriber_onu row created');
nap_check(is_array($sub) && (int) ($sub['node_id'] ?? 0) === $nodeId, 'subscriber node_id stored');
nap_check(is_array($sub) && ($sub['port_number'] ?? '') === '4', 'subscriber port_number stored');
nap_check(is_array($audit) && nap_has((string) ($audit['new_record'] ?? ''), '"nap_name":"NAP SUBPROC"'), 'audit records NAP name');
nap_check(is_array($audit) && nap_has((string) ($audit['new_record'] ?? ''), '"port_number":"4"'), 'audit records NAP port');
nap_check(is_array($audit) && nap_has((string) ($audit['new_record'] ?? ''), '"node_id":' . $nodeId), 'audit records node id');

$missingNode = run_nap_tag_bootstrap(['node_id' => '']);
nap_check(($missingNode['response']['success'] ?? true) === false, 'missing NAP box is rejected');
nap_check(nap_has((string) ($missingNode['response']['message'] ?? ''), 'NAP box'), 'missing NAP box error is explicit');

$missingPort = run_nap_tag_bootstrap(['port_number' => '']);
nap_check(($missingPort['response']['success'] ?? true) === false, 'missing NAP port is rejected');
nap_check(nap_has((string) ($missingPort['response']['message'] ?? ''), 'NAP port number'), 'missing NAP port error is explicit');

$invalidNode = run_nap_tag_bootstrap(['node_id' => (string) $otherNodeId]);
nap_check(($invalidNode['response']['success'] ?? true) === false, 'non-NAP node is rejected');
nap_check(nap_has((string) ($invalidNode['response']['message'] ?? ''), 'Invalid Network Access Point'), 'invalid NAP error is explicit');

$longPort = run_nap_tag_bootstrap(['port_number' => str_repeat('x', 51)]);
nap_check(($longPort['response']['success'] ?? true) === false, 'overlong NAP port is rejected');

$unknownNode = run_nap_tag_bootstrap(['node_id' => '999999']);
nap_check(($unknownNode['response']['success'] ?? true) === false, 'unknown NAP node is rejected');

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail === 0 ? 0 : 1);
