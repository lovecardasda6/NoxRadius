<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/freeradius.php';

echo "Running PHP test for Subscriber Plan Check Attributes Autofill...\n\n";

$passCount = 0;
$failCount = 0;

function assertTest(bool $condition, string $description): void
{
    global $passCount, $failCount;
    if ($condition) {
        echo "[PASS] {$description}\n";
        $passCount++;
    } else {
        echo "[FAIL] {$description}\n";
        $failCount++;
    }
}

// 1. Create a dummy test plan with check attributes
$planId = db_insert('internet_plans', [
    'name' => 'AutoFill Check Test Plan ' . time(),
    'monthly_fee' => 1500.00,
    'description' => 'Test Plan for Check Attributes Autofill',
    'is_active' => 1,
]);
assertTest($planId > 0, 'Created dummy plan with ID: ' . $planId);

$checkAttrId = db_insert('internet_plan_check', [
    'internet_plan_id' => $planId,
    'attribute_name' => 'Simultaneous-Use',
    'op' => ':=',
    'value' => '1',
]);
assertTest($checkAttrId > 0, 'Inserted Simultaneous-Use := 1 into internet_plan_check');

// 2. Fetch plan attributes via plan_attributes API query simulation
$planCheckAttrs = db_fetch_all(
    'SELECT attribute_name, op, value
     FROM internet_plan_check
     WHERE internet_plan_id = :id AND deleted_at IS NULL
     ORDER BY id',
    ['id' => $planId]
);
assertTest(count($planCheckAttrs) === 1, 'Fetched 1 check attribute for plan');
assertTest($planCheckAttrs[0]['attribute_name'] === 'Simultaneous-Use', 'Attribute name matches Simultaneous-Use');
assertTest($planCheckAttrs[0]['value'] === '1', 'Attribute value matches 1');

// 3. Create dummy subscriber assigned to plan
$subId = db_insert('subscribers', [
    'first_name' => 'TestPlanCheck',
    'last_name' => 'Subscriber',
    'barangay' => 'Center',
    'city' => 'Metro',
    'province' => 'Central',
    'branch_id' => 1,
    'plan_id' => $planId,
    'pppoe_username' => 'testplancheck' . time(),
    'radius_password' => '1234567890',
    'status' => 'active',
]);
assertTest($subId > 0, 'Created dummy subscriber with ID: ' . $subId);

// 4. Test freeradius_sync_subscriber includes plan check attribute in radcheck
$subscriber = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
$syncResult = freeradius_sync_subscriber($subscriber);
assertTest($syncResult['checks'] > 0, 'freeradius_sync_subscriber synced check attributes');

$radcheckRows = db_fetch_all('SELECT * FROM radcheck WHERE username = :u', ['u' => $syncResult['username']]);
$simUseRow = null;
foreach ($radcheckRows as $r) {
    if ($r['attribute'] === 'Simultaneous-Use') {
        $simUseRow = $r;
        break;
    }
}
assertTest($simUseRow !== null, 'Simultaneous-Use attribute was pushed to radcheck from plan check attributes');
assertTest(($simUseRow['value'] ?? '') === '1', 'radcheck value for Simultaneous-Use is 1');

// Cleanup
db_delete('radcheck', 'username = :u', ['u' => $syncResult['username']]);
db_delete('subscribers', 'id = :id', ['id' => $subId]);
db_delete('internet_plan_check', 'internet_plan_id = :id', ['id' => $planId]);
db_delete('internet_plans', 'id = :id', ['id' => $planId]);
assertTest(true, 'Cleaned up test subscriber and plan data');

echo "\nTest Results: {$passCount} passed, {$failCount} failed.\n";

if ($failCount > 0) {
    exit(1);
}
exit(0);
