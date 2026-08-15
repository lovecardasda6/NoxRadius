<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/permissions.php';
require_once __DIR__ . '/../helpers/audit.php';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name\n";
    }
}

$root = dirname(__DIR__);

$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;

// ---- Permissions ----
check('admin can items.view', auth_can('items.view'));
check('admin can items.manage', auth_can('items.manage'));

$_SESSION['user']['role'] = 'staff';
check('staff can items.view', auth_can('items.view'));
check('staff can items.manage', auth_can('items.manage'));

$_SESSION['user']['role'] = 'viewer';
check('viewer can items.view', auth_can('items.view'));
check('viewer cannot items.manage', !auth_can('items.manage'));

$_SESSION['user']['role'] = 'admin';

// ---- Migration & tables ----
check('items permissions migration exists', glob($root . '/database/migrations/20260807170000_add_items_permissions.sql') !== []);
check('internet plan reply migration exists', glob($root . '/database/migrations/20260808100000_create_internet_plan_reply.sql') !== []);
check('internet plan reply data migration exists', glob($root . '/database/migrations/20260808110000_migrate_internet_plan_reply_data.sql') !== []);
check('internet plan category migration exists', glob($root . '/database/migrations/20260815130000_add_category_to_internet_plans.sql') !== []);
check('internet plan duration migration exists', glob($root . '/database/migrations/20260815140000_add_duration_days_to_internet_plans.sql') !== []);
check('internet_plans table exists', count(db_fetch_all('SHOW TABLES LIKE "internet_plans"')) === 1);
check('internet_plan_reply table exists', count(db_fetch_all('SHOW TABLES LIKE "internet_plan_reply"')) === 1);

