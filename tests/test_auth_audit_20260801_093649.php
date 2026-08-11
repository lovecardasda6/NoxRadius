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

foreach (['20260801093147_create_branches_table.sql', '20260801093148_create_employees_table.sql', '20260801093149_create_audit_logs_table.sql'] as $mig) {
    check("migration exists: $mig", glob($root . '/database/migrations/' . $mig) !== []);
}

check('migrations applied (branches)', count(db_fetch_all('SHOW TABLES LIKE "branches"')) === 1);
check('migrations applied (employees)', count(db_fetch_all('SHOW TABLES LIKE "employees"')) === 1);
check('migrations applied (audit_logs)', count(db_fetch_all('SHOW TABLES LIKE "audit_logs"')) === 1);

check('helpers/audit.php exists', is_file($root . '/helpers/audit.php'));
check('sidebar partial exists', is_file($root . '/templates/partials/sidebar.php'));
check('topbar partial exists', is_file($root . '/templates/partials/topbar.php'));
check('crud.js exists', is_file($root . '/assets/js/crud.js'));
check('branches page exists', is_file($root . '/pages/branches/index.php'));
check('employees page exists', is_file($root . '/pages/employees/index.php'));
check('audit page exists', is_file($root . '/pages/audit/index.php'));
check('branch save ajax exists', is_file($root . '/ajax/branches/save.php'));
check('branch delete ajax exists', is_file($root . '/ajax/branches/delete.php'));
check('employee save ajax exists', is_file($root . '/ajax/employees/save.php'));
check('employee delete ajax exists', is_file($root . '/ajax/employees/delete.php'));

$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

check('admin wildcard permission', auth_can('any.permission.here'));
check('admin can branches.manage', auth_can('branches.manage'));
check('admin can audit.view', auth_can('audit.view'));

$_SESSION['user']['role'] = 'staff';
check('staff can employees.manage', auth_can('employees.manage'));
check('staff can audit.view', auth_can('audit.view'));
check('staff cannot owners.manage', !auth_can('owners.manage'));

$_SESSION['user']['role'] = 'viewer';
check('viewer can branches.view', auth_can('branches.view'));
check('viewer cannot branches.manage', !auth_can('branches.manage'));
check('viewer cannot audit.view', !auth_can('audit.view'));

$_SESSION['user']['role'] = 'admin';

$seedStaff = db_fetch_one('SELECT id FROM users WHERE username = :u', ['u' => 'staff']);
$seedViewer = db_fetch_one('SELECT id FROM users WHERE username = :u', ['u' => 'viewer']);
check('staff user seeded', $seedStaff !== null);
check('viewer user seeded', $seedViewer !== null);

db_query('START TRANSACTION');

$id = db_insert('branches', ['name' => 'Audit Test Branch', 'code' => 'AUD', 'address' => '1 Test St', 'city' => 'Testville', 'status' => 'active']);
check('branch insert works', (int)$id > 0);

audit_log('branches', 'add', 'Added branch Audit Test Branch', null, audit_encode(['name' => 'Audit Test Branch', 'code' => 'AUD']));
$addLog = db_fetch_one('SELECT * FROM audit_logs WHERE description LIKE :p ORDER BY id DESC LIMIT 1', ['p' => '%Audit Test Branch%']);
check('audit add logged', $addLog !== null);
check('audit add action', $addLog['action'] === 'add');
check('audit add user', $addLog['username'] === 'admin');
check('audit add prev NULL', $addLog['prev_record'] === null);
check('audit add new has JSON', strpos((string)$addLog['new_record'], 'Audit Test Branch') !== false);
check('audit has created_at', !empty($addLog['created_at']));

$before = db_fetch_one('SELECT * FROM branches WHERE id = :id', ['id' => $id]);
db_update('branches', ['city' => 'Updated City'], 'id = :id', ['id' => $id]);
audit_log('branches', 'update', 'Updated branch Audit Test Branch', audit_encode($before), audit_encode(['city' => 'Updated City']));
$updLog = db_fetch_one('SELECT * FROM audit_logs WHERE module = "branches" AND action = "update" AND description LIKE :p ORDER BY id DESC LIMIT 1', ['p' => '%Audit Test Branch%']);
check('audit update logged', $updLog !== null);
check('audit update prev has old city', strpos((string)$updLog['prev_record'], 'Testville') !== false);
check('audit update new has new city', strpos((string)$updLog['new_record'], 'Updated City') !== false);

$deleted = db_fetch_one('SELECT * FROM branches WHERE id = :id', ['id' => $id]);
db_delete('branches', 'id = :id', ['id' => $id]);
audit_log('branches', 'delete', 'Deleted branch Audit Test Branch', audit_encode($deleted), null);
$delLog = db_fetch_one('SELECT * FROM audit_logs WHERE module = "branches" AND action = "delete" AND description LIKE :p ORDER BY id DESC LIMIT 1', ['p' => '%Audit Test Branch%']);
check('audit delete logged', $delLog !== null);
check('audit delete prev kept', strpos((string)$delLog['prev_record'], 'Audit Test Branch') !== false);
check('audit delete new NULL', $delLog['new_record'] === null);

check('audit page guarded', strpos(file_get_contents($root . '/pages/audit/index.php'), "auth_require_permission('audit.view')") !== false);
check('audit page has # column', strpos(file_get_contents($root . '/pages/audit/index.php'), '>#</th>') !== false);
check('audit page has record modal', strpos(file_get_contents($root . '/pages/audit/index.php'), 'recordModal') !== false);

$crudJs = file_get_contents($root . '/assets/js/crud.js');
check('crud.js renumbers # per page', strpos($crudJs, 'api.page.info().start + i + 1') !== false);
check('crud.js initCrud exported', strpos($crudJs, 'global.initCrud') !== false);

$branchSave = file_get_contents($root . '/ajax/branches/save.php');
check('branch save requires permission', strpos($branchSave, "auth_require_permission('branches.manage')") !== false);
check('branch save requires csrf', strpos($branchSave, 'csrf_require()') !== false);
check('branch save trims inputs', strpos($branchSave, 'trim_inputs') !== false);
check('branch save logs audit', strpos($branchSave, 'audit_log(') !== false);

$empSave = file_get_contents($root . '/ajax/employees/save.php');
check('employee save requires permission', strpos($empSave, "auth_require_permission('employees.manage')") !== false);
check('employee save requires csrf', strpos($empSave, 'csrf_require()') !== false);
check('employee save logs audit', strpos($empSave, 'audit_log(') !== false);

$side = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar filters by permission', strpos($side, 'auth_can(') !== false);
check('sidebar has grouped nav', strpos($side, 'nav-group') !== false);
check('sidebar no longer has System section', strpos($side, "'section' => 'System'") === false);

$guidelines = file_get_contents($root . '/project-init/_appendable_guidelines.md');
check('guidelines has audit section', strpos($guidelines, '## 15. Audit Log Rules') !== false);
check('guidelines has roles section', strpos($guidelines, '## 16. Authorization & Roles') !== false);
check('guidelines changelog updated', strpos($guidelines, 'Audit Log Rules') !== false);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
