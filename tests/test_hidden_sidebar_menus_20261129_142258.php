<?php

declare(strict_types=1);

/**
 * Regression test: four sidebar menu entries are hidden but their pages remain.
 *
 * Run: php tests/test_hidden_sidebar_menus_20261129_142258.php
 */

$root = dirname(__DIR__);
$failures = [];

function hidden_menu_check(bool $condition, string $message): void
{
    global $failures;
    if ($condition) {
        echo "PASS: {$message}\n";
    } else {
        $failures[] = $message;
        echo "FAIL: {$message}\n";
    }
}

function hidden_menu_has(string $haystack, string $needle): bool
{
    return strpos($haystack, $needle) !== false;
}

$sidebar = (string) file_get_contents($root . '/templates/partials/sidebar.php');

// --- Removed menu entries -------------------------------------------------

hidden_menu_check(!hidden_menu_has($sidebar, "'page' => 'monitoring'"), 'Main Monitoring menu is removed');
hidden_menu_check(!hidden_menu_has($sidebar, "'page' => 'high-readings'"), 'High Readings menu is removed');
hidden_menu_check(!hidden_menu_has($sidebar, "'page' => 'unauthorized-onu'"), 'Unauthorized ONU menu is removed');
hidden_menu_check(!hidden_menu_has($sidebar, "'page' => 'los-subscribers'"), 'CRM LOS Subscribers menu is removed');

hidden_menu_check(!hidden_menu_has($sidebar, 'pages/main/monitoring.php'), 'sidebar does not link the old Monitoring page');
hidden_menu_check(!hidden_menu_has($sidebar, 'pages/networks/high-readings.php'), 'sidebar does not link the High Readings page');
hidden_menu_check(!hidden_menu_has($sidebar, 'pages/networks/los-subscribers.php'), 'sidebar does not link the LOS Subscribers page');

// --- Removed badge queries and markup -------------------------------------

hidden_menu_check(!hidden_menu_has($sidebar, 'losBadgeCount'), 'LOS badge count query is removed');
hidden_menu_check(!hidden_menu_has($sidebar, 'unauthorizedOnuBadgeCount'), 'Unauthorized ONU badge count query is removed');
hidden_menu_check(!hidden_menu_has($sidebar, 'nav-item-badge'), 'sidebar badge markup is removed');

// --- Menus that must remain ------------------------------------------------

hidden_menu_check(hidden_menu_has($sidebar, "'page' => 'crm-monitoring'"), 'CRM Monitoring menu remains');
hidden_menu_check(hidden_menu_has($sidebar, "'page' => 'health-monitoring'"), 'Networks Health Monitoring menu remains');
hidden_menu_check(hidden_menu_has($sidebar, "'page' => 'internal'"), 'Main Internal menu remains');

// --- Pages are retained ----------------------------------------------------

foreach ([
    'pages/main/monitoring.php',
    'pages/networks/high-readings.php',
    'pages/networks/unauthorized-onu.php',
    'pages/networks/unauthorized-onu-view.php',
    'pages/networks/los-subscribers.php',
] as $pagePath) {
    hidden_menu_check(is_file($root . '/' . $pagePath), "retained page file: {$pagePath}");
}

// --- Inbound references that must remain ----------------------------------

$onuInfo = (string) file_get_contents($root . '/pages/networks/onu-info.php');
hidden_menu_check(hidden_menu_has($onuInfo, '/pages/main/monitoring.php'), 'onu-info still links to the retained Monitoring page');

$crmIndex = (string) file_get_contents($root . '/pages/subscribers/monitoring/index.php');
hidden_menu_check(hidden_menu_has($crmIndex, '/pages/networks/unauthorized-onu.php'), 'CRM Monitoring still links to Unauthorized ONU');

$crmUnauthorized = (string) file_get_contents($root . '/pages/subscribers/monitoring/unauthorized.php');
hidden_menu_check(hidden_menu_has($crmUnauthorized, '/pages/networks/unauthorized-onu-view.php'), 'CRM unauthorized tab still links to the ONU detail page');

$detail = (string) file_get_contents($root . '/pages/networks/unauthorized-onu-view.php');
hidden_menu_check(hidden_menu_has($detail, 'unauthorized-onu.php'), 'ONU detail page still links back to the list');

// --- Module map reflects hidden navigation --------------------------------

$mapPath = $root . '/module_map/module_map.json';
$map = json_decode((string) file_get_contents($mapPath), true);
hidden_menu_check(is_array($map), 'module map JSON decodes');

if (is_array($map)) {
    $ids = array_column($map['nodes'] ?? [], 'id');
    foreach (['nav-monitoring', 'nav-high-readings', 'nav-unauthorized-onu', 'n-crm-los'] as $removedId) {
        hidden_menu_check(!in_array($removedId, $ids, true), "map no longer has sidebar node: {$removedId}");
    }

    $nodesById = [];
    foreach ($map['nodes'] ?? [] as $node) {
        $nodesById[(string) ($node['id'] ?? '')] = $node;
    }
    foreach ([
        'page-area-main-monitoring',
        'page-area-networks-high-readings',
        'page-area-networks-unauthorized-onu',
        'page-n-crm-los-subscribers',
    ] as $retainedNodeId) {
        hidden_menu_check(isset($nodesById[$retainedNodeId]), "map retains hidden page node: {$retainedNodeId}");
        hidden_menu_check(
            isset($nodesById[$retainedNodeId])
            && ($nodesById[$retainedNodeId]['kind'] ?? '') !== 'Sidebar Menu',
            "map does not treat {$retainedNodeId} as a sidebar menu"
        );
    }
}

if ($failures) {
    fwrite(STDERR, "\n" . count($failures) . " check(s) failed.\n");
    exit(1);
}

echo "\nAll hidden sidebar menu checks passed.\n";
exit(0);
