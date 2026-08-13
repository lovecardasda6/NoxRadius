<?php

$activePage = $activePage ?? '';

$techNav = [
    ['page' => 'tech-dashboard', 'label' => 'Dashboard', 'href' => BASE_URL . '/pages/technician/dashboard.php', 'icon' => 'bi bi-grid-1x2-fill'],
    ['page' => 'tech-tickets', 'label' => 'Tickets', 'href' => BASE_URL . '/pages/technician/tickets.php', 'icon' => 'bi bi-life-preserver'],
];
?>
<aside class="sidebar tech-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <span class="brand-icon tech-brand-icon">N</span>
        <span>NoxRadius Field</span>
    </div>

    <nav class="nav flex-column">
        <?php foreach ($techNav as $entry): ?>
            <a class="nav-link<?= $activePage === $entry['page'] ? ' active' : '' ?>" href="<?= htmlspecialchars($entry['href']) ?>">
                <i class="<?= htmlspecialchars($entry['icon']) ?>"></i>
                <span><?= htmlspecialchars($entry['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        Field Leader Portal
    </div>
</aside>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>