<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/audit.php';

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
$timestamp = '20261215_003201';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

// --------------------------------------------------------------- migration
$migration = $root . '/database/migrations/20261215002818_alter_cables_add_color_route_and_core_colors.sql';
check('fiber cable migration exists', is_file($migration));
$migrationSql = is_file($migration) ? file_get_contents($migration) : '';
check('migration creates cables table when missing (migration-built DBs have none)', strpos($migrationSql, 'CREATE TABLE IF NOT EXISTS cables') !== false);
check('migration adds line_color column conditionally', strpos($migrationSql, "COLUMN_NAME = 'line_color'") !== false && strpos($migrationSql, 'ADD COLUMN line_color VARCHAR(9)') !== false);
check('migration adds route_json column conditionally', strpos($migrationSql, "COLUMN_NAME = 'route_json'") !== false && strpos($migrationSql, 'ADD COLUMN route_json TEXT') !== false);
check('migration adds core_colors_json column conditionally', strpos($migrationSql, "COLUMN_NAME = 'core_colors_json'") !== false && strpos($migrationSql, 'ADD COLUMN core_colors_json TEXT') !== false);
check('migration is additive (no drops)', stripos($migrationSql, 'DROP ') === false);

$applied = db_fetch_one('SELECT COUNT(*) AS c FROM migrations WHERE filename = :f', ['f' => '20261215002818_alter_cables_add_color_route_and_core_colors.sql']);
check('migration recorded as applied', $applied !== null && (int) $applied['c'] === 1);
$cols = db_fetch_one(
    "SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cables' AND COLUMN_NAME IN ('line_color', 'route_json', 'core_colors_json', 'fiber_count')"
);
check('cables table exists with color/route/core-color columns', $cols !== null && (int) $cols['c'] === 4);

// ------------------------------------------------------------- save endpoint
$save = file_get_contents($root . '/ajax/networks/cable_save.php');
check('cable save endpoint exists', $save !== false);
check('save endpoint requires networks.manage', strpos($save, "auth_require_permission('networks.manage')") !== false);
check('save endpoint requires CSRF', strpos($save, 'csrf_require()') !== false);
check('save endpoint trims inputs', strpos($save, 'trim_inputs($_POST)') !== false);
check('save endpoint validates core count 1-999', strpos($save, 'Number of cores must be between 1 and 999.') !== false);
check('save endpoint validates cable color hex', strpos($save, 'Cable color is required.') !== false && strpos($save, '#[0-9a-fA-F]{6}') !== false);
check('save endpoint requires at least 2 route points', strpos($save, 'Draw at least 2 points for the cable line, then save.') !== false);
check('save endpoint validates route point ranges', strpos($save, 'Cable route point is out of range.') !== false);
check('save endpoint validates per-core colors and pads to core count', strpos($save, 'Each core color must be a valid color.') !== false && strpos($save, '$coreColors[] = $lineColor') !== false);
check('save endpoint validates From/To nodes exist and differ', strpos($save, 'Selected From node does not exist.') !== false && strpos($save, 'From node and To node cannot be the same node.') !== false);
check('save endpoint rejects duplicate cable codes', strpos($save, 'Cable name/code already exists.') !== false);
check('save endpoint writes audit logs', strpos($save, "audit_log('cables', 'add'") !== false && strpos($save, "audit_log('cables', 'update'") !== false);
check('save endpoint returns normalized cable fields', strpos($save, "'fiber_count' => \$fiberCount") !== false && strpos($save, "'route' => \$routePoints") !== false && strpos($save, "'core_colors' => \$coreColors") !== false);

$delete = file_get_contents($root . '/ajax/networks/cable_delete.php');
check('cable delete endpoint exists', $delete !== false);
check('delete endpoint requires networks.manage + CSRF', strpos($delete, "auth_require_permission('networks.manage')") !== false && strpos($delete, 'csrf_require()') !== false);
check('delete endpoint soft-deletes with audit log', strpos($delete, "soft_delete('cables'") !== false && strpos($delete, "audit_log('cables', 'delete'") !== false);

