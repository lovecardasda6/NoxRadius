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
    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name\n";
    }
}

$root = 'C:/laragon/www/NoxRadius';
$tmp = 'C:/Users/PON/AppData/Local/Temp/opencode';

// ---------------------------------------------------------------- migrations
$migration = file_get_contents($root . '/database/migrations/20260810120000_create_ticket_subscribers.sql');
check('ticket_subscribers migration exists', $migration !== false);
check('migration creates ticket_subscribers table', strpos((string) $migration, 'CREATE TABLE ticket_subscribers') !== false);
check('migration links ticket + subscriber', strpos((string) $migration, 'ticket_id') !== false && strpos((string) $migration, 'subscriber_id') !== false);
check('migration stores health snapshot', strpos((string) $migration, 'link_state') !== false && strpos((string) $migration, 'link_checked_at') !== false);
check('migration has audit columns', strpos((string) $migration, 'created_by') !== false && strpos((string) $migration, 'deleted_at') !== false);
check('migration enforces unique ticket/subscriber', strpos((string) $migration, 'UNIQUE KEY uq_ticket_sub_subscriber') !== false);

// ------------------------------------------------------------------ table
$tables = array_map(fn($r) => array_values($r)[0], db_fetch_all('SHOW TABLES'));
check('ticket_subscribers table exists', in_array('ticket_subscribers', $tables, true));

$cols = array_map(fn($r) => $r['Field'], db_fetch_all('SHOW COLUMNS FROM ticket_subscribers'));
foreach (['id', 'ticket_id', 'subscriber_id', 'link_state', 'link_last_seen', 'link_checked_at', 'checked_by', 'created_at', 'created_by', 'deleted_at'] as $col) {
    check("column $col present", in_array($col, $cols, true));
}

