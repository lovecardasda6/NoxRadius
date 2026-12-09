<?php

declare(strict_types=1);

/**
 * Tests for zone support on nodes (NAP):
 *   - migration 20260817160000 adds zone_id to nodes
 *   - nodes.php has Zone column in table and Zone selector in modal
 *   - save.php handles zone_id
 *   - zone_id is persisted and readable from DB
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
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

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

// ------------------------------------------------ migration
$migFile = $root . '/database/migrations/20260817160000_add_zone_id_to_nodes.sql';
check('migration file exists', is_file($migFile));
$mig = file_get_contents($migFile);
check('migration adds zone_id column', strpos($mig, 'zone_id') !== false);

$columns = DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM nodes')->fetchAll(PDO::FETCH_ASSOC);
$colNames = array_column($columns, 'Field');
check('db has zone_id column', in_array('zone_id', $colNames, true));

// ------------------------------------------------ nodes.php
$nodesPage = file_get_contents($root . '/pages/networks/nodes.php');
check('page fetches zone_name from zones join', strpos($nodesPage, 'z.zone_code AS zone_name') !== false);
check('page fetches zones list', strpos($nodesPage, 'SELECT id, zone_code FROM zones') !== false);
check('page has Zone column header', strpos($nodesPage, '<th>Zone</th>') !== false);
check('page has Zone selector in modal', strpos($nodesPage, 'id="zone_id"') !== false);
check('page has zone_id name attribute', strpos($nodesPage, 'name="zone_id"') !== false);
check('page shows zone_name in table row', strpos($nodesPage, 'zone_name') !== false);
check('page has zoneFieldWrap div', strpos($nodesPage, 'id="zoneFieldWrap"') !== false);
check('page has syncZoneField JS function', strpos($nodesPage, 'syncZoneField') !== false);
check('page always shows the zone field', strpos($nodesPage, '<div class="col-md-6" id="zoneFieldWrap">') !== false && strpos($nodesPage, 'removeClass("d-none")') !== false);

// ------------------------------------------------ save.php
$save = file_get_contents($root . '/ajax/networks/save.php');
check('save reads zone_id from input', strpos($save, "'zone_id'") !== false);
check('save includes zone_id in data array', strpos($save, "'zone_id' => \$zoneId") !== false);

// ------------------------------------------------ crud.js
$crud = file_get_contents($root . '/assets/js/crud.js');
check('crud.js populates zone_id on edit', strpos($crud, 'zone-id') !== false && strpos($crud, 'zone_id') !== false);
check('crud.js resets zone_id on add', strpos($crud, '$("#zone_id").val("")') !== false);
check('crud.js calls syncZoneField on edit', strpos($crud, 'syncZoneField') !== false);

// ------------------------------------------------ seed data: save and verify
$uniq = getmypid();

$zoneId = db_insert('zones', ['zone_code' => 'ZN' . $uniq, 'zone_description' => 'Test Zone']);

$nodeId = db_insert('nodes', audit_add_columns([
    'name' => 'NAP Test ' . $uniq,
    'type' => 'NAP',
    'zone_id' => $zoneId,
    'latitude' => 14.5,
    'longitude' => 120.9,
    'line_color' => '#2563eb',
    'is_active' => 1,
]));

$saved = db_fetch_one('SELECT zone_id FROM nodes WHERE id = :id', ['id' => $nodeId]);
check('saved node has zone_id', $saved !== null && (int) $saved['zone_id'] === $zoneId);

// update to null zone
db_update('nodes', ['zone_id' => null], 'id = :id', ['id' => $nodeId]);
$updated = db_fetch_one('SELECT zone_id FROM nodes WHERE id = :id', ['id' => $nodeId]);
check('updated node has null zone_id', $updated !== null && $updated['zone_id'] === null);

// ------------------------------------------------ cleanup
db_delete('nodes', 'id = :id', ['id' => $nodeId]);
db_delete('zones', 'id = :id', ['id' => $zoneId]);
check('temp data cleaned up', db_fetch_one('SELECT id FROM nodes WHERE id = :id', ['id' => $nodeId]) === null);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
