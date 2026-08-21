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

check('subscribers.view for admin', auth_can('subscribers.view'));
check('subscribers.manage for admin', auth_can('subscribers.manage'));
check('tickets.create for admin', auth_can('tickets.create'));

$_SESSION['user']['role'] = 'viewer';
check('viewer can view (page access)', auth_can('subscribers.view'));
check('viewer cannot log interactions', !auth_can('subscribers.manage'));
$_SESSION['user']['role'] = 'admin';

db_query('START TRANSACTION');

// --- Table exists and starts empty for our test data ---
$tableRow = db_fetch_one(
    "SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'retention_interactions'"
);
check('retention_interactions table exists', (int) ($tableRow['c'] ?? 0) === 1);

// --- Create a temp suspended subscriber ---
$planId = (int) (db_fetch_one('SELECT id FROM internet_plans WHERE deleted_at IS NULL ORDER BY id LIMIT 1')['id'] ?? 0);
check('at least one plan exists', $planId > 0);

$username = 'retention_test_' . random_int(1000, 9999);
$subId = db_insert('subscribers', audit_add_columns([
    'first_name' => 'Retention',
    'middle_name' => '',
    'last_name' => 'Tester',
    'suffix' => '',
    'barangay' => 'Test Brgy',
    'city' => 'Test City',
    'province' => 'Test Province',
    'client_type' => 'Residential',
    'plan_id' => $planId,
    'status' => 'suspended',
    'email' => 'retention.tester@example.com',
    'phone' => '09171234567',
    'pppoe_username' => $username,
    'radius_password' => subscriber_generate_pin(),
]));
check('temp suspended subscriber created', $subId > 0);

db_update('subscribers', ['updated_by' => 1], 'id = :id', ['id' => $subId]);

// --- Pipeline query returns the suspended subscriber with zero interactions ---
$pipelineZero = db_fetch_one(
    'SELECT COALESCE(ri.interaction_count, 0) AS interaction_count
     FROM subscribers s
     LEFT JOIN (
         SELECT subscriber_id, COUNT(*) AS interaction_count, MAX(created_at) AS last_interaction_at
         FROM retention_interactions
         WHERE deleted_at IS NULL
         GROUP BY subscriber_id
     ) ri ON ri.subscriber_id = s.id
     WHERE s.status = :status AND s.deleted_at IS NULL AND s.id = :id',
    ['status' => 'suspended', 'id' => $subId]
);
check('pipeline lists suspended subscriber', $pipelineZero !== null);
check('new subscriber has 0 interactions', (int) ($pipelineZero['interaction_count'] ?? -1) === 0);

// --- Log three interactions (call, email, text) ---
$types = ['call', 'email', 'text'];
$outcomes = ['no_answer', 'contacted', 'promised_to_pay'];
$ids = [];
foreach ($types as $i => $type) {
    $ids[] = db_insert('retention_interactions', audit_add_columns([
        'subscriber_id' => $subId,
        'interaction_type' => $type,
        'contact_value' => $type === 'email' ? 'retention.tester@example.com' : '09171234567',
        'outcome' => $outcomes[$i],
        'notes' => 'Test interaction #' . ($i + 1),
    ]));
}
check('three interactions inserted', count(array_filter($ids, fn ($v) => $v > 0)) === 3);

$pipelineThree = db_fetch_one(
    'SELECT COALESCE(ri.interaction_count, 0) AS interaction_count, ri.last_interaction_at
     FROM subscribers s
     LEFT JOIN (
         SELECT subscriber_id, COUNT(*) AS interaction_count, MAX(created_at) AS last_interaction_at
         FROM retention_interactions
         WHERE deleted_at IS NULL
         GROUP BY subscriber_id
     ) ri ON ri.subscriber_id = s.id
     WHERE s.id = :id',
    ['id' => $subId]
);
check('interaction count is 3 after logging', (int) ($pipelineThree['interaction_count'] ?? -1) === 3);
check('last_interaction_at is set', ($pipelineThree['last_interaction_at'] ?? '') !== '');

// --- History list query (same as the AJAX endpoint) ---
$list = db_fetch_all(
    'SELECT ri.id, ri.interaction_type, ri.outcome,
            COALESCE(NULLIF(u.full_name, ""), u.username) AS logged_by
     FROM retention_interactions ri
     LEFT JOIN users u ON u.id = ri.created_by
     WHERE ri.subscriber_id = :id AND ri.deleted_at IS NULL
     ORDER BY ri.created_at DESC, ri.id DESC',
    ['id' => $subId]
);
check('history list returns all 3 rows newest first', count($list) === 3 && (int) $list[0]['id'] === $ids[2]);
check('history resolves logged_by user', trim((string) ($list[0]['logged_by'] ?? '')) !== '');

