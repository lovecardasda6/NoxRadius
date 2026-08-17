<?php

declare(strict_types=1);

/**
 * Tests for zone map feature on LOS subscribers page:
 *   - zones.php shows "Show in Maps" button per zone
 *   - zone map modal with Leaflet rendering
 *   - NAP data per zone with parent info and line_color
 *   - NX_ZONE_NAPS JS global is populated
 *   - Subscriber pins on map with dashed lines to their NAP
 *   - NAP popup shows NAP info + subscriber count only
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
ob_start();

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

$losPage = file_get_contents($root . '/pages/networks/los-subscribers.php');

check('page fetches zone NAP data with parent info', strpos($losPage, 'n.parent_id') !== false && strpos($losPage, 'p.name AS parent_name') !== false);
check('page fetches parent_latitude/longitude', strpos($losPage, 'p.latitude AS parent_latitude') !== false && strpos($losPage, 'p.longitude AS parent_longitude') !== false);
check('page fetches n.line_color', strpos($losPage, 'n.line_color') !== false);
check('page fetches n.zone_id', strpos($losPage, 'n.zone_id') !== false);
check('page builds zoneNapData array', strpos($losPage, 'zoneNapData') !== false);
check('page has NX_ZONE_NAPS JS global', strpos($losPage, 'NX_ZONE_NAPS') !== false);
check('page has zoneMapModal div', strpos($losPage, 'id="zoneMapModal"') !== false);
check('page has zoneNapMap div', strpos($losPage, 'id="zoneNapMap"') !== false);
check('page has btn-zone-map button class', strpos($losPage, 'btn-zone-map') !== false);
check('page has zoneMapTitle span', strpos($losPage, 'id="zoneMapTitle"') !== false);
check('page has renderZoneMap JS function', strpos($losPage, 'renderZoneMap') !== false);
check('page uses L.layerGroup for zone map', strpos($losPage, 'L.layerGroup') !== false);
check('page draws polylines for parent connections', strpos($losPage, 'L.polyline') !== false);
check('page uses line_color for polyline color', strpos($losPage, 'lineColor') !== false);
check('page renders NAP coverage circles', strpos($losPage, 'coverage_m') !== false && strpos($losPage, 'L.circle') !== false);
check('page uses escHtml for popup content', strpos($losPage, 'escHtml(nap.name)') !== false);
check('page fits bounds on zone map', strpos($losPage, 'fitBounds') !== false);
check('page queries subscribers per NAP with GPS', strpos($losPage, 'napSubscriberMap') !== false && strpos($losPage, 's.latitude') !== false && strpos($losPage, 's.longitude') !== false);
check('page includes subscribers in zoneNapData', strpos($losPage, "'subscribers' => \$napSubscriberMap[\$napId]") !== false);
check('page plots subscriber markers on map', strpos($losPage, 'subMarker') !== false || strpos($losPage, 'L.circleMarker([subLat, subLng]') !== false);
check('page draws dashed lines from subscriber to NAP', strpos($losPage, "dashArray: '4,4'") !== false);
check('page NAP popup shows subscriber count', strpos($losPage, 'subCount') !== false);
check('page subscriber popup links to profile', strpos($losPage, '/subscribers/view.php?id=') !== false);
check('page subscriber popup shows link_state color', strpos($losPage, 'dotColor') !== false);
check('page subscriber popup shows NAP name', strpos($losPage, '<strong>NAP:</strong>') !== false);

$output = ob_get_clean();
echo ($pass + $fail) . " checks: $pass passed, $fail failed\n";
echo $output;
exit($fail === 0 ? 0 : 1);
