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
check('live map still guarded by networks.view', strpos($page, "auth_require_permission('networks.view')") !== false);
check('live map queries nodes with coords', strpos($page, 'WHERE n.latitude IS NOT NULL') !== false);
check('live map selects node id/name/type', strpos($page, 'n.id, n.name, n.type') !== false);
check('live-map.js is cache-busted with filemtime version', strpos($page, 'live-map.js?v=') !== false && strpos($page, 'filemtime') !== false);
check('card header explains labels show node + type', strpos($page, 'labels show node + type') !== false);

// Label box styling
check('label tooltip is a solid box', strpos($page, '.node-label-tooltip') !== false && strpos($page, 'background: #ffffff') !== false);
check('label tooltip has strong border and shadow', strpos($page, 'border: 1px solid #4b5563') !== false && strpos($page, 'box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35)') !== false);
check('label type is an uppercase pill', strpos($page, '.node-label-tooltip .node-label-type') !== false
    && strpos($page, 'text-transform: uppercase') !== false && strpos($page, 'border-radius: 999px') !== false);
check('label arrow restored', strpos($page, '.node-label-tooltip::before') !== false && strpos($page, 'display: none') === false || strpos($page, 'border-top-color: #ffffff') !== false);
check('focused label highlighted', strpos($page, '.node-label-tooltip.is-focused') !== false && strpos($page, 'border-color: #d97706') !== false);
check('inactive label dimmed with !important (beats Leaflet inline opacity)', strpos($page, '.node-label-tooltip.is-inactive') !== false && strpos($page, 'opacity: 0.75 !important') !== false);
check('NX_NAPS and NX_FOCUS still exposed', strpos($page, 'NX_NAPS') !== false && strpos($page, 'NX_FOCUS') !== false);

$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('label binds a permanent tooltip', strpos($js, 'bindTooltip') !== false && strpos($js, 'permanent: true') !== false);
check('label shows above the marker', strpos($js, 'direction: "top"') !== false);
check('label html shows node name first line', strpos($js, 'node-label-name') !== false && strpos($js, 'escHtml(name)') !== false);
check('label html puts type on its own line', strpos($js, "'<br><span class=\"node-label-type\">'") !== false && strpos($js, 'escHtml(type)') !== false);
check('label escapes name and type', substr_count($js, 'escHtml(') >= 4);
check('label uses node-label-tooltip class', strpos($js, 'node-label-tooltip') !== false);
check('focused label class applied', strpos($js, 'is-focused') !== false);
check('inactive label class applied', strpos($js, 'is-inactive') !== false);
check('markers rendered with per-type colours', strpos($js, 'markerColor = typeStyle.color') !== false && strpos($js, 'nodeTypeStyle') !== false);
check('focused node still matched by id and popup opened', strpos($js, 'parseInt(nap.id, 10) === focusId') !== false && strpos($js, 'focusNodeMarker.openPopup()') !== false);
check('focus popup still shows type', strpos($js, 'escHtml(focusType)') !== false);
check('null focus still guarded', strpos($js, 'typeof focus.lat === "number"') !== false);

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
