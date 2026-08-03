<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';

auth_require_permission('subscribers.manage');

$branches = db_fetch_all('SELECT id, name FROM branches WHERE deleted_at IS NULL ORDER BY name');
$plans = db_fetch_all('SELECT id, name FROM internet_plans WHERE deleted_at IS NULL ORDER BY name');

$isEdit = false;
$formSubscriber = [
    'first_name' => '',
    'middle_name' => '',
    'last_name' => '',
    'suffix' => '',
    'gender' => '',
    'country' => 'Philippines',
    'email' => '',
    'phone' => '',
    'mobile_number' => '',
    'secondary_mobile_number' => '',
    'house_no' => '',
    'street' => '',
    'subdivision' => '',
    'barangay' => '',
    'city' => '',
    'province' => '',
    'date_of_birth' => '',
    'place_of_birth' => '',
    'latitude' => '',
    'longitude' => '',
    'general_address' => '',
    'client_type' => 'Residential',
    'branch_id' => '',
    'plan_id' => '',
    'status' => 'pending',
    'notes' => '',
    'pppoe_username' => '',
    'radius_password' => '',
    'simultaneous_use' => '1',
];

$pageTitle = 'Add New Subscriber';
$activePage = 'subscribers';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Subscriber - NoxRadius</title>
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
            <div>
                <h5 class="mb-0">Add New Subscriber</h5>
                <span class="text-muted-c small">Create a new subscriber account</span>
            </div>
        </div>

        <?php include __DIR__ . '/_form.php'; ?>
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
    initCrud('subscriberForm');
</script>
</body>
</html>
