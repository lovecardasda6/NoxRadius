<?php
/**
 * Regression test: Run Tests button executes PHP test scripts.
 *
 * Run: php tests/test_php_run_tests_20261129_131237.php
 */

$root = dirname(__DIR__);
$failures = [];

function nr_phprun_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

function nr_phprun_has(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

$guiPath = $root . '/module_map_app/gui.py';
$gui = is_file($guiPath) ? (string) file_get_contents($guiPath) : '';

nr_phprun_check(is_file($guiPath), 'Mapper GUI source exists');
nr_phprun_check(nr_phprun_has($gui, 'def find_php_cli'), 'PHP CLI detection helper exists');
nr_phprun_check(nr_phprun_has($gui, 'PHP_CLI_NAMES'), 'PHP CLI candidate names exist');
nr_phprun_check(nr_phprun_has($gui, 'php-back.exe'), 'Laragon php-back.exe is detected');
nr_phprun_check(nr_phprun_has($gui, 'test_*.php'), 'PHP test discovery exists');
nr_phprun_check(nr_phprun_has($gui, 'PHP tests:'), 'Run Tests reports PHP results');
nr_phprun_check(nr_phprun_has($gui, 'PHP CLI:'), 'Run Tests reports the PHP CLI path');

$pythonTest = $root . '/tests/test_php_run_tests_20261129_131237.py';
if (is_file($pythonTest)) {
    $output = [];
    $status = 0;
    exec('python ' . escapeshellarg($pythonTest) . ' 2>&1', $output, $status);
    nr_phprun_check($status === 0, 'Python PHP-run regression tests pass');
    if ($status !== 0) {
        echo implode("\n", $output) . "\n";
    }
}

$mapPath = $root . '/module_map/module_map.json';
$map = is_file($mapPath) ? json_decode((string) file_get_contents($mapPath), true) : null;
nr_phprun_check(is_array($map), 'Live module map still decodes');
if (is_array($map)) {
    nr_phprun_check(count($map['nodes'] ?? []) > 0, 'Live module map still contains modules');
}

if ($failures) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll PHP-run checks passed.\n";
exit(0);
