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

$view = $root . '/pages/networks/nas-view.php';
check('nas view page exists', is_file($view));

$page = file_get_contents($view);
check('view guarded by permission', strpos($page, "auth_require_permission('networks.view')") !== false);
check('view fetches nas by id', strpos($page, 'WHERE id = :id AND deleted_at IS NULL') !== false);
check('view redirects when missing', strpos($page, "header('Location: nas.php')") !== false);
check('view has NAS Details card', strpos($page, 'NAS Details') !== false);
check('view shows nasname', strpos($page, "'nasname'") !== false);
check('view shows shared secret', strpos($page, "'secret'") !== false);
check('view has Login Credentials card', strpos($page, 'Login Credentials') !== false);
check('view shows login protocol', strpos($page, "'login_protocol'") !== false);
check('view shows login username', strpos($page, "'login_username'") !== false);
check('view masks password', strpos($page, '••••••') !== false);
check('view toggles password', strpos($page, 'toggleViewLoginPassword') !== false);
check('view includes sidebar', strpos($page, 'partials/sidebar.php') !== false);
check('view has back to NAS', strpos($page, 'Back to NAS') !== false);
check('view has edit button for managers', strpos($page, 'Edit') !== false);

$nasPage = file_get_contents($root . '/pages/networks/nas.php');
check('nas list has view eye button', strpos($nasPage, 'nas-view.php?id=') !== false);
check('nas list opens view in new page', strpos($nasPage, 'target="_blank"') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
