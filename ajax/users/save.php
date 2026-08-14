<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/technician.php';

auth_require_permission('users.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);
$currentUserId = auth_user_id();

if (($input['username'] ?? '') === '') {
    json_response(false, 'Username is required.');
}

$username = $input['username'];
if (!validate_length($username, 3, 50)) {
    json_response(false, 'Username must be between 3 and 50 characters.');
}

$role = strtolower((string) ($input['role'] ?? 'viewer'));
$roleExists = db_fetch_one('SELECT id FROM roles WHERE name = :name AND deleted_at IS NULL AND is_active = 1', ['name' => $role]);
if ($roleExists === null) {
    json_response(false, 'Invalid or inactive role.');
}

$isActive = (isset($input['is_active']) && (int) $input['is_active'] === 1) ? 1 : 0;

// Full name: when the user is linked to an employee it is auto-filled from the
// employee's name; otherwise the entered name is used and is optional.
$fullName = trim((string) ($input['full_name'] ?? ''));

// Branch assignment. When the user is linked to an employee, the branch is
// auto-filled from the employee's branch; otherwise a branch is required.
$employeeId = (int) ($input['employee_id'] ?? 0);
$branchId = (int) ($input['branch_id'] ?? 0);

if ($employeeId > 0) {
    $employee = db_fetch_one(
        'SELECT e.id, e.branch_id, e.first_name, e.last_name, e.user_id
         FROM employees e
         WHERE e.id = :id AND e.deleted_at IS NULL',
        ['id' => $employeeId]
    );
    if ($employee === null) {
        json_response(false, 'Selected employee does not exist.');
    }
    if ((int) $employee['user_id'] > 0 && (int) $employee['user_id'] !== $id) {
        json_response(false, 'That employee is already linked to another user.');
    }
    if ((int) $employee['branch_id'] > 0) {
        $branchId = (int) $employee['branch_id'];
    }
    $fullName = trim($employee['first_name'] . ' ' . $employee['last_name']);
}

if ($fullName === '') {
    $fullName = null;
}

if ($branchId <= 0) {
    json_response(false, 'A branch is required. Select a branch or link the user to an employee.');
}

$branch = db_fetch_one('SELECT id FROM branches WHERE id = :id AND deleted_at IS NULL', ['id' => $branchId]);
if ($branch === null) {
    json_response(false, 'Selected branch does not exist.');
}

$password = (string) ($input['password'] ?? '');
$pin = (string) ($input['pin'] ?? '');

// PIN is only meaningful for field / technician personnel (technician portal).
// It must be 4-6 numeric digits. Leave blank to keep / not set a PIN.
if ($pin !== '' && !preg_match('/^\d{4,6}$/', $pin)) {
    json_response(false, 'PIN must be 4 to 6 numeric digits.');
}

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM users WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'User not found.');
        }

        $dupe = db_fetch_one('SELECT id FROM users WHERE username = :username AND id <> :id AND deleted_at IS NULL', ['username' => $username, 'id' => $id]);
        if ($dupe !== null) {
            json_response(false, 'That username is already in use.');
        }

        if ((int) $id === (int) $currentUserId) {
            json_response(false, 'You cannot modify your own account from this page.');
        }

        $data = [
            'username' => $username,
            'full_name' => $fullName,
            'role' => $role,
            'is_active' => $isActive,
            'branch_id' => $branchId,
        ];

        if ($password !== '') {
            if (mb_strlen($password) < 8) {
                json_response(false, 'Password must be at least 8 characters.');
            }
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($pin !== '') {
            $data['pin_hash'] = tech_pin_hash($pin);
        }

        if ((string) $existing['role'] === 'admin' && $role !== 'admin') {
            $activeAdmins = db_fetch_one(
                "SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND is_active = 1 AND deleted_at IS NULL"
            )['c'];
            if ((int) $activeAdmins <= 1) {
                json_response(false, 'Cannot demote the last active administrator.');
            }
        }

        if ($isActive === 0 && (string) $existing['role'] === 'admin') {
            $activeAdmins = db_fetch_one(
                "SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND is_active = 1 AND id <> :id AND deleted_at IS NULL",
                ['id' => $id]
            )['c'];
            if ((int) $activeAdmins < 1) {
                json_response(false, 'Cannot deactivate the last active administrator.');
            }
        }

        db_update('users', audit_update_columns($data), 'id = :id', ['id' => $id]);

        // Link / unlink employee: clear any previous link for this user,
        // then attach the selected employee (if any).
        db_update('employees', ['user_id' => null], 'user_id = :uid', ['uid' => $id]);
        if ($employeeId > 0) {
            db_update('employees', ['user_id' => $id], 'id = :eid', ['eid' => $employeeId]);
        }

        $new = db_fetch_one('SELECT * FROM users WHERE id = :id', ['id' => $id]);
        audit_log('users', 'update', 'Updated user ' . $new['username'], audit_encode($existing), audit_encode($new));

        json_response(true, 'User updated successfully.', ['id' => $id]);
    }

    $dupe = db_fetch_one('SELECT id FROM users WHERE username = :username AND deleted_at IS NULL', ['username' => $username]);
    if ($dupe !== null) {
        json_response(false, 'That username is already in use.');
    }

    if (mb_strlen($password) < 8) {
        json_response(false, 'Password must be at least 8 characters.');
    }

    $data = [
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'full_name' => $fullName,
        'role' => $role,
        'is_active' => $isActive,
        'branch_id' => $branchId,
    ];

    if ($pin !== '') {
        $data['pin_hash'] = tech_pin_hash($pin);
    }

    $newId = db_insert('users', audit_add_columns($data));

    if ($employeeId > 0) {
        db_update('employees', ['user_id' => $newId], 'id = :eid', ['eid' => $employeeId]);
    }

    $new = db_fetch_one('SELECT * FROM users WHERE id = :id', ['id' => $newId]);
    audit_log('users', 'add', 'Added user ' . $new['username'], null, audit_encode($new));

    json_response(true, 'User added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}