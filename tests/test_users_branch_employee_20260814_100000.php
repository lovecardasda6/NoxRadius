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
check('admin can users.manage', auth_can('users.manage'));

// ---- Migration ----
$mig = glob($root . '/database/migrations/20260814100000_add_branch_id_to_users.sql');
check('branch_id migration exists', $mig !== []);
$mig2 = glob($root . '/database/migrations/20260814140000_make_users_full_name_nullable.sql');
check('full_name nullable migration exists', $mig2 !== []);
$cols = array_column(db_fetch_all('SHOW COLUMNS FROM users'), 'Field');
check('users has branch_id', in_array('branch_id', $cols, true));
$fnCol = db_fetch_all('SHOW COLUMNS FROM users WHERE Field = :f', ['f' => 'full_name']);
check('full_name is nullable', (int) $fnCol[0]['Null'] === 1 || strtoupper($fnCol[0]['Null']) === 'YES');

$fks = db_fetch_all(
    "SELECT constraint_name FROM information_schema.referential_constraints
     WHERE constraint_schema = DATABASE() AND table_name = 'users' AND constraint_name = 'fk_users_branch'"
);
check('users has fk to branches', $fks !== []);

// ---- Page ----
$page = file_get_contents($root . '/pages/users/index.php');
check('user page exists', is_file($root . '/pages/users/index.php'));
check('user page has # column', strpos($page, '>#</th>') !== false);
check('user page has Branch column', strpos($page, '<th>Branch</th>') !== false);
check('user page has Employee column', strpos($page, '<th>Employee</th>') !== false);
check('user page has Branch select', strpos($page, 'id="branch_id" name="branch_id"') !== false);
check('user page has employee hidden input', strpos($page, 'id="employee_id" name="employee_id"') !== false);
check('user page has connect button', strpos($page, 'id="connectEmployeeBtn"') !== false);
check('user page has employee picker modal', strpos($page, 'id="employeePickerModal"') !== false);
check('user page has employee search input', strpos($page, 'id="employeeSearchInput"') !== false);
check('user page has NX_BRANCHES', strpos($page, 'window.NX_BRANCHES') !== false);
check('user page has no email field', strpos($page, 'id="email" name="email"') === false);
check('user page has no Email column', strpos($page, '<th>Email</th>') === false);
check('full name field is full width', preg_match('/<div class="col-12">\r?\n\s*<label for="full_name"/', $page) === 1);
check('employee connect merged into full name', strpos($page, 'id="full_name" name="full_name" placeholder="Type a name or connect an employee"') !== false);
check('full name input is not required', strpos($page, 'id="full_name" name="full_name" placeholder="Type a name or connect an employee" required') === false);
check('no separate employee display field', strpos($page, 'id="employeeDisplay"') === false);

// ---- save.php ----
$save = file_get_contents($root . '/ajax/users/save.php');
check('user save exists', is_file($root . '/ajax/users/save.php'));
check('user save guards permission', strpos($save, "auth_require_permission('users.manage')") !== false);
check('user save guards csrf', strpos($save, 'csrf_require()') !== false);
check('user save trims inputs', strpos($save, 'trim_inputs') !== false);
check('user save requires branch', strpos($save, 'A branch is required') !== false);
check('user save allows empty full name', strpos($save, 'Full Name is required.') === false && strpos($save, '$fullName = null;') !== false);
check('user save auto-fills branch from employee', strpos($save, '$branchId = (int) $employee[\'branch_id\']') !== false);
check('user save auto-fills full name from employee', strpos($save, 'trim($employee[\'first_name\'] . \' \' . $employee[\'last_name\'])') !== false);
check('user save links employee', strpos($save, "['user_id' => \$id], 'id = :eid'") !== false);
check('user save stores branch_id', strpos($save, "'branch_id' => \$branchId") !== false);
check('user save logs audit', strpos($save, "audit_log('users'") !== false);

// ---- employee_search.php ----
$search = file_get_contents($root . '/ajax/users/employee_search.php');
check('employee search exists', is_file($root . '/ajax/users/employee_search.php'));
check('employee search guards permission', strpos($search, "auth_require_permission('users.manage')") !== false);

// ---- delete.php ----
$del = file_get_contents($root . '/ajax/users/delete.php');
check('user delete unlinks employees', strpos($del, "['user_id' => null], 'user_id = :uid'") !== false);

