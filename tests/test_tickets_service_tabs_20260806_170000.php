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
check('ticket service tabs migration exists', is_file('C:/laragon/www/NoxRadius/database/migrations/20260806170000_ticket_service_tabs.sql'));

// --- new columns present ---
$cols = db_fetch_all('SHOW COLUMNS FROM tickets');
$colNames = array_map(function ($r) { return $r['Field']; }, $cols);
foreach (['type', 'scheduled_at', 'contact_person', 'contact_number', 'address', 'branch_id', 'plan_id'] as $col) {
    check("tickets has $col", in_array($col, $colNames, true));
}

// --- CRUD round trip for repair fields ---
$pdo = DatabaseFactory::get_db_connection();
$pdo->beginTransaction();
register_shutdown_function(function () use ($pdo) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
});

$repairId = db_insert('tickets', [
    'subscriber_id' => null,
    'subject' => 'Repair - Unit 5',
    'description' => 'No internet',
    'status' => 'open',
    'priority' => 'high',
    'category' => 'technical',
    'type' => 'repair',
    'scheduled_at' => '2026-08-07 10:00:00',
    'plan_id' => 1,
]);
check('insert repair ticket', $repairId > 0);
$repair = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $repairId]);
check('repair type saved', ($repair['type'] ?? '') === 'repair');
check('repair scheduled_at saved', ($repair['scheduled_at'] ?? '') === '2026-08-07 10:00:00');
check('repair plan saved', (int) ($repair['plan_id'] ?? 0) === 1);
check('repair install-only fields null', ($repair['contact_person'] ?? null) === null && ($repair['branch_id'] ?? null) === null);

// --- CRUD round-trip for install fields ---
$installId = db_insert('tickets', [
    'subscriber_id' => null,
    'subject' => 'New connection',
    'description' => '',
    'status' => 'open',
    'priority' => 'medium',
    'category' => 'installation',
    'type' => 'install',
    'scheduled_at' => null,
    'contact_person' => 'Juan Dela Cruz',
    'contact_number' => '09171234567',
    'address' => 'Block 5, Rizal St near landmark',
    'branch_id' => 22,
    'plan_id' => 2,
]);
check('insert install ticket', $installId > 0);
$install = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $installId]);
check('install type saved', ($install['type'] ?? '') === 'install');
check('install contact_person saved', ($install['contact_person'] ?? '') === 'Juan Dela Cruz');
check('install contact_number saved', ($install['contact_number'] ?? '') === '09171234567');
check('install address saved', ($install['address'] ?? '') === 'Block 5, Rizal St near landmark');
check('install branch_id saved', (int) ($install['branch_id'] ?? 0) === 22);
check('install plan_id saved', (int) ($install['plan_id'] ?? 0) === 2);

// --- default type is repair ---
$defId = db_insert('tickets', [
    'subject' => 'Default type',
    'status' => 'open',
    'priority' => 'medium',
    'category' => 'other',
]);
$def = db_fetch_one('SELECT type FROM tickets WHERE id = :id', ['id' => $defId]);
check('default ticket type is repair', ($def['type'] ?? '') === 'repair');

// --- new.php has tabs ---
$newContent = file_get_contents('C:/laragon/www/NoxRadius/pages/tickets/new.php');
check('new page has type radio buttons', strpos($newContent, 'name="type"') !== false);
check('new page has Repair tab', strpos($newContent, 'typeRepair') !== false && strpos($newContent, 'Repair') !== false);
check('new page has Install tab', strpos($newContent, 'typeInstall') !== false && strpos($newContent, 'Install') !== false);
check('new page has scheduled_at', strpos($newContent, 'scheduled_at') !== false);
check('new page has contact_person', strpos($newContent, 'contact_person') !== false);
check('new page has contact_number', strpos($newContent, 'contact_number') !== false);
check('new page has address field', strpos($newContent, 'name="address"') !== false);
check('new page has branch select', strpos($newContent, 'branch_id') !== false);
check('new page no longer has subscription select', strpos($newContent, 'repair_plan_id') === false);
check('new page embeds employee branch data', strpos($newContent, 'TICKET_EMPLOYEES') !== false && strpos($newContent, 'branch_id') !== false);
check('new page filters personnel by branch', strpos($newContent, '$("#branch_id").on("change"') !== false);

// --- save.php handles type + fields ---
$saveContent = file_get_contents('C:/laragon/www/NoxRadius/ajax/tickets/save.php');
check('save handles type', strpos($saveContent, "['repair', 'install']") !== false);
check('save stores scheduled_at', strpos($saveContent, "'scheduled_at'") !== false);
check('save stores contact_person', strpos($saveContent, "'contact_person'") !== false);
check('save stores address', strpos($saveContent, "'address'") !== false);
check('save stores branch_id', strpos($saveContent, "'branch_id'") !== false);
check('save no longer stores plan_id', strpos($saveContent, "'plan_id'") === false);

// --- crud.js handles tabs ---
$crudContent = file_get_contents('C:/laragon/www/NoxRadius/assets/js/crud.js');
check('crud submits type', strpos($crudContent, "name='type'") !== false || strpos($crudContent, 'name="type"') !== false || strpos($crudContent, "['type']") !== false);
check('crud sends repair description', strpos($crudContent, 'repair_description') !== false);
check('crud sends install fields', strpos($crudContent, 'contact_person') !== false);

// --- view.php shows type ---
$viewContent = file_get_contents('C:/laragon/www/NoxRadius/pages/tickets/view.php');
check('view page shows type', strpos($viewContent, "type'] ?? 'repair'") !== false || strpos($viewContent, "['type']") !== false);
check('view page shows install contact', strpos($viewContent, 'contact_person') !== false);

// --- index.php shows type ---
$indexContent = file_get_contents('C:/laragon/www/NoxRadius/pages/tickets/index.php');
check('index page has Type column', strpos($indexContent, '<th>Type</th>') !== false);

// --- results ---
echo "\nResult: $passed passed, $failed failed\n";
exit($failed > 0 ? 1 : 0);