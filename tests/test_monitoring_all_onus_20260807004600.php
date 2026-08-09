<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin', 'permissions' => ['*']];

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

// --- page renders and includes per-OLT ONU tables ---
ob_start();
include 'C:/laragon/www/NoxRadius/pages/main/monitoring.php';
$html = ob_get_clean();
$src = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');

check('page renders', strlen($html) > 1000);
check('page has Poll All OLTs button', strpos($html, 'id="pollAllBtn"') !== false);
check('page has per-OLT table class', strpos($html, 'olt-onu-table') !== false);
check('page has ONU stat columns', strpos($html, '>Last Regist</th>') !== false && strpos($html, '>Last Deregist</th>') !== false && strpos($html, '>Deregist Reason</th>') !== false);
check('page has stat tiles', strpos($html, 'stat-tile') !== false);
check('page has OLT summary badges', strpos($html, 'online') !== false && strpos($html, 'alerts') !== false);
check('page has subscriber column', strpos($html, '>Subscriber</th>') !== false);
check('page has Unregistered tile', strpos($html, 'Unregistered ONUs') !== false);
check('page has unregistered badge style', strpos($src, 'bg-unregistered') !== false);
check('page has no map modal', strpos($html, 'id="mapModal"') === false);
check('page has ONU monitor tabs', strpos($html, 'id="monitorTabs"') !== false);
check('page has Authorized tab', strpos($html, 'data-tab="authorized"') !== false);
check('page wires Unauthorized tab', strpos($src, 'id="tabUnauthorizedBtn"') !== false && strpos($src, 'data-tab="unauthorized"') !== false);
check('page has no All ONUs tab', strpos($html, 'data-tab="all"') === false);
check('page has no Active tab', strpos($html, 'data-tab="active"') === false);
check('onu rows carry mapped attribute', strpos($src, 'data-mapped="') !== false);
check('authorized rows get View button', strpos($html, 'btn-view-onu') !== false);
check('View button links to onu-info', strpos($html, 'onu-info.php?olt_id=') !== false);

// --- source-level guards ---
check('page has Map button linking to onu-info', strpos($src, 'btn-map-onu') !== false && strpos($src, 'onu-info.php?olt_id=') !== false);
check('page keeps monitoring permission guard', strpos($src, "auth_require_permission('networks.view')") !== false);
check('page renders ONU rows', strpos($src, 'olt_state_label') !== false && strpos($src, 'foreach ($onus as $onu)') !== false);
check('page wires poll all endpoint', strpos($src, 'olt_poll_all.php') !== false);
check('page wires per-OLT poll endpoint', strpos($src, 'olt_poll.php') !== false);
check('page joins subscriber_onu for mapping', strpos($src, 'subscriber_onu') !== false && strpos($src, 'subscriber_full_name') !== false);
check('page gates mapping on subscribers.manage', strpos($src, "auth_can('subscribers.manage')") !== false);
check('page sends ont_serial on mapping rows', strpos($src, 'data-ont-serial') !== false);
check('page filters tables by authorized tab', strpos($src, 'applyMonitorTab') !== false && strpos($src, 'tab === "authorized"') !== false && strpos($src, 'sectionAuthorized') !== false);
check('page filters tables by unauthorized tab', strpos($src, 'sectionUnauthorized') !== false && strpos($src, 'tab === "authorized"') !== false);

// --- row numbering column present (DataTables client-side) ---
check('onu table row-number init present', strpos($html, "api.column(0, { order: \"applied\" }).nodes()") !== false);

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
