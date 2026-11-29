<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';
require_once 'C:/laragon/www/NoxRadius/helpers/subscribers.php';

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

// --- helpers/olt.php ---
check('olt states list', olt_states() === ['online', 'offline_po', 'offline_los', 'wait_auth', 'offline_unknown']);
check('olt state labels', olt_state_label('offline_po') === 'Offline · Power' && olt_state_label('offline_los') === 'Offline · LOS' && olt_state_label('wait_auth') === 'Waiting Auth');
check('olt state colors', olt_state_color('offline_po') === '#6b7280' && olt_state_color('offline_los') === '#dc2626' && olt_state_color('wait_auth') === '#d97706');
check('olt short labels', olt_state_short('offline_po') === 'offline/po' && olt_state_short('offline_los') === 'offline/los' && olt_state_short('wait_auth') === 'wait/auth');
check('vsol parse working -> online', olt_parse_vsol_state('Working') === 'online');
check('vsol parse dying gasp -> offline_po', olt_parse_vsol_state('Dying Gasp') === 'offline_po');
check('vsol parse LOS -> offline_los', olt_parse_vsol_state('LOS') === 'offline_los');
check('vsol parse waiting auth -> wait_auth', olt_parse_vsol_state('Waiting Auth') === 'wait_auth');
check('vsol parse offline -> offline_unknown', olt_parse_vsol_state('Offline') === 'offline_unknown');
check('vsol parse auth fail -> offline_unknown', olt_parse_vsol_state('Auth Fail') === 'offline_unknown');

// --- migrations exist ---
check('olt_devices migration exists', is_file('C:/laragon/www/NoxRadius/database/migrations/20260803155452_create_olt_devices.sql'));
check('subscriber_onu migration exists', is_file('C:/laragon/www/NoxRadius/database/migrations/20260803155453_create_subscriber_onu.sql'));
check('onu_link_status migration exists', is_file('C:/laragon/www/NoxRadius/database/migrations/20260803155454_create_onu_link_status.sql'));

// --- tables present ---
$tables = db_fetch_all('SHOW TABLES');
$tableNames = array_map(function ($r) {
    return array_values($r)[0];
}, $tables);
check('olt_devices table exists', in_array('olt_devices', $tableNames, true));
check('subscriber_onu table exists', in_array('subscriber_onu', $tableNames, true));
check('onu_link_status table exists', in_array('onu_link_status', $tableNames, true));

// --- upsert behavior ---
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$testOlt = db_fetch_one('SELECT id FROM olt_devices WHERE deleted_at IS NULL ORDER BY id LIMIT 1');
check('seed olt exists', $testOlt !== null);
if ($testOlt === null) {
    echo "Result: {$pass} passed, {$fail} failed\n";
    exit(1);
}
$testOltId = (int) $testOlt['id'];

olt_upsert_link_status(['olt_id' => $testOltId, 'pon_port' => 1, 'onu_index' => 1, 'state' => 'online', 'ont_serial' => 'X'], 'test');
$r1 = db_fetch_one('SELECT state, last_change FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 1', ['olt' => $testOltId]);
check('upsert inserts row', $r1 !== null && $r1['state'] === 'online');

$firstChange = $r1['last_change'];
sleep(1);
olt_upsert_link_status(['olt_id' => $testOltId, 'pon_port' => 1, 'onu_index' => 1, 'state' => 'offline_po'], 'test');
$r2 = db_fetch_one('SELECT state, last_change FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 1', ['olt' => $testOltId]);
check('upsert updates state', $r2 !== null && $r2['state'] === 'offline_po');
check('last_change bumps on state change', $r2['last_change'] !== $firstChange);

olt_upsert_link_status(['olt_id' => $testOltId, 'pon_port' => 1, 'onu_index' => 1, 'state' => 'offline_po'], 'test');
$r3 = db_fetch_one('SELECT state, last_change FROM onu_link_status WHERE olt_id = :olt AND pon_port = 1 AND onu_index = 1', ['olt' => $testOltId]);
check('last_change stable on same state', $r3['last_change'] === $r2['last_change']);

// --- sample data ---
$sample = olt_sample_onus(['id' => 1]);
check('sample has 6 onus', count($sample) === 6);
check('sample onu 1 is dying gasp', $sample[0]['onu_index'] === 1 && $sample[0]['state'] === 'offline_po');
check('sample onu 3 is LOS', $sample[2]['onu_index'] === 3 && $sample[2]['state'] === 'offline_los');
check('sample onu 6 is waiting auth', $sample[5]['onu_index'] === 6 && $sample[5]['state'] === 'wait_auth');

// --- poller script ---
$poller = file_get_contents('C:/laragon/www/NoxRadius/scripts/olt_poller.php');
check('poller script exists', $poller !== false);
check('poller supports simulate', strpos($poller, '--simulate') !== false);
check('poller supports single olt', strpos($poller, '--olt=') !== false);
check('poller uses olt_refresh_device', strpos($poller, 'olt_refresh_device') !== false);

// --- OLT management page ---
$oltPage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/olt-management.php');
check('olt page exists', $oltPage !== false);
check('olt page guarded by networks.view', strpos($oltPage, "auth_require_permission('networks.view')") !== false);
check('olt page lists devices', strpos($oltPage, 'oltsTable') !== false && strpos($oltPage, 'olt_devices') !== false);
check('olt page has add modal', strpos($oltPage, 'id="oltModal"') !== false && strpos($oltPage, 'id="oltForm"') !== false);
check('olt page has add olt device button', strpos($oltPage, 'Add OLT Device') !== false);
check('olt page no longer shows alarms', strpos($oltPage, 'Recent OLT Alarms') === false && strpos($oltPage, 'onu_link_status') === false);
check('olt page no longer placeholder', strpos($oltPage, 'templates/placeholder.php') === false);

