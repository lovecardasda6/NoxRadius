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

$migration = file_get_contents($root . '/database/migrations/20260811130000_add_login_credentials_to_nas.sql');
check('migration adds login_protocol', strpos($migration, "ADD COLUMN login_protocol VARCHAR(20) NULL") !== false);
check('migration adds login_username', strpos($migration, "ADD COLUMN login_username VARCHAR(128) NULL") !== false);
check('migration adds login_password', strpos($migration, "ADD COLUMN login_password VARCHAR(255) NULL") !== false);
check('migration is guarded', strpos($migration, 'information_schema.columns') !== false);

$columns = DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM nas')->fetchAll(PDO::FETCH_ASSOC);
$colNames = array_column($columns, 'Field');
check('db has login_protocol column', in_array('login_protocol', $colNames, true));
check('db has login_username column', in_array('login_username', $colNames, true));
check('db has login_password column', in_array('login_password', $colNames, true));

$page = file_get_contents($root . '/pages/networks/nas.php');
check('page selects login fields', strpos($page, 'login_protocol, login_username, login_password') !== false);
check('page has Login Protocol column', strpos($page, '<th>Login Protocol</th>') !== false);
check('page has Login Username column', strpos($page, '<th>Login Username</th>') !== false);
check('page has Login Password column', strpos($page, '<th>Login Password</th>') !== false);
check('page masks login password', strpos($page, '••••••') !== false);
check('page has protocol select', strpos($page, 'id="login_protocol"') !== false);
check('page renders protocol options from list', strpos($page, '$loginProtocols as $lp') !== false && strpos($page, "['snmp', 'ssh', 'telnet', 'api']") !== false);
check('page has username field', strpos($page, 'id="login_username"') !== false);
check('page has password field', strpos($page, 'id="login_password"') !== false);
check('page has password toggle', strpos($page, 'toggleLoginPassword') !== false);
check('page has login data attributes', strpos($page, 'data-login-protocol') !== false && strpos($page, 'data-login-username') !== false && strpos($page, 'data-login-password') !== false);
check('page has Login Credentials section', strpos($page, 'Login Credentials') !== false);

$save = file_get_contents($root . '/ajax/networks/save_nas.php');
check('save allows only snmp/ssh/telnet/api', strpos($save, "['snmp', 'ssh', 'telnet', 'api']") !== false);
check('save persists login_protocol', strpos($save, "'login_protocol'") !== false);
check('save persists login_username', strpos($save, "'login_username'") !== false);
check('save persists login_password', strpos($save, "'login_password'") !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud toggles login password', strpos($crud, 'toggleLoginPassword') !== false);
check('crud loads login protocol on edit', strpos($crud, '$("#login_protocol").val(row.data("login-protocol")') !== false);
check('crud loads login username on edit', strpos($crud, '$("#login_username").val(row.data("login-username"))') !== false);
check('crud loads login password on edit', strpos($crud, '$("#login_password").val(row.data("login-password"))') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
