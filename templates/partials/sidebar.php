<?php

require_once __DIR__ . '/../../helpers/company.php';

$activePage = $activePage ?? '';

// Technicians see the technician dashboard as their primary Dashboard;
// everyone else sees the general dashboard.
if (auth_user_role() === 'technician') {
    $primaryDashboard = [
        'page' => 'technician-dashboard',
        'label' => 'Dashboard',
        'href' => BASE_URL . '/pages/teams/technician-dashboard.php',
        'icon' => 'bi bi-grid-1x2-fill',
        'permission' => null,
    ];
} else {
    $primaryDashboard = [
        'page' => 'dashboard',
        'label' => 'Dashboard',
        'href' => BASE_URL . '/dashboard.php',
        'icon' => 'bi bi-grid-1x2-fill',
        'permission' => null,
    ];
}

$losBadgeCount = 0;
if (auth_can('networks.view')) {
    $losCountRow = db_fetch_one(
        'SELECT COUNT(DISTINCT s.id) AS c
         FROM onu_link_status ol
         JOIN subscriber_onu so
                ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
                OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
         JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
         WHERE ol.state IN ("offline_los", "offline_po", "offline_unknown")
           AND (ol.state = "offline_los" OR LOWER(COALESCE(ol.last_deregist_reason, "")) LIKE "%los%")'
    );
    $losBadgeCount = (int) ($losCountRow['c'] ?? 0);
}

$unauthorizedOnuBadgeCount = 0;
if (auth_can('networks.view')) {
    $unauthRow = db_fetch_one(
        'SELECT COUNT(*) AS c
         FROM onu_link_status ol
         LEFT JOIN subscriber_onu so
                ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
                OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
         WHERE so.id IS NULL'
    );
    $unauthorizedOnuBadgeCount = (int) ($unauthRow['c'] ?? 0);
}

