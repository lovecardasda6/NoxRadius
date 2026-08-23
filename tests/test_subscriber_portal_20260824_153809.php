<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/subscribers.php';
require_once 'C:/laragon/www/NoxRadius/helpers/payments.php';
require_once 'C:/laragon/www/NoxRadius/helpers/subscriber_portal.php';

$pass = 0;
$fail = 0;
function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "PASS: $name\n"; }
    else { $fail++; echo "FAIL: $name\n"; }
}

// ─────────────────────────────────────────────────────────────────────
// 1. Static content / security checks
// ─────────────────────────────────────────────────────────────────────

$loginPage = file_get_contents('C:/laragon/www/NoxRadius/pages/subscriber-portal/login.php');
check('login page exists', $loginPage !== false);
check('login page has csrf field', strpos($loginPage, 'csrf_field()') !== false);
check('login page validates email', strpos($loginPage, 'validate_email') !== false);
check('login uses password_verify', strpos($loginPage, 'password_verify') !== false);
check('login redirects when signed in', strpos($loginPage, 'sub_portal_check()') !== false);
check('login links to register', strpos($loginPage, 'register.php') !== false);

$registerPage = file_get_contents('C:/laragon/www/NoxRadius/pages/subscriber-portal/register.php');
check('register page exists', $registerPage !== false);
check('register requires confirm password', strpos($registerPage, 'confirm_password') !== false);
check('register enforces min password length', strpos($registerPage, 'strlen($password) < 8') !== false);
check('register checks duplicate email', strpos($registerPage, 'already exists') !== false);
check('register hashes password', strpos($registerPage, 'password_hash($password, PASSWORD_DEFAULT)') !== false);
check('register auto signs in', strpos($registerPage, 'sub_portal_login(') !== false);

$logoutPage = file_get_contents('C:/laragon/www/NoxRadius/pages/subscriber-portal/logout.php');
check('logout clears portal session only', strpos($logoutPage, 'sub_portal_logout()') !== false);

$indexPage = file_get_contents('C:/laragon/www/NoxRadius/pages/subscriber-portal/index.php');
check('index guarded by sub_portal_require', strpos($indexPage, 'sub_portal_require()') !== false);
check('index includes add account modal', strpos($indexPage, "include __DIR__ . '/_topbar.php'") !== false);
check('index empty state CTA present', strpos($indexPage, 'Add your first Account') !== false);
check('index shows ACCT id per card', strpos($indexPage, 'subscriber_account_id(') !== false);
check('index cards link to account.php', strpos($indexPage, 'account.php?id=') !== false);

$topbarPartial = file_get_contents('C:/laragon/www/NoxRadius/pages/subscriber-portal/_topbar.php');
check('topbar has + Account button', strpos($topbarPartial, 'id="btnAddAccount"') !== false);
check('topbar modal asks for Account ID', strpos($topbarPartial, 'account_id') !== false);
check('modal input named account_id', strpos($topbarPartial, 'name="account_id"') !== false);

$accountPage = file_get_contents('C:/laragon/www/NoxRadius/pages/subscriber-portal/account.php');
check('account page guarded by sub_portal_require', strpos($accountPage, 'sub_portal_require()') !== false);
check('account page verifies link ownership', strpos($accountPage, 'sub_portal_can_access_subscriber') !== false);
check('account page has profile tab', strpos($accountPage, 'id="profile-pane"') !== false);
check('account page has payments tab', strpos($accountPage, 'id="payments-pane"') !== false);
check('account page has SOA tab', strpos($accountPage, 'id="soa-pane"') !== false);
check('payments table has # column', strpos($accountPage, '<th style="width: 60px;">#</th>') !== false);
check('payments rows numbered by index', strpos($accountPage, '<?= $index + 1 ?>') !== false);
check('account page builds SOA via soa_data', strpos($accountPage, 'soa_data($subscriberId)') !== false);
check('account page never shows radius_password', strpos($accountPage, 'radius_password') === false);

$ajaxEndpoint = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscriber-portal/add_account.php');
check('ajax rejects unauthenticated session', strpos($ajaxEndpoint, '!sub_portal_check()') !== false);
check('ajax validates csrf token', strpos($ajaxEndpoint, 'csrf_require()') !== false);
check('ajax resolves subscriber via helper', strpos($ajaxEndpoint, 'sub_portal_find_subscriber_by_account_number') !== false);
check('ajax blocks duplicate links', strpos($ajaxEndpoint, 'sub_portal_is_linked') !== false);
check('ajax returns json responses', strpos($ajaxEndpoint, 'json_response(') !== false);

$mainLogin = file_get_contents('C:/laragon/www/NoxRadius/login.php');
check('admin login does NOT link subscriber portal (removed 2026-08-24)', strpos($mainLogin, 'pages/subscriber-portal/login.php') === false);

