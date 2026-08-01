<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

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
