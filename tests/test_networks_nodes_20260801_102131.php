<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';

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

check('networks.view for admin', auth_can('networks.view'));
check('networks.manage for admin', auth_can('networks.manage'));

$_SESSION['user']['role'] = 'staff';
check('networks.view for staff', auth_can('networks.view'));
check('networks.manage for staff', auth_can('networks.manage'));

$_SESSION['user']['role'] = 'viewer';
check('networks.view for viewer', auth_can('networks.view'));
check('networks.manage denied for viewer', !auth_can('networks.manage'));

$_SESSION['user']['role'] = 'admin';

db_query('START TRANSACTION');

$baseCount = db_fetch_one('SELECT COUNT(*) AS c FROM nodes')['c'];

$id1 = db_insert('nodes', [
    'parent_id' => null,
    'name' => 'Core Switch A',
    'type' => 'Switch',
    'ports' => 24,
    'latitude' => 14.5995124,
    'longitude' => 120.9842224,
    'coverage_m' => 500.50,
    'line_color' => '#2563eb',
    'is_active' => 1,
    'note' => 'Root node',
]);
check('node insert ok', (int) $id1 > 0);

$id2 = db_insert('nodes', [
    'parent_id' => $id1,
    'name' => 'OLT Main',
    'type' => 'OLT',
    'ports' => null,
    'latitude' => null,
    'longitude' => null,
    'coverage_m' => null,
    'line_color' => '#16a34a',
    'is_active' => 0,
    'note' => '',
]);
check('child node insert ok', (int) $id2 > 0);

$child = db_fetch_one('SELECT * FROM nodes WHERE id = :id', ['id' => $id2]);
check('child parent_id set', (int) $child['parent_id'] === (int) $id1);

audit_log('nodes', 'add', 'Added node Core Switch A', null, audit_encode(db_fetch_one('SELECT * FROM nodes WHERE id = :id', ['id' => $id1])));
$log = db_fetch_one('SELECT * FROM audit_logs WHERE module = "nodes" AND description LIKE "%Core Switch A%" ORDER BY id DESC LIMIT 1');
check('audit node add logged', $log !== null);
check('audit action add', $log['action'] === 'add');
check('audit user', $log['username'] === 'admin');

db_update('nodes', ['coverage_m' => 750.25], 'id = :id', ['id' => $id1]);
$before = db_fetch_one('SELECT * FROM nodes WHERE id = :id', ['id' => $id1]);
audit_log('nodes', 'update', 'Updated node Core Switch A', audit_encode($before), audit_encode(['coverage_m' => 750.25]));
$upd = db_fetch_one('SELECT * FROM audit_logs WHERE module = "nodes" AND action = "update" ORDER BY id DESC LIMIT 1');
check('audit node update logged', $upd !== null);

$delRec = db_fetch_one('SELECT * FROM nodes WHERE id = :id', ['id' => $id2]);
db_delete('nodes', 'id = :id', ['id' => $id2]);
audit_log('nodes', 'delete', 'Deleted node OLT Main', audit_encode($delRec), null);
db_delete('nodes', 'id = :id', ['id' => $id1]);
$del = db_fetch_one('SELECT * FROM audit_logs WHERE module = "nodes" AND action = "delete" ORDER BY id DESC LIMIT 1');
check('audit node delete logged', $del !== null);

$count = db_fetch_one('SELECT COUNT(*) AS c FROM nodes')['c'];
check('nodes cleaned up', (int) $count === (int) $baseCount);

$page = file_get_contents('C:/laragon/www/NoxRadius/pages/networks/nodes.php');
check('page has auth_require_permission', strpos($page, "auth_require_permission('networks.view')") !== false);
check('page has # column', strpos($page, '>#</th>') !== false);
check('page has Add Node button', strpos($page, 'Add Node') !== false);
check('page has parent search input', strpos($page, 'id="parent_search"') !== false);
check('page has parent hidden id', strpos($page, 'id="parent_id" name="parent_id"') !== false);
check('page has parent datalist', strpos($page, 'id="parentDatalist"') !== false);
check('page uses list="parentDatalist"', strpos($page, 'list="parentDatalist"') !== false);
check('page has parent clear link', strpos($page, 'clearParent') !== false);
check('page has autocomplete-wrap', strpos($page, 'autocomplete-wrap') !== false);
check('page has type select', strpos($page, 'id="type"') !== false);
check('page has ports field', strpos($page, 'id="ports"') !== false);
check('page has lat/lng fields', strpos($page, 'id="latitude"') !== false && strpos($page, 'id="longitude"') !== false);
check('page has coverage field', strpos($page, 'id="coverage_m"') !== false);
check('page has line color field', strpos($page, 'id="line_color"') !== false);
check('page has is_active switch', strpos($page, 'id="is_active"') !== false);
check('page has note field', strpos($page, 'id="note"') !== false);
check('page has auto locate button', strpos($page, 'btnAutoLocate') !== false);
check('page has color swatch css class', strpos($page, 'color-swatch') !== false);
check('page calls initCrud nodes', strpos($page, "initCrud('nodes')") !== false);

$save = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/save.php');
check('save requires permission', strpos($save, "auth_require_permission('networks.manage')") !== false);
check('save requires csrf', strpos($save, 'csrf_require()') !== false);
check('save validates line color', strpos($save, 'preg_match') !== false);
check('save logs audit', strpos($save, 'audit_log(') !== false);
check('save prevents self parent', strpos($save, 'cannot be its own parent') !== false);

$delete = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/delete.php');
check('delete requires permission', strpos($delete, "auth_require_permission('networks.manage')") !== false);
check('delete requires csrf', strpos($delete, 'csrf_require()') !== false);
check('delete logs audit', strpos($delete, 'audit_log(') !== false);

$crud = file_get_contents('C:/laragon/www/NoxRadius/assets/js/crud.js');
check('crud.js has initNodes', strpos($crud, 'CRUD.initNodes') !== false);
check('crud.js has geolocation', strpos($crud, 'navigator.geolocation') !== false);
check('crud.js syncs color hex', strpos($crud, 'syncColorHex') !== false);
check('crud.js has escHtml helper', strpos($crud, 'CRUD.escHtml') !== false);
check('crud.js searches parent via ajax', strpos($crud, 'search_nodes.php') !== false);
check('crud.js populates datalist', strpos($crud, 'parentDatalist') !== false);
check('crud.js maps name to id', strpos($crud, 'parentMap') !== false);
check('crud.js resolves on change', strpos($crud, 'resolveParent') !== false);

$search = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/search_nodes.php');
check('search endpoint requires networks.view', strpos($search, "auth_can('networks.view')") !== false);
check('search endpoint returns json', strpos($search, 'application/json') !== false);
check('search endpoint filters by term', strpos($search, 'LIKE :term') !== false);

$css = file_get_contents('C:/laragon/www/NoxRadius/assets/css/dashboard.css');
check('css has color-swatch', strpos($css, '.color-swatch') !== false);
check('css has autocomplete-wrap', strpos($css, '.autocomplete-wrap') !== false);

$sidebar = file_get_contents('C:/laragon/www/NoxRadius/templates/partials/sidebar.php');
check('sidebar gates nodes by permission', strpos($sidebar, "'page' => 'nodes'") !== false && strpos($sidebar, "'permission' => 'networks.view'") !== false);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
