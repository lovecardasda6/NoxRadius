<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/validation.php';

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

check('migration file exists', glob($root . '/database/migrations/20260801091651_create_users_table.sql') !== []);
check('migration.php exists', is_file($root . '/migration.php'));
check('seeder.php exists', is_file($root . '/seeder.php'));
check('login.php exists', is_file($root . '/login.php'));
check('logout.php exists', is_file($root . '/logout.php'));
check('dashboard.php exists', is_file($root . '/dashboard.php'));

check('users table exists', count(db_fetch_all('SHOW TABLES LIKE "users"')) === 1);
check('admin user seeded', db_fetch_one('SELECT id FROM users WHERE username = :u', ['u' => 'admin']) !== null);
check('admin password verifies', password_verify('admin123', db_fetch_one('SELECT password_hash FROM users WHERE username = :u', ['u' => 'admin'])['password_hash']));

$login = file_get_contents($root . '/login.php');
check('login has CSRF field', strpos($login, 'csrf_field()') !== false);
check('login uses password_verify', strpos($login, 'password_verify') !== false);
check('login trims inputs', strpos($login, 'trim_inputs') !== false);
check('login uses session_regenerate_id', strpos($login, 'session_regenerate_id') !== false);
check('login redirects logged-in users', strpos($login, 'auth_check()') !== false);

$dash = file_get_contents($root . '/dashboard.php');
check('dashboard has auth_require', strpos($dash, 'auth_require()') !== false);
check('dashboard has # column header', strpos($dash, '>#</th>') !== false);
check('dashboard has online table', strpos($dash, 'onlineTable') !== false);
check('dashboard includes sidebar partial', strpos($dash, 'partials/sidebar.php') !== false);
check('dashboard includes topbar partial', strpos($dash, 'partials/topbar.php') !== false);
check('dashboard has auth chart canvas', strpos($dash, 'chartAuth') !== false);
check('dashboard has auth chart card', strpos($dash, 'Authentication Sessions per Day') !== false);
check('dashboard queries radpostauth', strpos($dash, 'FROM radpostauth') !== false);
check('dashboard counts Access-Accept only', strpos($dash, 'Access-Accept%') !== false);
check('dashboard filters deleted rows', strpos($dash, 'deleted_at IS NULL') !== false);
check('dashboard passes chart data to JS', strpos($dash, 'NX_AUTH_CHART') !== false);
check('dashboard escapes peak day', strpos($dash, 'htmlspecialchars((string) $authPeak') !== false);

$seed = file_get_contents($root . '/database/migrations/20260808220000_seed_demo_radpostauth.sql');
check('radpostauth demo seed exists', $seed !== false);
check('radpostauth demo seed masks passwords', strpos($seed, "'********'") !== false);
check('radpostauth demo seed has relative dates', strpos($seed, 'DATE_SUB(NOW()') !== false);

$authCount = db_fetch_one('SELECT COUNT(*) AS c FROM radpostauth WHERE reply LIKE "Access-Accept%" AND deleted_at IS NULL');
check('radpostauth has demo accepts', (int) $authCount['c'] > 0);
$peakCheck = db_fetch_one(
    'SELECT DATE(authdate) AS d, COUNT(*) AS c FROM radpostauth WHERE reply LIKE "Access-Accept%" AND deleted_at IS NULL
     GROUP BY DATE(authdate) ORDER BY c DESC LIMIT 1'
);
check('dashboard aggregation works', is_array($peakCheck) && (int) $peakCheck['c'] > 0);

$topbar = file_get_contents($root . '/templates/partials/topbar.php');
check('topbar shows logged-in user', strpos($topbar, '$topbarName') !== false && strpos($topbar, '$userName') !== false);
check('topbar has logout link', strpos($topbar, 'logout.php') !== false);
check('topbar escapes user name', strpos($topbar, 'htmlspecialchars($topbarName)') !== false);

$dashJs = file_get_contents($root . '/assets/js/dashboard.js');
check('dashboard.js renumbers # per page', strpos($dashJs, 'api.page.info().start + i + 1') !== false);
check('dashboard.js renders auth chart', strpos($dashJs, 'chartAuth') !== false);
check('dashboard.js labels auth dataset', strpos($dashJs, 'Authenticated sessions') !== false);

$dashCss = file_get_contents($root . '/assets/css/dashboard.css');
check('dashboard.css forces zero radius', strpos($dashCss, 'border-radius: var(--nx-radius) !important') !== false);
check('dashboard.css has dark theme', strpos($dashCss, '[data-bs-theme="dark"]') !== false);

$logout = file_get_contents($root . '/logout.php');
check('logout destroys session', strpos($logout, 'auth_logout()') !== false);
check('logout redirects to login', strpos($logout, 'login.php') !== false);

$dbHelper = file_get_contents($root . '/helpers/db_helper.php');
check('db_helper uses prepared statements', strpos($dbHelper, '->prepare(') !== false);

$_POST = ['csrf_token' => csrf_token(), 'username' => 'admin', 'password' => 'admin123'];
check('csrf validates for valid token', csrf_validate());

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
