<?php
/**
 * Regression test: module tree follows the project sidebar order.
 *
 * Run: php tests/test_menu_order_20261129_122025.php
 */

$root = dirname(__DIR__);
$failures = [];

function nr_order_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

$mapPath = $root . '/module_map/module_map.json';
$map = is_file($mapPath) ? json_decode((string) file_get_contents($mapPath), true) : null;
nr_order_check(is_array($map), 'Module map JSON decodes');

if (is_array($map)) {
    $expectedRoots = [
        'nav-dashboard', 'area-main', 'area-masterfile', 'n-crm', 'area-finance',
        'area-networks', 'area-inventory', 'area-ticket', 'area-system',
        'area-tech-portal', 'area-sub-portal', 'area-entry', 'area-backend',
        'area-support', 'area-cron', 'area-database',
    ];
    $expectedCrm = ['n-crm-subscribers', 'n-crm-livemaps', 'n-98e860050e'];
    $expectedMain = ['nav-internal'];

    $children = static function (array $nodes, $parentId): array {
        $items = [];
        foreach ($nodes as $node) {
            if (($node['parent_id'] ?? null) === $parentId) {
                $items[] = $node;
            }
        }
        usort($items, static function (array $a, array $b): int {
            $order = ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0));
            return $order !== 0 ? $order : strcmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });
        return array_map(static fn (array $node): string => (string) ($node['id'] ?? ''), $items);
    };

    $nodes = $map['nodes'] ?? [];
    nr_order_check($children($nodes, null) === $expectedRoots, 'Root modules follow sidebar section order');
    nr_order_check(array_slice($children($nodes, 'n-crm'), 0, 3) === $expectedCrm,
        'CRM menus are Subscribers, Live Maps, Monitor');
    nr_order_check(!in_array('n-crm-los', $children($nodes, 'n-crm'), true),
        'LOS Subscribers is no longer a CRM sidebar menu');
    nr_order_check(array_slice($children($nodes, 'area-main'), 0, 1) === $expectedMain,
        'Main menu is Internal before auxiliary pages');
    foreach (['nav-monitoring', 'nav-high-readings', 'nav-unauthorized-onu'] as $hiddenId) {
        nr_order_check(!in_array($hiddenId, $children($nodes, 'area-main'), true),
            "{$hiddenId} is no longer a Main sidebar menu");
    }
    nr_order_check(($children($nodes, 'area-inventory')[0] ?? '') === 'nav-inventory',
        'Inventory sidebar item is first under Inventory');
}

$pythonTest = $root . '/tests/test_menu_order_20261129_122025.py';
if (is_file($pythonTest)) {
    $output = [];
    $status = 0;
    exec('python ' . escapeshellarg($pythonTest) . ' 2>&1', $output, $status);
    nr_order_check($status === 0, 'Python menu-order test suite passes');
    if ($status !== 0) {
        echo implode("\n", $output) . "\n";
    }
}

nr_order_check(count(glob($root . '/database/migrations/*menu*order*') ?: []) === 0,
    'No migration was added for the ordering change');

if ($failures) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll menu-order checks passed.\n";
exit(0);
