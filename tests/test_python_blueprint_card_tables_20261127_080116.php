<?php

declare(strict_types=1);

/**
 * Regression test for the Blueprint Studio card tables and arrow navigation.
 *
 * Run with: php tests/test_python_blueprint_card_tables_20261127_080116.php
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
    'blueprint_app/cards.py',
    'blueprint_app/gui.py',
    'tests/test_blueprint_card_tables_20261127_080116.py',
];

foreach ($requiredFiles as $relative) {
    check(is_file($root . '/' . $relative), "Exists: {$relative}", $passed, $failed);
}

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
check($compileExit === 0, 'Python application compiles with cards module', $passed, $failed);
if ($compileExit !== 0) {
    echo implode("\n", $compileOutput) . "\n";
}

$unitOutput = [];
$unitExit = 0;
exec('python tests/test_blueprint_card_tables_20261127_080116.py 2>&1', $unitOutput, $unitExit);
check($unitExit === 0, 'Card table unit tests pass', $passed, $failed);
if ($unitExit !== 0) {
    echo implode("\n", $unitOutput) . "\n";
}

$guiCode = 'from blueprint_app.gui import BlueprintApp; '
    . 'app = BlueprintApp(); app.update(); '
    . 'first = app.card_navigator.current().key; '
    . 'app.next_card(); second = app.card_navigator.current().key; '
    . 'app.previous_card(); assert not first == second; '
    . 'assert first == app.card_navigator.current().key; app.destroy()';

$guiOutput = [];
$guiExit = 0;
exec('python -c ' . escapeshellarg($guiCode) . ' 2>&1', $guiOutput, $guiExit);
check($guiExit === 0, 'GUI card arrow navigation works', $passed, $failed);
if ($guiExit !== 0) {
    echo implode("\n", $guiOutput) . "\n";
}

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