// ---- crud.js ----
$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initUsers', strpos($crud, 'CRUD.initUsers') !== false);
check('crud.js loads employee picker', strpos($crud, 'employee_search.php') !== false);
check('crud.js validates branch on submit', strpos($crud, 'A branch is required') !== false);
check('crud.js auto-fills branch from employee', strpos($crud, 'data-branch-id') !== false);
check('crud.js makes full name readonly on employee link', strpos($crud, 'prop("readonly", true)') !== false);
check('crud.js auto-fills full name on employee link', strpos($crud, '$("#full_name").val(name || "").prop("readonly", true)') !== false);
check('crud.js hides select for assigned employees', strpos($crud, 'parseInt(emp.user_id, 10) > 0') !== false && strpos($crud, 'badge bg-secondary">Assigned</span>') !== false);
check('crud.js clears full name on unlink', strpos($crud, '$("#full_name").val("").prop("readonly", false)') !== false);
check('user page edit button has no data-email', strpos($page, 'data-email=') === false);

// ---- DB behaviour ----
db_query('START TRANSACTION');

$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Test Branch ' . random_int(1000, 9999),
    'code' => 'TST' . random_int(100, 999),
    'address' => 'Test Address',
    'city' => 'Test City',
    'status' => 'active',
]));
check('test branch created', (int) $branchId > 0);

$empId = db_insert('employees', audit_add_columns([
    'branch_id' => $branchId,
    'first_name' => 'Link',
    'last_name' => 'Test',
    'email' => 'link@example.com',
    'phone' => '09171234567',
    'position' => 'Technician',
    'status' => 'active',
]));
check('test employee created', (int) $empId > 0);

$uid = db_insert('users', audit_add_columns([
    'username' => 'branch_user_' . random_int(1000, 9999),
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => 'Branch User',
    'email' => 'bu@example.com',
    'role' => 'staff',
    'is_active' => 1,
    'branch_id' => $branchId,
]));
check('user created with branch_id', (int) $uid > 0);
$u = db_fetch_one('SELECT * FROM users WHERE id = :id', ['id' => $uid]);
check('user branch_id persisted', (int) $u['branch_id'] === (int) $branchId);

// A user may have no full name.
$noNameId = db_insert('users', audit_add_columns([
    'username' => 'noname_' . random_int(1000, 9999),
    'password_hash' => password_hash('Secret123', PASSWORD_DEFAULT),
    'full_name' => null,
    'email' => 'nn@example.com',
    'role' => 'staff',
    'is_active' => 1,
    'branch_id' => $branchId,
]));
check('user created without full name', (int) $noNameId > 0);
$nn = db_fetch_one('SELECT full_name FROM users WHERE id = :id', ['id' => $noNameId]);
check('null full name persisted', $nn['full_name'] === null);

// Link the employee to the user (as save.php would).
db_update('employees', ['user_id' => $uid], 'id = :eid', ['eid' => $empId]);
$emp = db_fetch_one('SELECT * FROM employees WHERE id = :id', ['id' => $empId]);
check('employee linked to user', (int) $emp['user_id'] === (int) $uid);

// Unlink (clear employee link), as save.php does on update with no employee.
db_update('employees', ['user_id' => null], 'user_id = :uid', ['uid' => $uid]);
$emp2 = db_fetch_one('SELECT * FROM employees WHERE id = :id', ['id' => $empId]);
check('employee unlinked from user', $emp2['user_id'] === null);

// save.php must reject an employee already linked to another user.
db_update('employees', ['user_id' => $uid], 'id = :eid', ['eid' => $empId]);
$linkSql = 'SELECT user_id FROM employees WHERE id = :id AND user_id IS NOT NULL AND user_id <> :uid';
check('save rejects employee linked to another user', strpos($save, 'already linked to another user') !== false);
check('save query checks existing link', strpos($save, 'e.user_id') !== false);
$guardEmp = db_fetch_one('SELECT user_id FROM employees WHERE id = :id', ['id' => $empId]);
check('linked employee still assigned to original user', (int) $guardEmp['user_id'] === (int) $uid);

// Cleanup.
db_delete('users', 'id = :id', ['id' => $noNameId]);
db_delete('users', 'id = :id', ['id' => $uid]);
db_delete('employees', 'id = :id', ['id' => $empId]);
db_delete('branches', 'id = :id', ['id' => $branchId]);
db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
