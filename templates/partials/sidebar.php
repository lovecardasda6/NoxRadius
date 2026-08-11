<?php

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

$sidebarNav = [
    $primaryDashboard,
    ['section' => 'Main', 'icon' => 'bi bi-house-fill', 'items' => [
        ['page' => 'internal', 'label' => 'Internal', 'href' => BASE_URL . '/pages/main/internal.php', 'icon' => 'bi bi-diagram-2', 'permission' => 'internal.view'],
        ['page' => 'monitoring', 'label' => 'Monitoring', 'href' => BASE_URL . '/pages/main/monitoring.php', 'icon' => 'bi bi-activity', 'permission' => 'networks.view'],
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
    ['page' => 'inventory', 'label' => 'Inventory', 'href' => BASE_URL . '/pages/inventory/index.php', 'icon' => 'bi bi-box-seam', 'permission' => null],
    ['section' => 'Ticket', 'icon' => 'bi bi-life-preserver', 'items' => [
        ['page' => 'ticket-new', 'label' => 'New', 'href' => BASE_URL . '/pages/tickets/new.php', 'icon' => 'bi bi-plus-circle', 'permission' => 'tickets.create'],
        ['page' => 'ticket-list', 'label' => 'List', 'href' => BASE_URL . '/pages/tickets/index.php', 'icon' => 'bi bi-list-ul', 'permission' => 'tickets.view'],
        ['page' => 'ticket-escalated', 'label' => 'Escalated', 'href' => BASE_URL . '/pages/tickets/escalated.php', 'icon' => 'bi bi-arrow-up-circle', 'permission' => 'tickets.view'],
    ]],
    ['section' => 'Team', 'icon' => 'bi bi-people-fill', 'items' => [
        ['page' => 'team-leader', 'label' => 'Team Leader', 'href' => BASE_URL . '/pages/teams/leader-dashboard.php', 'icon' => 'bi bi-diagram-2-fill', 'permission' => 'teams.view'],
    ]],
];
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <span class="brand-icon">N</span>
        <span>NoxRadius</span>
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
