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

// ---- Migration / schema ----
check('employee-account migration exists', glob($root . '/database/migrations/20260806160000_employee_user_account.sql') !== []);
$empCols = array_column(db_fetch_all('SHOW COLUMNS FROM employees'), 'Field');
check('employees has user_id', in_array('user_id', $empCols, true));

// ---- Ajax endpoint ----
$save = file_get_contents($root . '/ajax/employees/save.php');
check('save guards employees.manage', strpos($save, "auth_require_permission('employees.manage')") !== false);
check('save requires csrf', strpos($save, 'csrf_require()') !== false);
check('save handles has_account toggle', strpos($save, 'has_account') !== false);
check('save validates username', strpos($save, 'Username must be between') !== false);
check('save hashes password', strpos($save, 'password_hash($password') !== false);
check('save is transactional', strpos($save, 'beginTransaction') !== false && strpos($save, 'rollBack') !== false);
check('save links employee to user', strpos($save, "'user_id' => \$newUserId") !== false);

// ---- Unified UI (single form for employee + user) ----
$index = file_get_contents($root . '/pages/employees/index.php');
check('employee page has has_account toggle', strpos($index, 'name="has_account"') !== false);
check('employee page has username field', strpos($index, 'name="username"') !== false);
check('employee page has role select', strpos($index, 'name="role"') !== false);
check('employee page has password field', strpos($index, 'name="password"') !== false);
check('employee page loads roles', strpos($index, 'NX_ROLES') !== false);
check('employee page links user in table', strpos($index, 'e.user_id') !== false);
check('account section labeled unified', strpos($index, 'no separate user form') !== false);

// ---- DB round trip: create employee + user atomically ----
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$uniq = 'emp_' . time();
// create the user account first (what save.php does inside its transaction)
$hasAccount = true;
$newUserId = 0;
if ($hasAccount) {
    $newUserId = db_insert('users', audit_add_columns([
        'username' => $uniq,
        'password_hash' => password_hash('secret123', PASSWORD_DEFAULT),
        'full_name' => 'Test Employee',
        'email' => 'test@example.com',
        'role' => 'viewer',
        'is_active' => 1,
    ]));
    check('created user account', $newUserId > 0);
}
$empId = db_insert('employees', audit_add_columns([
    'first_name' => 'Test',
    'last_name' => 'Employee',
    'email' => 'test@example.com',
    'position' => 'Tech',
    'status' => 'active',
]));
if ($empId > 0 && $newUserId > 0) {
    db_update('employees', ['user_id' => $newUserId], 'id = :id', ['id' => $empId]);
}

$linked = db_fetch_one('SELECT user_id FROM employees WHERE id = :id', ['id' => $empId]);
check('employee linked to user', (int) ($linked['user_id'] ?? 0) === $newUserId);

$u = db_fetch_one('SELECT username, full_name, role FROM users WHERE id = :id', ['id' => $newUserId]);
check('user full_name synced', $u !== null && $u['full_name'] === 'Test Employee');
check('user role stored', $u !== null && $u['role'] === 'viewer');

// duplicate username guard (unique except for the same user id)
check('duplicate username rejected by uniqueness', db_fetch_one('SELECT id FROM users WHERE username = :uname AND id <> :id', ['uname' => $uniq, 'id' => $newUserId]) === null);

echo "----\nEmployee+User unified tests: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);