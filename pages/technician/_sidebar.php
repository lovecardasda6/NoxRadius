<?php

$activePage = $activePage ?? '';

$techNav = [
    ['page' => 'tech-dashboard', 'label' => 'Dashboard', 'href' => BASE_URL . '/pages/technician/dashboard.php', 'icon' => 'bi bi-grid-1x2-fill'],
    ['page' => 'tech-tickets', 'label' => 'Tickets', 'href' => BASE_URL . '/pages/technician/tickets.php', 'icon' => 'bi bi-life-preserver'],
    ['page' => 'live-maps', 'label' => 'Live Maps', 'href' => BASE_URL . '/pages/technician/live-maps.php', 'icon' => 'bi bi-map'],
    ['section' => 'Network', 'icon' => 'bi bi-hdd-network-fill', 'items' => [
        ['page' => 'nodes', 'label' => 'Nodes', 'href' => BASE_URL . '/pages/technician/nodes.php', 'icon' => 'bi bi-diagram-3'],
    ]],
    ['section' => 'Finance', 'icon' => 'bi bi-cash-stack', 'items' => [
        ['page' => 'tech-billing', 'label' => 'Payment Received', 'href' => BASE_URL . '/pages/technician/billing.php', 'icon' => 'bi bi-wallet2', 'permission' => 'payments.collect'],
    ]],
];
?>
<aside class="sidebar tech-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <span class="brand-icon tech-brand-icon"><?= htmlspecialchars(mb_substr(function_exists('company_name') ? company_name() : 'NoxRadius', 0, 1)) ?></span>
        <span><?= htmlspecialchars(function_exists('company_name') ? company_name() : 'NoxRadius') ?> Team</span>
    </div>

    <nav class="nav flex-column">
        <?php foreach ($techNav as $entry): ?>
            <?php if (isset($entry['permission']) && function_exists('tech_can') && !tech_can($entry['permission'])): continue; endif; ?>

            <?php if (isset($entry['section'])): ?>
                <?php $groupKey = preg_replace('/[^a-z0-9]+/', '-', strtolower($entry['section'])); ?>
                <?php $groupChildren = array_filter($entry['items'], function ($child) {
                    return !isset($child['permission']) || !function_exists('tech_can') || tech_can($child['permission']);
                }); ?>
                <?php if (empty($groupChildren)): continue; endif; ?>
                <?php $groupOpen = false;
                foreach ($entry['items'] as $child) {
                    if ($child['page'] === $activePage) {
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
        Team Portal
    </div>
</aside>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
