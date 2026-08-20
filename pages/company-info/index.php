<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/db_helper.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('email_gateway.manage');

$canManage = auth_can('email_gateway.manage');

$config = company_config();
$config = $config ?? [
    'company_name'    => 'NoxRadius',
    'tagline'         => '',
    'company_address' => '',
    'company_phone'   => '',
    'company_email'   => '',
    'company_logo'    => '',
];

$pageTitle = 'Company Information';
$activePage = 'company-info';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Information - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Configure your company details used across emails, SMS, SOA, and the app</span>
        </div>

        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-building"></i> Company Details</div>
                    <div class="card-body">
                        <form id="companyInfoForm" novalidate>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" id="companyInfoId" value="<?= (int) ($config['id'] ?? 0) ?>">
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label for="company_name" class="form-label">Company Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="company_name" name="company_name" placeholder="Your Company Name" value="<?= htmlspecialchars($config['company_name']) ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="company_email" class="form-label">Company Email</label>
                                    <input type="email" class="form-control" id="company_email" name="company_email" placeholder="info@company.com" value="<?= htmlspecialchars($config['company_email']) ?>">
                                </div>
                                <div class="col-12">
                                    <label for="tagline" class="form-label">Tagline</label>
                                    <input type="text" class="form-control" id="tagline" name="tagline" placeholder="FreeRadius &middot; Mikrotik &middot; OLT Centralized Management" value="<?= htmlspecialchars($config['tagline']) ?>">
                                </div>
                                <div class="col-md-8">
                                    <label for="company_address" class="form-label">Address</label>
                                    <input type="text" class="form-control" id="company_address" name="company_address" placeholder="123 Main St, City, Country" value="<?= htmlspecialchars($config['company_address']) ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="company_phone" class="form-label">Phone</label>
                                    <input type="text" class="form-control" id="company_phone" name="company_phone" placeholder="+63 912 345 6789" value="<?= htmlspecialchars($config['company_phone']) ?>">
                                </div>
                                <?php if ($canManage): ?>
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-primary" id="companyInfoSaveBtn">
                                            <i class="bi bi-check-lg"></i> Save Company Information
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-image"></i> Company Logo</div>
                    <div class="card-body text-center">
                        <div class="mb-3">
                            <?php $existingLogo = (string) ($config['company_logo'] ?? ''); ?>
                            <div id="logoPreview" class="mx-auto mb-3" style="max-width:200px;">
                                <?php if ($existingLogo !== ''): ?>
                                    <img src="<?= htmlspecialchars($existingLogo) ?>" alt="Company Logo" class="img-fluid rounded border" id="logoPreviewImg">
                                <?php else: ?>
                                    <div class="border rounded d-flex align-items-center justify-content-center bg-body-secondary" style="height:150px;" id="logoPlaceholder">
                                        <i class="bi bi-image text-muted" style="font-size:3rem;"></i>
                                    </div>
                                    <img src="" alt="Company Logo" class="img-fluid rounded border d-none" id="logoPreviewImg">
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($canManage): ?>
                            <div>
                                <input type="file" class="d-none" id="companyLogoInput" accept="image/jpeg,image/png,image/gif,image/webp">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="companyLogoBtn">
                                    <i class="bi bi-upload me-1"></i>Choose Logo
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm d-none" id="companyLogoRemove">
                                    <i class="bi bi-x-lg me-1"></i>Remove
                                </button>
                            </div>
                            <div class="form-text mt-2">JPEG, PNG, GIF, or WebP. Max 2MB.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    initCrud('companyInfo');
</script>
</body>
</html>
