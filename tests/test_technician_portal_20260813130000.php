<?php

declare(strict_types=1);

/**
 * Tests for the technician (field leader) portal:
 *   - helpers/technician.php PIN hash/verify + session helpers
 *   - pages/technician/login.php field-leader-only PIN sign-in
 *   - dashboard/tickets pages render, sidebar/topbar partials
 *   - session isolation: tech session is not the admin session
 *   - security: non-field-leader role / wrong PIN rejected
 */

error_reporting(E_ALL);

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../helpers/technician.php';

$fail = 0;
$pass = 0;

function check(string $label, bool $cond): void
{
    global $fail, $pass;
    if ($cond) {
        $pass++;
        echo "PASS: $label\n";
    } else {
        $fail++;
        echo "FAIL: $label\n";
    }
}

$root = dirname(__DIR__);

// ---------------------------------------------------------------- files
check('helpers/technician.php exists', is_file($root . '/helpers/technician.php'));
check('tech login page exists', is_file($root . '/pages/technician/login.php'));
check('tech dashboard exists', is_file($root . '/pages/technician/dashboard.php'));
check('tech tickets exists', is_file($root . '/pages/technician/tickets.php'));
check('tech logout exists', is_file($root . '/pages/technician/logout.php'));
check('tech index exists', is_file($root . '/pages/technician/index.php'));
check('tech sidebar partial exists', is_file($root . '/pages/technician/_sidebar.php'));
check('tech topbar partial exists', is_file($root . '/pages/technician/_topbar.php'));
check('PWA manifest exists', is_file($root . '/assets/pwa/manifest.json'));
check('PWA sw.js exists', is_file($root . '/assets/pwa/sw.js'));
check('PWA icon-192 exists', is_file($root . '/assets/pwa/icon-192.png'));
check('PWA icon-512 exists', is_file($root . '/assets/pwa/icon-512.png'));

// ---------------------------------------------------------------- PIN helpers
$hash = tech_pin_hash('2468');
check('tech_pin_hash returns bcrypt-style hash', str_starts_with($hash, '$2'));
check('tech_pin_verify accepts correct PIN', tech_pin_verify('2468', $hash));
check('tech_pin_verify rejects wrong PIN', !tech_pin_verify('0000', $hash));
check('tech_pin_verify rejects null hash', !tech_pin_verify('2468', null));

// Session helpers
unset($_SESSION[TECH_SESSION_USER_ID], $_SESSION[TECH_SESSION_USER]);
check('tech_check false when logged out', !tech_check());
$fake = ['id' => 41, 'username' => 'leader', 'full_name' => 'Ramon Bautista', 'email' => '', 'role' => 'field_leader'];
tech_login($fake);
check('tech_check true after tech_login', tech_check());
check('tech_user_role field_leader', tech_user_role() === 'field_leader');
check('tech_user_id 41', tech_user_id() === 41);

// ---------------------------------------------------------------- pins in DB
// field_leader user should be green-lit by tech_pin_verify against DB hash
$dbUser = db_fetch_one('SELECT id, username, role, pin_hash FROM users WHERE username = :u AND deleted_at IS NULL', ['u' => 'leader']);
check('DB has field_leader user "leader"', $dbUser !== null && ($dbUser['role'] ?? '') === 'field_leader');
check('DB pin_hash present for leader', ($dbUser['pin_hash'] ?? '') !== '');
check('DB pin verifies 2468', tech_pin_verify('2468', $dbUser['pin_hash'] ?? null));

// technician role must NOT be allowed by the portal login gate
$dbTech = db_fetch_one('SELECT id, username, role FROM users WHERE role IN ("technician") AND deleted_at IS NULL LIMIT 1', []);
check('a technician-role account exists to test rejection', $dbTech !== null);

// ---------------------------------------------------------------- pages markup
$loginPhp = file_get_contents($root . '/pages/technician/login.php');
check('login page posts username + pin', strpos($loginPhp, 'name="username"') !== false && strpos($loginPhp, 'name="pin"') !== false);
check('login page enforces CSRF', strpos($loginPhp, 'csrf_validate') !== false);
check('login page loads manifest', strpos($loginPhp, 'manifest.json') !== false);
check('login page loads pwa-register', strpos($loginPhp, 'pwa-register.js') !== false);
check('login page allows only field_leader', strpos($loginPhp, "=== 'field_leader'") !== false);

$dashPhp = file_get_contents($root . '/pages/technician/dashboard.php');
check('dashboard includes tech sidebar', strpos($dashPhp, "include __DIR__ . '/_sidebar.php'") !== false);
check('dashboard includes tech topbar', strpos($dashPhp, "include __DIR__ . '/_topbar.php'") !== false);
check('dashboard calls tech_require', strpos($dashPhp, 'tech_require()') !== false);
check('dashboard uses stat-tile', strpos($dashPhp, 'stat-tile') !== false);
check('dashboard loads technician.js', strpos($dashPhp, 'technician.js') !== false);

$topbarPhp = file_get_contents($root . '/pages/technician/_topbar.php');
check('tech topbar has install button', strpos($topbarPhp, 'installAppBtn') !== false);
check('tech topbar has net state badge', strpos($topbarPhp, 'netStateBadge') !== false);
check('tech topbar links to tech logout', strpos($topbarPhp, 'pages/technician/logout.php') !== false);

$ticketsPhp = file_get_contents($root . '/pages/technician/tickets.php');
check('tickets calls tech_require', strpos($ticketsPhp, 'tech_require()') !== false);
check('tickets has DataTable with # header', strpos($ticketsPhp, '<th>#</th>') !== false);
check('tickets initializes techTicketsTable', strpos($ticketsPhp, 'CRUD.initTable("#techTicketsTable"') !== false);

$sidebarPhp = file_get_contents($root . '/pages/technician/_sidebar.php');
check('tech sidebar has Dashboard link', strpos($sidebarPhp, 'dashboard.php') !== false);
check('tech sidebar has Tickets link', strpos($sidebarPhp, 'tickets.php') !== false);

// ---------------------------------------------------------------- logout clears tech session
tech_logout();
check('tech_check false after tech_logout', !tech_check());

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'role' => 'admin'];
check('admin session user_id set', $_SESSION['user_id'] === 1);
check('admin session does NOT satisfy tech_check', !tech_check());
tech_logout();

// ---------------------------------------------------------------- users save.php validates PIN
$savePhp = file_get_contents($root . '/ajax/users/save.php');
check('users save.php validates numeric PIN 4-6', strpos($savePhp, "'/^\\d{4,6}$/'") !== false);
check('users save.php hashes PIN via tech_pin_hash', strpos($savePhp, 'tech_pin_hash') !== false);

// ---------------------------------------------------------------- migration applied
$mig = db_fetch_one('SELECT filename FROM migrations WHERE filename = :f', ['f' => '20260813130000_add_pin_hash_to_users.sql']);
check('pin_hash migration recorded', $mig !== null);
$col = db_fetch_all("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'pin_hash'");
check('users.pin_hash column exists', count($col) === 1);

// ---------------------------------------------------------------- summary
echo "\n$pass passed, $fail failed\n";
exit($fail === 0 ? 0 : 1);