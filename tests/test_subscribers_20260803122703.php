<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';
require_once 'C:/laragon/www/NoxRadius/helpers/subscribers.php';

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

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

check('subscribers.view for admin', auth_can('subscribers.view'));
check('subscribers.manage for admin', auth_can('subscribers.manage'));

$_SESSION['user']['role'] = 'staff';
check('subscribers.view for staff', auth_can('subscribers.view'));
check('subscribers.manage for staff', auth_can('subscribers.manage'));

$_SESSION['user']['role'] = 'viewer';
check('subscribers.view for viewer', auth_can('subscribers.view'));
check('subscribers.manage denied for viewer', !auth_can('subscribers.manage'));

$_SESSION['user']['role'] = 'admin';

db_query('START TRANSACTION');

$baseVisibleSubscribers = (int) (db_fetch_one('SELECT COUNT(*) AS c FROM subscribers WHERE deleted_at IS NULL')['c']);

$planCount = db_fetch_one('SELECT COUNT(*) AS c FROM internet_plans WHERE deleted_at IS NULL')['c'];
check('internet_plans seeded (at least 1)', (int) $planCount >= 1);

$tempBranchId = db_insert('branches', audit_add_columns([
    'name' => 'Test Branch',
    'code' => 'TSTBR',
    'address' => '',
    'city' => 'Test City',
    'status' => 'active',
]));
check('temp branch created for FK test', (int) $tempBranchId > 0);
$branchId = (int) $tempBranchId;

$planId = db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'] ?? 0;
check('at least one plan exists for FK test', (int) $planId > 0);

check('generate username basic', subscriber_generate_username('Juan', 'Dela Cruz') === 'juandelacruz');
check('generate username with middle', subscriber_generate_username('Juan', 'Dela Cruz', 'Santos') === 'juansdelacruz');
check('generate username strips punctuation', subscriber_generate_username('J.O.', "O'Brien") === 'joobrien');
check('generate username fallback', subscriber_generate_username('', '') === 'subscriber');

$pin = subscriber_generate_pin(10);
check('pin is 10 digits', preg_match('/^[0-9]{10}$/', $pin) === 1);
check('pin does not start with 0', preg_match('/^[1-9]/', $pin) === 1);
check('pin length 1', preg_match('/^[0-9]$/', subscriber_generate_pin(1)) === 1);

check('dob d/m/Y', subscriber_parse_dob('31/12/1999') === '1999-12-31');
check('dob Y-m-d', subscriber_parse_dob('1999-12-31') === '1999-12-31');
check('dob d-m-Y', subscriber_parse_dob('31-12-1999') === '1999-12-31');
check('dob invalid false', subscriber_parse_dob('not-a-date') === false);
check('dob invalid month false', subscriber_parse_dob('31/13/1999') === false);
check('dob empty null', subscriber_parse_dob('') === null);

check('full name joins parts', subscriber_full_name(['first_name' => 'Juan', 'middle_name' => 'Santos', 'last_name' => 'Dela Cruz', 'suffix' => 'Jr']) === 'Juan Santos Dela Cruz Jr');
check('full name handles empty parts', subscriber_full_name(['first_name' => 'Juan', 'middle_name' => '', 'last_name' => 'Dela Cruz', 'suffix' => '']) === 'Juan Dela Cruz');
check('statuses list', in_array('pending', subscriber_statuses(), true) && in_array('active', subscriber_statuses(), true));
check('client types include Residential', in_array('Residential', subscriber_client_types(), true));
check('genders include Male/Female', in_array('Male', subscriber_genders(), true) && in_array('Female', subscriber_genders(), true));

$subId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Test',
    'middle_name' => '',
    'last_name' => 'Subscriber',
    'suffix' => '',
    'gender' => null,
    'country' => 'Philippines',
    'email' => 'test@example.com',
    'phone' => '09171234567',
    'house_no' => '12',
    'street' => 'Test St',
    'subdivision' => '',
    'barangay' => 'Barangay Test',
    'city' => 'Test City',
    'province' => 'Test Province',
    'date_of_birth' => '1999-12-31',
    'place_of_birth' => 'Test',
    'latitude' => 14.5995124,
    'longitude' => 120.9842224,
    'client_type' => 'Residential',
    'branch_id' => $branchId,
    'plan_id' => $planId,
    'status' => 'pending',
    'notes' => 'Test notes',
    'pppoe_username' => 'testsubscriber1',
    'radius_password' => '9420125859',
    'simultaneous_use' => 1,
]));
check('subscriber insert ok', (int) $subId > 0);

$sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
check('subscriber created_by set', (int) $sub['created_by'] === 1);
check('subscriber status pending on create', $sub['status'] === 'pending');
check('subscriber full name stored', $sub['first_name'] === 'Test' && $sub['last_name'] === 'Subscriber');
check('subscriber branch/plan FK', (int) $sub['branch_id'] === (int) $branchId && (int) $sub['plan_id'] === (int) $planId);

$dup = false;
try {
    db_insert('subscribers', audit_add_columns([
        'first_name' => 'Test',
        'middle_name' => '',
        'last_name' => 'Subscriber',
        'suffix' => '',
        'country' => 'Philippines',
        'barangay' => 'Barangay Test',
        'city' => 'Test City',
        'province' => 'Test Province',
        'client_type' => 'Residential',
        'branch_id' => $branchId,
        'plan_id' => $planId,
        'status' => 'pending',
        'pppoe_username' => 'testsubscriber1',
        'radius_password' => '1234567890',
        'simultaneous_use' => 1,
    ]));
} catch (Throwable $e) {
    $dup = true;
}
check('unique pppoe_username enforced', $dup);

audit_log('subscribers', 'add', 'Added subscriber Test Subscriber', null, audit_encode($sub));
$log = db_fetch_one('SELECT * FROM audit_logs WHERE module = "subscribers" AND description LIKE "%Test Subscriber%" ORDER BY id DESC LIMIT 1');
check('audit subscriber add logged', $log !== null);
check('audit action add', $log['action'] === 'add');
check('audit user', $log['username'] === 'admin');

soft_delete('subscribers', (int) $subId, 'Test cleanup');
$del = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subId]);
check('soft delete sets deleted_at', $del['deleted_at'] !== null);
check('soft delete sets deleted_by', (int) $del['deleted_by'] === 1);

$visible = db_fetch_one('SELECT COUNT(*) AS c FROM subscribers WHERE deleted_at IS NULL')['c'];
check('soft-deleted subscriber hidden from list', (int) $visible === $baseVisibleSubscribers);

$index = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/index.php');
check('index requires subscribers.view', strpos($index, "auth_require_permission('subscribers.view')") !== false);
check('index has # column', strpos($index, '>#</th>') !== false);
check('index has Add New Subscriber link', strpos($index, 'add.php') !== false && strpos($index, 'Add New Subscriber') !== false);
check('index has View action link', strpos($index, 'view.php?id=') !== false && strpos($index, 'bi-eye') !== false);
check('index has no delete button', strpos($index, 'btn-delete') === false);
check('index calls initCrud subscribers', strpos($index, "initCrud('subscribers')") !== false);

$add = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/add.php');
check('add requires subscribers.manage', strpos($add, "auth_require_permission('subscribers.manage')") !== false);
check('add includes shared form', strpos($add, "_form.php") !== false);
check('add calls initCrud subscriberForm', strpos($add, "initCrud('subscriberForm')") !== false);

