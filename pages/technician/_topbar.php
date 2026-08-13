<?php

$pageTitle = $pageTitle ?? 'Dashboard';
$user = tech_user();
$userName = ($user['full_name'] ?? '') !== '' ? $user['full_name'] : ($user['username'] ?? '');
?>
<header class="topbar">
    <button class="icon-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle sidebar">
        <i class="bi bi-list"></i>
    </button>
    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
    <div class="ms-auto d-flex align-items-center gap-2">
        <span class="text-muted-c small d-none d-md-inline" id="topbarClock"></span>
        <span class="badge bg-success d-none" id="netStateBadge"></span>
        <button class="btn btn-sm btn-outline-primary d-none" id="installAppBtn" type="button">
            <i class="bi bi-download me-1"></i>Install App
        </button>
        <span class="user-chip"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($userName) ?></span>
        <a href="<?= BASE_URL ?>/pages/technician/logout.php" class="icon-btn" title="Sign Out" aria-label="Sign Out">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</header>