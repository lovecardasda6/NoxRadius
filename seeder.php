<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/helpers/auth.php';

$systemRoles = [
    'admin'  => ['description' => 'Full system access', 'permissions' => ['*']],
    'staff'  => ['description' => 'Operational staff', 'permissions' => auth_role_permissions('staff')],
    'viewer' => ['description' => 'Read-only access', 'permissions' => auth_role_permissions('viewer')],
    'field_leader' => ['description' => 'Field leader (technician) — executes assigned tickets', 'permissions' => auth_role_permissions('field_leader')],
];

$roleCount = 0;
foreach ($systemRoles as $name => $config) {
    $existing = db_fetch_one('SELECT id FROM roles WHERE name = :name', ['name' => $name]);

    if ($existing !== null) {
        echo "SKIP (role exists): $name\n";
        continue;
    }

    $roleId = db_insert('roles', [
        'name' => $name,
        'description' => $config['description'],
        'is_system' => 1,
        'is_active' => 1,
    ]);

    foreach (array_unique($config['permissions']) as $perm) {
        db_insert('role_permissions', ['role_id' => $roleId, 'permission' => $perm]);
    }

    $roleCount++;
    echo "SEEDED role: $name\n";
}

$users = [
    [
        'username' => 'admin',
        'password' => 'admin123',
        'full_name' => 'Administrator',
        'email' => 'admin@noxradius.local',
        'role' => 'admin',
        'is_active' => 1,
    ],
    [
        'username' => 'staff',
        'password' => 'staff123',
        'full_name' => 'Staff Member',
        'email' => 'staff@noxradius.local',
        'role' => 'staff',
        'is_active' => 1,
    ],
    [
        'username' => 'viewer',
        'password' => 'viewer123',
        'full_name' => 'View Only User',
        'email' => 'viewer@noxradius.local',
        'role' => 'viewer',
        'is_active' => 1,
    ],
];

$count = 0;
foreach ($users as $user) {
    $existing = db_fetch_one('SELECT id FROM users WHERE username = :username', ['username' => $user['username']]);

    if ($existing !== null) {
        echo "SKIP (exists): {$user['username']}\n";
        continue;
    }

    db_insert('users', [
        'username' => $user['username'],
        'password_hash' => password_hash($user['password'], PASSWORD_DEFAULT),
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'is_active' => $user['is_active'],
    ]);

    $count++;
    echo "SEEDED: {$user['username']}\n";
}

echo "\n$count user(s) seeded.\n";