// --------------------------------------------------------------- page source
$newPage = file_get_contents($root . '/pages/tickets/new.php');
check('new.php multi-select field', strpos($newPage, 'Affected Subscribers') !== false && strpos($newPage, 'id="affectedSubscriberChips"') !== false);
check('new.php renders selected chips', strpos($newPage, 'renderAffectedChips') !== false);
check('new.php submits affected_subscribers[]', strpos($newPage, 'name: "affected_subscribers[]"') !== false);
check('new.php tracks selection list', strpos($newPage, 'selectedAffected') !== false);
check('new.php keeps primary subscriber hidden field', strpos($newPage, 'id="subscriber_id"') !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js sends affected_subscribers', strpos($crud, "data.affected_subscribers = $.map(\$(\"input[name='affected_subscribers[]']\")") !== false);

$save = file_get_contents($root . '/ajax/tickets/save.php');
check('save.php parses affected_subscribers array', strpos($save, 'affected_subscribers') !== false);
check('save.php has sync helper', strpos($save, 'function ticket_sync_affected_subscribers') !== false);
check('save.php syncs on create', strpos($save, 'ticket_sync_affected_subscribers($newId, $affected)') !== false);
check('save.php syncs on update', strpos($save, 'ticket_sync_affected_subscribers($id, $affected)') !== false);
check('save.php soft-deletes removed subscribers', strpos($save, "'deleted_at' => \$now") !== false);

$view = file_get_contents($root . '/pages/tickets/view.php');
check('view.php has health card', strpos($view, 'Affected Subscribers &amp; Post-Repair Health') !== false);
check('view.php has health table', strpos($view, 'id="affectedSubscribersTable"') !== false);
check('view.php has Check Health button', strpos($view, 'id="checkHealthBtn"') !== false);
check('view.php posts to health endpoint', strpos($view, 'subscriber_health.php') !== false);
check('view.php shows live ONU state', strpos($view, 'olt_state_label') !== false);

$index = file_get_contents($root . '/pages/tickets/index.php');
check('index.php counts affected subscribers', strpos($index, 'affected_count') !== false);
check('index.php renders Group Repair badge', strpos($index, 'Group Repair') !== false);

$helper = file_get_contents($root . '/helpers/subscribers.php');
check('subscribers.php has bulk health helper', strpos($helper, 'function subscriber_link_health_by_ids') !== false);
check('subscribers.php has account id helper', strpos($helper, 'function subscriber_account_id') !== false);

$health = file_get_contents($root . '/ajax/tickets/subscriber_health.php');
check('health endpoint exists', $health !== false);
check('health endpoint requires csrf', strpos($health, 'csrf_require()') !== false);
check('health endpoint gated by process/manage', strpos($health, 'tickets.process') !== false && strpos($health, 'tickets.manage') !== false);
check('health endpoint uses helper', strpos($health, 'subscriber_link_health_by_ids') !== false);
check('health endpoint audits', strpos($health, "audit_log(") !== false);

// -------- LOS page deep-link: create a ticket from the LOS subscribers page
$losPage = file_get_contents($root . '/pages/networks/los-subscribers.php');
check('los page has create ticket permission flag', strpos($losPage, "auth_can('tickets.create')") !== false);
check('los page per-subscriber create ticket link', strpos($losPage, 'new.php?affected=') !== false && strpos($losPage, 'bi-tools') !== false);
check('los page NAP create ticket link', strpos($losPage, "implode(',', \$nap['subscriber_ids'])") !== false && strpos($losPage, 'bi-tools') !== false);
check('los page ZONE create ticket link', strpos($losPage, 'zoneSubIds') !== false && strpos($losPage, "'Repair - LOS in Zone '") !== false);
check('los page ticket column gated', strpos($losPage, 'if ($canCreateTicket)') !== false);

$newPage2 = file_get_contents($root . '/pages/tickets/new.php');
check('new.php reads affected query param', strpos($newPage2, "[\$_GET['affected']") !== false || strpos($newPage2, "\$_GET['affected']") !== false);
check('new.php reads desc query param', strpos($newPage2, "[\$_GET['desc']") !== false || strpos($newPage2, "\$_GET['desc']") !== false);
check('new.php exposes preselected ids to js', strpos($newPage2, 'TICKET_PRESELECTED') !== false);
check('new.php prefills from query', strpos($newPage2, 'prefillAffectedFromQuery') !== false);

// ------------------------------------------------------------- data semantics
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$uniq = getmypid();
$oltId = db_insert('olt_devices', [
    'model' => 'VSOL Health Test', 'device_type' => 'VSOL',
    'management_protocol' => 'telnet', 'management_ip' => '127.0.0.1',
    'management_port' => 1, 'device_code' => 'TST-HEALTH-' . $uniq,
    'pon_port_count' => 1, 'number_of_boards' => 1, 'onu_max' => 64,
    'is_active' => 1, 'poller_enabled' => 0, 'note' => 'test',
]);
$planId = (int) db_fetch_one('SELECT id FROM internet_plans ORDER BY id ASC LIMIT 1')['id'];

function make_health_subscriber(int $planId, $uniq, string $tag): int
{
    return db_insert('subscribers', [
        'first_name' => 'Health', 'last_name' => ucfirst($tag) . $uniq,
        'barangay' => 'B', 'city' => 'C', 'province' => 'P',
        'plan_id' => $planId, 'status' => 'active',
        'pppoe_username' => 'health_' . $tag . '_' . $uniq, 'radius_password' => 'secret',
    ]);
}

$sOnline = make_health_subscriber($planId, $uniq, 'online');
$sOffline = make_health_subscriber($planId, $uniq, 'offline');
$sNoLink = make_health_subscriber($planId, $uniq, 'nolink');

db_insert('subscriber_onu', ['subscriber_id' => $sOnline, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 11, 'ont_serial' => 'HON' . $uniq]);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 11, 'ont_serial' => 'HON' . $uniq,
    'state' => 'online', 'raw_state' => 'working',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);
db_insert('subscriber_onu', ['subscriber_id' => $sOffline, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 12, 'ont_serial' => 'HOF' . $uniq]);
db_insert('onu_link_status', [
    'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 12, 'ont_serial' => 'HOF' . $uniq,
    'state' => 'offline_los', 'raw_state' => 'LOS', 'last_deregist_reason' => 'Onu Los',
    'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
]);

