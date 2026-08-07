<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/subscribers.php';
require_once __DIR__ . '/../helpers/freeradius.php';

echo "Running PHP test for Plan Attribute Save → Subscriber RADIUS Re-sync...\n\n";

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

// 1. Create a plan with an initial reply attribute
$planId = db_insert('internet_plans', audit_add_columns([
    'name' => 'ReSync Test Plan ' . time(),
    'monthly_fee' => 999.00,
    'description' => 'Plan for re-sync test',
    'is_active' => 1,
]));
assertTest($planId > 0, 'Created test internet plan ID: ' . $planId);

db_insert('internet_plan_reply', audit_add_columns([
    'internet_plan_id' => $planId,
    'attribute_name' => 'WISPr-Bandwidth-Max-Down',
    'op' => ':=',
    'value' => '5000000',
]));

// 2. Create two active subscribers on this plan
$sub1Id = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Sync1',
    'last_name' => 'Tester',
    'barangay' => 'Center',
    'city' => 'Metro',
    'province' => 'Central',
    'branch_id' => 1,
    'plan_id' => $planId,
    'pppoe_username' => 'resync_sub1_' . time(),
    'radius_password' => 'password1',
    'status' => 'active',
]));
$sub2Id = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Sync2',
    'last_name' => 'Tester',
    'barangay' => 'Center',
    'city' => 'Metro',
    'province' => 'Central',
    'branch_id' => 1,
    'plan_id' => $planId,
    'pppoe_username' => 'resync_sub2_' . time(),
    'radius_password' => 'password2',
    'status' => 'active',
]));
assertTest($sub1Id > 0 && $sub2Id > 0, 'Created 2 active subscribers on plan');

// 3. Initial sync both
$sub1 = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $sub1Id]);
$sub2 = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $sub2Id]);
freeradius_sync_subscriber($sub1);
freeradius_sync_subscriber($sub2);

$r1Before = db_fetch_one('SELECT * FROM radreply WHERE username = :u AND attribute = :a', ['u' => $sub1['pppoe_username'], 'a' => 'WISPr-Bandwidth-Max-Down']);
$r2Before = db_fetch_one('SELECT * FROM radreply WHERE username = :u AND attribute = :a', ['u' => $sub2['pppoe_username'], 'a' => 'WISPr-Bandwidth-Max-Down']);
assertTest(($r1Before['value'] ?? '') === '5000000', 'Sub1 radreply has initial WISPr-Bandwidth-Max-Down = 5000000');
assertTest(($r2Before['value'] ?? '') === '5000000', 'Sub2 radreply has initial WISPr-Bandwidth-Max-Down = 5000000');

// 4. Simulate plan attribute update (same as plan_save.php does)
db_delete('internet_plan_reply', 'internet_plan_id = :id AND deleted_at IS NULL', ['id' => $planId]);
db_insert('internet_plan_reply', audit_add_columns([
    'internet_plan_id' => $planId,
    'attribute_name' => 'WISPr-Bandwidth-Max-Down',
    'op' => ':=',
    'value' => '10000000',
]));

// Re-sync all plan subscribers (same code path as plan_save.php)
$planSubscribers = db_fetch_all(
    'SELECT * FROM subscribers WHERE plan_id = :pid AND deleted_at IS NULL AND status = :status',
    ['pid' => $planId, 'status' => 'active']
);
$synced = 0;
foreach ($planSubscribers as $sub) {
    freeradius_sync_subscriber($sub);
    $synced++;
}
assertTest($synced === 2, 'Re-synced 2 subscribers after plan attribute update');

// 5. Verify both subscribers now have the updated value in radreply
$r1After = db_fetch_one('SELECT * FROM radreply WHERE username = :u AND attribute = :a', ['u' => $sub1['pppoe_username'], 'a' => 'WISPr-Bandwidth-Max-Down']);
$r2After = db_fetch_one('SELECT * FROM radreply WHERE username = :u AND attribute = :a', ['u' => $sub2['pppoe_username'], 'a' => 'WISPr-Bandwidth-Max-Down']);
assertTest(($r1After['value'] ?? '') === '10000000', 'Sub1 radreply updated to WISPr-Bandwidth-Max-Down = 10000000');
assertTest(($r2After['value'] ?? '') === '10000000', 'Sub2 radreply updated to WISPr-Bandwidth-Max-Down = 10000000');

// Cleanup
db_delete('radcheck', 'username = :u', ['u' => $sub1['pppoe_username']]);
db_delete('radreply', 'username = :u', ['u' => $sub1['pppoe_username']]);
db_delete('radcheck', 'username = :u', ['u' => $sub2['pppoe_username']]);
db_delete('radreply', 'username = :u', ['u' => $sub2['pppoe_username']]);
db_delete('subscribers', 'id = :id', ['id' => $sub1Id]);
db_delete('subscribers', 'id = :id', ['id' => $sub2Id]);
db_delete('internet_plan_reply', 'internet_plan_id = :id', ['id' => $planId]);
db_delete('internet_plans', 'id = :id', ['id' => $planId]);
assertTest(true, 'Cleaned up test data');

echo "\nTest Results: {$passCount} passed, {$failCount} failed.\n";
exit($failCount > 0 ? 1 : 0);
