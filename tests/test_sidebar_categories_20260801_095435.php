<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';

$pass = 0;
$fail = 0;

function check(string $name, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "PASS: $name\n";
    } else {
        $fail++;
        echo "FAIL: $name\n";
    }
}

$root = dirname(__DIR__);

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

check('sidebar partial exists', is_file($root . '/templates/partials/sidebar.php'));
check('placeholder template exists', is_file($root . '/templates/placeholder.php'));

$side = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar uses BASE_URL links', strpos($side, "BASE_URL . '/dashboard.php'") !== false);
check('sidebar has Dashboard', strpos($side, 'Dashboard') !== false);
check('sidebar has Main group', strpos($side, "'section' => 'Main'") !== false);
check('sidebar no longer has CRM group', strpos($side, "'section' => 'CRM'") === false);
check('sidebar has Networks group', strpos($side, "'section' => 'Networks'") !== false);
check('sidebar has Ticket group', strpos($side, "'section' => 'Ticket'") !== false);
check('sidebar has Team group', strpos($side, "'section' => 'Team'") !== false);
check('sidebar no longer has System group', strpos($side, "'section' => 'System'") === false);
check('sidebar no longer has Masterfile group', strpos($side, "'section' => 'Masterfile'") === false);
check('sidebar no longer has Items and Services', strpos($side, 'Items and Services') === false);
check('sidebar no longer has Supplier', strpos($side, "'label' => 'Supplier'") === false);
check('sidebar no longer has Finance', strpos($side, 'Finance & Transactions') === false);
check('sidebar has Inventory', strpos($side, 'Inventory') !== false);
check('sidebar hides IP Pool', strpos($side, 'IP Pool') === false);
check('sidebar has NAS', strpos($side, "'NAS'") !== false);
check('sidebar has OLT Management', strpos($side, 'OLT Management') !== false);
check('sidebar has OLT after NAS', strpos($side, "'label' => 'NAS'") < strpos($side, "'label' => 'OLT Management'"));
check('sidebar has Nodes', strpos($side, 'Nodes') !== false);
check('sidebar has Topology Tree', strpos($side, 'Topology Tree') !== false);
check('sidebar has Live Map', strpos($side, "'label' => 'Live Map'") !== false);
check('sidebar has Live Map after Topology', strpos($side, "'label' => 'Topology Tree'") < strpos($side, "'label' => 'Live Map'"));
check('sidebar has Health Monitoring', strpos($side, 'Health Monitoring') !== false);
check('sidebar no longer has Subscribers', strpos($side, 'Subscribers') === false);
check('sidebar no longer has Live Maps', strpos($side, 'Live Maps') === false);
check('sidebar has Internal', strpos($side, 'Internal') !== false);
check('sidebar has Monitoring', strpos($side, 'Monitoring') !== false);
check('sidebar no longer has Branch', strpos($side, "'label' => 'Branch'") === false);
check('sidebar no longer has Department', strpos($side, 'Department') === false);
check('sidebar no longer has Employee', strpos($side, "'label' => 'Employee'") === false);
check('sidebar no longer has Report Manager', strpos($side, 'Report Manager') === false);
check('sidebar no longer has Audit Log', strpos($side, 'Audit Log') === false);
check('sidebar has Ticket New', strpos($side, "'label' => 'New'") !== false);
check('sidebar has Ticket List', strpos($side, "'label' => 'List'") !== false);
check('sidebar has Internal item', strpos($side, "'label' => 'Internal'") !== false);
check('sidebar has Ticket Escalated', strpos($side, "'label' => 'Escalated'") !== false);
check('sidebar filters by permission', strpos($side, 'auth_can(') !== false);
check('sidebar renders groups', strpos($side, 'nav-group') !== false);

$placeholders = [
    'pages/masterfile/index.php' => 'masterfile',
    'pages/suppliers/index.php' => 'supplier',
    'pages/networks/ip-pool.php' => 'ip-pool',
    'pages/networks/topology-tree.php' => 'topology-tree',
    'pages/networks/health-monitoring.php' => 'health-monitoring',
    'pages/finance/index.php' => 'finance',
    'pages/inventory/index.php' => 'inventory',
    'pages/departments/index.php' => 'departments',
    'pages/reports/index.php' => 'reports',
];

foreach ($placeholders as $file => $pageKey) {
    $path = $root . '/' . $file;
    check("placeholder exists: $file", is_file($path));
    $content = file_get_contents($path);
    check("placeholder activePage correct: $file", $content !== false && strpos($content, "'$pageKey'") !== false);
    check("placeholder uses shared template: $file", $content !== false && strpos($content, 'templates/placeholder.php') !== false);
}

$builtPages = [
    'pages/main/internal.php' => 'internal',
    'pages/items/index.php' => 'items-services',
];
foreach ($builtPages as $file => $pageKey) {
    $content = file_get_contents($root . '/' . $file);
    check("$file is a real page", $content !== false && strpos($content, 'templates/placeholder.php') === false);
    check("$file activePage correct", $content !== false && strpos($content, "'$pageKey'") !== false);
}

$ticketsFiles = [
    'pages/tickets/new.php',
    'pages/tickets/index.php',
    'pages/tickets/escalated.php',
];
foreach ($ticketsFiles as $file) {
    $content = file_get_contents($root . '/' . $file);
    check("ticket page no longer placeholder: $file", $content !== false && strpos($content, 'templates/placeholder.php') === false);
    check("ticket page has DataTable or form: $file", $content !== false && (strpos($content, 'ticketsTable') !== false || strpos($content, 'newTicketForm') !== false));
}

$liveMaps = file_get_contents($root . '/pages/live-maps/index.php');
check('live-maps is a real page', $liveMaps !== false && strpos($liveMaps, 'Subscribers Live Maps') !== false);
check('live-maps no longer uses placeholder template', $liveMaps === false || strpos($liveMaps, 'templates/placeholder.php') === false);
check('live-maps still sets activePage', $liveMaps !== false && strpos($liveMaps, "'live-maps'") !== false);

$dash = file_get_contents($root . '/dashboard.php');
check('dashboard no longer defines local nav', strpos($dash, '$nav = [') === false);
check('dashboard still sets activePage', strpos($dash, '$activePage = \'dashboard\'') !== false);

$branches = file_get_contents($root . '/pages/branches/index.php');
check('branches no longer defines local nav', strpos($branches, '$nav = [') === false);

$employees = file_get_contents($root . '/pages/employees/index.php');
check('employees no longer defines local nav', strpos($employees, '$nav = [') === false);

$audit = file_get_contents($root . '/pages/audit/index.php');
check('audit no longer defines local nav', strpos($audit, '$nav = [') === false);

$dashJs = file_get_contents($root . '/assets/js/dashboard.js');
check('dashboard.js handles nav groups', strpos($dashJs, 'initNavGroups') !== false);
check('dashboard.js persists group state', strpos($dashJs, 'localStorage.setItem(key,') !== false);

$css = file_get_contents($root . '/assets/css/dashboard.css');
check('dashboard.css has nav-group styles', strpos($css, '.nav-group') !== false);
check('dashboard.css has placeholder icon', strpos($css, '.placeholder-icon') !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
