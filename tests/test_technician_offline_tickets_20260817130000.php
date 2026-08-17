<?php

declare(strict_types=1);

/**
 * Tests for the technician dashboard offline ticket download feature:
 *   - ajax/technician/ticket_download.php returns open/in_progress tickets with GPS
 *   - assets/js/offline-tickets.js uses IndexedDB to store/load ticket data
 *   - pages/technician/dashboard.php has Download/Refresh/Ticket Location Map buttons
 *   - Leaflet CSS/JS loaded for offline map
 *   - Map modal for viewing saved ticket locations offline
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

session_start();
$_SESSION['user'] = ['id' => 1, 'username' => 'test_tech', 'full_name' => 'Test Tech', 'role' => 'field_leader'];
$_SESSION['user_id'] = 1;

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../helpers/auth.php';
require __DIR__ . '/../helpers/permissions.php';
require __DIR__ . '/../helpers/technician.php';
require __DIR__ . '/../helpers/csrf.php';
require __DIR__ . '/../helpers/audit.php';

$fail = 0;
$pass = 0;

function check(string $label, bool $cond): void
{
    global $fail, $pass;
    if ($cond) {
        $pass++;
    } else {
        $fail++;
        echo "FAIL: $label\n";
    }
}

$root = dirname(__DIR__);
$csrf = bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrf;

// ---------------------------------------------------------------- files exist
check('ticket_download.php endpoint exists', is_file($root . '/ajax/technician/ticket_download.php'));
check('offline-tickets.js exists', is_file($root . '/assets/js/offline-tickets.js'));

// -------------------------------------------------- endpoint: auth + CSRF gate
$src = file_get_contents($root . '/ajax/technician/ticket_download.php');
check('endpoint calls tech_require', strpos($src, 'tech_require()') !== false);
check('endpoint calls csrf_require', strpos($src, 'csrf_require()') !== false);
check('endpoint includes validation helper', strpos($src, 'helpers/validation.php') !== false);
check('endpoint queries tickets table', strpos($src, 'FROM tickets') !== false);
check('endpoint joins subscribers for GPS', strpos($src, 'LEFT JOIN subscribers') !== false);
check('endpoint filters open/in_progress', strpos($src, 'status IN ("open", "in_progress")') !== false);
check('endpoint returns tickets array', strpos($src, "'tickets'") !== false);
check('endpoint returns downloaded_at timestamp', strpos($src, "'downloaded_at'") !== false);

// ------------------------------------------------ seed data for endpoint test
$uniq = getmypid();
$branchId = db_insert('branches', audit_add_columns([
    'name' => 'Offline Test Branch ' . $uniq,
    'code' => 'OT' . random_int(100, 999),
    'address' => 'Test', 'city' => 'Test', 'status' => 'active',
]));

$subA = db_insert('subscribers', [
    'first_name' => 'Offline', 'last_name' => 'Subscriber',
    'barangay' => 'Test', 'city' => 'Test', 'province' => 'Test',
    'branch_id' => $branchId,
    'pppoe_username' => 'off_sub_' . $uniq, 'radius_password' => 'pw',
    'latitude' => 8.48, 'longitude' => 124.64,
]);
$ticketA = db_insert('tickets', [
    'subscriber_id' => $subA, 'subject' => 'Offline Ticket A ' . $uniq,
    'type' => 'repair', 'status' => 'open', 'priority' => 'high',
]);
$ticketB = db_insert('tickets', [
    'subscriber_id' => $subA, 'subject' => 'Offline Ticket B ' . $uniq,
    'type' => 'install', 'status' => 'in_progress', 'priority' => 'medium',
]);
$ticketClosed = db_insert('tickets', [
    'subscriber_id' => $subA, 'subject' => 'Closed Ticket ' . $uniq,
    'type' => 'repair', 'status' => 'closed', 'priority' => 'low',
]);

check('seed data created', (int) $ticketA > 0 && (int) $ticketB > 0);

// ------------------------------------------------ endpoint: run via shell
$runner = 'C:\Users\PON\AppData\Local\Temp\opencode\tech_runner.php';
$enc = base64_encode(json_encode(['csrf_token' => $csrf]));
$out = shell_exec('php ' . escapeshellarg($runner) . ' ' . escapeshellarg($enc) . ' ' . escapeshellarg('1') . ' ' . escapeshellarg($csrf) . ' ' . escapeshellarg($root . '/ajax/technician/ticket_download.php'));
$brace = strpos((string) $out, '{');
$json = $brace !== false ? json_decode(substr((string) $out, $brace), true) : null;
$result = is_array($json) ? $json : ['success' => false, 'message' => trim((string) $out)];

check('endpoint returns success', ($result['success'] ?? null) === true);

$dlTickets = $result['tickets'] ?? [];
$dlIds = array_map('intval', array_column($dlTickets, 'id'));

check('endpoint includes open ticket', in_array($ticketA, $dlIds, true));
check('endpoint includes in_progress ticket', in_array($ticketB, $dlIds, true));
check('endpoint excludes closed ticket', !in_array($ticketClosed, $dlIds, true));
check('endpoint returns subscriber_name', !empty($dlTickets[0]['subscriber_name']));
check('endpoint returns latitude', isset($dlTickets[0]['latitude']));
check('endpoint returns longitude', isset($dlTickets[0]['longitude']));
check('endpoint returns downloaded_at', !empty($result['downloaded_at']));

// --------------------------------------------- offline-tickets.js: JS surface
$js = file_get_contents($root . '/assets/js/offline-tickets.js');
check('js uses IndexedDB', strpos($js, 'indexedDB.open') !== false);
check('js opens NoxRadiusOffline database', strpos($js, '"NoxRadiusOffline"') !== false);
check('js stores tickets in object store', strpos($js, '"tickets"') !== false);
check('js has saveTickets function', strpos($js, 'saveTickets') !== false);
check('js has loadTickets function', strpos($js, 'loadTickets') !== false);
check('js has fetchFromServer function', strpos($js, 'fetchFromServer') !== false);
check('js calls ticket_download endpoint', strpos($js, 'ticket_download.php') !== false);
check('js clears old data before saving', strpos($js, 'ts.clear()') !== false);
check('js tracks downloaded_at timestamp', strpos($js, 'downloaded_at') !== false);
check('js initializes Leaflet map', strpos($js, 'L.map') !== false);
check('js uses OpenStreetMap tiles', strpos($js, 'openstreetmap.org') !== false);
check('js renders tickets as markers', strpos($js, 'L.marker') !== false);
check('js uses fitBounds for multiple markers', strpos($js, 'fitBounds') !== false);
check('js cleans up map on modal close', strpos($js, 'hidden.bs.modal') !== false);
check('js updates status UI with count', strpos($js, 'updateStatusUI') !== false);
check('js handles empty tickets gracefully', strpos($js, 'No saved tickets') !== false);

// --------------------------------------------- dashboard.php: page surface
$page = file_get_contents($root . '/pages/technician/dashboard.php');
check('page loads Leaflet CSS', strpos($page, 'leaflet@1.9.4/dist/leaflet.css') !== false);
check('page loads Leaflet JS', strpos($page, 'leaflet@1.9.4/dist/leaflet.js') !== false);
check('page loads offline-tickets.js', strpos($page, 'offline-tickets.js') !== false);
check('page has Download Tickets button', strpos($page, 'btnDownloadTickets') !== false);
check('page has Refresh button', strpos($page, 'btnRefreshTickets') !== false);
check('page has Ticket Location Map button', strpos($page, 'btnViewOfflineMap') !== false);
check('page has offlineTicketMapModal div', strpos($page, 'id="offlineTicketMapModal"') !== false);
check('page has offlineTicketMap div', strpos($page, 'id="offlineTicketMap"') !== false);
check('page has offlineStatus div', strpos($page, 'id="offlineStatus"') !== false);
check('page has map modal CSS styles', strpos($page, '#offlineTicketMapModal .modal-dialog') !== false);

// ---------------------------------------------------------------- cleanup
db_delete('tickets', 'id IN (:a, :b, :c)', ['a' => $ticketA, 'b' => $ticketB, 'c' => $ticketClosed]);
db_delete('subscribers', 'id = :id', ['id' => $subA]);
db_delete('branches', 'id = :id', ['id' => $branchId]);
check('temp data cleaned up', db_fetch_one('SELECT id FROM tickets WHERE id = :id', ['id' => $ticketA]) === null);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