check('helper returns [] for empty ids', subscriber_link_health_by_ids([]) === []);
check('helper returns [] for unknown ids', subscriber_link_health_by_ids([99999999]) === []);

$healthMap = subscriber_link_health_by_ids([$sOnline, $sOffline, $sNoLink]);
check('helper resolves online ONU', isset($healthMap[$sOnline]) && $healthMap[$sOnline]['link_state'] === 'online');
check('helper resolves offline LOS ONU', isset($healthMap[$sOffline]) && $healthMap[$sOffline]['link_state'] === 'offline_los');
check('helper returns unmapped subscriber with no data', isset($healthMap[$sNoLink]) && $healthMap[$sNoLink]['link_state'] === null);

// unique (ticket, subscriber) enforced
$ticketId = db_insert('tickets', [
    'subscriber_id' => $sOnline, 'subject' => 'Fiber repair', 'description' => '',
    'status' => 'open', 'priority' => 'medium', 'category' => 'technical',
]);
db_insert('ticket_subscribers', ['ticket_id' => $ticketId, 'subscriber_id' => $sOnline, 'created_by' => 1]);
$dupThrown = false;
try {
    db_insert('ticket_subscribers', ['ticket_id' => $ticketId, 'subscriber_id' => $sOnline, 'created_by' => 1]);
} catch (Throwable $e) {
    $dupThrown = true;
}
check('unique ticket+subscriber rejects duplicates', $dupThrown);

// soft delete visibility + restore pattern (as used by ticket_sync_affected_subscribers)
db_update('ticket_subscribers', [
    'deleted_at' => date('Y-m-d H:i:s'), 'deleted_by' => 1, 'updated_by' => 1,
], 'ticket_id = :t AND subscriber_id = :s', ['t' => $ticketId, 's' => $sOnline]);
$hidden = db_fetch_all('SELECT id FROM ticket_subscribers WHERE ticket_id = :t AND deleted_at IS NULL', ['t' => $ticketId]);
check('soft-deleted row hidden from active query', count($hidden) === 0);
$softRow = db_fetch_one('SELECT id, deleted_at FROM ticket_subscribers WHERE ticket_id = :t AND subscriber_id = :s', ['t' => $ticketId, 's' => $sOnline]);
check('soft-deleted row preserved', $softRow !== null && $softRow['deleted_at'] !== null);
db_update('ticket_subscribers', ['deleted_at' => null, 'deleted_by' => null, 'updated_by' => 1], 'id = :id', ['id' => (int) $softRow['id']]);
$active = db_fetch_all('SELECT id FROM ticket_subscribers WHERE ticket_id = :t AND deleted_at IS NULL', ['t' => $ticketId]);
check('re-added row restored active', count($active) === 1);

$pdo->rollBack();

// ------------------------------------------------ endpoint integration (subprocess)
$bootstrap = $tmp . '/ticket_aff_bootstrap.php';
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

$role = $argv[1] ?? 'admin';
$stateFile = $argv[2] ?? '';
$scenario = $argv[3] ?? 'health';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'tester', 'full_name' => 'Tester', 'role' => $role];