$planCols = array_column(db_fetch_all('SHOW COLUMNS FROM internet_plans'), 'Field');
foreach (['id', 'name', 'category', 'duration_days', 'speed', 'monthly_fee', 'description', 'is_active', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("internet_plans has $col", in_array($col, $planCols, true));
}
check('internet_plans no longer has radreply_attributes', !in_array('radreply_attributes', $planCols, true));

$replyCols = array_column(db_fetch_all('SHOW COLUMNS FROM internet_plan_reply'), 'Field');
foreach (['id', 'internet_plan_id', 'attribute_name', 'op', 'value', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("internet_plan_reply has $col", in_array($col, $replyCols, true));
}

// ---- Permissions catalog ----
check('catalog has items module', permissions_catalog()['items'] === ['items.view', 'items.manage']);

// ---- Pages ----
$index = file_get_contents($root . '/pages/items/index.php');
check('items index exists', is_file($root . '/pages/items/index.php'));
check('items index guarded', strpos($index, "auth_require_permission('items.view')") !== false);
check('items index has Items tab', strpos($index, 'Items') !== false);
check('items index has Service tab', strpos($index, 'Service') !== false);
check('items index has Internet Plan tab', strpos($index, 'Internet Plan') !== false);
check('items index has Packages tab', strpos($index, 'Packages') !== false);
check('items index has Others tab', strpos($index, 'Others') !== false);
check('items index has # column', strpos($index, '>#</th>') !== false);
check('items index has Category column', strpos($index, '<th>Category</th>') !== false);
check('items index has Duration column', strpos($index, '<th>Duration</th>') !== false);
check('items index shows Postpaid badge', strpos($index, 'bg-primary">Postpaid</span>') !== false);
check('items index shows Prepaid badge', strpos($index, 'bg-info text-dark">Prepaid</span>') !== false);
check('items index has Add button', strpos($index, 'Add New Internet Plan') !== false);
check('items index edits on form page', strpos($index, 'internet-plan-form.php?id=') !== false);

$form = file_get_contents($root . '/pages/items/internet-plan-form.php');
check('plan form exists', is_file($root . '/pages/items/internet-plan-form.php'));
check('plan form guarded', strpos($form, "auth_require_permission('items.manage')") !== false);
check('plan form is single add/edit page', strpos($form, "\$isEdit = false;") !== false && strpos($form, '$_GET[\'id\']') !== false);
check('plan form has name field', strpos($form, 'name="name"') !== false);
check('plan form has price field', strpos($form, 'name="monthly_fee"') !== false);
check('plan form has price label', strpos($form, 'Price (PHP)') !== false);
check('plan form has category field', strpos($form, 'name="category"') !== false);
check('plan form has Postpaid option', strpos($form, 'value="Postpaid"') !== false);
check('plan form has Prepaid option', strpos($form, 'value="Prepaid"') !== false);
check('plan form has duration field', strpos($form, 'name="duration_days"') !== false);
check('plan form has no speed field', strpos($form, 'name="speed"') === false);
check('plan form has is active field', strpos($form, 'name="is_active"') !== false);
check('plan form has reply attributes table', strpos($form, 'id="replyAttrsTable"') !== false);
check('plan form has attribute inputs', strpos($form, 'name="attr_attribute[]"') !== false);
check('plan form has op selects', strpos($form, 'name="attr_op[]"') !== false);
check('plan form has value inputs', strpos($form, 'name="attr_value[]"') !== false);
check('plan form has add row button', strpos($form, 'id="addReplyRow"') !== false);
check('plan form has no hidden radreply text', strpos($form, 'name="radreply_attributes"') === false);
check('plan form has csrf field', strpos($form, 'csrf_field()') !== false);

// ---- AJAX endpoints ----
$save = file_get_contents($root . '/ajax/items/plan_save.php');
check('plan save exists', is_file($root . '/ajax/items/plan_save.php'));
check('plan save guarded', strpos($save, "auth_require_permission('items.manage')") !== false);
check('plan save csrf', strpos($save, 'csrf_require()') !== false);
check('plan save validates name', strpos($save, "if (\$name === '')") !== false);
check('plan save trims inputs', strpos($save, 'trim_inputs($_POST)') !== false);
check('plan save validates fee numeric', strpos($save, 'is_numeric') !== false);
check('plan save validates category', strpos($save, "in_array(\$category, ['Postpaid', 'Prepaid']") !== false);
check('plan save defaults category', strpos($save, "\$category = 'Postpaid';") !== false);
check('plan save validates duration', strpos($save, 'Duration (days) is required for prepaid plans') !== false);
check('plan save validates attribute rows', strpos($save, 'attr_attribute') !== false && strpos($save, 'attr_op') !== false && strpos($save, 'attr_value') !== false);
check('plan save validates attribute name format', strpos($save, 'Invalid attribute name') !== false);
check('plan save validates operator', strpos($save, 'Invalid operator') !== false);
check('plan save rejects duplicate name', strpos($save, 'already exists') !== false);
check('plan save audits', strpos($save, "audit_log('internet_plans'") !== false);
check('plan save sets audit columns', strpos($save, 'audit_add_columns') !== false && strpos($save, 'audit_update_columns') !== false);
check('plan save writes reply rows', strpos($save, "db_insert('internet_plan_reply'") !== false);
check('plan save resets reply rows on update', strpos($save, "db_delete('internet_plan_reply'") !== false);

$del = file_get_contents($root . '/ajax/items/plan_delete.php');
check('plan delete exists', is_file($root . '/ajax/items/plan_delete.php'));
check('plan delete guarded', strpos($del, "auth_require_permission('items.manage')") !== false);
check('plan delete csrf', strpos($del, 'csrf_require()') !== false);
check('plan delete soft deletes', strpos($del, 'soft_delete(') !== false);
check('plan delete audits', strpos($del, "audit_log('internet_plans'") !== false);

check('sidebar no longer links to items', strpos(file_get_contents($root . '/templates/partials/sidebar.php'), '/pages/items/index.php') === false);
$js = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initItems', strpos($js, 'CRUD.initItems') !== false);
check('crud.js has initPlanForm', strpos($js, 'CRUD.initPlanForm') !== false);
check('crud.js has add reply row', strpos($js, 'addReplyRow') !== false);
check('crud.js posts reply rows with form', strpos($js, 'attr_attribute') !== false && strpos($js, 'attr_op') !== false && strpos($js, 'attr_value') !== false);
check('crud.js delete posts to plan_delete', strpos($js, 'ajax/items/plan_delete.php') !== false);
check('crud.js form posts to plan_save', strpos($js, 'ajax/items/plan_save.php') !== false);

// ---- FreeRADIUS helper ----
require_once $root . '/helpers/freeradius.php';
$fr = file_get_contents($root . '/helpers/freeradius.php');
check('freeradius parses plan reply attributes', strpos($fr, 'freeradius_plan_reply_attributes') !== false);
check('freeradius injects custom attributes on sync', strpos($fr, 'freeradius_plan_reply_attributes($plan)') !== false);

// ---- DB behaviour ----
db_query('START TRANSACTION');

$base = (int) db_fetch_one('SELECT COUNT(*) AS c FROM internet_plans WHERE deleted_at IS NULL')['c'];

$pid = db_insert('internet_plans', audit_add_columns([
    'name' => 'Test Fiber 500',
    'speed' => '500 Mbps',
    'monthly_fee' => 4999.00,
    'description' => 'Test plan for unit verification',
    'is_active' => 1,
]));
check('plan insert', (int) $pid > 0);

$r1 = db_insert('internet_plan_reply', audit_add_columns([
    'internet_plan_id' => $pid,
    'attribute_name' => 'Mikrotik-Rate-Limit',
    'op' => '=',
    'value' => '20M/20M',
]));
$r2 = db_insert('internet_plan_reply', audit_add_columns([
    'internet_plan_id' => $pid,
    'attribute_name' => 'Acct-Interim-Interval',
    'op' => ':=',
    'value' => '60',
]));
check('reply rows insert', (int) $r1 > 0 && (int) $r2 > 0);

$row = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id', ['id' => $pid]);
check('plan persisted with name', $row !== null && $row['name'] === 'Test Fiber 500');
check('plan persisted with fee', $row !== null && (float) $row['monthly_fee'] === 4999.00);
check('plan category defaults to postpaid', $row !== null && $row['category'] === 'Postpaid');
check('postpaid plan has no duration', $row !== null && ($row['duration_days'] === null || (int) $row['duration_days'] === 0));
check('plan created_by set', $row !== null && (int) $row['created_by'] === 1);

$parsedAttrs = freeradius_plan_reply_attributes($row);
check('radreply attributes parsed', count($parsedAttrs) === 2);
check('radreply attribute name parsed', $parsedAttrs[0]['attribute_name'] === 'Mikrotik-Rate-Limit' && $parsedAttrs[0]['value'] === '20M/20M');
check('radreply attribute op parsed', $parsedAttrs[1]['attribute_name'] === 'Acct-Interim-Interval' && $parsedAttrs[1]['op'] === ':=' && $parsedAttrs[1]['value'] === '60');
check('empty plan yields no attributes', count(freeradius_plan_reply_attributes(null)) === 0);

$subId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Test',
    'last_name' => 'PlanSync',
    'suffix' => '',
    'country' => 'Philippines',
    'barangay' => 'Barangay Test',
    'city' => 'Test City',
    'province' => 'Test Province',
    'client_type' => 'Residential',
    'status' => 'active',
    'plan_id' => $pid,
    'pppoe_username' => 'plansync' . getmypid(),
    'radius_password' => '1234567890',
    'simultaneous_use' => 1,
    'auth_type' => 'pppoe',
]));
check('subscriber insert for sync', (int) $subId > 0);

