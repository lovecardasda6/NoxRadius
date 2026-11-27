<?php

declare(strict_types=1);

/**
 * Regression test for the Python Blueprint Studio application.
 *
 * Verifies that the application files exist, compile, and pass the Python
 * unittest suite. Run with: php tests/test_python_blueprint_app_20261127_075427.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This test can only be run from the command line.');
}

$root = dirname(__DIR__);
chdir($root);

$passed = 0;
$failed = 0;

function check(bool $condition, string $label, int &$passed, int &$failed): void
{
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }

    $failed++;
    echo "FAIL: {$label}\n";
}

$requiredFiles = [
    'blueprint_app/__init__.py',
    'blueprint_app/__main__.py',
    'blueprint_app/cli.py',
    'blueprint_app/config.py',
    'blueprint_app/gui.py',
    'blueprint_app/renderer.py',
    'blueprint_app/scanner.py',
    'blueprint_app/service.py',
    'blueprint_app/specs.py',
    'blueprint_app/.htaccess',
    'blueprint_studio.pyw',
    'tests/test_blueprint_python_app_20261127_075427.py',
];

foreach ($requiredFiles as $relative) {
    check(is_file($root . '/' . $relative), "Exists: {$relative}", $passed, $failed);
}

$pythonOutput = [];
$pythonExit = 0;
exec('python --version 2>&1', $pythonOutput, $pythonExit);
check($pythonExit === 0, 'Python runtime is available', $passed, $failed);

$compileFiles = [];
foreach (glob($root . '/blueprint_app/*.py') ?: [] as $file) {
    $compileFiles[] = $file;
}
$compileFiles[] = $root . '/blueprint_studio.pyw';

$command = 'python -m py_compile';
foreach ($compileFiles as $file) {
    $command .= ' ' . escapeshellarg(str_replace($root . '/', '', $file));
}

$compileOutput = [];
$compileExit = 0;
exec($command . ' 2>&1', $compileOutput, $compileExit);
check($compileExit === 0, 'All Python application files compile', $passed, $failed);
if ($compileExit !== 0) {
    echo implode("\n", $compileOutput) . "\n";
}

$testOutput = [];
$testExit = 0;
$testCommand = 'python tests/test_blueprint_python_app_20261127_075427.py 2>&1';
exec($testCommand, $testOutput, $testExit);
check($testExit === 0, 'Python unittest suite passes', $passed, $failed);
if ($testExit !== 0) {
    echo implode("\n", $testOutput) . "\n";
}

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
