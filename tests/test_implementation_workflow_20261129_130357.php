<?php
/**
 * Regression test: Module Mapper implementation handoff workflow.
 *
 * Run: php tests/test_implementation_workflow_20261129_130357.php
 */

$root = dirname(__DIR__);
$failures = [];

function nr_impl_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

function nr_impl_has(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

function nr_impl_read(string $path): string
{
    return is_file($path) ? (string) file_get_contents($path) : '';
}

$gui = nr_impl_read($root . '/module_map_app/gui.py');
$cli = nr_impl_read($root . '/module_map_app/cli.py');
$implementation = nr_impl_read($root . '/module_map_app/implementation.py');

nr_impl_check(is_file($root . '/module_map_app/gui.py'), 'Mapper GUI source exists');
nr_impl_check(is_file($root . '/module_map_app/implementation.py'), 'Implementation helper source exists');
nr_impl_check(nr_impl_has($gui, 'text="Implement"'), 'Implement button exists');
nr_impl_check(nr_impl_has($gui, 'text="Record Result"'), 'Record Result button exists');
nr_impl_check(nr_impl_has($gui, 'text="Save to Default"'), 'Default append-only prompt save button exists');
nr_impl_check(nr_impl_has($gui, 'class ImplementationDialog'), 'Implementation dialog exists');
nr_impl_check(nr_impl_has($gui, 'def _offer_implementation'), 'New/edited feature detection modal exists');
nr_impl_check(nr_impl_has($gui, 'def action_implement'), 'Implement handler exists');
nr_impl_check(nr_impl_has($gui, 'def record_result'), 'Record Result handler exists');
nr_impl_check(nr_impl_has($gui, 'DEFAULT_PROMPT_DIR'), 'Prompts default to module_map/ai_prompts');
nr_impl_check(nr_impl_has($cli, '"implement"'), 'CLI implement command is registered');
nr_impl_check(nr_impl_has($cli, '"implement-complete"'), 'CLI implement-complete command is registered');
nr_impl_check(nr_impl_has($implementation, 'BRAINSTORMING'), 'Prompt includes brainstorming step');
nr_impl_check(nr_impl_has($implementation, 'BLUEPRINT AND ACTION STEPS'), 'Prompt includes blueprint steps');
nr_impl_check(nr_impl_has($implementation, 'Q&A — ENGLISH AND TAGALOG'), 'Prompt includes bilingual Q&A');
nr_impl_check(nr_impl_has($implementation, 'APPROVAL GATE'), 'Prompt includes approval gate');
nr_impl_check(nr_impl_has($implementation, 'Tagalog:'), 'Prompt includes Tagalog approval text');
nr_impl_check(nr_impl_has($implementation, 'implement-complete'), 'Prompt includes mapper write-back command');
nr_impl_check(nr_impl_has($implementation, 'Original requirement:'), 'Write-back preserves the original requirement');

$pythonTest = $root . '/tests/test_implementation_workflow_20261129_130357.py';
if (is_file($pythonTest)) {
    $output = [];
    $status = 0;
    exec('python ' . escapeshellarg($pythonTest) . ' 2>&1', $output, $status);
    nr_impl_check($status === 0, 'Python implementation-workflow test suite passes');
    if ($status !== 0) {
        echo implode("\n", $output) . "\n";
    }
}

$mapPath = $root . '/module_map/module_map.json';
$map = is_file($mapPath) ? json_decode((string) file_get_contents($mapPath), true) : null;
nr_impl_check(is_array($map), 'Live module map still decodes after workflow changes');
if (is_array($map)) {
    nr_impl_check(count($map['nodes'] ?? []) > 0, 'Live module map still contains modules');
}

if ($failures) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll implementation-workflow checks passed.\n";
exit(0);
