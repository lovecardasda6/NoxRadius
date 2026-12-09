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

// ------------------------------------------------------------ nodes.php link
$nodesPage = file_get_contents($root . '/pages/networks/nodes.php');
check('nodes page exists', $nodesPage !== false);
check('nodes lat/lng links to live-map.php', strpos($nodesPage, 'live-map.php?focus_lat=') !== false);
check('nodes link passes focus_lng', strpos($nodesPage, 'focus_lng=') !== false);
check('nodes link passes focus_name', strpos($nodesPage, 'focus_name=') !== false);
check('nodes link passes focus_type', strpos($nodesPage, 'focus_type=') !== false);
check('nodes link passes focus_id', strpos($nodesPage, 'focus_id=') !== false);
check('nodes link rawurlencodes coordinates and name/type', strpos($nodesPage, "rawurlencode((string) \$node['latitude'])") !== false
    && strpos($nodesPage, "rawurlencode((string) \$node['longitude'])") !== false
    && strpos($nodesPage, "rawurlencode((string) \$node['name'])") !== false
    && strpos($nodesPage, "rawurlencode((string) \$node['type'])") !== false);
check('nodes link casts focus_id to int', strpos($nodesPage, "'. (int) \$node['id']") !== false || strpos($nodesPage, '(int) $node[\'id\']') !== false);
check('nodes link href is escaped', strpos($nodesPage, "htmlspecialchars(\$nodeMapUrl, ENT_QUOTES, 'UTF-8')") !== false);
check('nodes link shows geo icon and View on Live Map title', strpos($nodesPage, 'bi-geo-alt') !== false && strpos($nodesPage, 'View on Live Map') !== false);
check('nodes link has nowrap class', strpos($nodesPage, 'node-coord-link') !== false);
check('nodes keeps dash fallback when coords missing', strpos($nodesPage, '<span class="text-muted-c">—</span>') !== false
    && strpos($nodesPage, "\$node['latitude'] !== null") !== false);
check('nodes keeps # row-number column', strpos($nodesPage, '>#</th>') !== false);
check('nodes still guarded by networks.view', strpos($nodesPage, "auth_require_permission('networks.view')") !== false);

// URL building round-trip (same encoding formula as nodes.php)
$sampleNode = ['id' => 42, 'latitude' => '14.5995124', 'longitude' => '120.9842224', 'name' => 'NAP & Tower 1', 'type' => 'Access Point'];
$sampleUrl = 'live-map.php?focus_lat=' . rawurlencode((string) $sampleNode['latitude'])
    . '&focus_lng=' . rawurlencode((string) $sampleNode['longitude'])
    . '&focus_name=' . rawurlencode((string) $sampleNode['name'])
    . '&focus_type=' . rawurlencode((string) $sampleNode['type'])
    . '&focus_id=' . (int) $sampleNode['id'];
parse_str((string) parse_url($sampleUrl, PHP_URL_QUERY), $parsed);
check('sample url round-trips focus_lat', ($parsed['focus_lat'] ?? '') === '14.5995124');
check('sample url round-trips focus_name with ampersand', ($parsed['focus_name'] ?? '') === 'NAP & Tower 1');
check('sample url round-trips focus_type with space', ($parsed['focus_type'] ?? '') === 'Access Point');
check('sample url round-trips focus_id', ($parsed['focus_id'] ?? '') === '42');

// ------------------------------------------------------- live-map.php focus
$liveMap = file_get_contents($root . '/pages/networks/live-map.php');
check('live map page exists', $liveMap !== false);
check('live map still guarded by networks.view', strpos($liveMap, "auth_require_permission('networks.view')") !== false);
check('live map parses focus_type', strpos($liveMap, "\$_GET['focus_type']") !== false);
check('live map parses focus_id as int', strpos($liveMap, "(int) \$_GET['focus_id']") !== false);
check('live map clears focus_type/id when no valid focus', strpos($liveMap, "\$focusType = '';") !== false && strpos($liveMap, "\$focusId = 0;") !== false);
check('live map validates lat/lng range', strpos($liveMap, '$focusLat >= -90') !== false && strpos($liveMap, '$focusLng <= 180') !== false);
check('live map exposes NX_FOCUS with type and id', strpos($liveMap, 'NX_FOCUS') !== false
    && strpos($liveMap, "'type' => \$focusType") !== false && strpos($liveMap, "'id' => \$focusId") !== false);
