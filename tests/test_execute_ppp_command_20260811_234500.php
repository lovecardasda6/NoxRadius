<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/mikrotik.php';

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

// 1. Check frontend view setup in pages/subscribers/view.php
$viewContent = file_get_contents($root . '/pages/subscribers/view.php');
check('view has btnExecutePppCommand button', strpos($viewContent, 'id="btnExecutePppCommand"') !== false);
check('view button text is Execute PPP Command', strpos($viewContent, 'Execute PPP Command') !== false);
check('view conditions button visibility on auth_field device', strpos($viewContent, "(\$s['auth_field'] ?? 'radius') === 'device'") !== false);
check('view JS syncAuthField toggles btnExecutePppCommand', strpos($viewContent, '$("#btnExecutePppCommand").toggleClass("d-none", !isDevice);') !== false);
check('view JS syncAuthFields hides btnExecutePppCommand for ipoe', strpos($viewContent, '$("#btnExecutePppCommand").addClass("d-none");') !== false);
check('view has executePppModal element', strpos($viewContent, 'id="executePppModal"') !== false);
check('view has pppTerminalOutput element', strpos($viewContent, 'id="pppTerminalOutput"') !== false);
check('view JS has runPppCommandExecution handler', strpos($viewContent, 'function runPppCommandExecution()') !== false);
check('view JS modal handler posts to execute_ppp.php', strpos($viewContent, '../../ajax/subscribers/execute_ppp.php') !== false);

// 2. Check backend AJAX script ajax/subscribers/execute_ppp.php
check('execute_ppp.php endpoint file exists', is_file($root . '/ajax/subscribers/execute_ppp.php'));
$execContent = file_get_contents($root . '/ajax/subscribers/execute_ppp.php');
check('execute_ppp requires manage permission', strpos($execContent, "auth_require_permission('subscribers.manage')") !== false);
check('execute_ppp exempt from csrf', strpos($execContent, 'csrf_require();') === false);
check('execute_ppp includes mikrotik helper', strpos($execContent, 'helpers/mikrotik.php') !== false);
check('execute_ppp validates auth_field is device', strpos($execContent, "'device'") !== false);
check('execute_ppp checks device_nas_id', strpos($execContent, 'device_nas_id') !== false);
check('execute_ppp builds ppp secret command', strpos($execContent, 'mikrotik_ppp_secret_command') !== false);
check('execute_ppp calls mikrotik_execute', strpos($execContent, 'mikrotik_execute($nas, $deviceCommand)') !== false);
check('execute_ppp audits execution', strpos($execContent, "audit_log('subscribers', 'update', 'Executed PPP command on NAS") !== false || strpos($execContent, "audit_log") !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
