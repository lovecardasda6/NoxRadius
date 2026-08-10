<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/validation.php';
require_once 'C:/laragon/www/NoxRadius/helpers/audit.php';

$passed = 0;
$failed = 0;

function check(string $label, bool $condition): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "PASS: $label\n";
    } else {
        $failed++;
        echo "FAIL: $label\n";
    }
}

// --- migration exists ---
check('tickets migration exists', is_file('C:/laragon/www/NoxRadius/database/migrations/20260804110000_create_tickets.sql'));

// --- table present ---
$tables = db_fetch_all('SHOW TABLES');
$tableNames = array_map(function ($r) { return array_values($r)[0]; }, $tables);
check('tickets table exists', in_array('tickets', $tableNames, true));

// --- table columns ---
$cols = db_fetch_all('SHOW COLUMNS FROM tickets');
$colNames = array_map(function ($r) { return $r['Field']; }, $cols);
check('tickets has id', in_array('id', $colNames, true));
check('tickets has subscriber_id', in_array('subscriber_id', $colNames, true));
check('tickets has subject', in_array('subject', $colNames, true));
check('tickets has description', in_array('description', $colNames, true));
check('tickets has status', in_array('status', $colNames, true));
check('tickets has priority', in_array('priority', $colNames, true));
check('tickets has category', in_array('category', $colNames, true));
check('tickets has assigned_to', in_array('assigned_to', $colNames, true));
check('tickets has resolved_at', in_array('resolved_at', $colNames, true));
check('tickets has created_by', in_array('created_by', $colNames, true));
check('tickets has deleted_at', in_array('deleted_at', $colNames, true));

// --- CRUD insert + soft delete ---
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$newId = db_insert('tickets', [
    'subscriber_id' => null,
    'subject' => 'Test ticket',
    'description' => 'Test description',
    'status' => 'open',
    'priority' => 'medium',
    'category' => 'technical',
]);
check('insert returns id', $newId > 0);

$row = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $newId]);
check('inserted row exists', $row !== null);
check('inserted subject correct', ($row['subject'] ?? '') === 'Test ticket');
check('inserted status correct', ($row['status'] ?? '') === 'open');

db_update('tickets', ['status' => 'in_progress', 'priority' => 'high'], 'id = :id', ['id' => $newId]);
$row2 = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $newId]);
check('update status', ($row2['status'] ?? '') === 'in_progress');
check('update priority', ($row2['priority'] ?? '') === 'high');

soft_delete('tickets', $newId, 'test delete');
$row3 = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $newId]);
check('soft delete hides row', $row3 === null);
$row4 = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $newId]);
check('soft delete preserves row', $row4 !== null);

// --- pages exist ---
check('tickets index page exists', is_file('C:/laragon/www/NoxRadius/pages/tickets/index.php'));
check('tickets new page exists', is_file('C:/laragon/www/NoxRadius/pages/tickets/new.php'));
check('tickets internal page removed', !is_file('C:/laragon/www/NoxRadius/pages/tickets/internal.php'));
check('tickets escalated page exists', is_file('C:/laragon/www/NoxRadius/pages/tickets/escalated.php'));

// --- pages not placeholder ---
$indexContent = file_get_contents('C:/laragon/www/NoxRadius/pages/tickets/index.php');
check('index page not placeholder', strpos($indexContent, 'templates/placeholder.php') === false);
check('index page has DataTable', strpos($indexContent, 'ticketsTable') !== false);
check('index page has modal', strpos($indexContent, 'id="ticketModal"') !== false);

$newContent = file_get_contents('C:/laragon/www/NoxRadius/pages/tickets/new.php');
check('new page not placeholder', strpos($newContent, 'templates/placeholder.php') === false);
check('new page has form', strpos($newContent, 'newTicketForm') !== false);

// --- permissions ---
$authContent = file_get_contents('C:/laragon/www/NoxRadius/helpers/auth.php');
check('auth has tickets.view for staff', strpos($authContent, "'tickets.view'") !== false);
check('auth has tickets.process for staff', strpos($authContent, "'tickets.process'") !== false);

// --- sidebar permissions ---
$sidebar = file_get_contents('C:/laragon/www/NoxRadius/templates/partials/sidebar.php');
check('sidebar tickets gated by permission', strpos($sidebar, "'permission' => 'tickets.view'") !== false);

// --- AJAX endpoints ---
$saveContent = file_get_contents('C:/laragon/www/NoxRadius/ajax/tickets/save.php');
check('save endpoint requires manage', strpos($saveContent, "auth_require_permission('tickets.manage')") !== false);
check('save endpoint requires csrf', strpos($saveContent, 'csrf_require()') !== false);
check('save endpoint validates subject', strpos($saveContent, 'Subject is required') !== false);
check('save endpoint audits', strpos($saveContent, "audit_log('tickets'") !== false);

$deleteContent = file_get_contents('C:/laragon/www/NoxRadius/ajax/tickets/delete.php');
check('delete endpoint requires manage', strpos($deleteContent, "auth_require_permission('tickets.manage')") !== false);
check('delete endpoint soft deletes', strpos($deleteContent, 'soft_delete(') !== false);

// --- subscriber view integration ---
$viewContent = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/view.php');
check('subscriber view queries active tickets', strpos($viewContent, 'activeTickets') !== false);
check('subscriber view queries all tickets', strpos($viewContent, 'allTickets') !== false);
check('subscriber view shows ticket cards', strpos($viewContent, 'Active Tickets') !== false);
check('subscriber view has tickets tab content', strpos($viewContent, 'No tickets for this subscriber') !== false);

// --- crud.js ---
$crudContent = file_get_contents('C:/laragon/www/NoxRadius/assets/js/crud.js');
check('crud.js has initTickets', strpos($crudContent, 'CRUD.initTickets') !== false);
check('crud.js has initNewTicket', strpos($crudContent, 'CRUD.initNewTicket') !== false);

// --- results ---
echo "\nResult: $passed passed, $failed failed\n";
exit($failed > 0 ? 1 : 0);
