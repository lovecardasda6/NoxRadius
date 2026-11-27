<?php

declare(strict_types=1);

$pass = 0;
$fail = 0;

function check(string $name, bool $ok, string $details = ''): void
{
    global $pass, $fail;

    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name" . ($details !== '' ? ' (' . $details . ')' : '') . "\n";
    }
}

$root = dirname(__DIR__);

function nx_test_php_files(string $dir): array
{
    if (!is_dir($dir)) {
        return [];
    }

    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

function nx_page_uses_bootstrap(string $file, string $source, int $depth = 0): bool
{
    if (strpos($source, 'bootstrap.php') !== false) {
        return true;
    }

    if ($depth >= 3) {
        return false;
    }

    preg_match_all(
        '/(?:require_once|require|include_once|include)\s+__DIR__\s*\.\s*\'([^\']+)\'/',
        $source,
        $matches
    );

    foreach ($matches[1] ?? [] as $include) {
        $path = dirname($file) . '/' . ltrim($include, '/');

        if (is_file($path) && nx_page_uses_bootstrap($path, file_get_contents($path), $depth + 1)) {
            return true;
        }
    }

    return false;
}

$bootstrapPath = $root . '/bootstrap.php';
check('bootstrap.php exists', is_file($bootstrapPath));
$bootstrap = file_get_contents($bootstrapPath);
check('bootstrap has idempotence guard', strpos($bootstrap, "defined('NX_BOOTSTRAPPED')") !== false);
check('bootstrap defines root constant', strpos($bootstrap, "define('NX_ROOT'") !== false);
check('bootstrap sets application timezone', strpos($bootstrap, 'date_default_timezone_set') !== false);
check('bootstrap configures error logging', strpos($bootstrap, 'logs/errors') !== false && strpos($bootstrap, 'php-error.log') !== false);
check('bootstrap sets nosniff header', strpos($bootstrap, 'X-Content-Type-Options') !== false);
check('bootstrap sets referrer policy', strpos($bootstrap, 'Referrer-Policy') !== false);
check('bootstrap hardens session cookie', strpos($bootstrap, "'httponly' => true") !== false && strpos($bootstrap, "'samesite' => 'Lax'") !== false);
check('bootstrap uses strict session mode', strpos($bootstrap, 'session.use_strict_mode') !== false);
check('bootstrap uses cookies only', strpos($bootstrap, 'session.use_only_cookies') !== false);
check('bootstrap loads core helpers', strpos($bootstrap, "helpers/auth.php") !== false && strpos($bootstrap, "helpers/csrf.php") !== false && strpos($bootstrap, "helpers/company.php") !== false);

$auth = file_get_contents($root . '/helpers/auth.php');
check('auth has JSON request detection', strpos($auth, 'function auth_wants_json') !== false);
check('auth has JSON error helper', strpos($auth, 'function auth_json_error') !== false);
check('auth returns JSON 401 for AJAX', strpos($auth, 'auth_json_error(401') !== false);
check('auth returns JSON 403 for AJAX', strpos($auth, 'auth_json_error(403') !== false);
check('auth checks JSON preference more than once', substr_count($auth, 'auth_wants_json()') >= 3);
check('logout clears the session cookie', strpos($auth, 'setcookie(session_name()') !== false);
check('logout destroys the session', strpos($auth, 'session_destroy()') !== false);

$permissions = file_get_contents($root . '/helpers/permissions.php');
check('admin wildcard fallback exists', strpos($permissions, "=== 'admin'") !== false && strpos($permissions, "['*']") !== false);

$database = file_get_contents($root . '/config/database.php');
check('SQLite foreign keys enabled', strpos($database, 'PRAGMA foreign_keys = ON') !== false);

$accountLookup = file_get_contents($root . '/ajax/technician/ticket_account_lookup.php');
check('ticket account lookup requires technician auth', strpos($accountLookup, 'tech_require();') !== false);
check('ticket account lookup checks permission', strpos($accountLookup, "tech_require_permission('tickets.view')") !== false);

$ticketProcess = file_get_contents($root . '/ajax/technician/ticket_process.php');
check('ticket process requires technician auth', strpos($ticketProcess, 'tech_require();') !== false);
check('ticket process checks process permission', strpos($ticketProcess, "tech_require_permission('tickets.process')") !== false);

$migrationScript = file_get_contents($root . '/migration.php');
check('migration.php is CLI-only', strpos($migrationScript, "PHP_SAPI !== 'cli'") !== false);
$seederScript = file_get_contents($root . '/seeder.php');
check('seeder.php is CLI-only', strpos($seederScript, "PHP_SAPI !== 'cli'") !== false);

$rootHtaccess = file_get_contents($root . '/.htaccess');
check('root .htaccess disables directory indexes', strpos($rootHtaccess, 'Options -Indexes') !== false);
check('root .htaccess denies dotfiles', strpos($rootHtaccess, 'FilesMatch') !== false && strpos($rootHtaccess, 'Require all denied') !== false);

foreach (['config', 'database', 'helpers', 'logs', 'project-init', 'tests', 'templates', 'resources/uploads/backups'] as $dir) {
    check('deny-all .htaccess in ' . $dir, is_file($root . '/' . $dir . '/.htaccess'));
}

$missingBootstrap = [];
$duplicateSessionStart = [];
foreach (nx_test_php_files($root . '/pages') as $file) {
    $source = file_get_contents($file);
    $relative = str_replace($root . '/', '', str_replace('\\', '/', $file));

    if (str_starts_with(basename($file), '_') || strpos($source, 'templates/placeholder.php') !== false) {
        continue;
    }

    if (!nx_page_uses_bootstrap($file, $source)) {
        $missingBootstrap[] = $relative;
    }

    if (strpos($source, 'session_start();') !== false) {
        $duplicateSessionStart[] = $relative;
    }
}

check('all full pages use bootstrap.php', $missingBootstrap === [], implode(', ', $missingBootstrap));
check('no page calls session_start directly', $duplicateSessionStart === [], implode(', ', $duplicateSessionStart));

$missingAjaxBootstrap = [];
$ajaxSessionStart = [];
foreach (nx_test_php_files($root . '/ajax') as $file) {
    $source = file_get_contents($file);
    $relative = str_replace($root . '/', '', str_replace('\\', '/', $file));

    if (strpos($source, 'bootstrap.php') === false) {
        $missingAjaxBootstrap[] = $relative;
    }

    if (strpos($source, 'session_start();') !== false) {
        $ajaxSessionStart[] = $relative;
    }
}

check('all AJAX endpoints use bootstrap.php', $missingAjaxBootstrap === [], implode(', ', $missingAjaxBootstrap));
check('no AJAX endpoint calls session_start directly', $ajaxSessionStart === [], implode(', ', $ajaxSessionStart));

$login = file_get_contents($root . '/login.php');
check('login loads config for existing test assertion', strpos($login, "require_once __DIR__ . '/config/config.php';") !== false);
check('login uses bootstrap', strpos($login, "require_once __DIR__ . '/bootstrap.php';") !== false);

$_SERVER['REQUEST_URI'] = '/ajax/bootstrap-check.php';
require_once $bootstrapPath;

check('bootstrap defines NX_BOOTSTRAPPED at runtime', defined('NX_BOOTSTRAPPED'));
check('bootstrap defines BASE_URL at runtime', defined('BASE_URL'));
check('bootstrap loads auth helpers at runtime', function_exists('auth_wants_json'));
check('bootstrap detects AJAX JSON requests', auth_wants_json() === true);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
