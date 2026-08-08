<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/audit.php';
require_once __DIR__ . '/../helpers/sms_gateway.php';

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

$root = __DIR__ . '/..';

// --- Structural checks -----------------------------------------------------

check('sms_blasts migration exists', is_file($root . '/database/migrations/20260808235900_create_sms_blasts_table.sql'));
check('sms_blasts table exists', db_fetch_one('SHOW TABLES LIKE :t', ['t' => 'sms_blasts']) !== null);

$cols = array_column(db_query('SHOW COLUMNS FROM sms_blasts')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['id', 'zone_id', 'zone_code', 'message', 'recipient_count', 'sent_count', 'failed_count', 'status', 'sent_at', 'sent_by', 'created_by', 'deleted_at'] as $col) {
    check("sms_blasts has $col", in_array($col, $cols, true));
}

foreach (['sms_blast_record', 'sms_blast_latest', 'sms_sent_after_for_phones'] as $fn) {
    check("helper has $fn", function_exists($fn));
}

$sendPhp = file_get_contents($root . '/ajax/sms-gateway/send.php');
check('send.php captures blast_zone', strpos($sendPhp, "blast_zone") !== false);
check('send.php records blast', strpos($sendPhp, 'sms_blast_record(') !== false);
check('send.php guards sms_gateway.manage', strpos($sendPhp, "auth_require_permission('sms_gateway.manage')") !== false);
check('send.php validates CSRF', strpos($sendPhp, 'csrf_require()') !== false);

$page = file_get_contents($root . '/pages/networks/los-subscribers.php');
check('page fetches last blast per zone', strpos($page, 'sms_blast_latest(') !== false);
check('page computes subscriber SMS status', strpos($page, 'subscriberSmsStatus') !== false);
check('page posts blast_zone', strpos($page, 'blast_zone: blastZoneName') !== false);
check('page has last-blast data attr', strpos($page, 'data-last-blast') !== false);
check('page has modal warning element', strpos($page, 'blastLastSent') !== false);
check('page confirms before resend', strpos($page, 'Blast already sent?') !== false);
check('page shows Sent badge', strpos($page, 'text-bg-success') !== false);
check('page shows No SMS badge', strpos($page, 'No SMS') !== false);
check('page SMS empty row spans 10', strpos($page, 'colspan="10"') !== false);

// --- Functional checks (in-transaction) ------------------------------------

db_query('START TRANSACTION');

$zone = 'ZONE-A';
$blastId = sms_blast_record(null, $zone, 'Fiber cut reported', 3, 3, 0);
check('sms_blast_record succeeds', $blastId > 0);

$blast = sms_blast_latest($zone);
check('sms_blast_latest returns blast', $blast !== null && (int) $blast['id'] === $blastId);
check('blast zone_code stored', ($blast['zone_code'] ?? '') === $zone);
check('blast message stored', ($blast['message'] ?? '') === 'Fiber cut reported');
check('blast recipient_count stored', (int) $blast['recipient_count'] === 3);
check('blast sent_count stored', (int) $blast['sent_count'] === 3);
check('blast failed_count stored', (int) $blast['failed_count'] === 0);
check('blast status is sent', ($blast['status'] ?? '') === 'sent');
check('blast sent_by recorded', (int) ($blast['sent_by'] ?? 0) === 1);
check('blast created_by recorded', (int) ($blast['created_by'] ?? 0) === 1);
check('blast sent_at set', ($blast['sent_at'] ?? '') !== '');

$secondId = sms_blast_record(null, $zone, 'Follow-up', 2, 2, 0);
$latest = sms_blast_latest($zone);
check('latest blast wins', $latest !== null && (int) $latest['id'] === $secondId && ($latest['message'] ?? '') === 'Follow-up');

sms_blast_record(null, 'ZONE-B', 'Partial', 3, 2, 1);
check('blast partial status', (sms_blast_latest('ZONE-B')['status'] ?? '') === 'partial');

sms_blast_record(null, 'ZONE-C', 'Failed', 3, 0, 3);
check('blast failed status', (sms_blast_latest('ZONE-C')['status'] ?? '') === 'failed');

check('blast latest null for unknown zone', sms_blast_latest('NOPE') === null);

$phones = ['+639171111111', '+639172222222', '+639173333333'];
$since = '2026-08-08 12:00:00';

db_insert('sms_logs', ['recipient' => '+639171111111', 'message' => 'blast one', 'status' => 'sent', 'created_at' => '2026-08-08 13:00:00']);
db_insert('sms_logs', ['recipient' => '+639171111111', 'message' => 'older one', 'status' => 'sent', 'created_at' => '2026-08-08 11:00:00']);
db_insert('sms_logs', ['recipient' => '+639172222222', 'message' => 'failed one', 'status' => 'failed', 'created_at' => '2026-08-08 13:30:00']);

$map = sms_sent_after_for_phones($phones, $since);
check('sent map includes after-cutoff phone', isset($map['+639171111111']));
check('sent map returns latest send time', ($map['+639171111111'] ?? '') === '2026-08-08 13:00:00');
check('sent map excludes failed sends', !isset($map['+639172222222']));
check('sent map excludes unsent phone', !isset($map['+639173333333']));
check('sent map is empty for no phones', sms_sent_after_for_phones([], $since) === []);
check('sent map ignores unknown phone', sms_sent_after_for_phones(['+639999999999'], $since) === []);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
