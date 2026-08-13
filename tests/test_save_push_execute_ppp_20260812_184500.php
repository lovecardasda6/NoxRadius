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

$viewContent = file_get_contents($root . '/pages/subscribers/view.php');

check('view removed btnExecutePppCommand button', strpos($viewContent, 'id="btnExecutePppCommand"') === false);
check('view has networkSavePushBtn button', strpos($viewContent, 'id="networkSavePushBtn"') !== false);
check('view has networkSavePushLabel span', strpos($viewContent, 'id="networkSavePushLabel"') !== false);
check('view button default label is Save Network Details & Push', strpos($viewContent, '<span id="networkSavePushLabel">Save Network Details &amp; Push</span>') !== false);

check('view command preview is a wrapping textarea', strpos($viewContent, '<textarea class="form-control font-monospace text-danger" id="ntw_device_command"') !== false);
check('view JS auto-sizes command textarea', strpos($viewContent, 'cmdEl.height(Math.min(cmdEl[0].scrollHeight, 240));') !== false);
check('view loads previous pppoe username into JS', strpos($viewContent, 'var previousPppoeUsername = ') !== false);
check('view short rename command uses previous username', strpos($viewContent, '/ppp secret set [find name="\' + old + \'"] name="\' + u + \'"') !== false);

// 2. Dynamic label toggling in syncAuthField
check('view syncAuthField toggles extended label for device', strpos($viewContent, '"Save Network Details & Push & Execute PPP Command"') !== false);
check('view syncAuthField toggles short label for radius', strpos($viewContent, '$("#networkSavePushLabel").text(isDevice ?') !== false);
check('view syncAuthField colors button btn-warning for device', strpos($viewContent, '$("#networkSavePushBtn").toggleClass("btn-warning", isDevice).toggleClass("btn-primary", !isDevice);') !== false);
check('view syncAuthFields resets label for ipoe', strpos($viewContent, '$("#networkSavePushLabel").text("Save Network Details & Push");') !== false);
check('view syncAuthFields resets button to btn-primary for ipoe', strpos($viewContent, '$("#networkSavePushBtn").removeClass("btn-warning").addClass("btn-primary");') !== false);

// 3. Combined save + push + execute flow
check('view JS has runSavePushExecute handler', strpos($viewContent, 'function runSavePushExecute()') !== false);
check('view JS combined flow posts to quick_update.php', substr_count($viewContent, '../../ajax/subscribers/quick_update.php') >= 2);
check('view JS combined flow posts to radius_push.php', strpos($viewContent, '"../../ajax/subscribers/radius_push.php"') !== false);
check('view JS combined flow posts to execute_ppp.php', strpos($viewContent, '"../../ajax/subscribers/execute_ppp.php"') !== false);
check('view JS sends previous_pppoe_username to push/execute', strpos($viewContent, 'previous_pppoe_username=') !== false && strpos($viewContent, 'res.previous_pppoe_username') !== false);
check('view JS records previous pppoe username in terminal', strpos($viewContent, '[RENAME] Previous PPPoE Username:') !== false);
check('view JS records new pppoe username in terminal', strpos($viewContent, '[RENAME] New PPPoE Username:') !== false);
check('view JS flags rename when username changes', strpos($viewContent, 'Username changed from') !== false);
check('view removed runPppCommandExecution', strpos($viewContent, 'function runPppCommandExecution()') === false);
check('view removed pppRunMode tracking', strpos($viewContent, 'pppRunMode') === false);
check('view re-run button calls runSavePushExecute', strpos($viewContent, '$("#btnReExecutePpp").on("click", function () {') !== false);

// 4. networkSavePushBtn branches to combined flow for In-Device Secret
check('view JS save push button branches on device', strpos($viewContent, 'if ($("#ntw_auth_type").val() === "pppoe" && $("#ntw_auth_field").val() === "device") {') !== false);
check('view JS save push button calls runSavePushExecute', strpos($viewContent, 'runSavePushExecute();') !== false);

// 5. Backend endpoints referenced exist
check('radius_push.php endpoint file exists', is_file($root . '/ajax/subscribers/radius_push.php'));
check('execute_ppp.php endpoint file exists', is_file($root . '/ajax/subscribers/execute_ppp.php'));

// 6. Syntax sanity: braces roughly balanced in the script block
$start = strpos($viewContent, '$(function () {');
$end = strrpos($viewContent, '});');
if ($start !== false && $end !== false && $end > $start) {
    $script = substr($viewContent, $start, ($end - $start) + 3);
    $open = substr_count($script, '{');
    $close = substr_count($script, '}');
    check('script block braces balanced', $open === $close);
} else {
    check('script block braces balanced', false);
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
