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
check('live map query exposes parent_id for line filtering', strpos($page, 'p.id AS parent_id') !== false);
check('live map still cache-busts live-map.js', strpos($page, 'live-map.js?v=') !== false);

// --------------------------------------------------------- icon filter bar
check('funnel dropdown button removed', strpos($page, 'id="btnMapTypeFilter"') === false);
check('funnel dropdown menu removed', strpos($page, 'id="mapTypeFilterMenu"') === false);
check('old checkbox list removed', strpos($page, 'id="mapTypeFilterList"') === false);
check('old funnel badge removed', strpos($page, 'id="mapFilterBadge"') === false);
check('old None button removed', strpos($page, 'id="mapFilterNoneBtn"') === false);
check('icon filter bar present above the map', strpos($page, 'id="mapTypeFilterBar"') !== false
    && strpos($page, 'id="mapTypeFilterBar"') < strpos($page, 'id="liveMap"'));
check('filter bar is a flex row', strpos($page, 'id="mapTypeFilterBar" class="d-flex flex-wrap align-items-center gap-1 mb-2"') !== false);
check('filter bar has Filter by type group label', strpos($page, 'aria-label="Filter by type"') !== false);
check('filter bar rendered without the old manager header button', strpos($page, 'id="mapTypeFilterBar"') !== false
    && strpos($page, 'id="btnAddMapNode"') === false);

// --------------------------------------------------------------------- JS
$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('JS builds the icon filter bar from mapped nodes', strpos($js, 'function buildTypeFilters(') !== false && strpos($js, 'mapTypeFilterBar') !== false);
check('JS applies type filter', strpos($js, 'function applyTypeFilter(') !== false);
check('JS keeps selected types in selectedTypeKeys state', strpos($js, 'var selectedTypeKeys = null;') !== false);
check('JS groups types case-insensitively', strpos($js, 'toLowerCase()') !== false && strpos($js, '_nxTypeKey') !== false);
check('JS stores nap id/type/parent on each marker', strpos($js, 'marker._nxNapId') !== false && strpos($js, 'marker._nxParentId') !== false);
check('JS stores parent line ref on each marker', strpos($js, 'marker._nxLine') !== false);
check('JS stores coverage circle ref on each marker', strpos($js, 'marker._nxCircle') !== false);
check('JS toggles layers by filter selection', strpos($js, 'map.hasLayer') !== false && strpos($js, 'map.removeLayer') !== false);
check('connection line only shown when parent also visible', strpos($js, 'visibleById[markers[mi]._nxParentId]') !== false);
check('filter rebuild keeps previous selections and defaults new types on', strpos($js, 'nextSelected[key]') !== false && strpos($js, 'hasOwnProperty.call(selectedTypeKeys, key)') !== false);
check('filter bar includes per-type counts', strpos($js, 'typesByKey[key].count++') !== false && strpos($js, 'badge.textContent = String(typeInfo.count)') === false || strpos($js, 'countBadge.textContent = String(typeInfo.count)') !== false);
check('filter buttons are icon + count badge (no text label span)', strpos($js, 'map-type-filter-btn') !== false && strpos($js, 'data-type-key') !== false && strpos($js, 'text.textContent = typeInfo.label') === false);
check('filter button tooltip/aria label carries type and count', strpos($js, 'btn.title = typeInfo.label') !== false && strpos($js, 'aria-label') !== false);
check('filter gives each type an icon', strpos($js, 'function typeIcon(') !== false && strpos($js, 'bi-lightning-charge-fill') !== false && strpos($js, 'bi-tools') !== false && strpos($js, 'bi-person-fill') !== false && strpos($js, 'bi-hdd-rack') !== false);
check('filter bar uses one delegated click handler', strpos($js, 'filterBar.addEventListener("click"') !== false && strpos($js, 'closest("button")') !== false);
check('clicking a type icon toggles only that type', strpos($js, 'selectedTypeKeys[typeKey] = !selectedTypeKeys[typeKey]') !== false);
check('All icon button selects every type', strpos($js, 'btn.id === "mapFilterAllBtn"') !== false && strpos($js, 'selectedTypeKeys[key] = true') !== false);
check('active type icons are filled, inactive are faded', strpos($js, 'btn-primary') !== false && strpos($js, 'opacity-50') !== false);
check('type icons expose pressed state', strpos($js, 'aria-pressed') !== false);
check('hint shows filtered count', strpos($js, 'point(s) shown') !== false && strpos($js, 'mapPointCountHint') !== false);
check('filter is built on initial load and after adding a node', substr_count($js, 'buildTypeFilters();') >= 3);
check('newly added node type is force-selected', strpos($js, 'selectedTypeKeys[newTypeKey] = true') !== false);
check('empty-map path still builds the filter bar', strpos($js, 'No mapped types') !== false);
check('per-type marker colours and labels preserved', strpos($js, 'markerColor = typeStyle.color') !== false && strpos($js, 'permanent: true') !== false);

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
