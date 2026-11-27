<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

if (!function_exists('permissions_catalog')) {
    function permissions_catalog(): array
    {
        return [
            'roles' => ['roles.view', 'roles.manage'],
            'branches' => ['branches.view', 'branches.manage'],
            'employees' => ['employees.view', 'employees.manage'],
            'networks' => ['networks.view', 'networks.manage'],
            'subscribers' => ['subscribers.view', 'subscribers.manage'],
            'tickets' => ['tickets.view', 'tickets.manage', 'tickets.create', 'tickets.process'],
            'items' => ['items.view', 'items.manage'],
            'teams' => ['teams.view', 'teams.manage'],
            'users' => ['users.view', 'users.manage'],
            'payments' => ['payments.collect', 'payments.reconcile'],
            'sms_gateway' => ['sms_gateway.view', 'sms_gateway.manage'],
            'email_gateway' => ['email_gateway.view', 'email_gateway.manage'],
            'cron_jobs' => ['cron_jobs.view', 'cron_jobs.manage'],
            'backups' => ['backups.view', 'backups.manage'],
            'internal' => ['internal.view', 'internal.manage'],
            'audit' => ['audit.view'],
        ];
    }
}

if (!function_exists('permissions_all')) {
    function permissions_all(): array
    {
        $perms = [];
        foreach (permissions_catalog() as $module => $list) {
            foreach ($list as $p) {
                $perms[] = $p;
            }
        }
        return $perms;
    }
}

if (!function_exists('role_permissions_from_db')) {
    function role_permissions_from_db(string $role): array
    {
        if (!$role) {
            return [];
        }

        if (isset($GLOBALS['__nx_role_perms'][$role])) {
            return $GLOBALS['__nx_role_perms'][$role];
        }

        try {
            $rows = db_fetch_all(
                'SELECT rp.permission
                 FROM role_permissions rp
                 INNER JOIN roles r ON r.id = rp.role_id
                 WHERE r.name = :role AND r.deleted_at IS NULL AND r.is_active = 1',
                ['role' => $role]
            );

            $perms = $rows ? array_column($rows, 'permission') : [];

            // The admin role must always keep wildcard access, even if the
            // database has not been seeded with role_permissions yet.
            if ($perms === [] && $role === 'admin') {
                $perms = ['*'];
            }

            $GLOBALS['__nx_role_perms'][$role] = $perms;
        } catch (Throwable $e) {
            // Fall back to the hardcoded map if the roles tables are not yet available.
            $GLOBALS['__nx_role_perms'][$role] = function_exists('auth_role_permissions')
                ? auth_role_permissions($role)
                : [];
        }

        return $GLOBALS['__nx_role_perms'][$role];
    }
}