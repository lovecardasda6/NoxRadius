<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';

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

check('live map page exists', is_file($root . '/pages/networks/live-map.php'));
check('live-map.js exists', is_file($root . '/assets/js/live-map.js'));

$page = file_get_contents($root . '/pages/networks/live-map.php');
check('live map guarded by permission', strpos($page, "auth_require_permission('networks.view')") !== false);
check('live map has Leaflet CSS', strpos($page, 'leaflet@1.9.4/dist/leaflet.css') !== false);
check('live map has Leaflet JS', strpos($page, 'leaflet@1.9.4/dist/leaflet.js') !== false);
check('live map has map container', strpos($page, 'id="liveMap"') !== false);
check('live map queries nodes with coords', strpos($page, 'WHERE n.latitude IS NOT NULL') !== false);
check('live map exposes parent coords', strpos($page, 'p.latitude AS parent_latitude') !== false && strpos($page, 'p.longitude AS parent_longitude') !== false);
check('live map exposes NX_NAPS', strpos($page, 'NX_NAPS') !== false);
check('live map includes live-map.js', strpos($page, 'assets/js/live-map.js') !== false);
check('live map has stat tiles', strpos($page, 'NAP Locations') !== false);
check('live map no longer placeholder', strpos($page, 'templates/placeholder.php') === false);

$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js initializes map', strpos($js, 'L.map') !== false);
check('live-map.js uses circle markers', strpos($js, 'L.circleMarker') !== false);
check('live-map.js markers coloured by node type', strpos($js, 'markerColor = typeStyle.color') !== false && strpos($js, 'function nodeTypeStyle(') !== false);
check('live-map.js type palette includes repair red', strpos($js, '"#dc2626"') !== false);
check('live-map.js draws parent line', strpos($js, 'L.polyline') !== false);
check('live-map.js uses line color for parent line', strpos($js, 'color: lineColor') !== false);
check('live-map.js draws coverage radius', strpos($js, 'L.circle([lat, lng]') !== false);
check('live-map.js radius matches marker color', strpos($js, 'color: markerColor') !== false);
check('live-map.js uses coverage_m as radius', strpos($js, 'radius: coverage') !== false);
check('live-map.js escapes popup html', strpos($js, 'escHtml') !== false);
check('live-map.js fits bounds', strpos($js, 'fitBounds') !== false);

$sidebar = file_get_contents($root . '/templates/partials/sidebar.php');
check('sidebar has Live Map under Networks', strpos($sidebar, "'label' => 'Live Map'") !== false);
check('sidebar gates Live Map by permission', strpos($sidebar, "'page' => 'live-map'") !== false && strpos($sidebar, "'permission' => 'networks.view'") !== false);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
