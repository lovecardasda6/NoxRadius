<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/ip_configuration.php';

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

check('migration exists', is_file($root . '/database/migrations/20260808190000_create_ip_configurations.sql'));
check('ip range migration exists', is_file($root . '/database/migrations/20260808200000_add_ip_range_to_ip_configurations.sql'));
check('notes migration exists', is_file($root . '/database/migrations/20260808210000_create_ip_configuration_notes.sql'));

check('ip_configurations table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'ip_configurations']) !== null);
check('ip_configuration_notes table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'ip_configuration_notes']) !== null);

$cols = array_column(db_query('SHOW COLUMNS FROM ip_configurations')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['id', 'cidr', 'ip_range_from', 'ip_range_to', 'notes', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("ip_configurations has $col", in_array($col, $cols, true));
}

$noteCols = array_column(db_query('SHOW COLUMNS FROM ip_configuration_notes')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['id', 'ip_configuration_id', 'cidr', 'ip_range_from', 'ip_range_to', 'notes', 'sort_order', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("ip_configuration_notes has $col", in_array($col, $noteCols, true));
}

check('helper has ip_config_list', function_exists('ip_config_list'));
check('helper has ip_config_get', function_exists('ip_config_get'));
check('helper has ip_config_save', function_exists('ip_config_save'));
check('helper has ip_config_delete', function_exists('ip_config_delete'));
check('helper has ip_config_note_list', function_exists('ip_config_note_list'));
check('helper has ip_config_note_get', function_exists('ip_config_note_get'));
check('helper has ip_config_note_save', function_exists('ip_config_note_save'));
check('helper has ip_config_note_delete', function_exists('ip_config_note_delete'));
check('helper has ip_config_note_move', function_exists('ip_config_note_move'));

db_query('START TRANSACTION');

$id = ip_config_save([
    'cidr' => '192.168.100.0/24',
    'ip_range_from' => '192.168.100.10',
    'ip_range_to' => '192.168.100.250',
    'notes' => 'Test subnet',
]);
check('save inserts', $id > 0);

$fetched = ip_config_get($id);
check('get returns saved', $fetched !== null && $fetched['cidr'] === '192.168.100.0/24');
check('get returns ip_range_from', $fetched !== null && $fetched['ip_range_from'] === '192.168.100.10');
check('get returns ip_range_to', $fetched !== null && $fetched['ip_range_to'] === '192.168.100.250');
check('get returns notes', $fetched !== null && $fetched['notes'] === 'Test subnet');

$updated = ip_config_save([
    'cidr' => '192.168.100.0/24',
    'ip_range_from' => '192.168.100.20',
    'ip_range_to' => '192.168.100.240',
    'notes' => 'Updated notes',
], $id);
check('save updates existing', $updated === $id);
check('update persisted notes', ip_config_get($id)['notes'] === 'Updated notes');
check('update persisted ip_range_from', ip_config_get($id)['ip_range_from'] === '192.168.100.20');
check('update persisted ip_range_to', ip_config_get($id)['ip_range_to'] === '192.168.100.240');

$list = ip_config_list();
check('list includes created', count(array_filter($list, fn($r) => (int) $r['id'] === $id)) === 1);
check('list includes ip_range_from', count(array_filter($list, fn($r) => (int) $r['id'] === $id && $r['ip_range_from'] === '192.168.100.20')) === 1);
check('list includes ip_range_to', count(array_filter($list, fn($r) => (int) $r['id'] === $id && $r['ip_range_to'] === '192.168.100.240')) === 1);

$optional = ip_config_save([
    'cidr' => '10.0.0.0/16',
]);
check('save allows empty range', $optional > 0);
$optFetched = ip_config_get($optional);
check('empty range stored null', $optFetched !== null && $optFetched['ip_range_from'] === null && $optFetched['ip_range_to'] === null);

$noteParentId = ip_config_save([
    'cidr' => '10.10.0.0/16',
    'notes' => 'Note parent',
]);
check('note parent saved', $noteParentId > 0);

$n1 = ip_config_note_save([
    'ip_configuration_id' => $noteParentId,
    'cidr' => '10.10.1.0/24',
    'ip_range_from' => '10.10.1.10',
    'ip_range_to' => '10.10.1.200',
    'notes' => 'First',
]);
$n2 = ip_config_note_save([
    'ip_configuration_id' => $noteParentId,
    'cidr' => '10.10.2.0/24',
    'notes' => 'Second',
]);
$n3 = ip_config_note_save([
    'ip_configuration_id' => $noteParentId,
    'cidr' => '10.10.3.0/24',
    'notes' => 'Third',
]);
check('note inserts', $n1 > 0 && $n2 > 0 && $n3 > 0);

$noteList = ip_config_note_list($noteParentId);
check('notes ordered after insert', count($noteList) === 3 && (int) $noteList[0]['id'] === (int) $n1 && (int) $noteList[1]['id'] === (int) $n2 && (int) $noteList[2]['id'] === (int) $n3);
check('note keeps range fields', $noteList[0]['ip_range_from'] === '10.10.1.10' && $noteList[0]['ip_range_to'] === '10.10.1.200');
check('notes isolated per parent', count(ip_config_note_list((int) $optFetched['id'])) === 0);

check('note move up works', ip_config_note_move((int) $n2, 'up') === true);
$afterUp = ip_config_note_list($noteParentId);
check('order updated after up', (int) $afterUp[0]['id'] === (int) $n2 && (int) $afterUp[1]['id'] === (int) $n1);
check('top note cannot move up', ip_config_note_move((int) $n2, 'up') === false);

check('note move down works', ip_config_note_move((int) $n1, 'down') === true);
$afterDown = ip_config_note_list($noteParentId);
check('order updated after down', (int) $afterDown[1]['id'] === (int) $n3 && (int) $afterDown[2]['id'] === (int) $n1);
check('bottom note cannot move down', ip_config_note_move((int) $n1, 'down') === false);

check('note update returns id', ip_config_note_save([
    'ip_configuration_id' => $noteParentId,
    'cidr' => '10.10.1.0/24',
    'notes' => 'Updated first',
], (int) $n1) === (int) $n1);
check('note update persisted', ip_config_note_get((int) $n1)['notes'] === 'Updated first');

check('note delete soft deletes', ip_config_note_delete((int) $n3, 'cleanup') === 1);
check('deleted note not returned', ip_config_note_get((int) $n3) === null);
check('note list excludes deleted', count(ip_config_note_list($noteParentId)) === 2);

check('delete soft deletes', ip_config_delete($id, 'test cleanup') === 1);
check('deleted not returned', ip_config_get($id) === null);
$raw = db_fetch_one('SELECT * FROM ip_configurations WHERE id = :id', ['id' => $id]);
check('soft delete stamped', $raw !== null && $raw['deleted_at'] !== null);

db_query('ROLLBACK');

$page = file_get_contents($root . '/pages/main/internal.php');

check('page guarded by internal.view', strpos($page, "auth_require_permission('internal.view')") !== false);
check('page has IP Configuration tab', strpos($page, "'ip-config' => 'IP Configuration'") !== false);
check('page has Issue tab', strpos($page, "'issue' => 'Issue'") !== false);
check('page has Milestone tab', strpos($page, "'milestone' => 'Milestone'") !== false);
check('page has Others tab', strpos($page, "'others' => 'Others'") !== false);
check('page has # column', strpos($page, '<th style="width: 50px;">#</th>') !== false);
check('page has ip configs table', strpos($page, 'id="ipConfigsTable"') !== false);
check('page has CIDR Notation column', strpos($page, '<th>CIDR Notation</th>') !== false);
check('page has IP Range From column', strpos($page, '<th>IP Range From</th>') !== false);
check('page has IP Range To column', strpos($page, '<th>IP Range To</th>') !== false);
check('page has Notes column', strpos($page, '<th>Notes</th>') !== false);
check('page has add button', strpos($page, 'id="addIpConfigBtn"') !== false);
check('view button links to view page', strpos($page, 'href="ip-config-view.php?id=') !== false);
check('page has edit button', strpos($page, 'btn-edit-ip') !== false);
check('page has delete button', strpos($page, 'btn-delete-ip') !== false);
check('page has add/edit modal', strpos($page, 'id="ipConfigModal"') !== false);
check('page has cidr field', strpos($page, 'name="cidr"') !== false);
check('page has ip_range_from field', strpos($page, 'name="ip_range_from"') !== false);
check('page has ip_range_to field', strpos($page, 'name="ip_range_to"') !== false);
check('page has notes field', strpos($page, 'name="notes"') !== false);
check('page loads ip configs via helper', strpos($page, 'ip_config_list()') !== false);

$viewPage = file_get_contents($root . '/pages/main/ip-config-view.php');
check('view page exists', $viewPage !== false);
check('view page guarded by internal.view', strpos($viewPage, "auth_require_permission('internal.view')") !== false);
check('view page fetches record', strpos($viewPage, 'ip_config_get(') !== false);
check('view page redirects when missing', strpos($viewPage, "header('Location: internal.php?tab=ip-config')") !== false);
check('view page shows CIDR Notation', strpos($viewPage, 'CIDR Notation') !== false);
check('view page shows IP Range From', strpos($viewPage, 'IP Range From') !== false);
check('view page shows IP Range To', strpos($viewPage, 'IP Range To') !== false);
check('view page shows Notes', strpos($viewPage, 'Notes') !== false);
check('view page has back link', strpos($viewPage, 'href="internal.php?tab=ip-config"') !== false);
check('view page edit links back to modal', strpos($viewPage, 'internal.php?tab=ip-config&edit=') !== false);
check('view page sets activePage', strpos($viewPage, "\$activePage = 'internal'") !== false);
check('view page has no DataTable dependency', strpos($viewPage, 'ipConfigsTable') === false);
check('view page lists notes', strpos($viewPage, 'ip_config_note_list(') !== false);
check('view page has notes card', strpos($viewPage, 'Notes (') !== false);
check('view page has add note button', strpos($viewPage, 'id="addIpConfigNoteBtn"') !== false);
check('view page has note move buttons', strpos($viewPage, 'btn-note-move') !== false);
check('view page has note edit button', strpos($viewPage, 'btn-note-edit') !== false);
check('view page has note delete button', strpos($viewPage, 'btn-note-delete') !== false);
check('view page has note modal', strpos($viewPage, 'id="ipConfigNoteModal"') !== false);
check('view page has note modal parent id', strpos($viewPage, 'id="ipConfigNoteParentId"') !== false);
check('view page initializes notes crud', strpos($viewPage, "initCrud('internalNotes')") !== false);

$save = file_get_contents($root . '/ajax/internal/ip_config_save.php');
check('save requires internal.manage', strpos($save, "auth_require_permission('internal.manage')") !== false);
check('save requires csrf', strpos($save, 'csrf_require()') !== false);
check('save trims inputs', strpos($save, 'trim_inputs') !== false);
check('save validates cidr', strpos($save, 'The CIDR field is required.') !== false);
check('save validates ip_range_from length', strpos($save, 'IP range from must be at most 45 characters.') !== false);
check('save validates ip_range_to length', strpos($save, 'IP range to must be at most 45 characters.') !== false);
check('save audits', strpos($save, 'audit_log(') !== false);

$del = file_get_contents($root . '/ajax/internal/ip_config_delete.php');
check('delete requires internal.manage', strpos($del, "auth_require_permission('internal.manage')") !== false);
check('delete requires csrf', strpos($del, 'csrf_require()') !== false);
check('delete soft deletes', strpos($del, 'ip_config_delete(') !== false);

$noteSave = file_get_contents($root . '/ajax/internal/ip_config_note_save.php');
check('note save requires internal.manage', strpos($noteSave, "auth_require_permission('internal.manage')") !== false);
check('note save requires csrf', strpos($noteSave, 'csrf_require()') !== false);
check('note save validates parent', strpos($noteSave, 'IP configuration not found.') !== false);
check('note save validates cidr', strpos($noteSave, 'The CIDR field is required.') !== false);
check('note save validates range lengths', strpos($noteSave, 'IP range from must be at most 45 characters.') !== false);
check('note save audits', strpos($noteSave, 'audit_log(') !== false);

$noteDelete = file_get_contents($root . '/ajax/internal/ip_config_note_delete.php');
check('note delete requires internal.manage', strpos($noteDelete, "auth_require_permission('internal.manage')") !== false);
check('note delete requires csrf', strpos($noteDelete, 'csrf_require()') !== false);
check('note delete soft deletes', strpos($noteDelete, 'ip_config_note_delete(') !== false);

$noteMove = file_get_contents($root . '/ajax/internal/ip_config_note_move.php');
check('note move requires internal.manage', strpos($noteMove, "auth_require_permission('internal.manage')") !== false);
check('note move requires csrf', strpos($noteMove, 'csrf_require()') !== false);
check('note move validates direction', strpos($noteMove, 'Invalid move direction.') !== false);
check('note move calls helper', strpos($noteMove, 'ip_config_note_move(') !== false);

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar Internal gated by permission', strpos($sidebar, "'permission' => 'internal.view'") !== false);

$perms = file_get_contents($root . '/helpers/permissions.php');
check('permissions catalog has internal', strpos($perms, "'internal' => ['internal.view', 'internal.manage']") !== false);

$auth = file_get_contents($root . '/helpers/auth.php');
check('staff has internal.manage', strpos($auth, "'internal.view', 'internal.manage'") !== false);
check('viewer has internal.view', strpos($auth, "'internal.view',") !== false);

$crudJs = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initInternal', strpos($crudJs, 'initInternal') !== false);
check('crud.js posts to ip_config_save', strpos($crudJs, "../../ajax/internal/ip_config_save.php") !== false);
check('crud.js posts to ip_config_delete', strpos($crudJs, "../../ajax/internal/ip_config_delete.php") !== false);
check('crud.js fills ipRangeFrom on edit', strpos($crudJs, '$("#ipRangeFrom").val(btn.data("from") || "")') !== false);
check('crud.js fills ipRangeTo on edit', strpos($crudJs, '$("#ipRangeTo").val(btn.data("to") || "")') !== false);
check('crud.js auto-opens edit from URL param', strpos($crudJs, 'new URLSearchParams(window.location.search).get("edit")') !== false);
check('crud.js no longer opens view modal', strpos($crudJs, 'ipConfigViewModal') === false);
check('crud.js has initInternalNotes', strpos($crudJs, 'initInternalNotes') !== false);
check('crud.js posts to note_save', strpos($crudJs, "../../ajax/internal/ip_config_note_save.php") !== false);
check('crud.js posts to note_delete', strpos($crudJs, "../../ajax/internal/ip_config_note_delete.php") !== false);
check('crud.js posts to note_move', strpos($crudJs, "../../ajax/internal/ip_config_note_move.php") !== false);
check('crud.js handles note move buttons', strpos($crudJs, '$(".btn-note-move").off("click")') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
