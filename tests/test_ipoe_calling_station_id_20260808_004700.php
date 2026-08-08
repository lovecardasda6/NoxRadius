<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/freeradius.php';

echo "Running PHP test for Calling-Station-Id behavior...\n\n";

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

// 1. Create a plan WITHOUT Calling-Station-Id
$planNoCsId = db_insert('internet_plans', [
    'name' => 'No CS ID Plan ' . time(),
    'monthly_fee' => 500.00,
    'description' => 'Plan without Calling-Station-Id',
    'is_active' => 1,
]);

// Create IPoE subscriber on this plan
$subId1 = db_insert('subscribers', [
    'first_name' => 'IPoE1',
    'last_name' => 'NoCSID',
    'barangay' => 'Center',
    'city' => 'Metro',
    'province' => 'Central',
    'branch_id' => 1,
    'plan_id' => $planNoCsId,
    'auth_type' => 'ipoe',
    'mac_address' => 'AA:BB:CC:DD:EE:11',
    'pppoe_username' => 'ipoe_nocsid_' . time(),
    'radius_password' => '1234567890',
    'status' => 'active',
]);

$subscriber1 = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId1]);
$res1 = freeradius_sync_subscriber($subscriber1);

$radcheck1 = db_fetch_all('SELECT * FROM radcheck WHERE username = :u', ['u' => $res1['username']]);
$csIdValue1 = null;
foreach ($radcheck1 as $r) {
    if ($r['attribute'] === 'Calling-Station-Id') {
        $csIdValue1 = $r['value'];
    }
}
assertTest($csIdValue1 !== null, 'Calling-Station-Id is automatically included in radcheck for IPoE');
assertTest($csIdValue1 === 'AA:BB:CC:DD:EE:11', 'Calling-Station-Id defaults to the subscriber MAC when not in plan');

// 2. Create a plan WITH Calling-Station-Id
$planWithCsId = db_insert('internet_plans', [
    'name' => 'With CS ID Plan ' . time(),
    'monthly_fee' => 1000.00,
    'description' => 'Plan with Calling-Station-Id',
    'is_active' => 1,
]);

db_insert('internet_plan_check', [
    'internet_plan_id' => $planWithCsId,
    'attribute_name' => 'Calling-Station-Id',
    'op' => '==',
    'value' => 'AA:BB:CC:DD:EE:22',
]);

// Create subscriber on plan with CS ID
$subId2 = db_insert('subscribers', [
    'first_name' => 'IPoE2',
    'last_name' => 'WithCSID',
    'barangay' => 'Center',
    'city' => 'Metro',
    'province' => 'Central',
    'branch_id' => 1,
    'plan_id' => $planWithCsId,
    'auth_type' => 'ipoe',
    'mac_address' => 'AA:BB:CC:DD:EE:22',
    'pppoe_username' => 'ipoe_withcsid_' . time(),
    'radius_password' => '1234567890',
    'status' => 'active',
]);

$subscriber2 = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId2]);
$res2 = freeradius_sync_subscriber($subscriber2);

$radcheck2 = db_fetch_all('SELECT * FROM radcheck WHERE username = :u', ['u' => $res2['username']]);
$csIdValue2 = null;
foreach ($radcheck2 as $r) {
    if ($r['attribute'] === 'Calling-Station-Id') {
        $csIdValue2 = $r['value'];
    }
}
assertTest($csIdValue2 !== null, 'Calling-Station-Id IS included in radcheck when defined in internet plan');
assertTest($csIdValue2 === 'AA:BB:CC:DD:EE:22', 'Calling-Station-Id value matches plan definition');

// Cleanup
db_delete('radcheck', 'username = :u', ['u' => $res1['username']]);
db_delete('radcheck', 'username = :u', ['u' => $res2['username']]);
db_delete('subscribers', 'id = :id', ['id' => $subId1]);
db_delete('subscribers', 'id = :id', ['id' => $subId2]);
db_delete('internet_plan_check', 'internet_plan_id = :id', ['id' => $planWithCsId]);
db_delete('internet_plans', 'id = :id', ['id' => $planNoCsId]);
db_delete('internet_plans', 'id = :id', ['id' => $planWithCsId]);
assertTest(true, 'Cleaned up test data');

echo "\nTest Results: {$passCount} passed, {$failCount} failed.\n";

if ($failCount > 0) {
    exit(1);
}
exit(0);