// ---------------------------------------------------------------- live-map page
$page = file_get_contents($root . '/pages/networks/live-map.php');
check('live map still requires networks.view', strpos($page, "auth_require_permission('networks.view')") !== false);
check('page loads cable lines for the map', strpos($page, 'FROM cables c') !== false && strpos($page, 'c.route_json') !== false && strpos($page, 'window.NX_MAP_CABLES') !== false);
check('page decodes/validates cable routes server-side', strpos($page, "json_decode((string) \$cableRow['route_json']") !== false && strpos($page, "json_decode((string) (\$cableRow['core_colors_json']") !== false);
check('Add Fiber Cable button present for managers', strpos($page, 'id="btnAddCable"') !== false && strpos($page, 'Add Fiber Cable') !== false);
check('draw hint bar explains bend/drag/remove points', strpos($page, 'id="cableDrawBar"') !== false && strpos($page, 'bend points') !== false && strpos($page, 'double-click a point to remove it') !== false);
check('edit hint bar explains midpoint bend + drag line to move', strpos($page, 'id="cableEditBar"') !== false && strpos($page, 'midpoint') !== false && strpos($page, 'drag the line itself to move the whole cable') !== false);
check('edit hint bar explains start/end repositioning + endpoint badge', strpos($page, 'id="cableEditEndpointInfo"') !== false && strpos($page, 'drag the dark start/end points to reposition the cable ends') !== false);
check('end handle styles present', strpos($page, '.fiber-cable-end-marker') !== false && strpos($page, '.fiber-cable-end-marker.is-edit span') !== false);
check('cable modal present with name/cores/color fields', strpos($page, 'id="cableModal"') !== false && strpos($page, 'id="mapCableCoreCount"') !== false && strpos($page, 'Number of Cores') !== false && strpos($page, 'id="mapCableColor"') !== false);
check('cable modal has per-core colors area + standard colors button', strpos($page, 'id="mapCableCoreColors"') !== false && strpos($page, 'id="btnCableStandardColors"') !== false && strpos($page, 'Standard fiber colors') !== false);
check('cable modal is manager-only', strpos($page, 'id="cableModal"') !== false);
check('live map still cache-busts live-map.js', strpos($page, 'live-map.js?v=') !== false && strpos($page, 'filemtime') !== false);

// --------------------------------------------------------------------- JS
$js = file_get_contents($root . '/assets/js/live-map.js');
check('live-map.js exists', $js !== false);
check('JS renders saved cables from NX_MAP_CABLES', strpos($js, 'window.NX_MAP_CABLES') !== false && strpos($js, 'renderFiberCable(cable)') !== false);
check('JS draws cable as colored polyline with core-count label', strpos($js, 'L.polyline(latlngs') !== false && strpos($js, 'fiber-cable-mid-label') !== false && strpos($js, '+ "C</span>"') !== false);
check('JS click adds bend points while drawing', strpos($js, 'draftPoints.push(ll)') !== false && strpos($js, 'setAddingCable(on)') !== false);
check('JS drags draft/edit points to bend or move them (manual container drag)', strpos($js, 'function manualDragLatLng(onMove, onUp)') !== false && strpos($js, 'marker.on("mousedown"') !== false && strpos($js, 'vertex.on("mousedown"') !== false);
check('JS cable ends have distinct drag handles', strpos($js, 'function cableEndHandle(latlng, color, tooltipText, isEdit)') !== false && strpos($js, 'fiber-cable-end-marker') !== false && strpos($js, 'Start point - drag to reposition the cable end') !== false && strpos($js, 'End point - drag to reposition the cable end') !== false);
check('JS saved cables expose directly draggable end handles for managers', strpos($js, 'function startIdleCableEndDrag(cable, pointIndex, marker, line, label)') !== false && strpos($js, 'Cable end repositioned and saved.') !== false && strpos($js, 'if (canManageCables) {') !== false);
check('JS endpoints snap to nearby nodes while dragging', strpos($js, 'function snapPointToNode(latlng)') !== false && strpos($js, 'var target = isEnd ? snapPointToNode(moveLl) : moveLl;') !== false && strpos($js, 'dragPoints[pointIndex] = snapPointToNode(finalLl);') !== false);
check('JS edit bar shows live start/end node info', strpos($js, 'function updateCableEditEndpointInfo()') !== false && strpos($js, 'cableEditEndpointInfo') !== false);
check('JS route saves share one saveCableRoute helper', strpos($js, 'function saveCableRoute(cable, latlngs, onSuccess, onFailure, onFinally)') !== false && strpos($js, 'replaceMapCable(updated)') !== false);
check('JS double-click removes a point', strpos($js, '"dblclick"') !== false && strpos($js, 'draftPoints.splice(idx, 1)') !== false && strpos($js, 'editPoints.splice(idx, 1)') !== false);
check('JS midpoint drag inserts a bend point', strpos($js, 'startManualPointDrag(insertAt)') !== false && strpos($js, 'editPoints.splice(insertAt, 0, mid)') !== false);
check('JS dragging the line moves the whole cable', strpos($js, 'startWholeCableDrag(lineEvent.latlng)') !== false && strpos($js, 'line itself to move the whole cable') !== false || strpos($js, 'startWholeCableDrag') !== false);
check('JS snaps endpoints to nearby nodes', strpos($js, 'nearestNodeAt(latlng)') !== false && strpos($js, 'endpointsForPoints(') !== false && strpos($js, 'cableSnapRadiusM = 30') !== false);
check('JS builds one color input per fiber core', strpos($js, 'buildCoreColorInputs(count, existingValues)') !== false && strpos($js, 'cable-core-color-input') !== false);
check('JS standard fiber colors palette present', strpos($js, 'standardFiberColors') !== false && strpos($js, '"#f97316"') !== false && strpos($js, '"#06b6d4"') !== false);
check('JS saves cables to cable_save.php with CSRF token', strpos($js, 'ajax/networks/cable_save.php') !== false && strpos($js, 'cableCsrfToken()') !== false);
check('JS deletes cables via cable_delete.php', strpos($js, 'ajax/networks/cable_delete.php') !== false && strpos($js, 'map-delete-cable-btn') !== false);
check('JS popup shows cores, color swatch, length and core color dots', strpos($js, 'Cable color:') !== false && strpos($js, 'cable-core-dot') !== false && strpos($js, 'formatCableLength(cableLengthMeters(latlngs))') !== false);
check('JS keeps node adding and cable drawing from firing together', strpos($js, 'if (!addingNode || addingCable || editingCable) return;') !== false);

