<?php

declare(strict_types=1);

/**
 * Regression test: CRM subscriber monitoring page.
 *
 * Run: php tests/test_crm_subscriber_monitoring_20261129_132823.php
 */

$root = dirname(__DIR__);

require_once $root . '/bootstrap.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = [
    'id' => 1,
    'username' => 'admin',
    'full_name' => 'Administrator',
    'role' => 'admin',
    'permissions' => ['*'],
];

require_once $root . '/helpers/monitoring.php';

$failures = [];

function crm_monitoring_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

function crm_monitoring_has(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

$pagePath = $root . '/pages/subscribers/monitoring/index.php';
$authorizedPath = $root . '/pages/subscribers/monitoring/authorized.php';
$unauthorizedPath = $root . '/pages/subscribers/monitoring/unauthorized.php';
$helperPath = $root . '/helpers/monitoring.php';
$sidebarPath = $root . '/templates/partials/sidebar.php';

crm_monitoring_check(is_file($pagePath), 'CRM monitoring page exists');
crm_monitoring_check(is_file($authorizedPath), 'Authorized tab partial exists');
crm_monitoring_check(is_file($unauthorizedPath), 'Unauthorized tab partial exists');
crm_monitoring_check(is_file($helperPath), 'Monitoring helper exists');

$page = is_file($pagePath) ? (string) file_get_contents($pagePath) : '';
$authorized = is_file($authorizedPath) ? (string) file_get_contents($authorizedPath) : '';
$unauthorized = is_file($unauthorizedPath) ? (string) file_get_contents($unauthorizedPath) : '';
$sidebar = is_file($sidebarPath) ? (string) file_get_contents($sidebarPath) : '';

crm_monitoring_check(crm_monitoring_has($page, "auth_require_permission('networks.view')"), 'page keeps networks.view permission guard');
crm_monitoring_check(crm_monitoring_has($sidebar, '/pages/subscribers/monitoring/index.php'), 'CRM sidebar links to the new monitoring page');
crm_monitoring_check(crm_monitoring_has($sidebar, "'page' => 'crm-monitoring'"), 'CRM sidebar uses a unique monitoring page key');
crm_monitoring_check(crm_monitoring_has($page, 'freeradius_username'), 'page resolves the FreeRADIUS username through the shared helper');
crm_monitoring_check(crm_monitoring_has($page, 'acctstoptime IS NULL'), 'page detects active RADIUS sessions');
crm_monitoring_check(crm_monitoring_has($page, 'radpostauth'), 'page reads latest RADIUS authentication attempts');
crm_monitoring_check(crm_monitoring_has($page, 'mismatch_label'), 'page detects OLT/RADIUS mismatches');
crm_monitoring_check(crm_monitoring_has($page, 'monitoring_filter_rows'), 'page supports allowlisted monitoring filters');
crm_monitoring_check(crm_monitoring_has($page, "monitoring_normalize_view"), 'page normalizes invalid filter values');

crm_monitoring_check(crm_monitoring_has($authorized, 'id="authorizedTable"'), 'authorized table exists');
crm_monitoring_check(crm_monitoring_has($authorized, '>MAC Address</th>'), 'authorized table has MAC Address column');
crm_monitoring_check(crm_monitoring_has($authorized, '>Serial</th>'), 'authorized table has Serial column');
crm_monitoring_check(crm_monitoring_has($authorized, '>OLT Status</th>'), 'authorized table has OLT Status column');
crm_monitoring_check(crm_monitoring_has($authorized, '>Offline Cause</th>'), 'authorized table has Offline Cause column');
crm_monitoring_check(crm_monitoring_has($authorized, '>RADIUS</th>'), 'authorized table has RADIUS column');
crm_monitoring_check(crm_monitoring_has($authorized, '>Auth</th>'), 'authorized table has Auth column');
crm_monitoring_check(crm_monitoring_has($authorized, '>Disconnected</th>'), 'authorized table has Disconnected column');
crm_monitoring_check(crm_monitoring_has($authorized, '>ONU RX</th>'), 'authorized table has ONU RX column');
crm_monitoring_check(crm_monitoring_has($authorized, '>OLT RX</th>'), 'authorized table has OLT RX column');
crm_monitoring_check(crm_monitoring_has($authorized, '$isOltOnline'), 'authorized rows use OLT online state for RX display');
crm_monitoring_check(crm_monitoring_has($authorized, '$row[\'onu_rx\']'), 'authorized rows read ONU RX');
crm_monitoring_check(crm_monitoring_has($authorized, '$row[\'olt_rx\']'), 'authorized rows read OLT RX');

crm_monitoring_check(crm_monitoring_has($unauthorized, 'id="unauthorizedTable"'), 'unauthorized table exists');
crm_monitoring_check(crm_monitoring_has($unauthorized, 'unauthorized-onu-view.php'), 'unauthorized rows link to the existing ONU view');
crm_monitoring_check(crm_monitoring_has($page, 'api.page.info().start + i + 1'), 'tables number rows sequentially across pages');
crm_monitoring_check(!crm_monitoring_has($page, 'method="post"'), 'page has no mutating POST form');
crm_monitoring_check(crm_monitoring_has($page, 'method="get"'), 'page filter uses a read-only GET form');

// Helper behavior checks.
crm_monitoring_check(monitoring_offline_cause(['link_state' => 'offline_po', 'link_raw' => 'Dying Gasp', 'last_deregist_reason' => 'Power Off']) === 'Power Off', 'power-off cause is derived');
crm_monitoring_check(monitoring_offline_cause(['link_state' => 'offline_los', 'link_raw' => 'LOS', 'last_deregist_reason' => 'Onu Los']) === 'Onu Los', 'LOS cause is derived');
crm_monitoring_check(monitoring_offline_cause(['link_state' => 'offline_unknown', 'link_raw' => 'Wired Down', 'last_deregist_reason' => 'Wired Down']) === 'Wired Down', 'wired-down cause is derived');
crm_monitoring_check(monitoring_offline_cause(['link_state' => 'online', 'link_raw' => 'Working']) === '', 'online state has no offline cause');
crm_monitoring_check(monitoring_auth_result('Access-Accept')['label'] === 'Accepted', 'RADIUS accept is displayed as accepted');
crm_monitoring_check(monitoring_auth_result('Access-Reject')['label'] === 'Rejected', 'RADIUS reject is displayed as rejected');
crm_monitoring_check(monitoring_auth_result('')['label'] === 'No attempt', 'missing RADIUS auth is displayed as no attempt');
crm_monitoring_check(monitoring_is_high_reading('-20') === true, 'high reading accepts stronger than -23 dBm');
crm_monitoring_check(monitoring_is_high_reading('-23') === false, 'high reading excludes the -23 dBm boundary');
crm_monitoring_check(monitoring_is_high_reading('') === false, 'high reading ignores empty values');

$oldOffline = ['link_state' => 'offline_los', 'link_last_change' => (new DateTimeImmutable('-8 days'))->format('Y-m-d H:i:s')];
$newOffline = ['link_state' => 'offline_los', 'link_last_change' => (new DateTimeImmutable('-2 days'))->format('Y-m-d H:i:s')];
$waitAuth = ['link_state' => 'wait_auth', 'link_last_change' => (new DateTimeImmutable('-30 days'))->format('Y-m-d H:i:s')];
$now = new DateTimeImmutable('now');
crm_monitoring_check(monitoring_is_long_offline($oldOffline, $now) === true, 'long offline detects 8-day-old offline state');
crm_monitoring_check(monitoring_is_long_offline($newOffline, $now) === false, 'long offline excludes 2-day-old offline state');
crm_monitoring_check(monitoring_is_long_offline($waitAuth, $now) === false, 'long offline excludes waiting-auth rows');

$filterRows = [
    ['link_state' => 'online', 'onu_rx' => '-20', 'link_last_change' => ''],
    ['link_state' => 'offline_los', 'onu_rx' => '', 'link_last_change' => (new DateTimeImmutable('-8 days'))->format('Y-m-d H:i:s'), 'last_deregist_reason' => 'Onu Los'],
    ['link_state' => 'offline_po', 'onu_rx' => '', 'link_last_change' => (new DateTimeImmutable('-1 day'))->format('Y-m-d H:i:s'), 'last_deregist_reason' => 'Power Off'],
    ['link_state' => 'wait_auth', 'onu_rx' => '', 'link_last_change' => (new DateTimeImmutable('-30 days'))->format('Y-m-d H:i:s'), 'last_deregist_reason' => 'Waiting Auth'],
];
crm_monitoring_check(count(monitoring_filter_rows($filterRows, 'online', $now)) === 1, 'online filter returns only online rows');
crm_monitoring_check(count(monitoring_filter_rows($filterRows, 'long_offline', $now)) === 1, 'long-offline filter returns only 7+ day offline rows');
crm_monitoring_check(count(monitoring_filter_rows($filterRows, 'high_reading', $now)) === 1, 'high-reading filter returns only strong readings');
crm_monitoring_check(count(monitoring_filter_rows($filterRows, 'los_wired', $now)) === 1, 'LOS/wired filter returns LOS rows');
crm_monitoring_check(count(monitoring_filter_rows($filterRows, 'not-a-real-filter', $now)) === 4, 'invalid filter falls back to all rows');

// Render the page in CLI with an admin session.
ob_start();
include $pagePath;
$html = (string) ob_get_clean();

crm_monitoring_check(strlen($html) > 1000, 'page renders without a fatal error');
crm_monitoring_check(crm_monitoring_has($html, 'id="authorizedTable"'), 'rendered page has authorized table');
crm_monitoring_check(crm_monitoring_has($html, 'id="unauthorizedTable"'), 'rendered page has unauthorized table');
crm_monitoring_check(crm_monitoring_has($html, 'OLT-side ONU readings'), 'rendered page has OLT reading description');
crm_monitoring_check(crm_monitoring_has($html, 'RADIUS Online'), 'rendered page has RADIUS stat');
crm_monitoring_check(crm_monitoring_has($html, 'OLT / RADIUS Mismatch'), 'rendered page has mismatch stat');

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll CRM subscriber monitoring checks passed.\n";
exit(0);
