<?php

$pageTitle = $pageTitle ?? 'Dashboard';
$user = auth_user();
$userName = ($user['full_name'] ?? '') !== '' ? $user['full_name'] : ($user['username'] ?? '');
$topbarName = $topbarName ?? $userName;
?>
<header class="topbar">
    <button class="icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
        <i class="bi bi-list"></i>
    </button>
    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
    <div class="ms-auto d-flex align-items-center gap-2">
        <span class="text-muted-c small d-none d-md-inline" id="topbarClock"></span>
        <span class="user-chip"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($topbarName) ?></span>
        <button class="icon-btn" id="themeToggle" type="button" aria-label="Toggle theme">
            <i class="bi bi-moon-stars-fill"></i>
        </button>
        <a href="<?= BASE_URL ?>/logout.php" class="icon-btn" title="Logout" aria-label="Logout">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</header>
