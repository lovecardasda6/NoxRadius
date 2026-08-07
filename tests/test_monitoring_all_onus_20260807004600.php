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

// --- page renders and includes All ONUs table ---
ob_start();
include 'C:/laragon/www/NoxRadius/pages/main/monitoring.php';
$html = ob_get_clean();

check('page renders', strlen($html) > 1000);
check('page has All ONUs card', strpos($html, 'All ONUs') !== false);
check('page has allOnusTable', strpos($html, 'id="allOnusTable"') !== false);
check('page has ONU stat columns', strpos($html, '>Last Seen</th>') !== false && strpos($html, '>Last Change</th>') !== false);
check('page keeps alarms card', strpos($html, 'OLT Alarms') !== false && strpos($html, 'id="monitorTable"') !== false);

// --- source-level guards ---
$src = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('page keeps monitoring permission guard', strpos($src, "auth_require_permission('networks.view')") !== false);
check('all ONU rows rendered', strpos($src, 'olt_state_label') !== false && strpos($src, '$onus as $onu') !== false);

// --- row numbering column present for both tables (DataTables client-side) ---
check('onu table row-number init present', strpos($html, "onuTable.column(0, { search: \"applied\", order: \"applied\" })") !== false);

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);