// --- Main Monitoring page ---
$monitorPage = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('monitoring page exists', $monitorPage !== false);
check('monitoring page guarded by networks.view', strpos($monitorPage, "auth_require_permission('networks.view')") !== false);
check('monitoring page reads onu_link_status', strpos($monitorPage, 'onu_link_status') !== false);
check('monitoring page uses olt_state_label', strpos($monitorPage, 'olt_state_label') !== false);
check('monitoring page has per-OLT tables', strpos($monitorPage, 'olt-onu-table') !== false && strpos($monitorPage, 'id="pollAllBtn"') !== false);
check('monitoring page has stat tiles', strpos($monitorPage, 'stat-tile') !== false && strpos($monitorPage, 'OLT Devices') !== false);
check('monitoring page no longer placeholder', strpos($monitorPage, 'templates/placeholder.php') === false);

// --- ajax endpoints ---
$oltSave = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_save.php');
check('olt save requires manage', strpos($oltSave, "auth_require_permission('networks.manage')") !== false);
check('olt save requires csrf', strpos($oltSave, 'csrf_require()') !== false);
check('olt save validates model', strpos($oltSave, 'OLT model is required') !== false);
check('olt save validates ip', strpos($oltSave, 'FILTER_VALIDATE_IP') !== false);
check('olt save audits', strpos($oltSave, "audit_log('olt_devices'") !== false);

$oltPoll = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_poll.php');
check('olt poll requires manage', strpos($oltPoll, "auth_require_permission('networks.manage')") !== false);
check('olt poll requires csrf', strpos($oltPoll, 'csrf_require()') !== false);
check('olt poll calls refresh', strpos($oltPoll, 'olt_refresh_device') !== false);

$oltDelete = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/olt_delete.php');
check('olt delete requires manage', strpos($oltDelete, "auth_require_permission('networks.manage')") !== false);
check('olt delete soft deletes', strpos($oltDelete, "soft_delete('olt_devices'") !== false);

// --- sidebar gates OLT Management by permission ---
$sidebar = file_get_contents('C:/laragon/www/NoxRadius/templates/partials/sidebar.php');
check('sidebar gates OLT Management by permission', strpos($sidebar, "'page' => 'olt-management'") !== false && strpos($sidebar, "'permission' => 'networks.view'") !== false);
check('sidebar no longer has Main Monitoring menu', strpos($sidebar, "'page' => 'monitoring'") === false);
check('main Monitoring page file is retained', is_file('C:/laragon/www/NoxRadius/pages/main/monitoring.php'));

// --- subscriber live maps link_state integration ---
$subMap = file_get_contents('C:/laragon/www/NoxRadius/pages/live-maps/index.php');
check('live maps joins onu_link_status', strpos($subMap, 'LEFT JOIN subscriber_onu so') !== false && strpos($subMap, 'ol.state AS link_state') !== false);
check('live maps offline_po color', strpos($subMap, "'offline_po'") !== false && strpos($subMap, "'#6b7280'") !== false);
check('live maps offline_los color', strpos($subMap, "'offline_los'") !== false && strpos($subMap, "'#dc2626'") !== false);
check('live maps counts offline po/los', strpos($subMap, '$offlinePoCount') !== false && strpos($subMap, '$offlineLosCount') !== false);
check('live maps legend has power', strpos($subMap, 'Offline · Power') !== false);
check('live maps legend has los', strpos($subMap, 'Offline · LOS') !== false);

// --- subscriber map js popup cause ---
$subMapJs = file_get_contents('C:/laragon/www/NoxRadius/assets/js/subscribers-map.js');
check('subscriber map js shows offline cause', strpos($subMapJs, 'pt.offline_cause') !== false && strpos($subMapJs, 'offline/po') !== false && strpos($subMapJs, 'offline/los') !== false);

// --- subscriber network form ONU mapping ---
$view = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/view.php');
check('view loads subscriber onu', strpos($view, 'FROM subscriber_onu so') !== false);
check('view no longer loads olt dropdown list', strpos($view, '$oltDevices = db_fetch_all') === false);
check('view network form no longer has OLT select', strpos($view, 'id="network_olt_id"') === false && strpos($view, 'name="olt_id"') === false);
check('view network form has no PON/ONU, keeps serial', strpos($view, 'name="pon_port"') === false && strpos($view, 'name="onu_index"') === false && strpos($view, 'name="ont_serial"') !== false);
check('view shows link status badge', strpos($view, 'olt_state_label') !== false && strpos($view, 'link_state') !== false);

// --- quick_update network case upserts subscriber_onu ---
$quickUpdate = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/quick_update.php');
check('quick_update handles onu mapping', strpos($quickUpdate, "db_insert('subscriber_onu'") !== false && strpos($quickUpdate, "db_update('subscriber_onu'") !== false);
check('quick_update no longer validates olt', strpos($quickUpdate, 'Invalid OLT device') === false);
check('quick_update no longer enforces onu pairing', strpos($quickUpdate, 'OLT, PON port and ONU index must be provided together') === false);

// --- structure.md updated ---
$structure = file_get_contents('C:/laragon/www/NoxRadius/project-init/structure.md');
check('structure lists olt management page', strpos($structure, 'olt-management.php') !== false);
check('structure lists olt ajax', strpos($structure, 'olt_save.php') !== false && strpos($structure, 'olt_poll.php') !== false);
check('structure lists olt helper', strpos($structure, 'olt.php') !== false);
check('structure lists poller script', strpos($structure, 'olt_poller.php') !== false);

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