$sidebarNav = [
    $primaryDashboard,
    ['section' => 'Main', 'icon' => 'bi bi-house-fill', 'items' => [
        ['page' => 'internal', 'label' => 'Internal', 'href' => BASE_URL . '/pages/main/internal.php', 'icon' => 'bi bi-diagram-2', 'permission' => 'internal.view'],
        ['page' => 'monitoring', 'label' => 'Monitoring', 'href' => BASE_URL . '/pages/main/monitoring.php', 'icon' => 'bi bi-activity', 'permission' => 'networks.view'],
        ['page' => 'high-readings', 'label' => 'High Readings', 'href' => BASE_URL . '/pages/networks/high-readings.php', 'icon' => 'bi bi-arrow-up-right-square', 'permission' => 'networks.view'],
        ['page' => 'unauthorized-onu', 'label' => 'Unauthorized ONU', 'href' => BASE_URL . '/pages/networks/unauthorized-onu.php', 'icon' => 'bi bi-shield-slash', 'permission' => 'networks.view'],
    ]],
    ['section' => 'Masterfile', 'icon' => 'bi bi-collection-fill', 'items' => [
        ['page' => 'supplier', 'label' => 'Supplier', 'href' => BASE_URL . '/pages/suppliers/index.php', 'icon' => 'bi bi-truck'],
        ['page' => 'items-services', 'label' => 'Items and Services', 'href' => BASE_URL . '/pages/items/index.php', 'icon' => 'bi bi-box-seam'],
    ]],
    ['section' => 'CRM', 'icon' => 'bi bi-people-fill', 'items' => [
        ['page' => 'subscribers', 'label' => 'Subscribers', 'href' => BASE_URL . '/pages/subscribers/index.php', 'icon' => 'bi bi-person-badge', 'permission' => 'subscribers.view'],
        ['page' => 'los-subscribers', 'label' => 'LOS Subscribers', 'href' => BASE_URL . '/pages/networks/los-subscribers.php', 'icon' => 'bi bi-wifi-off', 'permission' => 'networks.view'],
        ['page' => 'live-maps', 'label' => 'Live Maps', 'href' => BASE_URL . '/pages/live-maps/index.php', 'icon' => 'bi bi-geo-alt'],
    ]],
    ['section' => 'Networks', 'icon' => 'bi bi-hdd-network-fill', 'items' => [
        ['page' => 'nas', 'label' => 'NAS', 'href' => BASE_URL . '/pages/networks/nas.php', 'icon' => 'bi bi-router', 'permission' => 'networks.view'],
        ['page' => 'olt-management', 'label' => 'OLT Management', 'href' => BASE_URL . '/pages/networks/olt-management.php', 'icon' => 'bi bi-hdd-stack-fill', 'permission' => 'networks.view'],
        ['page' => 'zones', 'label' => 'Zones', 'href' => BASE_URL . '/pages/networks/zones.php', 'icon' => 'bi bi-geo-alt', 'permission' => 'networks.view'],
        ['page' => 'nodes', 'label' => 'Nodes', 'href' => BASE_URL . '/pages/networks/nodes.php', 'icon' => 'bi bi-diagram-3', 'permission' => 'networks.view'],
        ['page' => 'topology-tree', 'label' => 'Topology Tree', 'href' => BASE_URL . '/pages/networks/topology-tree.php', 'icon' => 'bi bi-bezier2'],
        ['page' => 'live-map', 'label' => 'Live Map', 'href' => BASE_URL . '/pages/networks/live-map.php', 'icon' => 'bi bi-map', 'permission' => 'networks.view'],
        ['page' => 'health-monitoring', 'label' => 'Health Monitoring', 'href' => BASE_URL . '/pages/networks/health-monitoring.php', 'icon' => 'bi bi-heart-pulse'],
    ]],
    ['section' => 'Finance & Transactions', 'icon' => 'bi bi-cash-stack', 'items' => [
        ['page' => 'finance', 'label' => 'Finance & Transactions', 'href' => BASE_URL . '/pages/finance/index.php', 'icon' => 'bi bi-cash-stack'],
        ['page' => 'finance-payments', 'label' => 'Technician Payments', 'href' => BASE_URL . '/pages/finance/technician-payments.php', 'icon' => 'bi bi-wallet2', 'permission' => 'payments.reconcile'],
    ]],
    ['page' => 'inventory', 'label' => 'Inventory', 'href' => BASE_URL . '/pages/inventory/index.php', 'icon' => 'bi bi-box-seam', 'permission' => null],
    ['section' => 'Ticket', 'icon' => 'bi bi-life-preserver', 'items' => [
        ['page' => 'ticket-new', 'label' => 'New', 'href' => BASE_URL . '/pages/tickets/new.php', 'icon' => 'bi bi-plus-circle', 'permission' => 'tickets.create'],
        ['page' => 'ticket-list', 'label' => 'List', 'href' => BASE_URL . '/pages/tickets/index.php', 'icon' => 'bi bi-list-ul', 'permission' => 'tickets.view'],
        ['page' => 'ticket-escalated', 'label' => 'Escalated', 'href' => BASE_URL . '/pages/tickets/escalated.php', 'icon' => 'bi bi-arrow-up-circle', 'permission' => 'tickets.view'],
        ['page' => 'ticket-qos', 'label' => 'Quality of Service', 'href' => BASE_URL . '/pages/tickets/qos.php', 'icon' => 'bi bi-speedometer', 'permission' => 'tickets.view'],
        ['page' => 'team-list', 'label' => 'Team', 'href' => BASE_URL . '/pages/teams/index.php', 'icon' => 'bi bi-people', 'permission' => 'teams.view'],
    ]],
    ['section' => 'Team', 'icon' => 'bi bi-people-fill', 'items' => [
        ['page' => 'team-leader', 'label' => 'Team Leader', 'href' => BASE_URL . '/pages/teams/leader-dashboard.php', 'icon' => 'bi bi-diagram-2-fill', 'permission' => 'teams.view'],
    ]],
    ['section' => 'System', 'icon' => 'bi bi-gear-fill', 'items' => [
        ['page' => 'company-info',    'label' => 'Company Information', 'href' => BASE_URL . '/pages/company-info/index.php',    'icon' => 'bi bi-building',        'permission' => 'email_gateway.manage'],
        ['page' => 'sms-gateway', 'label' => 'SMS Gateway',       'href' => BASE_URL . '/pages/sms-gateway/index.php',       'icon' => 'bi bi-chat-dots',       'permission' => 'sms_gateway.view'],
        ['page' => 'email-gateway', 'label' => 'Email Gateway', 'href' => BASE_URL . '/pages/email-gateway/index.php', 'icon' => 'bi bi-envelope', 'permission' => 'email_gateway.view'],
        ['page' => 'cron-jobs', 'label' => 'CRON Job', 'href' => BASE_URL . '/pages/cron-jobs/index.php', 'icon' => 'bi bi-clock', 'permission' => 'cron_jobs.view'],
        ['page' => 'database-backup', 'label' => 'Database Backup', 'href' => BASE_URL . '/pages/database-backup/index.php', 'icon' => 'bi bi-database-down', 'permission' => 'backups.view'],
        ['page' => 'branches', 'label' => 'Branch', 'href' => BASE_URL . '/pages/branches/index.php', 'icon' => 'bi bi-building', 'permission' => 'branches.view'],
        ['page' => 'departments', 'label' => 'Department', 'href' => BASE_URL . '/pages/departments/index.php', 'icon' => 'bi bi-diagram-3', 'permission' => null],
        ['page' => 'employees', 'label' => 'Employee', 'href' => BASE_URL . '/pages/employees/index.php', 'icon' => 'bi bi-person-badge', 'permission' => 'employees.view'],
        ['page' => 'users', 'label' => 'Users', 'href' => BASE_URL . '/pages/users/index.php', 'icon' => 'bi bi-people', 'permission' => 'users.view'],
        ['page' => 'roles', 'label' => 'Roles', 'href' => BASE_URL . '/pages/roles/index.php', 'icon' => 'bi bi-shield-lock', 'permission' => 'roles.view'],
        ['page' => 'reports', 'label' => 'Report Manager', 'href' => BASE_URL . '/pages/reports/index.php', 'icon' => 'bi bi-file-earmark-bar-graph', 'permission' => null],
        ['page' => 'audit', 'label' => 'Audit Log', 'href' => BASE_URL . '/pages/audit/index.php', 'icon' => 'bi bi-clock-history', 'permission' => 'audit.view'],
    ]],
];
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <span class="brand-icon"><?= htmlspecialchars(mb_substr(company_name(), 0, 1)) ?></span>
        <span><?= htmlspecialchars(company_name()) ?></span>
    </div>

    <nav class="nav flex-column">
        <?php foreach ($sidebarNav as $entry): ?>
            <?php if (isset($entry['permission']) && !auth_can($entry['permission'])): continue; endif; ?>

            <?php if (isset($entry['section'])): ?>
                <?php $groupKey = preg_replace('/[^a-z0-9]+/', '-', strtolower($entry['section'])); ?>
                <?php $groupChildren = array_filter($entry['items'], function ($child) {
                    return !isset($child['permission']) || auth_can($child['permission']);
                }); ?>
                <?php if (empty($groupChildren)): continue; endif; ?>
                <?php $groupOpen = false;
                foreach ($entry['items'] as $child) {
                    if ($child['page'] === $activePage && (!isset($child['permission']) || auth_can($child['permission']))) {
                        $groupOpen = true;
                        break;
                    }
                } ?>
                <div class="nav-group<?= $groupOpen ? ' open' : '' ?>" data-group="<?= $groupKey ?>">
                    <button class="nav-group-toggle" type="button" data-group-toggle>
                        <i class="<?= htmlspecialchars($entry['icon']) ?>"></i>
                        <span><?= htmlspecialchars($entry['section']) ?></span>
                        <i class="bi bi-chevron-down nav-caret"></i>
                    </button>
                    <div class="nav-group-children">
                        <?php foreach ($groupChildren as $child): ?>
                            <a class="nav-link<?= $activePage === $child['page'] ? ' active' : '' ?>" href="<?= htmlspecialchars($child['href']) ?>">
                                <i class="<?= htmlspecialchars($child['icon']) ?>"></i>
                                <span><?= htmlspecialchars($child['label']) ?></span>
                                <?php if ($child['page'] === 'los-subscribers' && $losBadgeCount > 0): ?>
                                    <span class="nav-item-badge"><?= $losBadgeCount ?></span>
                                <?php endif; ?>
                                <?php if ($child['page'] === 'unauthorized-onu' && $unauthorizedOnuBadgeCount > 0): ?>
                                    <span class="nav-item-badge"><?= $unauthorizedOnuBadgeCount ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <a class="nav-link<?= $activePage === $entry['page'] ? ' active' : '' ?>" href="<?= htmlspecialchars($entry['href']) ?>">
                    <i class="<?= htmlspecialchars($entry['icon']) ?>"></i>
                    <span><?= htmlspecialchars($entry['label']) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        FreeRadius · Mikrotik · OLT Centralized Management
    </div>
</aside>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
