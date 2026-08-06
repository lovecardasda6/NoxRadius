<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('employees.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);
$currentUserId = auth_user_id();

$firstName = $input['first_name'] ?? '';
$lastName = $input['last_name'] ?? '';
if ($firstName === '' || $lastName === '') {
    json_response(false, 'First name and last name are required.');
}
$fullName = trim($firstName . ' ' . $lastName);

$email = $input['email'] ?? '';
if ($email !== '' && !validate_email($email)) {
    json_response(false, 'Please provide a valid email address.');
}

$branchId = (int) ($input['branch_id'] ?? 0);
if ($branchId > 0 && db_fetch_one('SELECT id FROM branches WHERE id = :id', ['id' => $branchId]) === null) {
    json_response(false, 'Selected branch does not exist.');
}

$status = ($input['status'] ?? 'active') === 'active' ? 'active' : 'inactive';
$isActive = $status === 'active' ? 1 : 0;

// ---- Login account (unified UI: employee + user in one form) ----
$hasAccount = (($input['has_account'] ?? '') === '1' || ($input['has_account'] ?? '') === 'on');
$username = trim((string) ($input['username'] ?? ''));
$role = strtolower((string) ($input['role'] ?? 'viewer'));
$password = (string) ($input['password'] ?? '');

$roleExists = db_fetch_one(
    'SELECT id FROM roles WHERE name = :name AND deleted_at IS NULL AND is_active = 1',
    ['name' => $role]
);

$employeeData = [
    'branch_id' => $branchId > 0 ? $branchId : null,
    'first_name' => $firstName,
    'last_name' => $lastName,
    'email' => $email,
    'phone' => $input['phone'] ?? '',
    'position' => $input['position'] ?? '',
    'status' => $status,
];

function nx_guard_last_admin(int $userId, string $newRole, int $isActive): bool
{
    $u = db_fetch_one('SELECT role, is_active FROM users WHERE id = :id AND deleted_at IS NULL', ['id' => $userId]);
    if ($u === null) {
        return true;
    }
    $isAdmin = (string) $u['role'] === 'admin' && (int) $u['is_active'] === 1;
    if (!$isAdmin) {
        return true;
    }
    $demoting = $newRole !== 'admin' || $isActive !== 1;
    if (!$demoting) {
        return true;
    }
    $admins = (int) db_fetch_one(
        "SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND is_active = 1 AND id <> :id AND deleted_at IS NULL",
        ['id' => $userId]
    )['c'];
    return $admins >= 1;
}

$pdo = DatabaseFactory::get_db_connection();

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM employees WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if ($existing === null) {
            json_response(false, 'Employee not found.');
        }

        $linkedUserId = (int) ($existing['user_id'] ?? 0);

        // Validate account data before mutating anything.
        if ($hasAccount) {
            if ($username === '' || !validate_length($username, 3, 50)) {
                json_response(false, 'Username must be between 3 and 50 characters.');
            }
            if ($roleExists === null) {
                json_response(false, 'Invalid or inactive role.');
            }
            $dupe = db_fetch_one(
                'SELECT id FROM users WHERE username = :username AND id <> :id AND deleted_at IS NULL',
                ['username' => $username, 'id' => $linkedUserId]
            );
            if ($dupe !== null) {
                json_response(false, 'That username is already in use.');
            }
            if ($linkedUserId > 0 && (int) $linkedUserId === (int) $currentUserId) {
                json_response(false, 'You cannot change the login account of the employee you are logged in as.');
            }
            if ($linkedUserId > 0 && !nx_guard_last_admin($linkedUserId, $role, $isActive)) {
                json_response(false, 'Cannot demote or deactivate the last active administrator.');
            }
            if ($linkedUserId === 0 && mb_strlen($password) < 8) {
                json_response(false, 'Password must be at least 8 characters.');
            }
        }

        $pdo->beginTransaction();
        db_update('employees', audit_update_columns($employeeData), 'id = :id', ['id' => $id]);

        if ($hasAccount) {
            if ($linkedUserId > 0) {
                $userData = [
                    'username' => $username,
                    'full_name' => $fullName,
                    'email' => $email,
                    'role' => $role,
                    'is_active' => $isActive,
                ];
                if ($password !== '') {
                    if (mb_strlen($password) < 8) {
                        $pdo->rollBack();
                        json_response(false, 'Password must be at least 8 characters.');
                    }
                    $userData['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                }
                db_update('users', audit_update_columns($userData), 'id = :id', ['id' => $linkedUserId]);
            } else {
                $newUserId = db_insert('users', audit_add_columns([
                    'username' => $username,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'full_name' => $fullName,
                    'email' => $email,
                    'role' => $role,
                    'is_active' => $isActive,
                ]));
                db_update('employees', ['user_id' => $newUserId], 'id = :id', ['id' => $id]);
            }
        } elseif ($linkedUserId > 0 && (int) $linkedUserId !== (int) $currentUserId) {
            db_update('employees', ['user_id' => null], 'id = :id', ['id' => $id]);
            db_update('users', audit_update_columns(['is_active' => 0]), 'id = :id', ['id' => $linkedUserId]);
        }

        $pdo->commit();
        $new = db_fetch_one('SELECT * FROM employees WHERE id = :id', ['id' => $id]);
        audit_log(
            'employees',
            'update',
            'Updated employee ' . $new['first_name'] . ' ' . $new['last_name'],
            audit_encode($existing),
            audit_encode($new)
        );
        json_response(true, 'Employee updated successfully.', ['id' => $id]);
    }

    // ---- Create ----
    if ($hasAccount) {
        if ($username === '' || !validate_length($username, 3, 50)) {
            json_response(false, 'Username must be between 3 and 50 characters.');
        }
        if ($roleExists === null) {
            json_response(false, 'Invalid or inactive role.');
        }
        if (db_fetch_one('SELECT id FROM users WHERE username = :username AND deleted_at IS NULL', ['username' => $username]) !== null) {
            json_response(false, 'That username is already in use.');
        }
        if (mb_strlen($password) < 8) {
            json_response(false, 'Password must be at least 8 characters.');
        }
    }

    $pdo->beginTransaction();
    $newId = db_insert('employees', audit_add_columns($employeeData));

    if ($hasAccount) {
        $newUserId = db_insert('users', audit_add_columns([
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'full_name' => $fullName,
            'email' => $email,
            'role' => $role,
            'is_active' => $isActive,
        ]));
        db_update('employees', ['user_id' => $newUserId], 'id = :id', ['id' => $newId]);
    }
    $pdo->commit();

    $new = db_fetch_one('SELECT * FROM employees WHERE id = :id', ['id' => $newId]);
    audit_log(
        'employees',
        'add',
        'Added employee ' . $new['first_name'] . ' ' . $new['last_name'],
        null,
        audit_encode($new)
    );
    json_response(true, 'Employee added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(false, 'Database error occurred.', [], 500);
}