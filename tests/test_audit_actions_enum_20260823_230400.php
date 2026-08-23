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

// --- Migration tracked ------------------------------------------------------
$m = db_fetch_one(
    "SELECT filename FROM migrations WHERE filename = :f",
    ['f' => '20260823230400_extend_audit_actions_enum_run_close_online_offline.sql']
);
check('enum extension migration applied', $m !== null);

// --- Column type carries every action the application writes -----------------
$t = db_fetch_one(
    "SELECT COLUMN_TYPE AS t FROM information_schema.columns
     WHERE table_schema = DATABASE() AND table_name = 'audit_logs' AND column_name = 'action'"
);
$type = strtolower((string) ($t['t'] ?? ''));
foreach (['add', 'update', 'delete', 'approve', 'process', 'remit', 'close', 'tag_subscriber', 'run', 'run_failed', 'online', 'offline'] as $a) {
    check("enum contains '$a'", strpos($type, "'" . $a . "'") !== false);
}

db_query('START TRANSACTION');

// --- Every previously-rejected action now persists ---------------------------
foreach (['close', 'tag_subscriber', 'run', 'run_failed', 'online', 'offline'] as $action) {
    audit_log('cron_jobs', $action, 'Enum verification entry for ' . $action);
    $row = db_fetch_one(
        'SELECT id FROM audit_logs WHERE username = :u AND action = :a ORDER BY id DESC LIMIT 1',
        ['u' => 'admin', 'a' => $action]
    );
    check("audit_log('$action') inserts without truncation", $row !== null);
}

db_query('ROLLBACK');

// --- Source checks: endpoints that write the newer actions -------------------
$runSrc = file_get_contents('C:/laragon/www/NoxRadius/ajax/cron-jobs/run.php');
check('cron run endpoint logs run/run_failed', strpos($runSrc, "? 'run' : 'run_failed'") !== false);

$pingSrc = file_get_contents('C:/laragon/www/NoxRadius/ajax/cron-jobs/ping_check.php');
check('ping check endpoint logs online/offline', strpos($pingSrc, "'online'") !== false && strpos($pingSrc, "'offline'") !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
