<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('subscribers.view');

$planId = (int) ($_GET['plan_id'] ?? 0);
if ($planId <= 0) {
    json_response(false, 'Invalid internet plan.');
}

$plan = db_fetch_one('SELECT id FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $planId]);
if ($plan === null) {
    json_response(false, 'Internet plan not found.');
}

$replyAttributes = db_fetch_all(
    'SELECT attribute_name, op, value
     FROM internet_plan_reply
     WHERE internet_plan_id = :id AND deleted_at IS NULL
     ORDER BY id',
    ['id' => $planId]
) ?: [];

$checkAttributes = db_fetch_all(
    'SELECT attribute_name, op, value
     FROM internet_plan_check
     WHERE internet_plan_id = :id AND deleted_at IS NULL
     ORDER BY id',
    ['id' => $planId]
) ?: [];

json_response(true, 'OK', [
    'attributes' => $replyAttributes,
    'reply_attributes' => $replyAttributes,
    'check_attributes' => $checkAttributes,
]);
