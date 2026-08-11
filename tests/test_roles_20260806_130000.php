<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/permissions.php';
require_once __DIR__ . '/../helpers/audit.php';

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
check('admin can roles.view', auth_can('roles.view'));
check('admin can roles.manage', auth_can('roles.manage'));

$_SESSION['user']['role'] = 'staff';
check('staff can roles.view', auth_can('roles.view'));
check('staff cannot roles.manage', !auth_can('roles.manage'));

$_SESSION['user']['role'] = 'viewer';
check('viewer can roles.view', auth_can('roles.view'));
check('viewer cannot roles.manage', !auth_can('roles.manage'));
check('viewer cannot networks.manage', !auth_can('networks.manage'));

$_SESSION['user']['role'] = 'admin';

// ---- Migration & tables ----
check('roles migration exists', glob($root . '/database/migrations/20260806130000_create_roles_and_permissions.sql') !== []);
check('roles table exists', count(db_fetch_all('SHOW TABLES LIKE "roles"')) === 1);
check('role_permissions table exists', count(db_fetch_all('SHOW TABLES LIKE "role_permissions"')) === 1);

$roleCols = array_column(db_fetch_all('SHOW COLUMNS FROM users'), 'Field');
check('users.role is now varchar', strpos((string) db_fetch_one("SHOW COLUMNS FROM users WHERE Field = 'role'")['Type'], 'varchar') === 0);
check('users.role still present', in_array('role', $roleCols, true));

// ---- Seeded system roles ----
$roles = db_fetch_all('SELECT r.name, r.is_system FROM roles r WHERE r.deleted_at IS NULL ORDER BY r.name');
$roleNames = array_column($roles, 'name');
check('admin role seeded', in_array('admin', $roleNames, true));
check('staff role seeded', in_array('staff', $roleNames, true));
check('viewer role seeded', in_array('viewer', $roleNames, true));

$adminRole = db_fetch_one('SELECT id FROM roles WHERE name = "admin" AND deleted_at IS NULL');
$adminPerms = array_column(db_fetch_all('SELECT permission FROM role_permissions WHERE role_id = :id', ['id' => $adminRole['id']]), 'permission');
check('admin role has wildcard', in_array('*', $adminPerms, true));

// ---- Category / auth behaviour ----
check('catalog returns modules', permissions_catalog()['networks'] === ['networks.view', 'networks.manage']);
check('catalog flatten unique', count(array_unique(permissions_all())) === count(permissions_all()));
$permFile = file_get_contents($root . '/helpers/permissions.php');
check('permissions file guards redeclare', strpos($permFile, "!function_exists('permissions_catalog')") !== false);
check('permissions file not directly required twice', strpos($permFile, "require_once __DIR__ . '/../config/database.php'") !== false);

// ---- Page / endpoints ----
$page = file_get_contents($root . '/pages/roles/index.php');
check('roles page exists', is_file($root . '/pages/roles/index.php'));
check('roles page guarded', strpos($page, "auth_require_permission('roles.view')") !== false);
check('roles page has # column', strpos($page, '>#</th>') !== false);
check('roles page has Add Role button', strpos($page, 'Add Role') !== false);
check('roles page has permission grid', strpos($page, 'perm-check') !== false);
check('roles page embeds role perms', strpos($page, 'NX_ROLE_PERMS') !== false);

$save = file_get_contents($root . '/ajax/roles/save.php');
check('roles save guarded', strpos($save, "auth_require_permission('roles.manage')") !== false);
check('roles save csrf', strpos($save, 'csrf_require()') !== false);
check('roles save validates name regex', strpos($save, 'preg_match') !== false);
check('roles save whitelists permissions', strpos($save, 'permissions_all()') !== false);
check('roles save blocks system rename', strpos($save, 'System roles cannot be renamed.') !== false);
check('roles save locks admin wildcard', strpos($save, "['*']") !== false);
check('roles save audits', strpos($save, "audit_log('roles'") !== false);

$del = file_get_contents($root . '/ajax/roles/delete.php');
check('roles delete guarded', strpos($del, "auth_require_permission('roles.manage')") !== false);
check('roles delete blocks system', strpos($del, 'System roles cannot be deleted.') !== false);
check('roles delete blocks in-use', strpos($del, 'assigned to users') !== false);
check('roles delete soft deletes', strpos($del, 'soft_delete(') !== false);

check('sidebar no longer has Roles', strpos(file_get_contents($root . '/templates/partials/sidebar.php'), "'roles.view'") === false);
check('crud.js has initRoles', strpos(file_get_contents($root . '/assets/js/crud.js'), 'CRUD.initRoles') !== false);
check('users page role select from db', strpos(file_get_contents($root . '/pages/users/index.php'), 'FROM roles') !== false);

// ---- DB behaviour ----
db_query('START TRANSACTION');

$base = (int) db_fetch_one('SELECT COUNT(*) AS c FROM roles')['c'];

$rid = db_insert('roles', audit_add_columns([
    'name' => 'testtech',
    'description' => 'Field technician',
    'is_system' => 0,
    'is_active' => 1,
]));
check('custom role insert', (int) $rid > 0);

$catalog = permissions_all();
db_insert('role_permissions', ['role_id' => $rid, 'permission' => 'networks.view']);
db_insert('role_permissions', ['role_id' => $rid, 'permission' => 'tickets.view']);
$ftPerms = array_column(db_fetch_all('SELECT permission FROM role_permissions WHERE role_id = :id', ['id' => $rid]), 'permission');
check('role_permissions stored', count($ftPerms) === 2 && in_array('networks.view', $ftPerms, true));
check('unknown module not in catalog', !in_array('bogus.view', permissions_all(), true));

// Permission check via a real assigned role
$ftUser = db_insert('users', audit_add_columns([
    'username' => 'ft_user_' . random_int(100, 999),
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Field Tech',
    'email' => 'ft@example.com',
    'role' => 'testtech',
    'is_active' => 1,
]));
check('custom role user created', (int) $ftUser > 0);
$_SESSION['user'] = ['id' => $ftUser, 'username' => 'ft_user', 'role' => 'testtech'];
$_SESSION['user_id'] = $ftUser;
check('custom role grants assigned permission', auth_can('networks.view'));
check('custom role denies unassigned permission', !auth_can('subscribers.manage'));
check('custom role denies roles.manage', !auth_can('roles.manage'));
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

// Audit
audit_log('roles', 'add', 'Added role testtech', null, audit_encode(['name' => 'testtech']));
$log = db_fetch_one('SELECT * FROM audit_logs WHERE module = "roles" AND action = "add" ORDER BY id DESC LIMIT 1');
check('role audit logged', $log !== null && $log['username'] === 'admin');

// Cleanup
db_delete('roles', 'id = :id', ['id' => $rid]);
db_delete('users', 'id = :id', ['id' => $ftUser]);
$after = (int) db_fetch_one('SELECT COUNT(*) AS c FROM roles')['c'];
check('roles cleaned up', $after === $base);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);