$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
$res = freeradius_sync_subscriber($sub);
check('sync injects custom reply', $res['replies'] === 2);

$replyAttrs = array_column(db_fetch_all('SELECT attribute, value FROM radreply WHERE username = :u', ['u' => $sub['pppoe_username']]), 'value', 'attribute');
check('radreply has custom Mikrotik-Rate-Limit', isset($replyAttrs['Mikrotik-Rate-Limit']) && $replyAttrs['Mikrotik-Rate-Limit'] === '20M/20M');
check('radreply has custom Acct-Interim-Interval', isset($replyAttrs['Acct-Interim-Interval']) && $replyAttrs['Acct-Interim-Interval'] === '60');
check('radreply has auto rate limit', isset($replyAttrs['Mikrotik-Rate-Limit']));

// ---- Subscriber-specific reply attributes ----
check('subscriber reply migration exists', glob($root . '/database/migrations/20260808120000_create_subscriber_reply.sql') !== []);
check('subscriber reply is_removed migration exists', glob($root . '/database/migrations/20260808130000_add_is_removed_to_subscriber_reply.sql') !== []);
check('subscriber_reply table exists', count(db_fetch_all('SHOW TABLES LIKE "subscriber_reply"')) === 1);
$subReplyCols = array_column(db_fetch_all('SHOW COLUMNS FROM subscriber_reply'), 'Field');
foreach (['id', 'subscriber_id', 'attribute_name', 'op', 'value', 'is_removed', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("subscriber_reply has $col", in_array($col, $subReplyCols, true));
}

$pa = file_get_contents($root . '/ajax/subscribers/plan_attributes.php');
check('plan attributes endpoint exists', is_file($root . '/ajax/subscribers/plan_attributes.php'));
check('plan attributes endpoint guarded', strpos($pa, "auth_require_permission('subscribers.view')") !== false);
check('plan attributes endpoint queries plan reply', strpos($pa, 'internet_plan_reply') !== false);
check('plan attributes endpoint rejects empty plan', strpos($pa, 'Invalid internet plan') !== false);

$qu = file_get_contents($root . '/ajax/subscribers/quick_update.php');
check('quick_update persists subscriber reply', strpos($qu, "db_delete('subscriber_reply'") !== false && strpos($qu, "db_insert('subscriber_reply'") !== false);
check('quick_update persists removed attrs', strpos($qu, 'removed_attrs') !== false && strpos($qu, 'is_removed') !== false);
check('quick_update validates subscriber attr rows', strpos($qu, 'attr_attribute') !== false && strpos($qu, 'attr_op') !== false && strpos($qu, 'attr_value') !== false);
check('quick_update validates subscriber attr name format', strpos($qu, 'Invalid attribute name') !== false);
check('quick_update validates subscriber attr operator', strpos($qu, 'Invalid operator') !== false);

$view = file_get_contents($root . '/pages/subscribers/view.php');
check('subscriber view has reply attributes table', strpos($view, 'id="subReplyTable"') !== false);
check('subscriber view has add attribute row button', strpos($view, 'id="addSubReplyRow"') !== false);
check('subscriber view posts subscriber attr rows', strpos($view, 'name="attr_attribute[]"') !== false && strpos($view, 'name="attr_op[]"') !== false && strpos($view, 'name="attr_value[]"') !== false);
check('subscriber view loads plan attrs on change', strpos($view, 'ajax/subscribers/plan_attributes.php') !== false);
check('subscriber view embeds plan reply attrs', strpos($view, 'planReplyAttrs') !== false);
check('subscriber view embeds subscriber reply attrs', strpos($view, 'subReplyAttrs') !== false);
check('subscriber view removes plan attributes', strpos($view, 'remove-plan-reply-row') !== false);
check('subscriber view tracks removed attrs', strpos($view, 'removed_attrs') !== false && strpos($view, 'removedPlanAttrs') !== false);

check('freeradius parses subscriber reply attributes', strpos($fr, 'freeradius_subscriber_reply_attributes') !== false);
check('freeradius merges subscriber attributes on sync', strpos($fr, 'freeradius_subscriber_reply_attributes($subscriber)') !== false);
check('freeradius parses subscriber check attributes', strpos($fr, 'freeradius_subscriber_check_attributes') !== false);
check('freeradius merges subscriber checks on sync', strpos($fr, 'freeradius_subscriber_check_attributes($subscriber)') !== false);

check('subscriber reply insert', (int) db_insert('subscriber_reply', audit_add_columns([
    'subscriber_id' => $subId,
    'attribute_name' => 'Mikrotik-Rate-Limit',
    'op' => '=',
    'value' => '50M/50M',
])) > 0);
check('subscriber reply extra insert', (int) db_insert('subscriber_reply', audit_add_columns([
    'subscriber_id' => $subId,
    'attribute_name' => 'WISPr-Bandwidth-Max-Down',
    'op' => ':=',
    'value' => '100000',
])) > 0);

$subReply = freeradius_subscriber_reply_attributes($sub);
check('subscriber reply attributes parsed', count($subReply) === 2);
check('subscriber reply attribute values', $subReply[0]['attribute_name'] === 'Mikrotik-Rate-Limit' && $subReply[0]['value'] === '50M/50M');

$res2 = freeradius_sync_subscriber($sub);
check('sync injects plan plus subscriber replies', $res2['replies'] === 3);
$replyAttrs2 = array_column(db_fetch_all('SELECT attribute, value FROM radreply WHERE username = :u', ['u' => $sub['pppoe_username']]), 'value', 'attribute');
check('radreply subscriber override wins', isset($replyAttrs2['Mikrotik-Rate-Limit']) && $replyAttrs2['Mikrotik-Rate-Limit'] === '50M/50M');
check('radreply has subscriber extra', isset($replyAttrs2['WISPr-Bandwidth-Max-Down']) && $replyAttrs2['WISPr-Bandwidth-Max-Down'] === '100000');
check('radreply has plan interim interval', isset($replyAttrs2['Acct-Interim-Interval']) && $replyAttrs2['Acct-Interim-Interval'] === '60');

check('subscriber reply removal insert', (int) db_insert('subscriber_reply', audit_add_columns([
    'subscriber_id' => $subId,
    'attribute_name' => 'Acct-Interim-Interval',
    'op' => '=',
    'value' => '',
    'is_removed' => 1,
])) > 0);

$res3 = freeradius_sync_subscriber($sub);
check('sync drops removed plan attribute', $res3['replies'] === 2);
$replyAttrs3 = array_column(db_fetch_all('SELECT attribute, value FROM radreply WHERE username = :u', ['u' => $sub['pppoe_username']]), 'value', 'attribute');
check('radreply no removed interim interval', !isset($replyAttrs3['Acct-Interim-Interval']));
check('radreply still has subscriber override', isset($replyAttrs3['Mikrotik-Rate-Limit']) && $replyAttrs3['Mikrotik-Rate-Limit'] === '50M/50M');
check('radreply still has subscriber extra', isset($replyAttrs3['WISPr-Bandwidth-Max-Down']) && $replyAttrs3['WISPr-Bandwidth-Max-Down'] === '100000');

db_delete('subscriber_reply', 'subscriber_id = :id AND deleted_at IS NULL', ['id' => $subId]);
check('subscriber reply rows replaced', count(db_fetch_all('SELECT id FROM subscriber_reply WHERE subscriber_id = :id AND deleted_at IS NULL', ['id' => $subId])) === 0);

// ---- Subscriber-specific check attributes ----
check('subscriber check migration exists', glob($root . '/database/migrations/20260808140000_create_subscriber_check.sql') !== []);
check('subscriber_check table exists', count(db_fetch_all('SHOW TABLES LIKE "subscriber_check"')) === 1);
$subCheckCols = array_column(db_fetch_all('SHOW COLUMNS FROM subscriber_check'), 'Field');
foreach (['id', 'subscriber_id', 'attribute_name', 'op', 'value', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("subscriber_check has $col", in_array($col, $subCheckCols, true));
}

check('quick_update persists subscriber checks', strpos($qu, "db_delete('subscriber_check'") !== false && strpos($qu, "db_insert('subscriber_check'") !== false);
check('quick_update validates subscriber check rows', strpos($qu, 'check_attribute') !== false && strpos($qu, 'check_op') !== false && strpos($qu, 'check_value') !== false);

check('subscriber view has check attributes table', strpos($view, 'id="subCheckTable"') !== false);
check('subscriber view has add check row button', strpos($view, 'id="addSubCheckRow"') !== false);
check('subscriber view posts subscriber check rows', strpos($view, 'name="check_attribute[]"') !== false && strpos($view, 'name="check_op[]"') !== false && strpos($view, 'name="check_value[]"') !== false);
check('subscriber view embeds subscriber check attrs', strpos($view, 'subCheckAttrs') !== false);
check('subscriber view has save and push button', strpos($view, 'id="networkSavePushBtn"') !== false);
check('subscriber view has save button', strpos($view, 'id="networkSaveBtn"') !== false);

check('subscriber check insert', (int) db_insert('subscriber_check', audit_add_columns([
    'subscriber_id' => $subId,
    'attribute_name' => 'Cleartext-Password',
    'op' => ':=',
    'value' => 'overridepass',
])) > 0);
check('subscriber check extra insert', (int) db_insert('subscriber_check', audit_add_columns([
    'subscriber_id' => $subId,
    'attribute_name' => 'Max-Daily-Session',
    'op' => ':=',
    'value' => '8h',
])) > 0);

$subCheck = freeradius_subscriber_check_attributes($sub);
check('subscriber check attributes parsed', count($subCheck) === 2);
check('subscriber check attribute values', $subCheck[0]['attribute_name'] === 'Cleartext-Password' && $subCheck[0]['value'] === 'overridepass');

$res4 = freeradius_sync_subscriber($sub);
check('sync injects auto plus subscriber checks', $res4['checks'] === 3);
$checkAttrs = array_column(db_fetch_all('SELECT attribute, value FROM radcheck WHERE username = :u', ['u' => $sub['pppoe_username']]), 'value', 'attribute');
check('radcheck subscriber password override wins', isset($checkAttrs['Cleartext-Password']) && $checkAttrs['Cleartext-Password'] === 'overridepass');
check('radcheck has subscriber extra check', isset($checkAttrs['Max-Daily-Session']) && $checkAttrs['Max-Daily-Session'] === '8h');
check('radcheck still has simultaneous use', isset($checkAttrs['Simultaneous-Use']) && $checkAttrs['Simultaneous-Use'] === '1');

db_delete('subscriber_check', 'subscriber_id = :id AND deleted_at IS NULL', ['id' => $subId]);
check('subscriber check rows replaced', count(db_fetch_all('SELECT id FROM subscriber_check WHERE subscriber_id = :id AND deleted_at IS NULL', ['id' => $subId])) === 0);

audit_log('internet_plans', 'add', 'Added internet plan ' . $row['name'], null, audit_encode($row));
$log = db_fetch_one('SELECT * FROM audit_logs WHERE module = "internet_plans" AND action = "add" ORDER BY id DESC LIMIT 1');
check('plan add audited', $log !== null && $log['username'] === 'admin');

$dupeOk = true;
try {
    db_insert('internet_plans', ['name' => 'Test Fiber 500', 'speed' => '', 'monthly_fee' => 0.00, 'description' => '', 'is_active' => 1]);
    $dupeOk = false;
} catch (Throwable $e) {
    $dupeOk = true;
}
check('duplicate plan name rejected', $dupeOk);

db_update('internet_plans', audit_update_columns(['category' => 'Prepaid', 'duration_days' => 7, 'speed' => '600 Mbps', 'monthly_fee' => 5999.00]), 'id = :id', ['id' => $pid]);
$updated = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id', ['id' => $pid]);
check('plan update applied', $updated !== null && $updated['speed'] === '600 Mbps' && (float) $updated['monthly_fee'] === 5999.00);
check('plan category updated to prepaid', $updated !== null && $updated['category'] === 'Prepaid');
check('plan duration persisted', $updated !== null && (int) $updated['duration_days'] === 7);
check('plan updated_by set', $updated !== null && (int) $updated['updated_by'] === 1);

audit_log('internet_plans', 'update', 'Updated internet plan ' . $updated['name'], audit_encode($row), audit_encode($updated));
$log2 = db_fetch_one('SELECT * FROM audit_logs WHERE module = "internet_plans" AND action = "update" ORDER BY id DESC LIMIT 1');
check('plan update audited', $log2 !== null && $log2['username'] === 'admin');

soft_delete('internet_plans', $pid, 'test cleanup');
$deleted = db_fetch_one('SELECT * FROM internet_plans WHERE id = :id', ['id' => $pid]);
check('plan soft deleted', $deleted !== null && $deleted['deleted_at'] !== null && (int) $deleted['deleted_by'] === 1);
check('deleted plan excluded from active list', db_fetch_one('SELECT id FROM internet_plans WHERE id = :id AND deleted_at IS NULL', ['id' => $pid]) === null);

audit_log('internet_plans', 'delete', 'Deleted internet plan ' . $deleted['name'], audit_encode($deleted), null);
$log3 = db_fetch_one('SELECT * FROM audit_logs WHERE module = "internet_plans" AND action = "delete" ORDER BY id DESC LIMIT 1');
check('plan delete audited', $log3 !== null && $log3['username'] === 'admin');

$afterActive = (int) db_fetch_one('SELECT COUNT(*) AS c FROM internet_plans WHERE deleted_at IS NULL')['c'];
check('plans cleaned up', $afterActive === $base);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
