<?php

declare(strict_types=1);

/**
 * Tests for the NAP Port # field in the subscriber Network Mapping card:
 *   - view.php shows NAP Port # input in the Network Mapping (NAP/ONT) card
 *   - quick_update.php reads and saves port_number for the network tab
 *   - The subscribers.port_number column already exists (migration 20260803141858)
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

session_start();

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

// --------------------------------------------------------- DB: column exists
$columns = DatabaseFactory::get_db_connection()->query('SHOW COLUMNS FROM subscribers')->fetchAll(PDO::FETCH_ASSOC);
$colNames = array_column($columns, 'Field');
check('subscribers table has port_number column', in_array('port_number', $colNames, true));

// ----------------------------------------------------------- view.php surface
$page = file_get_contents($root . '/pages/subscribers/view.php');
check('page has NAP Port # label', strpos($page, 'NAP Port #') !== false);
check('page has network_port_number input', strpos($page, 'id="network_port_number"') !== false);
check('page has port_number name attribute', strpos($page, 'name="port_number"') !== false);
check('page renders port_number from subscriber data', strpos($page, "s['port_number']") !== false);
check('page has NAP Port # help text', strpos($page, 'The port number assigned to this subscriber on the NAP.') !== false);
check('page input respects readonly permission', strpos($page, 'network_port_number"<?= $ro ?>') !== false);
check('page passes port_number to JS', strpos($page, 'port_number:') !== false && strpos($page, "subData.port_number") !== false);

// -------------------------------------------------- quick_update.php surface
$save = file_get_contents($root . '/ajax/subscribers/quick_update.php');
check('save reads port_number from input', strpos($save, "'port_number'") !== false);
check('save stores port_number in after array', strpos($save, "after['port_number']") !== false);
check('save trims port_number', strpos($save, "trim((string)") !== false && strpos($save, "'port_number'") !== false);
check('save sets null for empty port_number', strpos($save, "portNumber === '' ? null : $portNumber") !== false);

// ----------------------------------------------------------- migration note
$mig = file_get_contents($root . '/database/migrations/20260803141858_add_node_and_port_to_subscribers.sql');
check('original migration adds port_number column', strpos($mig, 'port_number') !== false);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
