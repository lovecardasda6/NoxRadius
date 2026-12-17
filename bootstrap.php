<?php

declare(strict_types=1);

/**
 * Central application bootstrap.
 *
 * Every web entry point should require this file once instead of repeating
 * session_start(), config/database includes and the core helper includes.
 * Module-specific helpers (olt, subscribers, payments, ...) are still
 * required by the pages that need them.
 */

if (defined('NX_BOOTSTRAPPED')) {
    return;
}

define('NX_BOOTSTRAPPED', true);
define('NX_ROOT', __DIR__);

$GLOBALS['nx_config'] = require NX_ROOT . '/config/config.php';

date_default_timezone_set((string) ($GLOBALS['nx_config']['timezone'] ?? 'Asia/Manila'));

if (PHP_SAPI !== 'cli') {
    // Keep PHP errors out of HTTP responses but make sure they are recorded.
    ini_set('log_errors', '1');
    $errorLogDir = NX_ROOT . '/logs/errors';
    if (is_dir($errorLogDir) && is_writable($errorLogDir)) {
        ini_set('error_log', $errorLogDir . '/php-error.log');
    }

    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

require_once NX_ROOT . '/config/database.php';
require_once NX_ROOT . '/helpers/csrf.php';
require_once NX_ROOT . '/helpers/validation.php';
require_once NX_ROOT . '/helpers/auth.php';
require_once NX_ROOT . '/helpers/audit.php';
require_once NX_ROOT . '/helpers/company.php';

// CPE-facing endpoints (e.g. the TR-069 ACS) are machine-to-machine and can
// opt out of the PHP session by defining NX_SKIP_SESSION before requiring this file.
if (!defined('NX_SKIP_SESSION') && PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $basePath = parse_url((string) ($GLOBALS['nx_config']['base_url'] ?? '/'), PHP_URL_PATH);
    $basePath = is_string($basePath) && $basePath !== '' ? $basePath : '/';

    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $basePath,
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_start();
}