$form = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/_form.php');
check('form has first_name', strpos($form, 'id="first_name"') !== false);
check('form has last_name', strpos($form, 'id="last_name"') !== false);
check('form has gender select', strpos($form, 'id="gender"') !== false);
check('form has country default Philippines', strpos($form, 'Philippines') !== false);
check('form has email', strpos($form, 'id="email"') !== false);
check('form has phone', strpos($form, 'id="phone"') !== false);
check('form has mobile numbers', strpos($form, 'id="mobile_number"') !== false && strpos($form, 'id="secondary_mobile_number"') !== false);
check('form dob is date input', strpos($form, 'type="date"') !== false && strpos($form, 'id="date_of_birth"') !== false);
check('form has house/street/subdivision', strpos($form, 'id="house_no"') !== false && strpos($form, 'id="street"') !== false && strpos($form, 'id="subdivision"') !== false);
check('form has barangay/city/province', strpos($form, 'id="barangay"') !== false && strpos($form, 'id="city"') !== false && strpos($form, 'id="province"') !== false);
check('form has general address', strpos($form, 'id="general_address"') !== false);
check('form has notes', strpos($form, 'id="notes"') !== false);
check('form has dob + place of birth', strpos($form, 'id="date_of_birth"') !== false && strpos($form, 'id="place_of_birth"') !== false);
check('form has lat/lng + autolocate', strpos($form, 'id="latitude"') !== false && strpos($form, 'id="longitude"') !== false && strpos($form, 'btnAutoLocateSub') !== false);
check('form has client_type', strpos($form, 'id="client_type"') !== false);
check('form has branch select', strpos($form, 'id="branch_id"') !== false);
check('form has no plan select', strpos($form, 'id="plan_id"') === false);
check('form notes plan assigned on profile', strpos($form, 'Internet plan is assigned on the subscriber profile') !== false);
check('form status restricted to pending', strpos($form, 'Status is restricted to Pending') !== false);
check('form has pppoe username', strpos($form, 'id="pppoe_username"') !== false);
check('form has radius password', strpos($form, 'id="radius_password"') !== false);
check('form has simultaneous use', strpos($form, 'id="simultaneous_use"') !== false);
check('form network credentials only for edit', strpos($form, 'if ($isEdit):') !== false && strpos($form, 'Network/Radius Credentials') !== false);

$edit = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/edit.php');
check('edit requires subscribers.manage', strpos($edit, "auth_require_permission('subscribers.manage')") !== false);
check('edit loads by id', strpos($edit, "\$_GET['id']") !== false);

