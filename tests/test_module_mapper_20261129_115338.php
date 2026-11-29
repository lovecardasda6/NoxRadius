<?php
/**
 * Regression test: NoxRadius Module Mapper (standalone Python application).
 *
 * Run: php tests/test_module_mapper_20261129_115338.php
 *
 * Verifies the replacement app files, the seeded module map, removal of the
 * Blueprint Studio code, and the Python test suite. No database connection is
 * opened and no migration file is created by this test.
 */

$root = dirname(__DIR__);
$failures = [];

function nr_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

$requiredFiles = [
    'module_map_app/__init__.py',
    'module_map_app/__main__.py',
    'module_map_app/cli.py',
    'module_map_app/gui.py',
    'module_map_app/model.py',
    'module_map_launcher.pyw',
    'module_map/module_map.json',
    'module_map/notes/crm-monitoring-spec.md',
    'tests/test_module_map_app_20261129_115338.py',
];
foreach ($requiredFiles as $relative) {
    nr_check(is_file($root . '/' . $relative), "Required file exists: {$relative}");
}

$mapPath = $root . '/module_map/module_map.json';
$map = is_file($mapPath) ? json_decode((string) file_get_contents($mapPath), true) : null;
nr_check(is_array($map), 'Module map JSON decodes successfully');

if (is_array($map)) {
    nr_check(($map['version'] ?? null) === 1, 'Module map schema version is 1');
    nr_check(count($map['nodes'] ?? []) >= 20, 'Starter map contains at least 20 modules');
    nr_check(count($map['entries'] ?? []) >= 6, 'Starter map contains at least 6 entries');
    nr_check(count($map['links'] ?? []) >= 4, 'Starter map contains at least 4 connections');

    $nodeIds = array_column($map['nodes'] ?? [], 'id');
    foreach (['n-crm', 'n-crm-subscribers', 'n-crm-subscribers-readupdate',
              'n-tab-proposed', 'n-crm-monitor', 'n-monitor-onu'] as $nodeId) {
        nr_check(in_array($nodeId, $nodeIds, true), "Seed module present: {$nodeId}");
    }

    $entryTitles = array_column($map['entries'] ?? [], 'title');
    nr_check(in_array('Add a new tab to Subscriber Read/Update', $entryTitles, true),
        'CRM Read/Update new-tab feature is seeded');
    nr_check(in_array('Add Monitor sidebar menu under CRM', $entryTitles, true),
        'CRM Monitor sidebar feature is seeded');

    $linkedTables = [];
    foreach ($map['links'] ?? [] as $link) {
        if (!empty($link['table'])) {
            $linkedTables[] = $link['table'];
        }
    }
    nr_check(in_array('subscribers', $linkedTables, true), 'Connection targets subscribers table');
    nr_check(in_array('subscriber_onu', $linkedTables, true), 'Connection targets subscriber_onu table');
}

foreach (['blueprint_app', 'blueprint', 'django_app'] as $removedDirectory) {
    nr_check(!is_dir($root . '/' . $removedDirectory), "Blueprint code directory removed: {$removedDirectory}");
}
nr_check(!is_file($root . '/blueprint_studio.pyw'), 'Blueprint Studio launcher removed');

$blueprintTests = glob($root . '/tests/*blueprint*') ?: [];
nr_check(count($blueprintTests) === 0, 'Blueprint-specific test files removed');

$migrationMatches = glob($root . '/database/migrations/*module_map*') ?: [];
nr_check(count($migrationMatches) === 0, 'No migration was added by the standalone app');

$pythonTest = $root . '/tests/test_module_map_app_20261129_115338.py';
if (is_file($pythonTest)) {
    $output = [];
    $status = 0;
    exec('python ' . escapeshellarg($pythonTest) . ' 2>&1', $output, $status);
    nr_check($status === 0, 'Python module mapper test suite passes');
    if ($status !== 0) {
        echo implode("\n", $output) . "\n";
    }
}

if ($failures) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll Module Mapper checks passed.\n";
exit(0);
