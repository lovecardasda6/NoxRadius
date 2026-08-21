<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/freeradius.php';

auth_require_permission('items.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);

$name = $input['name'] ?? '';
if ($name === '') {
    json_response(false, 'Plan name is required.');
}
if (!validate_length($name, 1, 100)) {
    json_response(false, 'Plan name must not exceed 100 characters.');
}

$monthlyFee = (string) ($input['monthly_fee'] ?? '');
if ($monthlyFee === '' || !is_numeric($monthlyFee) || (float) $monthlyFee < 0) {
    json_response(false, 'Monthly fee must be a valid amount greater than or equal to zero.');
}
if ((float) $monthlyFee > 99999999.99) {
    json_response(false, 'Monthly fee must not exceed 99,999,999.99.');
}

$category = (string) ($input['category'] ?? '');
if ($category === '') {
    $category = 'Postpaid';
}
if (!in_array($category, ['Postpaid', 'Prepaid'], true)) {
    json_response(false, 'Category must be either Postpaid or Prepaid.');
}

$durationDaysRaw = (string) ($input['duration_days'] ?? '');
$durationDays = null;
if ($category === 'Prepaid') {
    if ($durationDaysRaw === '' || !ctype_digit($durationDaysRaw) || (int) $durationDaysRaw < 1) {
        json_response(false, 'Duration (days) is required for prepaid plans and must be at least 1.');
    }
    $durationDays = (int) $durationDaysRaw;
    if ($durationDays > 3650) {
        json_response(false, 'Duration (days) must not exceed 3650.');
    }
} elseif ($durationDaysRaw !== '' && (!ctype_digit($durationDaysRaw) || (int) $durationDaysRaw < 1 || (int) $durationDaysRaw > 3650)) {
    json_response(false, 'Duration (days) must be a whole number between 1 and 3650.');
}

$description = (string) ($input['description'] ?? '');
if (mb_strlen($description) > 255) {
    json_response(false, 'Description must not exceed 255 characters.');
}

$speed = (string) ($input['speed'] ?? '');
if (mb_strlen($speed) > 50) {
    json_response(false, 'Speed must not exceed 50 characters.');
}

$checkAttributes = $input['check_attribute'] ?? [];
$checkOps = $input['check_op'] ?? [];
$checkValues = $input['check_value'] ?? [];
$checkAttributes = is_array($checkAttributes) ? $checkAttributes : [];
$checkOps = is_array($checkOps) ? $checkOps : [];
$checkValues = is_array($checkValues) ? $checkValues : [];

if (count($checkAttributes) > 50) {
    json_response(false, 'Too many radius check attributes (maximum 50).');
}

$checkRows = [];
for ($i = 0, $count = count($checkAttributes); $i < $count; $i++) {
    $attribute = trim((string) ($checkAttributes[$i] ?? ''));
    $op = trim((string) ($checkOps[$i] ?? ''));
    $value = trim((string) ($checkValues[$i] ?? ''));

    if ($attribute === '' && $value === '') {
        continue;
    }
    if ($attribute === '' || $value === '') {
        json_response(false, 'Each radius check attribute must have both an Attribute and a Value.');
    }
    if (preg_match('/^[A-Za-z0-9_.-]+$/', $attribute) !== 1) {
        json_response(false, 'Invalid check attribute name: ' . $attribute);
    }
    if (!in_array($op, ['=', ':=', '==', '+=', '!=', '>=', '>', '<=', '<'], true)) {
        json_response(false, 'Invalid check operator: ' . $op);
    }
    if (mb_strlen($value) > 255) {
        json_response(false, 'Check attribute value must not exceed 255 characters: ' . $attribute);
    }

    $checkRows[] = ['attribute_name' => $attribute, 'op' => $op, 'value' => $value];
}

$attrAttributes = $input['attr_attribute'] ?? [];
$attrOps = $input['attr_op'] ?? [];
$attrValues = $input['attr_value'] ?? [];
$attrAttributes = is_array($attrAttributes) ? $attrAttributes : [];
$attrOps = is_array($attrOps) ? $attrOps : [];
$attrValues = is_array($attrValues) ? $attrValues : [];

if (count($attrAttributes) > 50) {
    json_response(false, 'Too many radius reply attributes (maximum 50).');
}

$replyRows = [];
for ($i = 0, $count = count($attrAttributes); $i < $count; $i++) {
    $attribute = trim((string) ($attrAttributes[$i] ?? ''));
    $op = trim((string) ($attrOps[$i] ?? ''));
    $value = trim((string) ($attrValues[$i] ?? ''));

    if ($attribute === '' && $value === '') {
        continue;
    }
    if ($attribute === '' || $value === '') {
        json_response(false, 'Each radius reply attribute must have both an Attribute and a Value.');
    }
    if (preg_match('/^[A-Za-z0-9_.-]+$/', $attribute) !== 1) {
        json_response(false, 'Invalid attribute name: ' . $attribute);
    }
    if (!in_array($op, ['=', ':=', '==', '+='], true)) {
        json_response(false, 'Invalid operator: ' . $op);
    }
    if (mb_strlen($value) > 255) {
        json_response(false, 'Attribute value must not exceed 255 characters: ' . $attribute);
    }

    $replyRows[] = ['attribute_name' => $attribute, 'op' => $op, 'value' => $value];
}

$isActive = (($input['is_active'] ?? '1') === '1') ? 1 : 0;

$dupe = db_fetch_one(
    'SELECT id FROM internet_plans WHERE name = :name AND deleted_at IS NULL AND id <> :id',
    ['name' => $name, 'id' => $id]
);
if ($dupe !== null) {
    json_response(false, 'An internet plan with that name already exists.');
}

$data = [
    'name' => $name,
    'category' => $category,
    'duration_days' => $durationDays,
    'monthly_fee' => round((float) $monthlyFee, 2),
    'description' => $description,
    'speed' => $speed,
    'is_active' => $isActive,
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);

        if ($existing === null) {
            json_response(false, 'Internet plan not found.');
        }

        db_update('internet_plans', audit_update_columns($data), 'id = :id', ['id' => $id]);

        db_delete('internet_plan_check', 'internet_plan_id = :id AND deleted_at IS NULL', ['id' => $id]);
        foreach ($checkRows as $row) {
            db_insert('internet_plan_check', array_merge(['internet_plan_id' => $id], audit_add_columns($row)));
        }

        db_delete('internet_plan_reply', 'internet_plan_id = :id AND deleted_at IS NULL', ['id' => $id]);
        foreach ($replyRows as $row) {
            db_insert('internet_plan_reply', array_merge(['internet_plan_id' => $id], audit_add_columns($row)));
        }

        $new = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id', ['id' => $id]);
        audit_log('internet_plans', 'update', 'Updated internet plan ' . $new['name'], audit_encode($existing), audit_encode($new));

        // Re-sync all active subscribers on this plan so radcheck/radreply stay up to date.
        $planSubscribers = db_fetch_all(
            'SELECT * FROM subscribers WHERE plan_id = :pid AND deleted_at IS NULL AND status = :status',
            ['pid' => $id, 'status' => 'active']
        );
        $synced = 0;
        $syncErrors = [];
        foreach ($planSubscribers as $sub) {
            try {
                freeradius_sync_subscriber($sub);
                $synced++;
            } catch (Throwable $syncEx) {
                $syncErrors[] = subscriber_full_name($sub) . ': ' . $syncEx->getMessage();
            }
        }

        $message = 'Internet plan updated successfully.';
        if ($synced > 0) {
            $message .= ' Synced ' . $synced . ' subscriber(s) to RADIUS.';
        }

        json_response(true, $message, ['id' => $id, 'synced' => $synced, 'sync_errors' => $syncErrors]);
    }

    $newId = db_insert('internet_plans', audit_add_columns($data));
    foreach ($checkRows as $row) {
        db_insert('internet_plan_check', array_merge(['internet_plan_id' => $newId], audit_add_columns($row)));
    }
    foreach ($replyRows as $row) {
        db_insert('internet_plan_reply', array_merge(['internet_plan_id' => $newId], audit_add_columns($row)));
    }

    $new = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id', ['id' => $newId]);
    audit_log('internet_plans', 'add', 'Added internet plan ' . $new['name'], null, audit_encode($new));

    json_response(true, 'Internet plan added successfully.', ['id' => $newId]);
} catch (Throwable $e) {
    error_log('[plan_save] ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    json_response(false, 'Database error occurred.', [], 500);
}
