<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';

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

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

check('nas page exists', is_file($root . '/pages/networks/nas.php'));

$page = file_get_contents($root . '/pages/networks/nas.php');
check('nas guarded by permission', strpos($page, "auth_require_permission('networks.view')") !== false);
check('nas has # column', strpos($page, '>#</th>') !== false);
check('nas has Add NAS button', strpos($page, 'Add NAS') !== false);
check('nas has nasTable', strpos($page, 'id="nasTable"') !== false);
check('nas has nasname field', strpos($page, 'id="nasname"') !== false);
check('nas has secret field', strpos($page, 'id="secret"') !== false);
check('nas has toggle secret', strpos($page, 'toggleSecret') !== false);
check('nas has type select', strpos($page, 'id="type"') !== false);
check('nas has shortname field', strpos($page, 'id="shortname"') !== false);
check('nas has ports field', strpos($page, 'id="ports"') !== false);
check('nas has server field', strpos($page, 'id="server"') !== false);
check('nas has community field', strpos($page, 'id="community"') !== false);
check('nas has description field', strpos($page, 'id="description"') !== false);
check('nas calls initCrud', strpos($page, "initCrud('nas')") !== false);
check('nas no longer placeholder', strpos($page, 'templates/placeholder.php') === false);

$save = file_get_contents($root . '/ajax/networks/save_nas.php');
check('save requires permission', strpos($save, "auth_require_permission('networks.manage')") !== false);
check('save requires csrf', strpos($save, 'csrf_require()') !== false);
check('save validates nasname', strpos($save, 'NAS name is required') !== false);
check('save validates secret', strpos($save, 'Shared secret is required') !== false);
check('save logs audit', strpos($save, 'audit_log(') !== false);

$delete = file_get_contents($root . '/ajax/networks/delete_nas.php');
check('delete requires permission', strpos($delete, "auth_require_permission('networks.manage')") !== false);
check('delete requires csrf', strpos($delete, 'csrf_require()') !== false);
check('delete logs audit', strpos($delete, 'audit_log(') !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js has initNas', strpos($crud, 'CRUD.initNas') !== false);
check('crud.js toggles secret', strpos($crud, 'toggleSecret') !== false);
check('crud.js posts to save_nas', strpos($crud, 'save_nas.php') !== false);
check('crud.js posts to delete_nas', strpos($crud, 'delete_nas.php') !== false);

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar gates NAS by permission', strpos($sidebar, "'page' => 'nas'") !== false && strpos($sidebar, "'permission' => 'networks.view'") !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