$view = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/view.php');
check('view requires subscribers.view', strpos($view, "auth_require_permission('subscribers.view')") !== false);
check('view loads by id', strpos($view, "\$_GET['id']") !== false);
check('view redirects when missing', strpos($view, 'Location: index.php') !== false);
check('view shows profile sections', strpos($view, 'Primary Details') !== false && strpos($view, 'Network / Radius') !== false);
check('view has account id padding', strpos($view, '$accountId') !== false && strpos($view, '100000') !== false);
check('view has profile tabs', strpos($view, 'Personal Info') !== false && strpos($view, 'Audit Timeline') !== false && strpos($view, 'Billing') !== false);
check('view has auth log tab', strpos($view, 'id="tab-auth"') !== false && strpos($view, 'Authentication Log') !== false);
check('view auth log pane exists', strpos($view, 'id="pane-auth"') !== false);
check('view auth log queries radpostauth', strpos($view, 'FROM radpostauth') !== false && strpos($view, "username = :u AND deleted_at IS NULL") !== false);
check('view auth log filters by pppoe username', strpos($view, "\$s['pppoe_username']") !== false);
check('view auth log shows reply badge', strpos($view, 'Access-Accept') !== false || strpos($view, "str_contains((string) \$auth['reply']") !== false);
check('view auth log strips microseconds', strpos($view, 'preg_replace') !== false && strpos($view, "(string) \$auth['authdate']") !== false);
check('view shows expiration N/A', strpos($view, 'N/A') !== false);
check('view formats expiration date time', strpos($view, "date('d/m/Y H:i', strtotime((string) \$s['expiration_date']))") !== false);
check('view expiration quick edit uses datetime-local', strpos($view, 'type="datetime-local"') !== false && strpos($view, 'id="qe_expiration_date"') !== false);
check('view converts expiration for datetime-local', strpos($view, 'subData.expiration') !== false && strpos($view, 'exp.match(/^') !== false);
check('view has audit timeline query', strpos($view, 'module = "subscribers"') !== false);
check('view overrides topbar name', strpos($view, '$topbarName') !== false);
check('view has personal info form', strpos($view, 'id="profilePersonalForm"') !== false && strpos($view, 'Save Personal Information') !== false);
check('view has editable text boxes', strpos($view, 'id="first_name"') !== false && strpos($view, 'id="email"') !== false && strpos($view, 'id="barangay"') !== false);
check('view has mobile number inputs', strpos($view, 'id="mobile_number"') !== false && strpos($view, 'id="secondary_mobile_number"') !== false);
check('view dob is date input', strpos($view, 'type="date"') !== false && strpos($view, 'id="date_of_birth"') !== false);
check('view has additional notes textarea', strpos($view, 'id="additional_notes"') !== false && strpos($view, 'Additional Notes') !== false);
check('view gps links to live maps', strpos($view, 'live-maps/index.php?focus_lat=') !== false && strpos($view, 'target="_blank"') !== false);
check('view shows created date', strpos($view, 'Created:') !== false && strpos($view, 'created_at') !== false);
check('view has expiration quick action', strpos($view, 'Change Expiration Date') !== false);
check('view has plan quick action', strpos($view, 'Change Internet Plan') !== false);
check('view loads plan category', strpos($view, 'p.category AS plan_category') !== false);
check('view has plan type stat', strpos($view, 'Plan Type') !== false && strpos($view, 'plan_category') !== false);
check('view shows postpaid badge', strpos($view, "'info' : 'primary'") !== false && strpos($view, "plan_category'] === 'Prepaid'") !== false);
check('view has client type quick action', strpos($view, 'Change Client Type') !== false);
check('view has location quick action', strpos($view, 'Change Location') !== false);
check('view has quick edit modal', strpos($view, 'id="quickEditModal"') !== false && strpos($view, 'id="qe_plan_id"') !== false && strpos($view, 'id="qe_latitude"') !== false);
check('view modal no longer has nap and port', strpos($view, 'id="qe_node_id"') === false && strpos($view, 'id="qe_port_number"') === false);
check('view nap uses dropdown', strpos($view, 'id="networkNodeList"') !== false && strpos($view, 'nap-option') !== false && strpos($view, 'position-absolute') !== false);
check('view nap filters as you type', strpos($view, 'renderNapList') !== false && strpos($view, 'toLowerCase') !== false && strpos($view, 'indexOf(q)') !== false);
check('view nap input syncs hidden id', strpos($view, 'network_node_id') !== false && strpos($view, 'data("id")') !== false);
check('view network tab has nap field', strpos($view, 'name="node_id"') !== false && strpos($view, 'Network Access Point (NAP)') !== false && strpos($view, 'name="port_number"') === false);
check('view network tab has save button', strpos($view, 'id="networkSaveBtn"') !== false && strpos($view, 'Save Network Details') !== false);
check('view network tab has plan select', strpos($view, 'id="network_plan_id"') !== false && strpos($view, 'name="plan_id"') !== false);
check('view gates quick actions by permission', substr_count($view, 'btn-quick') >= 5);

$quickUpdate = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/quick_update.php');
check('quick_update requires permission', strpos($quickUpdate, "auth_require_permission('subscribers.manage')") !== false);
check('quick_update requires csrf', strpos($quickUpdate, 'csrf_require()') !== false);
check('quick_update handles expiration', strpos($quickUpdate, 'expiration') !== false && strpos($quickUpdate, 'Invalid expiration date') !== false);
check('quick_update parses datetime expiration', strpos($quickUpdate, "DateTime::createFromFormat('Y-m-d H:i:s', \$value)") !== false);
check('quick_update normalizes datetime-local T', strpos($quickUpdate, "str_replace('T', ' ', \$value)") !== false);
check('quick_update stores normalized datetime', strpos($quickUpdate, "\$value = \$date->format('Y-m-d H:i:s');") !== false);
check('quick_update sets active on expiration set', strpos($quickUpdate, "\$after['status'] = \$value === '' ? 'pending' : 'active'") !== false);
check('quick_update requires nap for expiration', strpos($quickUpdate, 'Set the Network Access Point (NAP) in the Network / Radius tab first') !== false);
check('quick_update handles network field', strpos($quickUpdate, "case 'network':") !== false);
check('quick_update validates nap', strpos($quickUpdate, 'Invalid Network Access Point (NAP)') !== false && strpos($quickUpdate, 'type IN ("NAP", "Access Point")') !== false);
check('quick_update no longer persists port number', strpos($quickUpdate, "'port_number'") === false);
check('quick_update network handles plan', strpos($quickUpdate, 'Invalid internet plan.') !== false && strpos($quickUpdate, "\$after['plan_id'] = \$planId;") !== false);
check('quick_update handles plan', strpos($quickUpdate, 'internet_plans') !== false && strpos($quickUpdate, 'Invalid internet plan') !== false);
check('quick_update handles client type', strpos($quickUpdate, 'subscriber_client_types()') !== false && strpos($quickUpdate, 'Invalid client type') !== false);
check('quick_update handles location', strpos($quickUpdate, 'latitude') !== false && strpos($quickUpdate, 'longitude') !== false);
check('quick_update logs audit', strpos($quickUpdate, "audit_log('subscribers'") !== false);
check('quick_update uses audit update columns', strpos($quickUpdate, 'audit_update_columns') !== false);

