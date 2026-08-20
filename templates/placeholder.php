<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/company.php';

auth_require();

$pageTitle = $pageTitle ?? 'Module';
$activePage = $activePage ?? '';
$placeholderIcon = $placeholderIcon ?? 'bi bi-hammer';
$placeholderDescription = $placeholderDescription ?? 'This module is under construction and will be available soon.';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="card">
            <div class="card-body text-center py-5">
                <div class="placeholder-icon"><i class="<?= htmlspecialchars($placeholderIcon) ?>"></i></div>
                <h3 class="mt-3 mb-1"><?= htmlspecialchars($pageTitle) ?></h3>
                <p class="text-muted-c mb-0"><?= htmlspecialchars($placeholderDescription) ?></p>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/dashboard.js"></script>
</body>
</html>
