<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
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

$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/waiting-auth.php');
check('page exists', $page !== false);
check('guarded by networks.view', strpos($page, "auth_require_permission('networks.view')") !== false);
check('filters state wait_auth', strpos($page, 'WHERE ol.state = "wait_auth"') !== false);
check('has # column', strpos($page, '<th style="width: 50px;">#</th>') !== false);
check('has waitingAuthTable', strpos($page, 'id="waitingAuthTable"') !== false);
check('has OLT column', strpos($page, 'OLT') !== false);
check('has PON / ONU column', strpos($page, 'PON / ONU') !== false);
check('has ONT Serial column', strpos($page, 'ONT Serial') !== false);
check('has State column', strpos($page, 'State') !== false);
check('has Subscriber column', strpos($page, 'Subscriber') !== false);
check('has stat tiles', strpos($page, 'stat-tile') !== false);
check('has refresh button', strpos($page, 'id="refreshBtn"') !== false);
check('hasRows guard', strpos($page, 'hasRows') !== false);
check('uses olt_state_label', strpos($page, 'olt_state_label') !== false);
check('defines BASE_URL in js', strpos($page, 'window.BASE_URL = ') !== false);

$sidebar = file_get_contents('C:/laragon/www/NoxRadius/templates/partials/sidebar.php');
check('sidebar has Waiting Auth', strpos($sidebar, "'label' => 'Waiting Auth'") !== false);
check('sidebar links waiting-auth.php', strpos($sidebar, 'waiting-auth.php') !== false);
check('sidebar gates by permission', strpos($sidebar, "'page' => 'waiting-auth'") !== false && strpos($sidebar, "'permission' => 'networks.view'") !== false);

$monitor = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('monitoring links to waiting-auth', strpos($monitor, 'waiting-auth.php') !== false);

// Functional: insert OLT + wait_auth ONU, verify query
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
});

$pdo->query('DELETE FROM onu_link_status');
$pdo->query('DELETE FROM olt_devices');

$oltId = db_insert('olt_devices', [
    'node_id' => null,
    'model' => 'Test OLT WA',
    'management_ip' => '10.99.0.1',
    'management_port' => 161,
    'snmp_version' => '2c',
    'snmp_community' => 'public',
    'pon_port_count' => 1,
    'onu_max' => 64,
    'poller_enabled' => 0,
    'note' => '',
]);
check('olt insert ok', (int) $oltId > 0);

olt_upsert_link_status([
    'olt_id' => (int) $oltId,
    'pon_port' => 1,
    'onu_index' => 2,
    'state' => 'wait_auth',
    'ont_serial' => 'VSOL-WA-001',
    'raw_state' => 'Waiting Auth',
], 'test');

$row = db_fetch_one('SELECT * FROM onu_link_status WHERE olt_id = :id', ['id' => $oltId]);
check('wait_auth row inserted', $row !== null && $row['state'] === 'wait_auth');

$query = db_fetch_all(
    'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip,
            so.subscriber_id, s.first_name, s.last_name
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     LEFT JOIN subscriber_onu so
            ON so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index
     LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     WHERE ol.state = "wait_auth"'
);
check('query returns wait_auth rows', count($query) === 1);
check('query joins olt model', $query[0]['olt_model'] === 'Test OLT WA');
check('unmapped subscriber null', $query[0]['subscriber_id'] === null);

olt_upsert_link_status([
    'olt_id' => (int) $oltId,
    'pon_port' => 1,
    'onu_index' => 2,
    'state' => 'online',
    'ont_serial' => 'VSOL-WA-001',
], 'test');
$query2 = db_fetch_all('SELECT id FROM onu_link_status WHERE state = "wait_auth"');
check('wait_auth cleared when state changes', count($query2) === 0);

echo "\nResult: $pass passed, $fail failed\n";
