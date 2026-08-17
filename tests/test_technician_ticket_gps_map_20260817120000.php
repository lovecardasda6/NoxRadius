<?php

declare(strict_types=1);

/**
 * Tests for the technician ticket GPS coordinate map feature:
 *   - pages/technician/tickets.php has single clickable Location column
 *   - pages/technician/ticket.php shows separate GPS Coordinate Longitude and Latitude fields
 *   - assets/js/tech-ticket-map.js provides NXTicketMap.openPin / openAllTickets
 *   - Ticket Location Map button on the list page
 *   - Leaflet CSS/JS loaded on both pages
 *   - GPS values are clickable to open map modal
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

session_start();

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

// ----------------------------------------------------------- JS file surface
$jsPath = $root . '/assets/js/tech-ticket-map.js';
check('tech-ticket-map.js exists', is_file($jsPath));
$js = file_get_contents($jsPath);
check('js targets techTicketMapModal', strpos($js, 'techTicketMapModal') !== false);
check('js initializes Leaflet map', strpos($js, 'L.map') !== false);
check('js uses OpenStreetMap tiles', strpos($js, 'openstreetmap.org') !== false);
check('js exposes NXTicketMap global', strpos($js, 'window.NXTicketMap') !== false);
check('js has openPin method', strpos($js, 'openPin') !== false);
check('js has openAllTickets method', strpos($js, 'openAllTickets') !== false);
check('js creates pin marker with L.divIcon', strpos($js, 'L.divIcon') !== false);
check('js uses featureGroup for multiple markers', strpos($js, 'L.featureGroup') !== false);
check('js uses fitBounds for multiple tickets', strpos($js, 'fitBounds') !== false);
check('js clears previous markers before adding new ones', strpos($js, 'clearLayers') !== false);

// -------------------------------------------------------- tickets.php surface
$ticketsPage = file_get_contents($root . '/pages/technician/tickets.php');
check('tickets page loads Leaflet CSS', strpos($ticketsPage, 'leaflet@1.9.4/dist/leaflet.css') !== false);
check('tickets page loads Leaflet JS', strpos($ticketsPage, 'leaflet@1.9.4/dist/leaflet.js') !== false);
check('tickets page loads tech-ticket-map.js', strpos($ticketsPage, 'tech-ticket-map.js') !== false);
check('tickets page has techTicketMapModal div', strpos($ticketsPage, 'id="techTicketMapModal"') !== false);
check('tickets page has techTicketMap div', strpos($ticketsPage, 'id="techTicketMap"') !== false);
check('tickets page has Location column header', strpos($ticketsPage, '<th>Location</th>') !== false);
check('tickets page no longer has Longitude column header', strpos($ticketsPage, '<th>Longitude</th>') === false);
check('tickets page no longer has Latitude column header', strpos($ticketsPage, '<th>Latitude</th>') === false);
check('tickets page no longer has GPS Coordinate column header', strpos($ticketsPage, '<th>GPS Coordinate</th>') === false);
check('tickets page Location cell shows lng, lat together', strpos($ticketsPage, 'htmlspecialchars($lng) ?>, <?= htmlspecialchars($lat)') !== false);
check('tickets page has Ticket Location Map button', strpos($ticketsPage, 'btnTicketLocationMap') !== false);
check('tickets page button calls NXTicketMap.openAllTickets', strpos($ticketsPage, 'NXTicketMap.openAllTickets') !== false);
check('tickets page GPS cells call NXTicketMap.openPin', substr_count($ticketsPage, 'NXTicketMap.openPin') >= 1);
check('tickets page has gps-clickable class', strpos($ticketsPage, 'gps-clickable') !== false);
check('tickets page DataTable targets column 10 (Action) as non-sortable', strpos($ticketsPage, 'targets: [0, 4, 10]') !== false);
check('tickets page DataTable sorts by column 9 (Created)', strpos($ticketsPage, '[[9, "desc"]]') !== false);
check('tickets page has map modal CSS styles', strpos($ticketsPage, '#techTicketMapModal .modal-dialog') !== false);

// --------------------------------------------------------- ticket.php surface
$ticketPage = file_get_contents($root . '/pages/technician/ticket.php');
check('ticket page loads Leaflet CSS', strpos($ticketPage, 'leaflet@1.9.4/dist/leaflet.css') !== false);
check('ticket page loads Leaflet JS', strpos($ticketPage, 'leaflet@1.9.4/dist/leaflet.js') !== false);
check('ticket page loads tech-ticket-map.js', strpos($ticketPage, 'tech-ticket-map.js') !== false);
check('ticket page has techTicketMapModal div', strpos($ticketPage, 'id="techTicketMapModal"') !== false);
check('ticket page has techTicketMap div', strpos($ticketPage, 'id="techTicketMap"') !== false);
check('ticket page has single Location label', strpos($ticketPage, '>Location</dt>') !== false);
check('ticket page no longer has separate GPS Coordinate Longitude dt', strpos($ticketPage, '>GPS Coordinate Longitude</dt>') === false);
check('ticket page no longer has separate GPS Coordinate Latitude dt', strpos($ticketPage, '>GPS Coordinate Latitude</dt>') === false);
check('ticket page Location field calls NXTicketMap.openPin', strpos($ticketPage, 'NXTicketMap.openPin') !== false);
check('ticket page Location shows lat, lng together', strpos($ticketPage, "gpsLat") !== false && strpos($ticketPage, "gpsLng") !== false);
check('ticket page has gps-clickable class', strpos($ticketPage, 'gps-clickable') !== false);
check('ticket page has map modal CSS styles', strpos($ticketPage, '#techTicketMapModal .modal-dialog') !== false);

// -------------------------------------------------------- GPS value rendering
check('tickets page renders longitude in Location cell', strpos($ticketsPage, 'htmlspecialchars($lng)') !== false);
check('tickets page renders latitude in Location cell', strpos($ticketsPage, 'htmlspecialchars($lat)') !== false);
check('tickets page shows em dash for missing GPS', strpos($ticketsPage, 'text-muted-c">—</span>') !== false);

// ----------------------------------------------------------- edge case: no GPS
check('tickets page onclick passes lat/lng to openPin', strpos($ticketsPage, "NXTicketMap.openPin('<?= htmlspecialchars(\$lat) ?>'") !== false);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
