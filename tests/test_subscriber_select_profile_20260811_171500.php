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

$migration = file_get_contents($root . '/database/migrations/20260811170000_add_ppp_profile_id_to_subscribers.sql');
check('migration file exists', is_file($root . '/database/migrations/20260811170000_add_ppp_profile_id_to_subscribers.sql'));
check('migration adds ppp_profile_id', strpos($migration, 'ADD COLUMN ppp_profile_id INT UNSIGNED NULL') !== false);
check('migration is guarded', strpos($migration, 'information_schema.columns') !== false);

$columns = array_column(DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM subscribers')->fetchAll(PDO::FETCH_ASSOC), 'Field');
check('db has ppp_profile_id column', in_array('ppp_profile_id', $columns, true));

$page = file_get_contents($root . '/pages/subscribers/view.php');
check('view fetches device profiles for selected NAS', strpos($page, '$deviceProfiles') !== false && strpos($page, 'FROM nas_ppp_profiles') !== false && strpos($page, 'nas_id = :id') !== false);
check('view has Select Profile label', strpos($page, 'Select Profile') !== false);
check('view does not require profile', strpos($page, 'Select Profile <span class="text-danger">*</span>') === false);
check('view has Command to Execute label', strpos($page, 'Command to Execute') !== false);
check('view has readonly command field', strpos($page, 'id="ntw_device_command"') !== false && strpos($page, 'readonly') !== false);
check('view builds ppp secret command', strpos($page, '/ppp/secret/add name="') !== false && strpos($page, 'profile="') !== false);
check('view maps profile id to name', strpos($page, '.data("name")') !== false && strpos($page, 'data-name=') !== false);
check('view has profile select', strpos($page, 'id="ntw_device_profile_id"') !== false);
check('view names field ppp_profile_id', strpos($page, 'name="ppp_profile_id"') !== false);
check('view renders profile options from deviceProfiles', strpos($page, '$deviceProfiles as $p') !== false);
check('view preselects saved profile', strpos($page, "\$s['ppp_profile_id'] ?? 0") !== false);
check('view defaults profile to default', strpos($page, 'name = "default"') !== false && strpos($page, '$defaultProfileId') !== false);
check('js defaults profile to default on nas change', strpos($page, 'String(p.name).toLowerCase() === "default"') !== false);
check('view toggles profile field with NAS', strpos($page, 'ntw_device_profile_field') !== false && strpos($page, '$selectedNasId > 0') !== false);
check('view sets NX_CSRF', strpos($page, 'window.NX_CSRF') !== false);
check('view has loadNasProfiles', strpos($page, 'function loadNasProfiles') !== false);
check('view loads profiles on NAS change', strpos($page, '$("#ntw_device_nas_id").on("change"') !== false);
check('view does not force profile required', strpos($page, '$("#ntw_device_profile_id").prop("required")') === false);
check('view posts to nas_profiles endpoint', strpos($page, 'ajax/subscribers/nas_profiles.php') !== false);

$endpoint = file_get_contents($root . '/ajax/subscribers/nas_profiles.php');
check('endpoint exists', is_file($root . '/ajax/subscribers/nas_profiles.php'));
check('endpoint requires view permission', strpos($endpoint, "auth_require_permission('subscribers.view')") !== false);
check('endpoint requires csrf', strpos($endpoint, 'csrf_require()') !== false);
check('endpoint validates nas exists', strpos($endpoint, 'NAS not found.') !== false);
check('endpoint queries profiles by nas', strpos($endpoint, 'WHERE nas_id = :id AND deleted_at IS NULL') !== false);
check('endpoint returns profiles', strpos($endpoint, "'profiles' => \$profiles") !== false);

$save = file_get_contents($root . '/ajax/subscribers/quick_update.php');
check('save reads ppp_profile_id', strpos($save, "'ppp_profile_id'") !== false);
check('save profile is optional', strpos($save, 'Select a PPP profile for In-Device Secret authentication.') === false);
check('save validates profile belongs to nas', strpos($save, 'Selected PPP profile does not belong to the selected NAS.') !== false);
check('save ties profile to nas in query', strpos($save, "nas_id = :nas_id") !== false);
check('save clears profile for radius field', strpos($save, "\$after['ppp_profile_id'] = \$authField === 'device' ? \$profileId : null;") !== false);
check('save clears profile for ipoe', strpos($save, "\$after['ppp_profile_id'] = null;") !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
