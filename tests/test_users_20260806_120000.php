<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/csrf.php';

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

$root = dirname(__DIR__);

$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

// ---- Permissions ----
check('admin can users.view', auth_can('users.view'));
check('admin can users.manage', auth_can('users.manage'));

$_SESSION['user']['role'] = 'staff';
check('staff can users.view', auth_can('users.view'));
check('staff cannot users.manage', !auth_can('users.manage'));

$_SESSION['user']['role'] = 'viewer';
check('viewer can users.view', auth_can('users.view'));
check('viewer cannot users.manage', !auth_can('users.manage'));

$_SESSION['user']['role'] = 'admin';

// ---- Migration ----
$mig = glob($root . '/database/migrations/20260806120000_add_audit_columns_to_users.sql');
check('users audit migration exists', $mig !== []);
$cols = array_column(db_fetch_all('SHOW COLUMNS FROM users'), 'Field');
check('users has created_by', in_array('created_by', $cols, true));
check('users has updated_by', in_array('updated_by', $cols, true));
check('users has deleted_by', in_array('deleted_by', $cols, true));
check('users has deleted_at', in_array('deleted_at', $cols, true));
check('users has deleted_remarks', in_array('deleted_remarks', $cols, true));

// ---- Page / endpoints ----
$page = file_get_contents($root . '/pages/users/index.php');
check('user page exists', is_file($root . '/pages/users/index.php'));
check('user page guarded', strpos($page, "auth_require_permission('users.view')") !== false);
check('user page has # column', strpos($page, '>#</th>') !== false);
check('user page has Add User button', strpos($page, 'Add User') !== false);
check('user page has self badge', strpos($page, 'You') !== false);
check('user page has password field', strpos($page, 'id="password" name="password"') !== false);

$save = file_get_contents($root . '/ajax/users/save.php');
check('user save exists', is_file($root . '/ajax/users/save.php'));
check('user save guards permission', strpos($save, "auth_require_permission('users.manage')") !== false);
check('user save guards csrf', strpos($save, 'csrf_require()') !== false);
check('user save trims inputs', strpos($save, 'trim_inputs') !== false);
check('user save hashes password', strpos($save, 'password_hash(') !== false);
check('user save blocks self edit', strpos($save, 'You cannot modify your own account') !== false);
check('user save guards last admin', strpos($save, 'last active administrator') !== false);
check('user save logs audit', strpos($save, "audit_log('users'") !== false);

$del = file_get_contents($root . '/ajax/users/delete.php');
check('user delete exists', is_file($root . '/ajax/users/delete.php'));
check('user delete guards permission', strpos($del, "auth_require_permission('users.manage')") !== false);
check('user delete guards csrf', strpos($del, 'csrf_require()') !== false);
check('user delete blocks self delete', strpos($del, 'You cannot delete your own account') !== false);
check('user delete soft deletes', strpos($del, 'soft_delete(') !== false);

// ---- Sidebar ----
check('sidebar no longer has Users entry', strpos(file_get_contents($root . '/templates/partials/sidebar.php'), "'users.view'") === false);

// ---- crud.js ----
$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initUsers', strpos($crud, 'CRUD.initUsers') !== false);
check('crud.js initCrud exported', strpos($crud, 'global.initCrud') !== false);

// ---- Login excludes soft-deleted ----
check('login excludes deleted users', strpos(file_get_contents($root . '/login.php'), 'AND deleted_at IS NULL') !== false);

// ---- DB behaviour ----
db_query('START TRANSACTION');

$base = (int) db_fetch_one('SELECT COUNT(*) AS c FROM users')['c'];

$testId = db_insert('users', [
    'username' => 'test_mgr_' . random_int(1000, 9999),
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Test Manager',
    'email' => 'test@example.com',
    'role' => 'admin',
    'is_active' => 1,
]);
check('user add (no audit cols) works', (int) $testId > 0);

$uid = db_insert('users', audit_add_columns([
    'username' => 'test_user_' . random_int(1000, 9999),
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Test User',
    'email' => 'tu@example.com',
    'role' => 'staff',
    'is_active' => 1,
]));
check('user add with audit cols works', (int) $uid > 0);
$u = db_fetch_one('SELECT * FROM users WHERE id = :id', ['id' => $uid]);
check('created_by stamped', (int) $u['created_by'] === (int) $_SESSION['user_id']);
check('password stored hashed', strpos((string) $u['password_hash'], '$2y$') === 0 && $u['password_hash'] !== 'Secret123');

db_update('users', audit_update_columns(['full_name' => 'Updated Name']), 'id = :id', ['id' => $uid]);
$u2 = db_fetch_one('SELECT * FROM users WHERE id = :id', ['id' => $uid]);
check('updated_by stamped', (int) $u2['updated_by'] === (int) $_SESSION['user_id']);

audit_log('users', 'add', 'Added user test', null, audit_encode($u));
$log = db_fetch_one('SELECT * FROM audit_logs WHERE module = "users" AND action = "add" ORDER BY id DESC LIMIT 1');
check('audit add logged', $log !== null);
check('audit add username recorded', $log['username'] === 'admin');

soft_delete('users', $uid, 'test cleanup');
$soft = db_fetch_one('SELECT * FROM users WHERE id = :id', ['id' => $uid]);
check('soft delete stamps deleted_at', $soft['deleted_at'] !== null);
check('soft delete stamps deleted_by', (int) $soft['deleted_by'] === (int) $_SESSION['user_id']);
check('soft delete excluded from active list', (int) db_fetch_one('SELECT COUNT(*) AS c FROM users WHERE id = :id AND deleted_at IS NULL', ['id' => $uid])['c'] === 0);

db_delete('users', 'id = :id', ['id' => $uid]);
db_delete('users', 'id = :id', ['id' => $testId]);
$count = (int) db_fetch_one('SELECT COUNT(*) AS c FROM users')['c'];
check('users cleaned up', $count === $base);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);