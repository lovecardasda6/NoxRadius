<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/database_backup.php';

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

// --- Structural checks -----------------------------------------------------

check('db_backups migration exists', is_file($root . '/database/migrations/20260808234000_create_db_backups.sql'));
check('backups permissions migration exists', is_file($root . '/database/migrations/20260808235000_add_backups_permissions.sql'));

check('db_backups table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'db_backups']) !== null);

$cols = array_column(db_query('SHOW COLUMNS FROM db_backups')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['id', 'file_name', 'file_path', 'file_size', 'table_count', 'format', 'status', 'notes', 'created_by', 'deleted_at'] as $col) {
    check("db_backups has $col", in_array($col, $cols, true));
}

// --- Permission seeding ----------------------------------------------------

$staffPerms = array_column(db_fetch_all(
    'SELECT rp.permission FROM role_permissions rp INNER JOIN roles r ON r.id = rp.role_id
     WHERE r.name = :role AND r.deleted_at IS NULL',
    ['role' => 'staff']
), 'permission');
check('staff has backups.view', in_array('backups.view', $staffPerms, true));
check('staff has backups.manage', in_array('backups.manage', $staffPerms, true));

$viewerPerms = array_column(db_fetch_all(
    'SELECT rp.permission FROM role_permissions rp INNER JOIN roles r ON r.id = rp.role_id
     WHERE r.name = :role AND r.deleted_at IS NULL',
    ['role' => 'viewer']
), 'permission');
check('viewer has backups.view', in_array('backups.view', $viewerPerms, true));
check('viewer does not have backups.manage', !in_array('backups.manage', $viewerPerms, true));

// --- Helper + wiring checks ------------------------------------------------

foreach (['db_backup_dir', 'db_backup_driver', 'db_backup_tables', 'db_backup_table_columns', 'db_backup_create_table_sql', 'db_backup_quote_value', 'db_backup_dump', 'db_backup_format_bytes', 'db_backup_create', 'db_backup_list', 'db_backup_get', 'db_backup_delete'] as $fn) {
    check("helper has $fn", function_exists($fn));
}

$catalog = permissions_catalog();
check('permissions_catalog has backups module', isset($catalog['backups']));
check('backups catalog includes view + manage', in_array('backups.view', $catalog['backups'], true) && in_array('backups.manage', $catalog['backups'], true));

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar no longer has Database Backup menu', strpos($sidebar, 'database-backup') === false && strpos($sidebar, 'Database Backup') === false);
check('sidebar no longer gates backups.view', strpos($sidebar, "'permission' => 'backups.view'") === false);

$crudJs = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initDbBackup', strpos($crudJs, 'CRUD.initDbBackup') !== false);
check('crud.js wires create endpoint', strpos($crudJs, 'ajax/database-backup/create.php') !== false);
check('crud.js wires delete endpoint', strpos($crudJs, 'ajax/database-backup/delete.php') !== false);

foreach (['create.php', 'delete.php', 'download.php'] as $ep) {
    $content = file_get_contents($root . '/ajax/database-backup/' . $ep);
    check("ajax $ep guards backups.manage", strpos($content, "auth_require_permission('backups.manage')") !== false);
}
check('create.php validates CSRF', strpos(file_get_contents($root . '/ajax/database-backup/create.php'), 'csrf_require()') !== false);
check('delete.php validates CSRF', strpos(file_get_contents($root . '/ajax/database-backup/delete.php'), 'csrf_require()') !== false);

// --- Functional checks ------------------------------------------------------

check('driver is mysql', db_backup_driver() === 'mysql');
check('backup dir is a directory', is_dir(db_backup_dir()));
check('tables list is non-empty', count(db_backup_tables('mysql')) > 0);

db_query('START TRANSACTION');

$createdFiles = [];

$result = db_backup_create('Unit test backup');
check('db_backup_create succeeds', $result['success'] === true);
check('db_backup_create returns id', $result['id'] > 0);

$backup = db_backup_get($result['id']);
check('db_backup_get returns record', $backup !== null && (int) $backup['id'] === $result['id']);
check('backup notes stored', ($backup['notes'] ?? '') === 'Unit test backup');
check('backup format is mysql', ($backup['format'] ?? '') === 'mysql');
check('backup status is success', ($backup['status'] ?? '') === 'success');
check('backup has file_size > 0', (int) ($backup['file_size'] ?? 0) > 0);
check('backup has table_count > 0', (int) ($backup['table_count'] ?? 0) > 0);

$filePath = (string) ($backup['file_path'] ?? '');
check('backup file exists on disk', $filePath !== '' && is_file($filePath));
$createdFiles[] = $filePath;

if ($filePath !== '' && is_file($filePath)) {
    $content = file_get_contents($filePath);
    check('dump contains CREATE TABLE', strpos($content, 'CREATE TABLE') !== false);
    check('dump contains INSERT INTO', strpos($content, 'INSERT INTO') !== false);
    check('dump contains DROP TABLE guards', strpos($content, 'DROP TABLE IF EXISTS') !== false);
    check('dump header has driver', strpos($content, '-- Driver: mysql') !== false);
    check('dump is non-empty', strlen($content) > 0);
}

$list = db_backup_list();
check('db_backup_list contains created backup', count(array_filter($list, fn ($b) => (int) $b['id'] === $result['id'])) === 1);

// --- Delete flow ------------------------------------------------------------

$deleted = db_backup_delete($result['id']);
check('db_backup_delete returns true', $deleted === true);
check('db_backup_get returns null after delete', db_backup_get($result['id']) === null);
check('backup file removed after delete', $filePath === '' || !is_file($filePath));

db_query('ROLLBACK');

foreach ($createdFiles as $f) {
    if (is_file($f)) {
        @unlink($f);
    }
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
