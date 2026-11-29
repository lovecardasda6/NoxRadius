<?php
/**
 * Regression test: Module Mapper in-app action buttons.
 *
 * Run: php tests/test_mapper_action_buttons_20261129_125255.php
 */

$root = dirname(__DIR__);
$failures = [];

function nr_action_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

function nr_action_has(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

$guiPath = $root . '/module_map_app/gui.py';
$gui = is_file($guiPath) ? (string) file_get_contents($guiPath) : '';

nr_action_check(is_file($guiPath), 'Mapper GUI source exists');
nr_action_check(nr_action_has($gui, 'text="Validate"'), 'Validate button exists');
nr_action_check(nr_action_has($gui, 'text="Export Report"'), 'Export Report button exists');
nr_action_check(nr_action_has($gui, 'text="Regenerate Map"'), 'Regenerate Map button exists');
nr_action_check(nr_action_has($gui, 'text="Run Tests"'), 'Run Tests button exists');
nr_action_check(nr_action_has($gui, 'def action_validate'), 'Validate handler exists');
nr_action_check(nr_action_has($gui, 'def action_export_report'), 'Export Report handler exists');
nr_action_check(nr_action_has($gui, 'def action_regenerate'), 'Regenerate handler exists');
nr_action_check(nr_action_has($gui, 'def action_run_tests'), 'Run Tests handler exists');
nr_action_check(nr_action_has($gui, 'from build_full_module_map import build'),
    'Regenerate reuses the canonical generator');
nr_action_check(nr_action_has($gui, 'tests_dir.glob("test_*.py")'),
    'Run Tests discovers Python test files');

$pythonTest = $root . '/tests/test_mapper_action_buttons_20261129_125255.py';
if (is_file($pythonTest)) {
    $output = [];
    $status = 0;
    exec('python ' . escapeshellarg($pythonTest) . ' 2>&1', $output, $status);
    nr_action_check($status === 0, 'Python action-button test suite passes');
    if ($status !== 0) {
        echo implode("\n", $output) . "\n";
    }
}

$mapPath = $root . '/module_map/module_map.json';
$map = is_file($mapPath) ? json_decode((string) file_get_contents($mapPath), true) : null;
nr_action_check(is_array($map), 'Live module map still decodes after button changes');
if (is_array($map)) {
    nr_action_check(count($map['nodes'] ?? []) > 0, 'Live module map still contains modules');
}

if ($failures) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll action-button checks passed.\n";
exit(0);
