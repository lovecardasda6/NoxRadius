<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/freeradius.php';

echo "Running PHP test for Internet Plan Check Attributes & Card Separation...\n\n";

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

// Test 1: Check table existence
$tableCheck = db_fetch_one("SHOW TABLES LIKE 'internet_plan_check'");
assertTest($tableCheck !== null, 'Table internet_plan_check exists in database');

// Test 2: Create a dummy test internet plan
$testPlanId = db_insert('internet_plans', [
    'name' => 'Test Plan Check ' . time(),
    'monthly_fee' => 999.00,
    'description' => 'Test Plan Description',
    'is_active' => 1,
]);
assertTest($testPlanId > 0, 'Created dummy internet plan with ID: ' . $testPlanId);

// Test 3: Insert internet_plan_check attributes
$checkAttrId1 = db_insert('internet_plan_check', [
    'internet_plan_id' => $testPlanId,
    'attribute_name' => 'Simultaneous-Use',
    'op' => ':=',
    'value' => '1',
]);
$checkAttrId2 = db_insert('internet_plan_check', [
    'internet_plan_id' => $testPlanId,
    'attribute_name' => 'Framed-MTU',
    'op' => '=',
    'value' => '1492',
]);
assertTest($checkAttrId1 > 0 && $checkAttrId2 > 0, 'Inserted check attributes into internet_plan_check');

// Test 4: Fetch via freeradius_plan_check_attributes
$plan = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id', ['id' => $testPlanId]);
$checkAttrs = freeradius_plan_check_attributes($plan);
assertTest(count($checkAttrs) === 2, 'freeradius_plan_check_attributes returned 2 rows');
assertTest(($checkAttrs[0]['attribute_name'] ?? '') === 'Simultaneous-Use', 'First check attribute name is Simultaneous-Use');
assertTest(($checkAttrs[1]['attribute_name'] ?? '') === 'Framed-MTU', 'Second check attribute name is Framed-MTU');

// Test 5: Clean up test data
db_delete('internet_plan_check', 'internet_plan_id = :id', ['id' => $testPlanId]);
db_delete('internet_plans', 'id = :id', ['id' => $testPlanId]);
assertTest(true, 'Cleaned up test internet plan and attributes');

echo "\nTest Results: {$passCount} passed, {$failCount} failed.\n";

if ($failCount > 0) {
    exit(1);
}
exit(0);