check('live map styles node label tooltip', strpos($liveMap, '.node-label-tooltip') !== false);
check('live map styles focused label', strpos($liveMap, '.node-label-tooltip.is-focused') !== false);
check('live map styles label type line', strpos($liveMap, '.node-label-tooltip .node-label-type') !== false);

// Focus validation edge cases (mirrors the range rule in live-map.php)
$validateFocus = static function ($lat, $lng): bool {
    return $lat !== null && $lng !== null && is_finite((float) $lat) && is_finite((float) $lng)
        && (float) $lat >= -90 && (float) $lat <= 90 && (float) $lng >= -180 && (float) $lng <= 180;
};
check('valid focus accepted', $validateFocus(14.5995124, 120.9842224));
check('boundary focus accepted', $validateFocus(-90, 180));
check('out-of-range latitude rejected', !$validateFocus(91, 120));
check('out-of-range longitude rejected', !$validateFocus(14, 181));
check('missing focus rejected', !$validateFocus(null, null));
check('negative focus_id normalized in page', strpos($liveMap, 'if ($focusId < 0)') !== false);

// ------------------------------------------------------------ live-map.js
$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('live-map.js guards null focus', strpos($js, 'typeof focus.lat === "number"') !== false);
check('live-map.js reads focus id/type', strpos($js, 'focus.id') !== false && strpos($js, 'focus.type') !== false);
check('live-map.js binds permanent tooltip label', strpos($js, 'bindTooltip') !== false && strpos($js, 'permanent: true') !== false);
check('live-map.js labels above marker', strpos($js, 'direction: "top"') !== false);
check('live-map.js label uses node-label-tooltip class', strpos($js, 'node-label-tooltip') !== false);
check('live-map.js label shows node name', strpos($js, 'node-label-name') !== false && strpos($js, 'escHtml(name)') !== false);
check('live-map.js label shows node type', strpos($js, 'node-label-type') !== false && strpos($js, 'escHtml(type)') !== false);
check('live-map.js escapes label html', strpos($js, 'escHtml') !== false);
check('live-map.js marks focused label', strpos($js, 'is-focused') !== false);
check('live-map.js marks inactive label', strpos($js, 'is-inactive') !== false);
check('live-map.js colours markers by node type', strpos($js, 'markerColor = typeStyle.color') !== false && strpos($js, 'nodeTypeStyle') !== false);
check('live-map.js keeps parent line with line_color', strpos($js, 'L.polyline') !== false && strpos($js, 'color: lineColor') !== false);
check('live-map.js keeps coverage circle', strpos($js, 'radius: coverage') !== false && strpos($js, 'color: markerColor') !== false);
check('live-map.js opens focused node popup', strpos($js, 'focusNodeMarker.openPopup()') !== false);
check('live-map.js falls back to focus marker popup when no node matches', strpos($js, 'addFocusMarker().openPopup()') !== false);
check('live-map.js focus popup includes type when present', strpos($js, 'escHtml(focusType)') !== false);
check('live-map.js matches focused node by id', strpos($js, 'parseInt(nap.id, 10) === focusId') !== false);
check('live-map.js matches focused node by coords without id', strpos($js, 'Math.abs(lat - focus.lat)') !== false);
check('live-map.js handles empty map without focus', strpos($js, 'map.setView([14.6, 121.0], 11)') !== false);

// JS syntax check when a Node runtime is available (skipped, not failed, otherwise).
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
