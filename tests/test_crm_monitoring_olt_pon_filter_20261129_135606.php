<?php

declare(strict_types=1);

/**
 * Regression test: CRM monitoring OLT/PON filter.
 *
 * Run: php tests/test_crm_monitoring_olt_pon_filter_20261129_135606.php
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

function crm_olt_pon_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

function crm_olt_pon_has(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

// --- Input normalization -------------------------------------------------

crm_olt_pon_check(monitoring_normalize_olt_id('12') === 12, 'valid OLT id is preserved');
crm_olt_pon_check(monitoring_normalize_olt_id(' 7 ') === 7, 'OLT id is trimmed');
crm_olt_pon_check(monitoring_normalize_olt_id('abc') === 0, 'non-numeric OLT id is ignored');
crm_olt_pon_check(monitoring_normalize_olt_id('-4') === 0, 'negative OLT id is ignored');
crm_olt_pon_check(monitoring_normalize_olt_id('0') === 0, 'zero OLT id is ignored');
crm_olt_pon_check(monitoring_normalize_olt_id('') === 0, 'empty OLT id is ignored');
crm_olt_pon_check(monitoring_normalize_olt_id(null) === 0, 'null OLT id is ignored');

crm_olt_pon_check(monitoring_normalize_pon('3') === 3, 'valid PON is preserved');
crm_olt_pon_check(monitoring_normalize_pon(' 8 ') === 8, 'PON is trimmed');
crm_olt_pon_check(monitoring_normalize_pon('3.5') === 0, 'decimal PON is ignored');
crm_olt_pon_check(monitoring_normalize_pon('-1') === 0, 'negative PON is ignored');
crm_olt_pon_check(monitoring_normalize_pon('0') === 0, 'zero PON is ignored');
crm_olt_pon_check(monitoring_normalize_pon('') === 0, 'empty PON is ignored');

// --- Effective OLT/PON ---------------------------------------------------

$liveRow = ['live_olt_id' => 2, 'live_pon_port' => 4, 'mapped_olt_id' => 1, 'mapped_pon_port' => 3];
crm_olt_pon_check(
    monitoring_effective_olt_pon($liveRow) === ['olt_id' => 2, 'pon_port' => 4],
    'live OLT/PON wins over the mapping'
);

$mappedRow = ['live_olt_id' => 0, 'live_pon_port' => 0, 'mapped_olt_id' => 1, 'mapped_pon_port' => 3];
crm_olt_pon_check(
    monitoring_effective_olt_pon($mappedRow) === ['olt_id' => 1, 'pon_port' => 3],
    'mapped OLT/PON is the fallback'
);

crm_olt_pon_check(
    monitoring_effective_olt_pon([]) === ['olt_id' => 0, 'pon_port' => 0],
    'missing slot resolves to zero'
);

// --- Filtering -----------------------------------------------------------

$rows = [
    ['id' => 1, 'live_olt_id' => 1, 'live_pon_port' => 1, 'mapped_olt_id' => 9, 'mapped_pon_port' => 9],
    ['id' => 2, 'live_olt_id' => 1, 'live_pon_port' => 2, 'mapped_olt_id' => 9, 'mapped_pon_port' => 9],
    ['id' => 3, 'live_olt_id' => 0, 'live_pon_port' => 0, 'mapped_olt_id' => 2, 'mapped_pon_port' => 5],
    ['id' => 4, 'live_olt_id' => 0, 'live_pon_port' => 0, 'mapped_olt_id' => 0, 'mapped_pon_port' => 0],
];

crm_olt_pon_check(count(monitoring_filter_olt_pon($rows, 1)) === 2, 'OLT filter keeps every PON for that OLT');
crm_olt_pon_check(count(monitoring_filter_olt_pon($rows, 1, 2)) === 1, 'OLT plus PON filter keeps one slot');
crm_olt_pon_check((int) monitoring_filter_olt_pon($rows, 1, 2)[0]['id'] === 2, 'OLT plus PON filter returns the right row');
crm_olt_pon_check(count(monitoring_filter_olt_pon($rows, 2, 5)) === 1, 'mapped slot is filterable without a live row');
crm_olt_pon_check(count(monitoring_filter_olt_pon($rows, 9)) === 0, 'stale mapping is not matched when a live slot exists');
crm_olt_pon_check(count(monitoring_filter_olt_pon($rows, 0, 2)) === 4, 'PON without an OLT is ignored');
crm_olt_pon_check(count(monitoring_filter_olt_pon($rows, '1', '2')) === 1, 'string filter values are normalized');
crm_olt_pon_check(count(monitoring_filter_olt_pon($rows, 1, 99)) === 0, 'unknown PON returns no rows');

// --- PON options ---------------------------------------------------------

crm_olt_pon_check(monitoring_pon_options($rows, 1, 2) === [1, 2], 'configured PON ports are listed');
crm_olt_pon_check(monitoring_pon_options($rows, 2, 1) === [1, 5], 'data PON beyond the configured count is listed');
crm_olt_pon_check(monitoring_pon_options($rows, 9, 0) === [], 'PON options are empty for an unused OLT');
crm_olt_pon_check(monitoring_pon_options($rows, 0, 8) === [], 'PON options are empty without an OLT');

$ponOptionsByOlt = monitoring_pon_options_by_olt($rows, [
    ['id' => 1, 'pon_port_count' => 2],
    ['id' => 2, 'pon_port_count' => 1],
]);
crm_olt_pon_check(
    $ponOptionsByOlt === [1 => [1, 2], 2 => [1, 5]],
    'PON options are grouped by OLT'
);

// --- Page markup ---------------------------------------------------------

$pagePath = $root . '/pages/subscribers/monitoring/index.php';
$page = (string) file_get_contents($pagePath);

crm_olt_pon_check(crm_olt_pon_has($page, 'method="get"'), 'page filter uses a GET form');
crm_olt_pon_check(crm_olt_pon_has($page, 'name="olt"'), 'page has an OLT filter field');
crm_olt_pon_check(crm_olt_pon_has($page, 'name="pon"'), 'page has a PON filter field');
crm_olt_pon_check(crm_olt_pon_has($page, 'monitoring_normalize_olt_id'), 'page normalizes the OLT filter');
crm_olt_pon_check(crm_olt_pon_has($page, 'monitoring_normalize_pon'), 'page normalizes the PON filter');
crm_olt_pon_check(crm_olt_pon_has($page, 'monitoring_filter_olt_pon'), 'page applies the OLT/PON filter');
crm_olt_pon_check(crm_olt_pon_has($page, 'monitoring_pon_options_by_olt'), 'page builds dependent PON options');
crm_olt_pon_check(crm_olt_pon_has($page, '$scopedAuthorizedRows'), 'page scopes counts and stats to the filter');
crm_olt_pon_check(crm_olt_pon_has($page, '$monitoringUrl'), 'page preserves filters in refresh and status links');
crm_olt_pon_check(crm_olt_pon_has($page, 'window.NX_PON_OPTIONS'), 'page exposes PON options for the dependent select');
crm_olt_pon_check(!crm_olt_pon_has($page, 'method="post"'), 'page has no mutating POST form');

// --- Invalid input still renders ----------------------------------------

$_GET = ['tab' => 'authorized', 'view' => 'not-a-view', 'olt' => 'abc', 'pon' => '-5'];
ob_start();
include $pagePath;
$html = (string) ob_get_clean();

crm_olt_pon_check(strlen($html) > 1000, 'page renders with invalid filter input');
crm_olt_pon_check(crm_olt_pon_has($html, 'id="authorizedTable"'), 'authorized table renders with invalid filter input');
crm_olt_pon_check(crm_olt_pon_has($html, 'All OLTs'), 'OLT filter falls back to all OLTs');
crm_olt_pon_check(crm_olt_pon_has($html, 'id="ponFilter"'), 'PON filter renders with invalid input');
crm_olt_pon_check(
    (bool) preg_match('/id="ponFilter"[^>]*disabled/', $html),
    'PON filter is disabled until an OLT is selected'
);

// --- Valid input integration (conditional on seeded OLTs) ----------------

$olt = db_fetch_one('SELECT id, pon_port_count FROM olt_devices WHERE deleted_at IS NULL ORDER BY id LIMIT 1');
if ($olt !== null) {
    $_GET = ['tab' => 'authorized', 'olt' => (string) (int) $olt['id'], 'pon' => '1'];
    ob_start();
    include $pagePath;
    $html = (string) ob_get_clean();

    crm_olt_pon_check(
        crm_olt_pon_has($html, 'value="' . (int) $olt['id'] . '" selected'),
        'valid OLT filter is selected in the dropdown'
    );
    crm_olt_pon_check(
        !(bool) preg_match('/id="ponFilter"[^>]*disabled/', $html),
        'PON filter is enabled for a valid OLT'
    );
    $expectedScopedCount = count(monitoring_filter_olt_pon($authorizedRows, (int) $olt['id']));
    crm_olt_pon_check(
        (int) $authorizedCount === $expectedScopedCount,
        'scoped authorized count matches the OLT filter'
    );
    crm_olt_pon_check(
        (int) $authorizedTotalCount === count($authorizedRows),
        'unfiltered authorized total is preserved for the X of Y chip'
    );
    if (in_array(1, $ponOptions ?? [], true)) {
        crm_olt_pon_check(crm_olt_pon_has($html, 'value="1" selected'), 'valid PON filter is selected in the dropdown');
    }
} else {
    crm_olt_pon_check(true, 'no OLT rows available for the valid-filter render check');
}

if ($failures !== []) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll CRM monitoring OLT/PON filter checks passed.\n";
exit(0);
