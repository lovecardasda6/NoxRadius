<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/olt.php';

auth_require_permission('networks.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    json_response(false, 'Invalid OLT device ID.');
}

$olt = db_fetch_one('SELECT * FROM olt_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
if ($olt === null) {
    json_response(false, 'OLT device not found.');
}

$simulate = !empty($_POST['simulate']);
$summary = olt_refresh_device($olt, $simulate);

if ($summary['error'] !== null) {
    json_response(false, 'Poll failed: ' . $summary['error']);
}

json_response(true, "Poll complete — {$summary['rows']} ONU row(s) updated.");