// --- Soft delete one interaction; count must drop to 2 ---
soft_delete('retention_interactions', $ids[0], 'test cleanup');
$pipelineAfterDelete = db_fetch_one(
    'SELECT COALESCE(ri.interaction_count, 0) AS interaction_count
     FROM subscribers s
     LEFT JOIN (
         SELECT subscriber_id, COUNT(*) AS interaction_count
         FROM retention_interactions
         WHERE deleted_at IS NULL
         GROUP BY subscriber_id
     ) ri ON ri.subscriber_id = s.id
     WHERE s.id = :id',
    ['id' => $subId]
);
check('soft-deleted interaction excluded from count', (int) ($pipelineAfterDelete['interaction_count'] ?? -1) === 2);

// --- Active (non-suspended) subscribers are not listed ---
db_update('subscribers', ['status' => 'active'], 'id = :id', ['id' => $subId]);
$pipelineActive = db_fetch_one(
    'SELECT COUNT(*) AS c FROM subscribers WHERE status = :status AND deleted_at IS NULL AND id = :id',
    ['status' => 'suspended', 'id' => $subId]
);
check('active subscriber excluded from pipeline', (int) ($pipelineActive['c'] ?? -1) === 0);
db_update('subscribers', ['status' => 'suspended'], 'id = :id', ['id' => $subId]);

// --- Pull-out ticket creation path (same insert the tickets save endpoint performs) ---
$pullOutId = db_insert('tickets', audit_add_columns([
    'subscriber_id' => $subId,
    'subject' => 'Pull-Out - Retention Tester (' . subscriber_account_id($subId) . ')',
    'description' => 'Subscriber no longer wishes to continue the service.',
    'status' => 'open',
    'priority' => 'high',
    'category' => 'technical',
    'type' => 'repair',
]));
check('pull-out ticket created', $pullOutId > 0);

$pullOutCount = db_fetch_one(
    'SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND subject LIKE :subject',
    ['subject' => 'Pull-Out - %']
);
check('pull-out ticket counted by pipeline stat', (int) ($pullOutCount['c'] ?? 0) >= 1);

// --- Endpoint security source checks ---
$saveSrc = file_get_contents('C:/laragon/www/NoxRadius/ajax/finance/retention_interaction_save.php');
check('save endpoint requires auth', strpos($saveSrc, 'auth_check()') !== false);
check('save endpoint requires subscribers.manage', strpos($saveSrc, "auth_can('subscribers.manage')") !== false);
check('save endpoint requires csrf', strpos($saveSrc, 'csrf_require()') !== false);
check('save endpoint trims inputs', strpos($saveSrc, 'trim_inputs($_POST)') !== false);
check('save endpoint validates type whitelist', strpos($saveSrc, "in_array(\$type, \$validTypes, true)") !== false);
check('save endpoint validates outcome whitelist', strpos($saveSrc, "in_array(\$outcome, \$validOutcomes, true)") !== false);
check('save endpoint writes audit log', preg_match("/audit_log\(\s*'retention'/", $saveSrc) === 1);

$listSrc = file_get_contents('C:/laragon/www/NoxRadius/ajax/finance/retention_interactions_list.php');
check('list endpoint requires auth', strpos($listSrc, 'auth_check()') !== false);
check('list endpoint requires subscribers.view', strpos($listSrc, "auth_can('subscribers.view')") !== false);
check('list endpoint excludes soft-deleted rows', strpos($listSrc, 'deleted_at IS NULL') !== false);

$pageSrc = file_get_contents('C:/laragon/www/NoxRadius/pages/finance/retention-pipeline.php');
check('page requires permission at top', strpos($pageSrc, "auth_require_permission('subscribers.view')") !== false);
check('page escapes output', strpos($pageSrc, 'htmlspecialchars(') !== false);
check('page has row number column', preg_match('/<th>#<\/th>/', $pageSrc) === 1);
check('sidebar has retention-pipeline entry', strpos(
    file_get_contents('C:/laragon/www/NoxRadius/templates/partials/sidebar.php'),
    "'page' => 'retention-pipeline'"
) !== false);

db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
