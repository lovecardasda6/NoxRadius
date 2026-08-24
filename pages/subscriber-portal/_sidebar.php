<?php

$activePage = $activePage ?? '';

$subPortalNav = [
    ['page' => 'sub-accounts', 'label' => 'My Accounts', 'href' => BASE_URL . '/pages/subscriber-portal/index.php', 'icon' => 'bi bi-person-lines-fill'],
];
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <span class="brand-icon"><?= htmlspecialchars(mb_substr(function_exists('company_name') ? company_name() : 'NoxRadius', 0, 1)) ?></span>
        <span><?= htmlspecialchars(function_exists('company_name') ? company_name() : 'NoxRadius') ?></span>
    </div>

    <nav class="nav flex-column">
        <?php foreach ($subPortalNav as $entry): ?>
            <a class="nav-link<?= $activePage === $entry['page'] ? ' active' : '' ?>" href="<?= htmlspecialchars($entry['href']) ?>">
                <i class="<?= htmlspecialchars($entry['icon']) ?>"></i>
                <span><?= htmlspecialchars($entry['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        Subscriber Portal
    </div>
</aside>

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