$portalJs = file_get_contents('C:/laragon/www/NoxRadius/assets/js/subscriber-portal.js');
check('js posts account id with csrf', strpos($portalJs, 'csrf_token: window.NX_CSRF') !== false);
check('js reloads after success', strpos($portalJs, 'window.location.reload()') !== false);

$migrationSql = file_get_contents('C:/laragon/www/NoxRadius/database/migrations/20260824090000_create_subscriber_portal_tables.sql');
check('migration creates portal users table', strpos($migrationSql, 'CREATE TABLE IF NOT EXISTS subscriber_portal_users') !== false);
check('migration creates portal accounts table', strpos($migrationSql, 'CREATE TABLE IF NOT EXISTS subscriber_portal_accounts') !== false);
check('migration enforces unique pair', strpos($migrationSql, 'UNIQUE KEY uq_subscriber_portal_accounts_pair (portal_user_id, subscriber_id)') !== false);

// ─────────────────────────────────────────────────────────────────────
// 2. Functional checks (rolled back so no data persists)
// ─────────────────────────────────────────────────────────────────────

$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
});

// Account ID parsing edge cases
check('parse ACCT- prefix', sub_portal_parse_account_number('ACCT-100042') === 100042);
check('parse lowercase prefix', sub_portal_parse_account_number('acct-100042') === 100042);
check('parse bare number', sub_portal_parse_account_number('100042') === 100042);
check('parse ignores spaces/dashes', sub_portal_parse_account_number(' ACCT - 100042 ') === 100042);
check('parse returns null on letters only', sub_portal_parse_account_number('abc') === null);
check('parse returns null on empty', sub_portal_parse_account_number('') === null);

// Seed a minimal subscriber to link against
$subscriberId = db_insert('subscribers', [
    'first_name' => 'Portal',
    'last_name' => 'Tester',
    'barangay' => 'Test Brgy',
    'city' => 'Test City',
    'province' => 'Test Province',
    'pppoe_username' => 'portal_tester_' . random_int(100000, 999999),
    'radius_password' => 'testpass',
]);
check('subscriber seeded', $subscriberId > 0);

$accountIdNumber = 100000 + $subscriberId;
$found = sub_portal_find_subscriber_by_account_number($accountIdNumber);
check('finds subscriber by account id', $found !== null && (int) $found['id'] === $subscriberId);
check('missing account id returns null', sub_portal_find_subscriber_by_account_number(19999999) === null);
check('account id below range returns null', sub_portal_find_subscriber_by_account_number(1) === null);

// Portal user registration path (mirrors register.php logic)
$portalUserId = db_insert('subscriber_portal_users', [
    'email' => 'portal-tester@example.com',
    'password_hash' => password_hash('secret123', PASSWORD_DEFAULT),
    'full_name' => 'Portal Tester',
]);
check('portal user created', $portalUserId > 0);

$sessionUser = ['id' => $portalUserId, 'email' => 'portal-tester@example.com', 'full_name' => 'Portal Tester'];
sub_portal_login($sessionUser);
check('session namespace set', sub_portal_check() && sub_portal_user_id() === $portalUserId);
check('session user payload readable', sub_portal_user()['email'] === 'portal-tester@example.com');

// Linking
check('not linked before add', !sub_portal_is_linked($portalUserId, $subscriberId));
$linkId = sub_portal_link_account($portalUserId, $subscriberId);
check('link inserted', $linkId > 0);
check('linked after add', sub_portal_is_linked($portalUserId, $subscriberId));

$accounts = sub_portal_linked_accounts($portalUserId);
check('linked accounts lists one row', count($accounts) === 1);
check('linked account carries subscriber data',
    $accounts !== []
    && (int) $accounts[0]['id'] === $subscriberId
    && subscriber_full_name($accounts[0]) === 'Portal Tester'
);
check('access granted for linked subscriber', sub_portal_can_access_subscriber($portalUserId, $subscriberId));
check('access denied for other subscribers', !sub_portal_can_access_subscriber($portalUserId, $subscriberId + 500000));

try {
    sub_portal_link_account($portalUserId, $subscriberId);
    check('duplicate link rejected by unique key', false);
} catch (Throwable $e) {
    check('duplicate link rejected by unique key', true);
}

// SOA data still buildable for the linked subscriber
$soa = soa_data($subscriberId);
check('soa_data builds for subscriber', is_array($soa) && isset($soa['summary'], $soa['billing_period'], $soa['payments']));
check('soa carries public account id', ($soa['subscriber']['account_id'] ?? '') === 'ACCT-' . $accountIdNumber);

// Logout clears only the portal keys
sub_portal_logout();
check('logout clears session namespace', !sub_portal_check());

echo "\n{$pass} passed, {$fail} failed\n";
exit($fail === 0 ? 0 : 1);
