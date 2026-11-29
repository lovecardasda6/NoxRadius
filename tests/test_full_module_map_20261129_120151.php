<?php
/**
 * Regression test: complete NoxRadius module map.
 *
 * Run: php tests/test_full_module_map_20261129_120151.php
 */

$root = dirname(__DIR__);
$failures = [];

function nr_full_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

nr_full_check(is_file($root . '/scripts/build_full_module_map.php'), 'Full map generator exists');

$mapPath = $root . '/module_map/module_map.json';
$map = is_file($mapPath) ? json_decode((string) file_get_contents($mapPath), true) : null;
nr_full_check(is_array($map), 'Full module map JSON decodes');

if (is_array($map)) {
    nr_full_check(count($map['nodes'] ?? []) >= 350, 'Map contains the whole repository (350+ modules)');
    nr_full_check(count($map['links'] ?? []) >= 28, 'Map contains 28+ connections');

    $ids = array_column($map['nodes'] ?? [], 'id');
    foreach (['area-main', 'area-masterfile', 'n-crm', 'area-finance', 'area-networks',
              'area-inventory', 'area-ticket', 'area-system', 'area-tech-portal',
              'area-sub-portal', 'area-entry', 'area-backend', 'area-support',
              'area-cron', 'area-database', 'endpoint-networks-olt-save',
              'helper-auth', 'config-database', 'cron-scheduler', 'tbl-subscribers'] as $id) {
        nr_full_check(in_array($id, $ids, true), "Mapped node present: {$id}");
    }

    $tables = 0;
    foreach ($map['nodes'] ?? [] as $node) {
        if (($node['path'] ?? '') === 'database/migrations/' && ($node['kind'] ?? '') === 'Other') {
            $tables++;
        }
    }
    nr_full_check($tables === 73, 'All 73 migrated tables are mapped');
}

$migrationMatches = glob($root . '/database/migrations/*module*map*') ?: [];
nr_full_check(count($migrationMatches) === 0, 'No migration was added for the tool');

$pythonTest = $root . '/tests/test_full_module_map_20261129_120151.py';
if (is_file($pythonTest)) {
    $output = [];
    $status = 0;
    exec('python ' . escapeshellarg($pythonTest) . ' 2>&1', $output, $status);
    nr_full_check($status === 0, 'Python full-map test suite passes');
    if ($status !== 0) {
        echo implode("\n", $output) . "\n";
    }
}

if ($failures) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll full module map checks passed.\n";
exit(0);
