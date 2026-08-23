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
require_once 'C:/laragon/www/NoxRadius/helpers/freeradius.php';
require_once 'C:/laragon/www/NoxRadius/helpers/cron_jobs.php';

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

/**
 * Count Auth-Type rows in radcheck for a username (optionally matching value).
 */
function reject_rows(string $username): array
{
    return db_fetch_all(
        'SELECT op, value FROM radcheck WHERE username = :u AND attribute = :a ORDER BY id',
        ['u' => $username, 'a' => 'Auth-Type']
    );
}

db_query('START TRANSACTION');

$today = new DateTimeImmutable('today');
$yesterday = $today->modify('-1 day');
$tomorrow = $today->modify('+1 day');
$lastWeek = $today->modify('-7 days');

$uniq = (string) random_int(100000, 999999);

$makeSub = static function (string $status, string $expiration) use ($uniq): array {
    $planId = (int) (db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'] ?? 0);
    $username = 'expsusp_' . $uniq . '_' . strtolower($status) . '_' . random_int(1000, 9999);

    $id = db_insert('subscribers', audit_add_columns([
        'first_name' => 'Expire',
        'middle_name' => '',
        'last_name' => 'Tester ' . $uniq,
        'suffix' => '',
        'barangay' => 'Test Brgy',
        'city' => 'Test City',
        'province' => 'Test Province',
        'client_type' => 'Residential',
        'plan_id' => $planId,
        'status' => $status,
        'email' => $username . '@example.com',
        'phone' => '09170000000',
        'pppoe_username' => $username,
        'radius_password' => subscriber_generate_pin(),
        'expiration_date' => $expiration,
    ]));

    return ['id' => $id, 'username' => $username, 'status' => $status];
};

// --- Fixtures -------------------------------------------------------------
// A: expired yesterday            -> must be suspended + rejected
// B: expires TODAY 00:00:00       -> day-only compare must catch it
// B2: expires TODAY 23:59:59      -> time component ignored, still caught
// C: expires tomorrow             -> untouched
// D: already suspended, expired   -> untouched by the run
$subA = $makeSub('active', $yesterday->format('Y-m-d') . ' 23:59:59');
$subB = $makeSub('active', $today->format('Y-m-d') . ' 00:00:00');
$subB2 = $makeSub('active', $today->format('Y-m-d') . ' 23:59:59');
$subC = $makeSub('active', $tomorrow->format('Y-m-d') . ' 23:59:59');
$subD = $makeSub('suspended', $lastWeek->format('Y-m-d') . ' 23:59:59');
check('fixtures created', min($subA['id'], $subB['id'], $subB2['id'], $subC['id'], $subD['id']) > 0);

// --- Run the suspension for today ------------------------------------------
$stats = subscriber_suspend_expired($today->format('Y-m-d'));
check('run date echoed back', $stats['today'] === $today->format('Y-m-d'));
// Catchable from fixtures: A, B, B2 (C is not yet expired, D is already suspended).
check('found at least the 3 fixture accounts', $stats['found'] >= 3);
check('accounting adds up', $stats['suspended'] + $stats['skipped_no_username'] === $stats['found']);

$statusOf = static fn (array $sub): string => (string) db_fetch_one(
    'SELECT status FROM subscribers WHERE id = :id',
    ['id' => $sub['id']]
)['status'];

check('A (expired yesterday) is suspended', $statusOf($subA) === 'suspended');
check('B (expires today 00:00) is suspended', $statusOf($subB) === 'suspended');
check('B2 (expires today 23:59) is suspended', $statusOf($subB2) === 'suspended');
check('C (expires tomorrow) stays active', $statusOf($subC) === 'active');
check('D (already suspended) stays suspended', $statusOf($subD) === 'suspended');

$rejectsA = reject_rows($subA['username']);
check('A got exactly one Auth-Type row', count($rejectsA) === 1);
check('A Auth-Type := Reject', ($rejectsA[0]['op'] ?? '') === ':=' && ($rejectsA[0]['value'] ?? '') === 'Reject');
check('B got Auth-Type := Reject', count(reject_rows($subB['username'])) === 1);
check('B2 got Auth-Type := Reject', count(reject_rows($subB2['username'])) === 1);
check('C has no Auth-Type row', count(reject_rows($subC['username'])) === 0);
check('D was not re-processed (still single/no new row)', count(reject_rows($subD['username'])) <= 1);

// --- Renewal path: reactivate A like prepaid_apply_extension does ----------
db_update('subscribers', [
    'status' => 'active',
    'expiration_date' => $tomorrow->modify('+7 days')->format('Y-m-d H:i:s'),
], 'id = :id', ['id' => $subA['id']]);
$freshA = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subA['id']]);
freeradius_sync_subscriber($freshA);
check('renewal resync removes Auth-Type := Reject', count(reject_rows($subA['username'])) === 0);

// --- Sync consistency: re-syncing a suspended account re-adds the block ----
$freshD = db_fetch_one('SELECT * FROM subscribers WHERE id = :id', ['id' => $subD['id']]);
freeradius_sync_subscriber($freshD);
$rejectsD = reject_rows($subD['username']);
check('sync of suspended account pushes Auth-Type := Reject', count($rejectsD) === 1 && $rejectsD[0]['value'] === 'Reject');

// --- freeradius_reject_apply is idempotent ---------------------------------
freeradius_reject_apply($subC['username']);
freeradius_reject_apply($subC['username']);
check('reject apply is idempotent', count(reject_rows($subC['username'])) === 1);

freeradius_reject_clear($subC['username']);
check('reject clear removes the row', count(reject_rows($subC['username'])) === 0);

// --- Cron registration ------------------------------------------------------
$jobs = cron_jobs_list();
check('expire_suspender registered as built-in job', isset($jobs['expire_suspender']));
check('job points to an existing script', isset($jobs['expire_suspender']) && is_file($jobs['expire_suspender']['file']));
check('job runs Daily at 18:00', ($jobs['expire_suspender']['schedule'] ?? '') === 'Daily at 18:00');
$parsed = cron_schedule_parse($jobs['expire_suspender']['schedule'] ?? '');
check('schedule parses to daily 18:00', $parsed !== null && $parsed['type'] === 'daily' && $parsed['time'] === '18:00');

$cronSrc = file_get_contents('C:/laragon/www/NoxRadius/cron/expire_suspender.php');
check('cron script is CLI-only guarded', strpos($cronSrc, "PHP_SAPI !== 'cli'") !== false);
check('cron script calls subscriber_suspend_expired', strpos($cronSrc, 'subscriber_suspend_expired(') !== false);

// --- Manual reactivate hook clears the block --------------------------------
$saveSrc = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/save.php');
check('save.php clears reject when leaving suspended status', strpos($saveSrc, 'freeradius_reject_clear(freeradius_username($new))') !== false);

$quickSrc = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/quick_update.php');
check('quick_update expiration edit clears reject', strpos($quickSrc, 'freeradius_reject_clear(freeradius_username($subscriber))') !== false);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
