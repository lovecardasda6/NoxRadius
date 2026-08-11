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

check('create migration file exists', is_file($root . '/database/migrations/20260811150000_create_nas_ppp_profiles.sql'));
check('drop migration file exists', is_file($root . '/database/migrations/20260811160000_drop_nas_ppp_profile_extra_fields.sql'));
$dropMigration = file_get_contents($root . '/database/migrations/20260811160000_drop_nas_ppp_profile_extra_fields.sql');
check('drop migration marked destructive', strpos($dropMigration, 'Destructive: YES') !== false);

$columns = array_column(DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM nas_ppp_profiles')->fetchAll(PDO::FETCH_ASSOC), 'Field');
foreach (['id', 'nas_id', 'name', 'created_by', 'updated_by', 'created_at', 'updated_at', 'deleted_by', 'deleted_at', 'deleted_remarks'] as $col) {
    check("db has nas_ppp_profiles.$col column", in_array($col, $columns, true));
}
foreach (['local_address', 'remote_address', 'dns_server', 'only_one', 'rate_limit', 'protocol', 'use_compression', 'use_encryption', 'use_mpls', 'use_vjcomp', 'use_upnp', 'bridge', 'session_timeout', 'idle_timeout', 'queue_type', 'insert_queue_before', 'on_up', 'on_down'] as $col) {
    check("db dropped nas_ppp_profiles.$col column", !in_array($col, $columns, true));
}

$view = file_get_contents($root . '/pages/networks/nas-view.php');
check('view has PPP Profiles card', strpos($view, 'PPP Profiles') !== false);
check('view has profiles table', strpos($view, 'id="nasPppProfilesTable"') !== false);
check('view has Add Profile button', strpos($view, 'id="addPppProfileBtn"') !== false);
check('view fetches profiles for nas', strpos($view, 'FROM nas_ppp_profiles') !== false && strpos($view, 'nas_id = :id') !== false);
check('view selects only name', strpos($view, 'SELECT id, name') !== false);
check('view has profile modal', strpos($view, 'id="pppProfileModal"') !== false);
check('view modal has name field', strpos($view, 'id="ppp_name"') !== false);
check('view modal has no tabs', strpos($view, 'pppTabGeneral') === false);
check('view modal has no extra fields', strpos($view, 'ppp_local_address') === false && strpos($view, 'ppp_on_up') === false);
check('view table has no extra columns', strpos($view, 'Remote Address</th>') === false && strpos($view, 'Rate Limit</th>') === false);
check('view row has no extra data attributes', strpos($view, 'data-rate-limit=') === false && strpos($view, 'data-on-up=') === false);
check('view includes crud.js', strpos($view, '../../assets/js/crud.js') !== false);
check('view calls initNasProfiles', strpos($view, "initCrud('nasProfiles')") !== false);
check('view sets NX_CSRF', strpos($view, 'window.NX_CSRF') !== false);

$save = file_get_contents($root . '/ajax/networks/ppp_profile_save.php');
check('save requires manage permission', strpos($save, "auth_require_permission('networks.manage')") !== false);
check('save validates nas id', strpos($save, 'Invalid NAS.') !== false && strpos($save, 'NAS not found.') !== false);
check('save requires name', strpos($save, 'Profile name is required.') !== false);
check('save limits name length', strpos($save, 'Profile name must not exceed 64 characters.') !== false);
check('save persists only name', strpos($save, "'nas_id' => \$nasId, 'name' => \$name") !== false);
check('save has no enum validation', strpos($save, "'default', 'no', 'yes'") === false && strpos($save, "'any', 'ppp', 'pptp'") === false);
check('save checks profile belongs to nas', strpos($save, 'Profile does not belong to this NAS.') !== false);
check('save writes audit log', strpos($save, "audit_log('nas_profile', 'add'") !== false);

$del = file_get_contents($root . '/ajax/networks/ppp_profile_delete.php');
check('delete soft-deletes', strpos($del, 'deleted_at') !== false && strpos($del, 'soft_delete') !== false);
check('delete writes audit log', strpos($del, "audit_log('nas_profile', 'delete'") !== false);

$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud has initNasProfiles', strpos($crud, 'CRUD.initNasProfiles') !== false);
check('crud inits profile table', strpos($crud, 'CRUD.initTable("#nasPppProfilesTable")') !== false);
check('crud opens add modal', strpos($crud, '#addPppProfileBtn') !== false);
check('crud edits profile name only', strpos($crud, '$("#ppp_name").val(row.data("name"))') !== false);
check('crud has no extra field loads', strpos($crud, '$("#ppp_local_address")') === false && strpos($crud, '$("#ppp_on_up")') === false);
check('crud posts to save endpoint', strpos($crud, 'ppp_profile_save.php') !== false);
check('crud confirms delete', strpos($crud, 'ppp_profile_delete.php') !== false && strpos($crud, 'CRUD.confirmDelete("Delete PPP profile') !== false);

$db = DatabaseFactory::get_db_connection();
$nasId = (int) $db->query('SELECT id FROM nas WHERE deleted_at IS NULL ORDER BY id LIMIT 1')->fetchColumn();
if ($nasId > 0) {
    $db->beginTransaction();
    try {
        $stmt = $db->prepare('INSERT INTO nas_ppp_profiles (nas_id, name) VALUES (:nas_id, :name)');
        $stmt->execute(['nas_id' => $nasId, 'name' => '__TEST_PROFILE__']);
        $profileId = (int) $db->lastInsertId();
        check('round-trip insert works', $profileId > 0);
        $row = $db->query('SELECT * FROM nas_ppp_profiles WHERE id = ' . $profileId)->fetch(PDO::FETCH_ASSOC);
        check('round-trip reads name', $row !== false && $row['name'] === '__TEST_PROFILE__');
        $db->prepare('UPDATE nas_ppp_profiles SET deleted_at = NOW(), deleted_by = 1, deleted_remarks = "test cleanup" WHERE id = :id')->execute(['id' => $profileId]);
        check('round-trip soft-delete works', (int) $db->query('SELECT COUNT(*) FROM nas_ppp_profiles WHERE id = ' . $profileId . ' AND deleted_at IS NOT NULL')->fetchColumn() === 1);
        $db->prepare('DELETE FROM nas_ppp_profiles WHERE id = :id')->execute(['id' => $profileId]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        check('round-trip had no exceptions', false);
    }
} else {
    check('round-trip skipped (no NAS rows)', true);
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