$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
$affState = [];
register_shutdown_function(function () use ($pdo, $stateFile, &$affState, $scenario) {
    $ticketId = (int) ($affState['ticket_id'] ?? 0);
    if (in_array($scenario, ['save', 'update', 'restore'], true)) {
        $ticket = db_fetch_one('SELECT * FROM tickets ORDER BY id DESC LIMIT 1');
        if ($ticket !== null) {
            $ticketId = (int) $ticket['id'];
        }
        $affState['ticket'] = $ticket;
    }
    if ($ticketId > 0 && in_array($scenario, ['save', 'update', 'restore'], true)) {
        $affState['rows'] = db_fetch_all('SELECT * FROM ticket_subscribers WHERE ticket_id = :ticket ORDER BY id', ['ticket' => $ticketId]);
    }
    if ($ticketId > 0 && $scenario === 'health') {
        $affState['rows'] = db_fetch_all('SELECT subscriber_id, link_state, link_checked_at, checked_by FROM ticket_subscribers WHERE ticket_id = :ticket ORDER BY id', ['ticket' => $ticketId]);
    }
    if ($stateFile !== '') {
        file_put_contents($stateFile, json_encode($affState));
    }
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$uniq = getmypid();
$planId = (int) db_fetch_one('SELECT id FROM internet_plans ORDER BY id ASC LIMIT 1')['id'];

function aff_sub(int $planId, $uniq, int $i): int
{
    return db_insert('subscribers', [
        'first_name' => 'Aff', 'last_name' => 'Sub' . $uniq . '_' . $i,
        'barangay' => 'B', 'city' => 'C', 'province' => 'P',
        'plan_id' => $planId, 'status' => 'active',
        'pppoe_username' => 'aff_' . $uniq . '_' . $i, 'radius_password' => 'secret',
    ]);
}

if ($scenario === 'save') {
    $subs = [aff_sub($planId, $uniq, 0), aff_sub($planId, $uniq, 1), aff_sub($planId, $uniq, 2)];
    $_POST = [
        'csrf_token' => csrf_token(),
        'type' => 'repair',
        'status' => 'open',
        'priority' => 'medium',
        'category' => 'technical',
        'subscriber_id' => (string) $subs[0],
        'affected_subscribers' => array_map('strval', $subs),
        'plan_id' => (string) $planId,
        'description' => 'Fiber cut in the area',
        'subject' => '',
    ];
    $affState['subs'] = $subs;
    include 'C:/laragon/www/NoxRadius/ajax/tickets/save.php';
} elseif ($scenario === 'update') {
    $subs = [aff_sub($planId, $uniq, 0), aff_sub($planId, $uniq, 1), aff_sub($planId, $uniq, 2)];
    $ticketId = db_insert('tickets', [
        'subscriber_id' => $subs[0], 'subject' => 'Update test', 'description' => '',
        'status' => 'open', 'priority' => 'medium', 'category' => 'technical',
    ]);
    foreach ($subs as $sid) {
        db_insert('ticket_subscribers', ['ticket_id' => $ticketId, 'subscriber_id' => $sid, 'created_by' => 1]);
    }
    $_POST = [
        'csrf_token' => csrf_token(),
        'id' => (string) $ticketId,
        'type' => 'repair',
        'status' => 'in_progress',
        'priority' => 'medium',
        'category' => 'technical',
        'subscriber_id' => (string) $subs[0],
        'affected_subscribers' => [(string) $subs[0], (string) $subs[1]],
        'plan_id' => (string) $planId,
        'description' => 'Working on it',
        'subject' => '',
    ];
    $affState['ticket_id'] = $ticketId;
    $affState['subs'] = $subs;
    include 'C:/laragon/www/NoxRadius/ajax/tickets/save.php';
} elseif ($scenario === 'restore') {
    $subs = [aff_sub($planId, $uniq, 0), aff_sub($planId, $uniq, 1), aff_sub($planId, $uniq, 2)];
    $ticketId = db_insert('tickets', [
        'subscriber_id' => $subs[0], 'subject' => 'Restore test', 'description' => '',
        'status' => 'open', 'priority' => 'medium', 'category' => 'technical',
    ]);
    $rowIds = [];
    foreach ($subs as $sid) {
        $rowIds[] = db_insert('ticket_subscribers', ['ticket_id' => $ticketId, 'subscriber_id' => $sid, 'created_by' => 1]);
    }
    // subs[2] previously removed (soft deleted), now re-added via save.php
    db_update('ticket_subscribers', ['deleted_at' => date('Y-m-d H:i:s'), 'deleted_by' => 1, 'updated_by' => 1], 'id = :id', ['id' => end($rowIds)]);
    $_POST = [
        'csrf_token' => csrf_token(),
        'id' => (string) $ticketId,
        'type' => 'repair',
        'status' => 'resolved',
        'priority' => 'medium',
        'category' => 'technical',
        'subscriber_id' => (string) $subs[0],
        'affected_subscribers' => array_map('strval', $subs),
        'plan_id' => (string) $planId,
        'description' => 'Repaired',
        'subject' => '',
    ];
    $affState['ticket_id'] = $ticketId;
    $affState['subs'] = $subs;
    include 'C:/laragon/www/NoxRadius/ajax/tickets/save.php';
} elseif ($scenario === 'health') {
    $oltId = db_insert('olt_devices', [
        'model' => 'VSOL Health', 'device_type' => 'VSOL',
        'management_protocol' => 'telnet', 'management_ip' => '127.0.0.1',
        'management_port' => 1, 'device_code' => 'TST-H-' . $uniq,
        'pon_port_count' => 1, 'number_of_boards' => 1, 'onu_max' => 64,
        'is_active' => 1, 'poller_enabled' => 0, 'note' => 'test',
    ]);
    $sOnline = aff_sub($planId, $uniq, 100);
    $sOffline = aff_sub($planId, $uniq, 200);
    db_insert('subscriber_onu', ['subscriber_id' => $sOnline, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 11, 'ont_serial' => 'HON' . $uniq]);
    db_insert('onu_link_status', [
        'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 11, 'ont_serial' => 'HON' . $uniq,
        'state' => 'online', 'raw_state' => 'working',
        'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
    ]);
    db_insert('subscriber_onu', ['subscriber_id' => $sOffline, 'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 12, 'ont_serial' => 'HOF' . $uniq]);
    db_insert('onu_link_status', [
        'olt_id' => $oltId, 'pon_port' => 1, 'onu_index' => 12, 'ont_serial' => 'HOF' . $uniq,
        'state' => 'offline_los', 'raw_state' => 'LOS', 'last_deregist_reason' => 'Onu Los',
        'last_seen' => date('Y-m-d H:i:s'), 'last_change' => date('Y-m-d H:i:s'), 'source' => 'poller',
    ]);
    $ticketId = db_insert('tickets', [
        'subscriber_id' => $sOnline, 'subject' => 'Fiber repair', 'description' => '',
        'status' => 'open', 'priority' => 'medium', 'category' => 'technical',
    ]);
    db_insert('ticket_subscribers', ['ticket_id' => $ticketId, 'subscriber_id' => $sOnline, 'created_by' => 1]);
    db_insert('ticket_subscribers', ['ticket_id' => $ticketId, 'subscriber_id' => $sOffline, 'created_by' => 1]);
    $_POST = ['csrf_token' => csrf_token(), 'id' => (string) $ticketId];
    $affState['ticket_id'] = $ticketId;
    $affState['subs'] = [$sOnline, $sOffline];
    include 'C:/laragon/www/NoxRadius/ajax/tickets/subscriber_health.php';
} elseif ($scenario === 'deny') {
    $_POST = ['csrf_token' => csrf_token(), 'id' => '1'];
    include 'C:/laragon/www/NoxRadius/ajax/tickets/subscriber_health.php';
}
BOOT;
file_put_contents($bootstrap, $template);

function run_aff_bootstrap(string $scenario, string $role = 'admin'): array
{
    global $bootstrap, $tmp;
    $stateFile = $tmp . '/aff_state_' . $scenario . '_' . getmypid() . '.json';
    @unlink($stateFile);
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($bootstrap) . ' '
        . escapeshellarg($role) . ' ' . escapeshellarg($stateFile) . ' ' . escapeshellarg($scenario) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    $state = is_file($stateFile) ? json_decode((string) file_get_contents($stateFile), true) : null;
    @unlink($stateFile);
    return ['out' => $out, 'state' => $state];
}

// --- create: ticket + multiple affected subscribers ---
$r = run_aff_bootstrap('save');
$saveJson = json_decode($r['out'], true);
check('save create returns success', is_array($saveJson) && ($saveJson['success'] ?? false) === true);
check('save create returns ticket id', is_array($saveJson) && (int) ($saveJson['id'] ?? 0) > 0);
$st = $r['state'] ?? [];
check('save create ticket has primary subscriber', isset($st['ticket']) && (int) ($st['ticket']['subscriber_id'] ?? 0) === (int) ($st['subs'][0] ?? 0));
check('save create derives repair subject', isset($st['ticket']) && strpos((string) ($st['ticket']['subject'] ?? ''), 'Repair - ') === 0);
check('save create links all affected subscribers', isset($st['rows']) && count($st['rows']) === 3);
$affIds = array_map('intval', array_column($st['rows'] ?? [], 'subscriber_id'));
sort($affIds);
$expect = array_map('intval', $st['subs'] ?? []);
sort($expect);
check('save create affected ids match', $affIds === $expect);

// --- update: removing an affected subscriber soft-deletes it ---
$r = run_aff_bootstrap('update');
$upJson = json_decode($r['out'], true);
check('save update returns success', is_array($upJson) && ($upJson['success'] ?? false) === true);
$st = $r['state'] ?? [];
$allRows = $st['rows'] ?? [];
$activeRows = array_values(array_filter($allRows, fn($x) => ($x['deleted_at'] ?? null) === null));
$deletedRows = array_values(array_filter($allRows, fn($x) => ($x['deleted_at'] ?? null) !== null));
check('update keeps 2 active affected', count($activeRows) === 2);
check('update soft-deletes removed subscriber', count($deletedRows) === 1 && (int) ($deletedRows[0]['subscriber_id'] ?? 0) === (int) ($st['subs'][2] ?? 0));

// --- restore: re-adding reactivates the soft-deleted row ---
$r = run_aff_bootstrap('restore');
$rsJson = json_decode($r['out'], true);
check('restore save returns success', is_array($rsJson) && ($rsJson['success'] ?? false) === true);
$st = $r['state'] ?? [];
$allRows = $st['rows'] ?? [];
$activeRows = array_values(array_filter($allRows, fn($x) => ($x['deleted_at'] ?? null) === null));
check('restore reactivates all 3 affected', count($activeRows) === 3);
check('restore has no soft-deleted rows', count(array_filter($allRows, fn($x) => ($x['deleted_at'] ?? null) !== null)) === 0);

// --- health check endpoint ---
$r = run_aff_bootstrap('health');
$hj = json_decode($r['out'], true);
check('health check returns success', is_array($hj) && ($hj['success'] ?? false) === true);
check('health check counts online', is_array($hj) && (int) ($hj['online'] ?? 0) === 1);
check('health check counts offline', is_array($hj) && (int) ($hj['offline'] ?? 0) === 1);
check('health check counts no data', is_array($hj) && (int) ($hj['no_data'] ?? 0) === 0);
$rows = $r['state']['rows'] ?? [];
$bySub = [];
foreach ($rows as $row) {
    $bySub[(int) $row['subscriber_id']] = $row;
}
check('health snapshot records online state', isset($bySub[(int) ($r['state']['subs'][0] ?? 0)]) && ($bySub[(int) ($r['state']['subs'][0] ?? 0)]['link_state'] ?? '') === 'online');
check('health snapshot records offline_los state', isset($bySub[(int) ($r['state']['subs'][1] ?? 0)]) && ($bySub[(int) ($r['state']['subs'][1] ?? 0)]['link_state'] ?? '') === 'offline_los');
check('health snapshot stamps checked_at', $rows !== [] && array_filter($rows, fn($x) => ($x['link_checked_at'] ?? null) !== null) === $rows);
check('health snapshot records checker', $rows !== [] && array_filter($rows, fn($x) => (int) ($x['checked_by'] ?? 0) === 1) === $rows);

// --- permission: viewer cannot run health check ---
$r = run_aff_bootstrap('deny', 'viewer');
check('health check denied for viewer', trim($r['out']) === 'Forbidden');

@unlink($bootstrap);

echo "\nResult: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