$liveMap = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/live-map.php');
check('live-map exposes focus data', strpos($liveMap, 'focus_lat') !== false && strpos($liveMap, 'NX_FOCUS') !== false);
$liveMapJs = file_get_contents('C:/laragon/www/NoxRadius/assets/js/live-map.js');
check('live-map js renders focus marker', strpos($liveMapJs, 'NX_FOCUS') !== false && strpos($liveMapJs, 'circleMarker') !== false);
check('live-map js guards null focus', strpos($liveMapJs, 'typeof focus.lat === "number"') !== false);

$subMap = file_get_contents('C:/laragon/www/NoxRadius/pages/live-maps/index.php');
check('subscriber live maps requires subscribers.view', strpos($subMap, "auth_require_permission('subscribers.view')") !== false);
check('subscriber live maps pins all subscribers', strpos($subMap, 'EXISTS(SELECT 1 FROM radacct') !== false && strpos($subMap, 'deleted_at IS NULL') !== false);
check('subscriber live maps loads naps', strpos($subMap, 'NX_SUB_MAP_NAPS') !== false && strpos($subMap, 'FROM nodes') !== false);
check('subscriber live maps selects node_id', strpos($subMap, 's.node_id') !== false);
check('subscriber live maps loads parent naps', strpos($subMap, 'parent_latitude') !== false && strpos($subMap, 'n.parent_id') !== false);
check('subscriber live maps colors active/online green', strpos($subMap, "'active'") !== false && strpos($subMap, "'#16a34a'") !== false);
check('subscriber live maps colors active/offline orange', strpos($subMap, "'#f97316'") !== false);
check('subscriber live maps colors suspended/online pink', strpos($subMap, "'#ec4899'") !== false);
check('subscriber live maps colors suspended/offline red', strpos($subMap, "'#dc2626'") !== false);
check('subscriber live maps has legend', strpos($subMap, 'map-legend') !== false && strpos($subMap, 'Suspended / Offline') !== false);
check('subscriber live maps has map container', strpos($subMap, 'id="subscribersMap"') !== false);
$subMapJs = file_get_contents('C:/laragon/www/NoxRadius/assets/js/subscribers-map.js');
check('subscriber map js renders pins', strpos($subMapJs, 'circleMarker') !== false && strpos($subMapJs, 'pt.color') !== false);
check('subscriber map js links to profile', strpos($subMapJs, 'NX_SUB_PROFILE_BASE') !== false);
check('subscriber map js guards null focus', strpos($subMapJs, 'typeof focus.lat === "number"') !== false);
check('subscriber map js draws nap markers', strpos($subMapJs, 'nap-square') !== false && strpos($subMapJs, 'NX_SUB_MAP_NAPS') !== false);
check('subscriber map js draws connection lines', strpos($subMapJs, 'L.polyline') !== false && strpos($subMapJs, 'napsById[pt.node_id]') !== false);
check('subscriber map js line uses nap color', strpos($subMapJs, 'nap.line_color') !== false);
check('subscriber map js draws parent-child lines', strpos($subMapJs, 'nap.parent_name') !== false && strpos($subMapJs, 'parent_latitude') !== false);

$nodesPage = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/nodes.php');
check('nodes page supports NAP type', strpos($nodesPage, "'NAP'") !== false);

$topbar = file_get_contents('C:/laragon/www/NoxRadius/templates/partials/topbar.php');
check('topbar supports name override', strpos($topbar, '$topbarName') !== false);

