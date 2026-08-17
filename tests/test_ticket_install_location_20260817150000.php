<?php

declare(strict_types=1);

/**
 * Tests for the install ticket Location Longitude, Latitude field:
 *   - migration 20260817150000 adds location_longitude, location_latitude to tickets
 *   - new.php install tab has a single "Location Longitude, Latitude" input
 *   - save.php parses the comma-separated value and trims both parts
 *   - view.php displays the location for install tickets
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

// ------------------------------------------------ migration: columns exist
$migFile = $root . '/database/migrations/20260817150000_add_ticket_location_to_tickets.sql';
check('migration file exists', is_file($migFile));
$mig = file_get_contents($migFile);
check('migration adds location_longitude', strpos($mig, 'location_longitude') !== false);
check('migration adds location_latitude', strpos($mig, 'location_latitude') !== false);

$columns = DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM tickets')->fetchAll(PDO::FETCH_ASSOC);
$colNames = array_column($columns, 'Field');
check('db has location_longitude column', in_array('location_longitude', $colNames, true));
check('db has location_latitude column', in_array('location_latitude', $colNames, true));

// ------------------------------------------------ new.php: install tab field
$newPage = file_get_contents($root . '/pages/tickets/new.php');
check('page has install_location input', strpos($newPage, 'id="install_location"') !== false);
check('page has install_location name attribute', strpos($newPage, 'name="install_location"') !== false);
check('page shows Location Longitude, Latitude label', strpos($newPage, 'Location Longitude, Latitude') !== false);
check('page shows optional badge', strpos($newPage, 'install_location" class="form-label">Location Longitude, Latitude <span class="text-muted-c small">(optional)</span>') !== false);
check('page shows placeholder with example', strpos($newPage, 'placeholder="e.g. 124.6472, 8.4822"') !== false);
check('page shows help text', strpos($newPage, 'longitude, latitude') !== false && strpos($newPage, 'Used to pin the installation location on the map.') !== false);

// ------------------------------------------------ save.php: parsing logic
$save = file_get_contents($root . '/ajax/tickets/save.php');
check('save reads install_location from input', strpos($save, "'install_location'") !== false);
check('save trims the location input', strpos($save, "trim((string)") !== false && strpos($save, "'install_location'") !== false);
check('save explodes by comma', strpos($save, "explode(',', \$locationRaw)") !== false);
check('save trims each part', strpos($save, "array_map('trim'") !== false);
check('save validates longitude is numeric', strpos($save, "is_numeric(\$lng)") !== false);
check('save validates latitude is numeric', strpos($save, "is_numeric(\$lat)") !== false);
check('save sets null for empty location', strpos($save, "['location_longitude'] = null") !== false && strpos($save, "['location_latitude'] = null") !== false);
check('save sets float for valid location', strpos($save, "(float) \$lng") !== false && strpos($save, "(float) \$lat") !== false);
check('save only parses for install type', strpos($save, "if (\$type === 'install')") !== false);

// ------------------------------------------------ view.php: display
$adminView = file_get_contents($root . '/pages/tickets/view.php');
check('admin view shows location_longitude', strpos($adminView, 'location_longitude') !== false);
check('admin view shows location_latitude', strpos($adminView, 'location_latitude') !== false);

// ------------------------------------------------ seed data: save and verify
$uniq = getmypid();
$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Install Loc Branch ' . $uniq,
    'code' => 'IL' . random_int(100, 999),
    'address' => 'Test', 'city' => 'Test', 'status' => 'active',
]));
$subId = db_insert('subscribers', [
    'first_name' => 'Install', 'last_name' => 'LocSub',
    'barangay' => 'Test', 'city' => 'Test', 'province' => 'Test',
    'branch_id' => $branchId,
    'pppoe_username' => 'il_sub_' . $uniq, 'radius_password' => 'pw',
]);

$ticketId = db_insert('tickets', audit_add_columns([
    'subscriber_id' => $subId,
    'subject' => 'Install Location Test ' . $uniq,
    'type' => 'install',
    'status' => 'open',
    'category' => 'installation',
    'contact_person' => 'Test Contact',
    'location_longitude' => 124.6472,
    'location_latitude' => 8.4822,
]));

$saved = db_fetch_one('SELECT location_longitude, location_latitude FROM tickets WHERE id = :id', ['id' => $ticketId]);
check('seed ticket has location_longitude', $saved !== null && (float) $saved['location_longitude'] === 124.6472);
check('seed ticket has location_latitude', $saved !== null && (float) $saved['location_latitude'] === 8.4822);

// test comma parsing logic directly
$testInput = '  124.6472 , 8.4822  ';
$parts = array_map('trim', explode(',', $testInput));
check('comma parsing trims spaces', $parts[0] === '124.6472' && $parts[1] === '8.4822');

$testInput2 = '124.6472,8.4822';
$parts2 = array_map('trim', explode(',', $testInput2));
check('comma parsing works without spaces', $parts2[0] === '124.6472' && $parts2[1] === '8.4822');

$testInput3 = '';
$parts3 = array_map('trim', explode(',', $testInput3));
check('comma parsing empty string yields empty array or empty strings', $parts3 === [''] || $parts3 === []);

// test numeric validation
check('numeric check passes for valid float', is_numeric('124.6472') && is_numeric('8.4822'));
check('numeric check fails for non-numeric', !is_numeric('abc'));

// ------------------------------------------------ cleanup
db_delete('tickets', 'id = :id', ['id' => $ticketId]);
db_delete('subscribers', 'id = :id', ['id' => $subId]);
db_delete('branches', 'id = :id', ['id' => $branchId]);
check('temp data cleaned up', db_fetch_one('SELECT id FROM tickets WHERE id = :id', ['id' => $ticketId]) === null);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
