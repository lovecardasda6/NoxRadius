<?php

require_once __DIR__ . '/permissions.php';

function auth_require(): void
{
    if (!auth_check()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function auth_require_role(string $role): void
{
    auth_require();

    if (auth_user_role() !== $role) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function auth_require_any_role(array $roles): void
{
    auth_require();

    if (!in_array(auth_user_role(), $roles, true)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function auth_role_permissions(string $role): array
{
    $map = [
        'admin' => ['*'],
        'staff' => [
            'branches.view', 'branches.manage',
            'employees.view', 'employees.manage',
            'networks.view', 'networks.manage',
            'audit.view',
            'sms_gateway.view', 'sms_gateway.manage',
            'cron_jobs.view', 'cron_jobs.manage',
            'backups.view', 'backups.manage',
            'internal.view', 'internal.manage',
            'subscribers.view', 'subscribers.manage',
            'items.view', 'items.manage',
            'tickets.view', 'tickets.process',
            'teams.view', 'teams.manage',
            'payments.reconcile',
            'users.view',
            'roles.view',
        ],
        'viewer' => [
            'branches.view',
            'employees.view',
            'networks.view',
            'sms_gateway.view',
            'cron_jobs.view',
            'backups.view',
            'internal.view',
            'subscribers.view',
            'items.view',
            'tickets.view',
            'users.view',
            'roles.view',
        ],
    ];

    // field_leader is field technician personnel: it executes assigned tickets
    // (tickets.process) but does not create / manage them, same as staff.
    $map['field_leader'] = $map['staff'];
    // technician carries the same capabilities as staff (the DB grants mirror staff).
    $map['technician'] = $map['staff'];

    // Field personnel collect cash payments in the field; office staff reconcile.
    $map['staff'][] = 'payments.reconcile';
    $map['field_leader'][] = 'payments.collect';
    $map['technician'][] = 'payments.collect';

    return $map[$role] ?? [];
}

function auth_can(string $permission): bool
{
    if (!auth_check()) {
        return false;
    }

    $perms = role_permissions_from_db((string) auth_user_role());

    if (in_array('*', $perms, true)) {
        return true;
    }

    return in_array($permission, $perms, true);
}

function auth_require_permission(string $permission): void
{
    auth_require();

    if (!auth_can($permission)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function auth_check(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function auth_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function auth_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

function auth_user_role(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

function auth_login(array $user): void
{
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user'] = $user;
}

function auth_logout(): void
{
    session_unset();
    session_destroy();
}
