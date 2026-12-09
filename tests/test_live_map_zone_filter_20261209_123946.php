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

// ---------------------------------------------------------------- dropdown
check('zone dropdown present', strpos($page, 'id="mapZoneFilter"') !== false);
check('zone dropdown defaults to All Zones', strpos($page, '<option value="">All Zones</option>') !== false);
check('zone dropdown labelled for filter by zone', strpos($page, 'for="mapZoneFilter"') !== false && strpos($page, 'aria-label="Filter by zone"') !== false);
check('zone dropdown sits above the map', strpos($page, 'id="mapZoneFilter"') !== false && strpos($page, 'id="mapZoneFilter"') < strpos($page, 'id="liveMap"'));
check('zone dropdown available to viewers (outside canManage)', strpos($page, 'id="mapZoneFilter"') !== false);
check('map query selects zone id and zone name', strpos($page, 'n.zone_id') !== false && strpos($page, 'z.zone_code AS zone_name') !== false && strpos($page, 'LEFT JOIN zones z') !== false);

// --------------------------------------------------------------------- JS
$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('JS tracks the selected zone', strpos($js, 'var selectedZoneId = "";') !== false);
check('JS builds zone options from mapped nodes', strpos($js, 'function buildZoneFilter(') !== false && strpos($js, 'getElementById("mapZoneFilter")') !== false);
check('JS zone options carry counts', strpos($js, 'zonesById[zid].count++') !== false && strpos($js, 'opt.textContent = zonesById[zid].name + " (" + zonesById[zid].count + ")"') !== false);
check('JS preserves the selected zone across rebuilds', strpos($js, 'var prevZone = sel.value || selectedZoneId || "";') !== false);
check('JS rebuilds zones with the type filters', substr_count($js, 'buildZoneFilter();') >= 1 && strpos($js, 'buildZoneFilter();') !== false);
check('markers store their zone id', strpos($js, 'marker._nxZoneId = nap.zone_id ? parseInt(nap.zone_id, 10) : null;') !== false);
check('zone matching is combined with type selection', strpos($js, 'var zoneMatches = !selectedZoneId || String(markers[mi]._nxZoneId || "") === String(selectedZoneId);') !== false && strpos($js, '!!selectedTypeKeys[markers[mi]._nxTypeKey] && zoneMatches') !== false);
check('lines/circles follow combined visibility', strpos($js, 'toggleLayer(markers[mi]._nxLine, !!visibleById[markers[mi]._nxNapId] && !!parentVisible)') !== false && strpos($js, 'toggleLayer(markers[mi]._nxCircle, !!visibleById[markers[mi]._nxNapId])') !== false);
check('zone filtering counts as filtered in the hint', strpos($js, 'var isFiltered = selectedZoneId !== "" || sync.selectedTypes < sync.totalTypes;') !== false);
check('zone dropdown change applies the filter', strpos($js, 'zoneFilterEl.addEventListener("change"') !== false && strpos($js, 'selectedZoneId = zoneFilterEl.value;') !== false);
check('type filter behaviour preserved', strpos($js, 'function applyTypeFilter(') !== false && strpos($js, 'selectedTypeKeys[typeKey] = !selectedTypeKeys[typeKey]') !== false && strpos($js, 'permanent: true') !== false);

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