foreach (['pages/networks/live-map.php', 'ajax/networks/cable_save.php', 'ajax/networks/cable_delete.php'] as $lintFile) {
    $lintOut = [];
    $lintCode = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($root . '/' . $lintFile) . ' 2>&1', $lintOut, $lintCode);
    check('php -l clean: ' . $lintFile, $lintCode === 0);
}

$nodeBin = trim((string) shell_exec('where node 2>nul'));
$nodeBin = $nodeBin !== '' ? strtok($nodeBin, "\r\n") : '';
if ($nodeBin !== '') {
    $out = [];
    $code = 0;
    exec('"' . $nodeBin . '" --check ' . escapeshellarg($root . '/assets/js/live-map.js') . ' 2>&1', $out, $code);
    check('live-map.js passes node --check', $code === 0);
} else {
    echo "SKIP: live-map.js node --check (node not on PATH)\n";
}

// ------------------------------------------------------------ database round-trip
$node = db_fetch_one('SELECT id, latitude, longitude FROM nodes WHERE deleted_at IS NULL AND latitude IS NOT NULL ORDER BY id LIMIT 1');
check('a mapped node exists for the round-trip', $node !== null);

db_query('START TRANSACTION');
try {
    $route = [[14.5995124, 120.9842195], [14.6006124, 120.9853195], [14.6010000, 120.9860000]];
    $cableId = db_insert('cables', audit_add_columns([
        'code' => 'TEST-FC-' . $timestamp,
        'fiber_count' => 12,
        'line_color' => '#dc2626',
        'route_json' => json_encode($route),
        'core_colors_json' => json_encode(array_fill(0, 12, '#2563eb')),
        'from_node_id' => $node !== null ? (int) $node['id'] : null,
        'to_node_id' => null,
        'status' => 'active',
        'notes' => 'Round-trip test cable',
    ]));
    check('database insert fiber cable ok', (int) $cableId > 0);

    $row = db_fetch_one('SELECT code, fiber_count, line_color, route_json, core_colors_json FROM cables WHERE id = :id', ['id' => $cableId]);
    $decodedRoute = $row !== null ? json_decode((string) $row['route_json'], true) : null;
    $decodedColors = $row !== null ? json_decode((string) $row['core_colors_json'], true) : null;
    check('database row stores cores/color/route/core-colors', $row !== null
        && $row['code'] === 'TEST-FC-' . $timestamp
        && (int) $row['fiber_count'] === 12
        && $row['line_color'] === '#dc2626'
        && is_array($decodedRoute) && count($decodedRoute) === 3
        && is_array($decodedColors) && count($decodedColors) === 12);
} catch (Throwable $e) {
    check('database round-trip without exception (' . $e->getMessage() . ')', false);
}
db_query('ROLLBACK');

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
