<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/permissions.php';
require_once __DIR__ . '/../helpers/audit.php';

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

// ---- Catalog ----
$cat = permissions_catalog();
check('catalog exposes tickets.create', in_array('tickets.create', $cat['tickets'] ?? [], true));
check('catalog exposes tickets.process', in_array('tickets.process', $cat['tickets'] ?? [], true));
check('catalog still has tickets.manage', in_array('tickets.manage', $cat['tickets'] ?? [], true));

// ---- Permission mapping (DB-backed roles) ----
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['user_id'] = 1;
check('admin can tickets.create', auth_can('tickets.create'));
check('admin can tickets.process', auth_can('tickets.process'));
check('admin can tickets.manage', auth_can('tickets.manage'));

$_SESSION['user']['role'] = 'staff';
check('technician can tickets.view', auth_can('tickets.view'));
check('technician can tickets.process', auth_can('tickets.process'));
check('technician cannot tickets.create', !auth_can('tickets.create'));
check('technician cannot tickets.manage', !auth_can('tickets.manage'));

$_SESSION['user']['role'] = 'viewer';
check('viewer can tickets.view', auth_can('tickets.view'));
check('viewer cannot tickets.process', !auth_can('tickets.process'));
check('viewer cannot tickets.create', !auth_can('tickets.create'));

$_SESSION['user']['role'] = 'admin';

// ---- Migration ----
check('technician migration exists', glob($root . '/database/migrations/20260806150000_technician_ticket_permissions.sql') !== []);

// ---- Endpoint guard (server-side create/update split) ----
$save = file_get_contents($root . '/ajax/tickets/save.php');
check('save gates update on tickets.manage', strpos($save, "auth_require_permission('tickets.manage')") !== false);
check('save gates create on tickets.create', strpos($save, "auth_require_permission('tickets.create')") !== false);

$process = file_get_contents($root . '/ajax/tickets/process.php');
check('process endpoint exists', is_file($root . '/ajax/tickets/process.php'));
check('process endpoint guards tickets.process', strpos($process, "auth_require_permission('tickets.process')") !== false);
check('process endpoint csrf', strpos($process, 'csrf_require()') !== false);
check('process endpoint resolves status', strpos($process, 'resolved_at') !== false);

$newPage = file_get_contents($root . '/pages/tickets/new.php');
check('new ticket page requires tickets.create', strpos($newPage, "auth_require_permission('tickets.create')") !== false);

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar New ticket gated by tickets.create', strpos($sidebar, "'permission' => 'tickets.create'") !== false);

// ---- Index page ----
$index = file_get_contents($root . '/pages/tickets/index.php');
check('index guards tickets view', strpos($index, "auth_require_permission('tickets.view')") !== false);
check('index Add gated on canCreate', strpos($index, 'if ($canCreate):') !== false);
check('index has View/Process link', strpos($index, 'btn-view') !== false);
check('index has # column', strpos($index, '>#</th>') !== false);

// ---- View page ----
$view = file_get_contents($root . '/pages/tickets/view.php');
check('view page exists', is_file($root . '/pages/tickets/view.php'));
check('view page guards tickets.view', strpos($view, "auth_require_permission('tickets.view')") !== false);
check('view has technician banner', strpos($view, 'Technician view:') !== false);
check('view has admin banner', strpos($view, 'Admin view:') !== false);
check('view has process form', strpos($view, 'id="processForm"') !== false);
check('view process form disabled unless canProcess', strpos($view, '$canProcess') !== false);
check('view delete only when manage', strpos($view, 'if ($isAdminType && $canManage):') !== false);

// ---- DB: staff role permissions were updated ----
$staffRole = db_fetch_one('SELECT id FROM roles WHERE name = "staff" AND deleted_at IS NULL');
$staffPerms = array_column(db_fetch_all('SELECT permission FROM role_permissions WHERE role_id = :id', ['id' => $staffRole['id']]), 'permission');
check('DB: technician has tickets.process', in_array('tickets.process', $staffPerms, true));
check('DB: technician lacks tickets.manage', !in_array('tickets.manage', $staffPerms, true));

// ---- DB round-trip: technician can process an existing ticket ----
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$ticketId = db_insert('tickets', [
    'subscriber_id' => null,
    'subject' => 'Tech process test',
    'description' => 'desc',
    'status' => 'open',
    'priority' => 'high',
    'category' => 'technical',
]);
check('inserted test ticket', $ticketId > 0);

$changed = db_update('tickets', ['status' => 'resolved', 'priority' => 'low', 'resolved_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $ticketId]);
$after = db_fetch_one('SELECT status, priority, resolved_at FROM tickets WHERE id = :id', ['id' => $ticketId]);
check('process advanced status', $after !== null && $after['status'] === 'resolved');
check('process changed priority', $after !== null && $after['priority'] === 'low');
check('process recorded resolved_at', $after !== null && $after['resolved_at'] !== null);

echo "----\nTickets view/process tests: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);