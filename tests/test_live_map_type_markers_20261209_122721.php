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

$page = file_get_contents($root . '/pages/networks/live-map.php');
check('live map page exists', $page !== false);
check('live map still requires networks.view', strpos($page, "auth_require_permission('networks.view')") !== false);
check('live map still cache-busts live-map.js', strpos($page, 'live-map.js?v=') !== false);

// ------------------------------------------------------------- marker CSS
check('type marker wrapper has no box styling', strpos($page, '.nx-type-marker-icon') !== false && strpos($page, 'background: transparent') !== false);
check('type marker is a coloured circle', strpos($page, '.nx-type-marker {') !== false && strpos($page, '--nx-type-color: #2563eb') !== false && strpos($page, 'border-radius: 50%') !== false);
check('type marker has a pointer tip in the type colour', strpos($page, '.nx-type-marker::after') !== false && strpos($page, 'border-top-color: var(--nx-type-color)') !== false);
check('focused marker gets an orange ring and grows', strpos($page, '.nx-type-marker.is-focused') !== false && strpos($page, 'border-color: #d97706') !== false && strpos($page, 'scale(1.18)') !== false);
check('inactive marker is faded and desaturated', strpos($page, '.nx-type-marker-icon.is-inactive .nx-type-marker') !== false && strpos($page, 'grayscale(0.45)') !== false);

// --------------------------------------------------------------------- JS
$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('JS defines a per-type style map', strpos($js, 'function nodeTypeStyle(') !== false);
check('JS marker colour comes from the type style', strpos($js, 'var markerColor = typeStyle.color;') !== false);
check('node markers are divIcon pins with the type icon', strpos($js, 'L.divIcon({') !== false && strpos($js, 'nx-type-marker') !== false && strpos($js, 'typeStyle.icon') !== false);
check('node markers are real Leaflet markers', strpos($js, 'L.marker([lat, lng]') !== false);
check('pin colour is passed through the CSS variable', strpos($js, '--nx-type-color:') !== false);
check('focused node marker is raised above the others', strpos($js, 'zIndexOffset: isFocusNode ? 1000 : 0') !== false);
check('inactive nodes use the inactive marker class', strpos($js, '" is-inactive"') !== false);
check('node tooltips sit above the taller pin', strpos($js, '[0, -40]') !== false);
check('coverage circle still uses the marker (type) colour', strpos($js, 'color: markerColor') !== false && strpos($js, 'fillColor: markerColor') !== false && strpos($js, 'radius: coverage') !== false);
check('parent lines still use the node line colour', strpos($js, 'color: lineColor') !== false && strpos($js, 'L.polyline') !== false);
check('labels and popups still rendered', strpos($js, 'permanent: true') !== false && strpos($js, 'bindPopup(popupHtml') !== false);
check('focus marker remains a distinct orange circle', strpos($js, 'fillColor: "#d97706"') !== false);

// ------------------------------------------------------- palette coverage
$expectedStyles = [
    'nap' => ['bi-hdd-rack', '#2563eb'],
    'distribution' => ['bi-diagram-3', '#7c3aed'],
    'electric post' => ['bi-lightning-charge-fill', '#d97706'],
    'repair location' => ['bi-tools', '#dc2626'],
    'subscriber location' => ['bi-person-fill', '#db2777'],
    'olt' => ['bi-broadcast', '#0891b2'],
    'access point' => ['bi-wifi', '#0284c7'],
    'tower' => ['bi-broadcast-tower', '#92400e'],
];
foreach ($expectedStyles as $type => [$icon, $color]) {
    check("type '$type' uses $icon on $color", strpos($js, '"' . $icon . '"') !== false && strpos($js, '"' . $color . '"') !== false);
}
check('unknown types fall back to a gray tag marker', strpos($js, 'bi-tag-fill') !== false && strpos($js, '#6b7280') !== false);
check('filter strip icons reuse the same type icons', strpos($js, 'function typeIcon(key)') !== false && strpos($js, 'nodeTypeStyle(key).icon') !== false);

$nodeBin = trim((string) @shell_exec('where node 2>nul'));
if ($nodeBin !== '') {
    $nodeBin = strtok($nodeBin, "\r\n");
    $out = [];
    $code = 1;
    exec('"' . $nodeBin . '" --check ' . escapeshellarg($root . '/assets/js/live-map.js') . ' 2>&1', $out, $code);
    check('live-map.js passes node --check', $code === 0);
} else {
    echo "SKIP: live-map.js node --check (node not on PATH)\n";
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
