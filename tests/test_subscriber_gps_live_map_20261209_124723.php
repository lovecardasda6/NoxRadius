<?php

declare(strict_types=1);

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

// ------------------------------------------------------- subscriber profile
$view = file_get_contents($root . '/pages/subscribers/view.php');
check('subscriber view exists', $view !== false);
check('GPS link built from subscriber lat/lng', strpos($view, "'/pages/live-maps/index.php?focus_lat='") !== false && strpos($view, "rawurlencode((string) \$s['latitude'])") !== false && strpos($view, "rawurlencode((string) \$s['longitude'])") !== false);
check('GPS link passes the subscriber name', strpos($view, "'&focus_name='") !== false);
check('GPS coordinate opens Live Maps in a new tab', strpos($view, 'target="_blank" rel="noopener" title="Open in Live Maps"') !== false);
check('coordinate text is inside the link', strpos($view, '<i class="bi bi-map"></i> <?= htmlspecialchars($gps) ?>') !== false);
check('GPS falls back to a dash without coordinates', strpos($view, '$mapHref !== \'\'') !== false);

// --------------------------------------------------------- live maps page
$liveMaps = file_get_contents($root . '/pages/live-maps/index.php');
check('live maps page parses focus params', strpos($liveMaps, 'focus_lat') !== false && strpos($liveMaps, 'NX_FOCUS') !== false);
check('live maps cache-busts subscribers-map.js', strpos($liveMaps, 'subscribers-map.js?v=') !== false && strpos($liveMaps, 'filemtime') !== false);
$techMaps = file_get_contents($root . '/pages/technician/live-maps.php');
check('technician live maps also cache-busts the shared script', strpos($techMaps, 'subscribers-map.js?v=') !== false);

// --------------------------------------------------------------------- JS
$js = file_get_contents($root . '/assets/js/subscribers-map.js');
check('subscribers-map.js exists', $js !== false);
check('focus is range/finite guarded', strpos($js, 'typeof focus.lat === "number"') !== false && strpos($js, 'isFinite(focus.lat)') !== false);
$earlyView = strpos($js, 'if (hasFocus) {');
$earlySetView = strpos($js, 'map.setView([focus.lat, focus.lng], 16);');
$drawNapsCall = strpos($js, 'drawNaps();');
check('view is set before vector layers are drawn (avoids Leaflet _bounds crash)', $earlyView !== false && $earlySetView !== false && $drawNapsCall !== false && $earlySetView < $drawNapsCall);
check('focus marker is kept and its popup auto-opens', strpos($js, 'var focusMarker = null;') !== false && strpos($js, 'focusMarker.openPopup()') !== false);
check('final view also centres on the focus at zoom 16', substr_count($js, 'map.setView([focus.lat, focus.lng], 16)') >= 2);
check('subscriber pins still rendered', strpos($js, 'L.marker([lat, lng]') !== false && strpos($js, 'bi-geo-alt-fill') !== false);
check('focus popup shows name and coords', strpos($js, 'focus.name || "Focus Location"') !== false && strpos($js, 'focus.lat.toFixed(6)') !== false);

$nodeBin = trim((string) @shell_exec('where node 2>nul'));
if ($nodeBin !== '') {
    $nodeBin = strtok($nodeBin, "\r\n");
    $out = [];
    $code = 1;
    exec('"' . $nodeBin . '" --check ' . escapeshellarg($root . '/assets/js/subscribers-map.js') . ' 2>&1', $out, $code);
    check('subscribers-map.js passes node --check', $code === 0);
} else {
    echo "SKIP: subscribers-map.js node --check (node not on PATH)\n";
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
