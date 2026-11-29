<?php
/**
 * Regression test: Module Mapper tree preserves expanded branches.
 *
 * Run: php tests/test_tree_expansion_20261129_123838.php
 */

$root = dirname(__DIR__);
$failures = [];

function nr_tree_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

function nr_tree_has(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

$guiPath = $root . '/module_map_app/gui.py';
$gui = is_file($guiPath) ? (string) file_get_contents($guiPath) : '';

nr_tree_check(is_file($guiPath), 'Mapper GUI source exists');
nr_tree_check(nr_tree_has($gui, 'self._expanded_node_ids'), 'Tree tracks expanded node IDs');
nr_tree_check(nr_tree_has($gui, '<<TreeviewOpen>>'), 'Tree listens for user expansion');
nr_tree_check(nr_tree_has($gui, '<<TreeviewClose>>'), 'Tree listens for user collapse');
nr_tree_check(nr_tree_has($gui, 'def _reveal_node'), 'New nodes reveal their ancestors');
nr_tree_check(!nr_tree_has($gui, 'self.tree.item(iid, open=True)'),
    'Refresh no longer forces every branch open');

$mapPath = $root . '/module_map/module_map.json';
$map = is_file($mapPath) ? json_decode((string) file_get_contents($mapPath), true) : null;
nr_tree_check(is_array($map), 'Live module map still decodes after the GUI fix');
if (is_array($map)) {
    nr_tree_check(count($map['nodes'] ?? []) > 0, 'Live module map still contains modules');
}

$pythonTest = $root . '/tests/test_tree_expansion_20261129_123838.py';
if (is_file($pythonTest)) {
    $output = [];
    $status = 0;
    exec('python ' . escapeshellarg($pythonTest) . ' 2>&1', $output, $status);
    nr_tree_check($status === 0, 'Python tree-expansion test suite passes');
    if ($status !== 0) {
        echo implode("\n", $output) . "\n";
    }
}

if ($failures) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll tree-expansion checks passed.\n";
exit(0);
