<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/permissions.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';

auth_require_permission('roles.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

$name = strtolower($input['name'] ?? '');
$description = $input['description'] ?? '';
$isActive = (isset($input['is_active']) && (int) $input['is_active'] === 1) ? 1 : 0;

if ($name === '') {
    json_response(false, 'Role name is required.');
}
if (!preg_match('/^[a-z0-9_]{3,50}$/', $name)) {
    json_response(false, 'Role name must be 3-50 lowercase letters, numbers, and underscores.');
}

$validPerms = permissions_all();
$selected = [];
foreach (($_POST['permissions'] ?? []) as $perm) {
    $perm = (string) $perm;
    if (in_array($perm, $validPerms, true) && !in_array($perm, $selected, true)) {
        $selected[] = $perm;
    }
}

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM roles WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'Role not found.');
        }

        if ((int) $existing['is_system'] === 1 && $existing['name'] !== $name) {
            json_response(false, 'System roles cannot be renamed.');
        }

        $dupe = db_fetch_one('SELECT id FROM roles WHERE name = :name AND id <> :id AND deleted_at IS NULL', ['name' => $name, 'id' => $id]);
        if ($dupe !== null) {
            json_response(false, 'That role name already exists.');
        }

        if ($existing['name'] === 'admin') {
            $isActive = 1;
            $selectedPermissions = ['*'];
        } else {
            $selectedPermissions = $selected;
        }

        $data = [
            'name' => $name,
            'description' => $description,
            'is_active' => $isActive,
        ];

        db_update('roles', audit_update_columns($data), 'id = :id', ['id' => $id]);

        db_delete('role_permissions', 'role_id = :role_id', ['role_id' => $id]);
        foreach (array_unique($selectedPermissions) as $perm) {
            db_insert('role_permissions', ['role_id' => $id, 'permission' => $perm]);
        }

        $new = db_fetch_one('SELECT * FROM roles WHERE id = :id', ['id' => $id]);
        audit_log('roles', 'update', 'Updated role ' . $new['name'], audit_encode($existing), audit_encode(['role' => $selectedPermissions]));

        json_response(true, 'Role updated successfully.', ['id' => $id]);
    }

    $dupe = db_fetch_one('SELECT id FROM roles WHERE name = :name AND deleted_at IS NULL', ['name' => $name]);
    if ($dupe !== null) {
        json_response(false, 'That role name already exists.');
    }

    $newId = db_insert('roles', audit_add_columns([
        'name' => $name,
        'description' => $description,
        'is_system' => 0,
        'is_active' => $isActive,
    ]));

    foreach (array_unique($selected) as $perm) {
        db_insert('role_permissions', ['role_id' => $newId, 'permission' => $perm]);
    }

    $new = db_fetch_one('SELECT * FROM roles WHERE id = :id', ['id' => $newId]);
    audit_log('roles', 'add', 'Added role ' . $new['name'], null, audit_encode($new));

    json_response(true, 'Role added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}