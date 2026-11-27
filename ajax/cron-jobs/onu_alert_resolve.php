<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/onu_alert.php';

auth_require_permission('cron_jobs.manage');
csrf_require();

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid alert ID.');
}

$alert = db_fetch_one('SELECT * FROM onu_alerts WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

if ($alert === null) {
    json_response(false, 'Alert not found.');
}

if ((string) $alert['status'] !== 'open') {
    json_response(false, 'This alert is already resolved.');
}

$reason = trim((string) ($_POST['reason'] ?? ''));
if (mb_strlen($reason) > 255) {
    json_response(false, 'The resolution reason must be at most 255 characters.');
}

onu_alert_resolve($id, $reason !== '' ? $reason : null);

audit_log(
    'olt_alerts',
    'update',
    'Resolved OLT ONU alert #' . $id,
    audit_encode($alert),
    audit_encode(['id' => $id, 'status' => 'resolved', 'resolve_reason' => $reason !== '' ? $reason : 'Manually resolved'])
);

json_response(true, 'Alert marked as resolved.');