$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/save.php');
check('save requires permission', strpos($save, "auth_require_permission('subscribers.manage')") !== false);
check('save requires csrf', strpos($save, 'csrf_require()') !== false);
check('save validates required name', strpos($save, 'First name and Last name are required') !== false);
check('save validates address required', strpos($save, 'Barangay, City/Municipality, and Province are required') !== false);
check('save validates email', strpos($save, 'validate_email') !== false);
check('save parses dob', strpos($save, 'subscriber_parse_dob') !== false);
check('save validates lat/lng pair', strpos($save, 'Both latitude and longitude must be provided together') !== false);
check('save persists general address', strpos($save, "'general_address' =>") !== false);
check('save persists mobile numbers', strpos($save, "'mobile_number' =>") !== false && strpos($save, "'secondary_mobile_number' =>") !== false);
check('save persists additional notes', strpos($save, "'additional_notes' =>") !== false);
check('save checks branch exists', strpos($save, 'Selected branch does not exist') !== false);
check('save checks plan exists', strpos($save, 'Selected internet plan does not exist') !== false);
check('save allows planless create', strpos($save, '$planId > 0 ? $planId : null') !== false);
check('save keeps plan on update', strpos($save, "\$data['plan_id'] = \$planId > 0 ? \$planId : null;") !== false && strpos($save, "'plan_id' =>") === false);
check('save checks duplicate username', strpos($save, 'PPPoE username is already taken') !== false);
check('save logs audit', strpos($save, "audit_log('subscribers'") !== false);
check('save forces pending on create', strpos($save, "\$data['status'] = 'pending';") !== false);

$saveProfile = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/save_profile.php');
check('save_profile requires permission', strpos($saveProfile, "auth_require_permission('subscribers.manage')") !== false);
check('save_profile requires csrf', strpos($saveProfile, 'csrf_require()') !== false);
check('save_profile validates name', strpos($saveProfile, 'First name and Last name are required') !== false);
check('save_profile validates address required', strpos($saveProfile, 'Barangay, City/Municipality, and Province are required') !== false);
check('save_profile persists general address', strpos($saveProfile, "'general_address' =>") !== false);
check('save_profile persists mobile numbers', strpos($saveProfile, "'mobile_number' =>") !== false && strpos($saveProfile, "'secondary_mobile_number' =>") !== false);
check('save_profile persists additional notes', strpos($saveProfile, "'additional_notes' =>") !== false);
check('save_profile logs audit', strpos($saveProfile, "audit_log('subscribers'") !== false);

$delete = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/delete.php');
check('delete requires permission', strpos($delete, "auth_require_permission('subscribers.manage')") !== false);
check('delete requires csrf', strpos($delete, 'csrf_require()') !== false);
check('delete soft deletes', strpos($delete, "soft_delete('subscribers'") !== false);
check('delete logs audit', strpos($delete, "audit_log('subscribers'") !== false);

$sidebar = file_get_contents('C:/laragon/www/NoxRadius/templates/partials/sidebar.php');
check('sidebar no longer gates subscribers by permission', strpos($sidebar, "'page' => 'subscribers'") === false && strpos($sidebar, "'permission' => 'subscribers.view'") === false);

$auth = file_get_contents('C:/laragon/www/NoxRadius/helpers/auth.php');
check('auth map has subscribers for staff', strpos($auth, "'subscribers.view', 'subscribers.manage'") !== false);
check('auth map has subscribers for viewer', strpos($auth, "'subscribers.view'") !== false);

$crud = file_get_contents('C:/laragon/www/NoxRadius/assets/js/crud.js');
check('crud.js has initSubscribers', strpos($crud, 'CRUD.initSubscribers') !== false);
check('crud.js has initSubscriberForm', strpos($crud, 'CRUD.initSubscriberForm') !== false);
check('crud.js generates 10-digit PIN', strpos($crud, 'Math.floor(1000000000 + Math.random() * 9000000000)') !== false);

$structure = file_get_contents('C:/laragon/www/NoxRadius/project-init/structure.md');
check('structure.md lists subscribers pages', strpos($structure, 'pages/subscribers') !== false || strpos($structure, 'subscribers') !== false);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
