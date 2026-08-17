<?php

declare(strict_types=1);

/**
 * Tests for NAP info display in subscriber profile and technician ticket:
 *   - pages/subscribers/view.php sidebar shows NAP Name, NAP Location, NAP Port #
 *   - pages/technician/ticket.php affected subscribers table has NAP columns
 *   - SQL queries fetch node_name, node_latitude, node_longitude, port_number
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

// ------------------------------------------------ subscriber view.php
$subView = file_get_contents($root . '/pages/subscribers/view.php');

check('view.php SQL fetches node_latitude', strpos($subView, 'n.latitude AS node_latitude') !== false);
check('view.php SQL fetches node_longitude', strpos($subView, 'n.longitude AS node_longitude') !== false);
check('view.php has NAP Name label', strpos($subView, 'NAP Name</div>') !== false);
check('view.php has NAP Location label', strpos($subView, 'NAP Location</div>') !== false);
check('view.php has NAP Port # label', strpos($subView, 'NAP Port #</div>') !== false);
check('view.php displays node_name', strpos($subView, '$s[\'node_name\']') !== false);
check('view.php displays port_number', strpos($subView, '$s[\'port_number\']') !== false);
check('view.php has napGps variable', strpos($subView, '$napGps') !== false);
check('view.php computes napGps from node_latitude/node_longitude', strpos($subView, 'node_latitude') !== false && strpos($subView, 'node_longitude') !== false);

// ------------------------------------------------ technician ticket.php
$ticketPage = file_get_contents($root . '/pages/technician/ticket.php');

check('ticket.php SQL fetches n.name AS node_name', strpos($ticketPage, 'n.name AS node_name') !== false);
check('ticket.php SQL fetches s.port_number', strpos($ticketPage, 's.port_number') !== false);
check('ticket.php SQL fetches s.general_address', strpos($ticketPage, 's.general_address') !== false);
check('ticket.php SQL fetches s.mobile_number', strpos($ticketPage, 's.mobile_number') !== false);
check('ticket.php table has NAP Name header', strpos($ticketPage, '<th>NAP Name</th>') !== false);
check('ticket.php table has NAP Port # header', strpos($ticketPage, '<th>NAP Port #</th>') !== false);
check('ticket.php table has NAP Location header', strpos($ticketPage, '<th>NAP Location</th>') !== false);
check('ticket.php renders node_name in row', strpos($ticketPage, 'node_name') !== false);
check('ticket.php renders port_number in row', strpos($ticketPage, 'port_number') !== false);
check('ticket.php renders node_latitude/node_longitude in NAP Location cell', strpos($ticketPage, 'node_latitude') !== false);

// ------------------------------------------------ cleanup / summary
$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
