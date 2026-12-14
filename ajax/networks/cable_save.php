<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

auth_require_permission('networks.manage');
csrf_require();

$input = trim_inputs($_POST);
$id = (int) ($input['id'] ?? 0);
$code = trim((string) ($input['code'] ?? ''));
$rawCoreCount = trim((string) ($input['fiber_count'] ?? ($input['core_count'] ?? '')));
$lineColor = strtolower(trim((string) ($input['line_color'] ?? '')));
$notes = trim((string) ($input['notes'] ?? ''));
$fromNodeId = ($input['from_node_id'] ?? '') === '' ? null : (int) $input['from_node_id'];
$toNodeId = ($input['to_node_id'] ?? '') === '' ? null : (int) $input['to_node_id'];

if ($rawCoreCount === '' || !is_numeric($rawCoreCount) || (int) $rawCoreCount < 1 || (int) $rawCoreCount > 999) {
    json_response(false, 'Number of cores must be between 1 and 999.');
}
$fiberCount = (int) $rawCoreCount;

if (!preg_match('/^#[0-9a-fA-F]{6}$/', $lineColor)) {
    json_response(false, 'Cable color is required.');
}

if ($fromNodeId !== null && $toNodeId !== null && $fromNodeId === $toNodeId) {
    json_response(false, 'From node and To node cannot be the same node.');
}

// ---- route points: JSON array of [lat, lng] (bend / move points) ----
$rawRoute = trim((string) ($input['route_json'] ?? ''));
$decodedRoute = $rawRoute !== '' ? json_decode($rawRoute, true) : null;
if (!is_array($decodedRoute) || count($decodedRoute) < 2) {
    json_response(false, 'Draw at least 2 points for the cable line, then save.');
}
if (count($decodedRoute) > 500) {
    json_response(false, 'Cable line has too many points (maximum 500).');
}
$routePoints = [];
foreach ($decodedRoute as $point) {
    if (!is_array($point)) {
        json_response(false, 'Invalid cable route point.');
    }
    $lat = isset($point['lat']) ? $point['lat'] : ($point[0] ?? null);
    $lng = isset($point['lng']) ? $point['lng'] : ($point[1] ?? null);
    if (!is_numeric($lat) || !is_numeric($lng)) {
        json_response(false, 'Invalid cable route point.');
    }
    $lat = (float) $lat;
    $lng = (float) $lng;
    if (!is_finite($lat) || !is_finite($lng) || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        json_response(false, 'Cable route point is out of range.');
    }
    $routePoints[] = [round($lat, 7), round($lng, 7)];
}

// ---- per-core colors: optional JSON array of #RRGGBB, one per core ----
$rawCoreColors = trim((string) ($input['core_colors_json'] ?? ''));
$decodedCoreColors = null;
if ($rawCoreColors !== '') {
    $decodedCoreColors = json_decode($rawCoreColors, true);
} elseif (isset($_POST['core_colors']) && is_array($_POST['core_colors'])) {
    $decodedCoreColors = $_POST['core_colors'];
}
$coreColorsJson = null;
$coreColors = [];
if (is_array($decodedCoreColors) && $decodedCoreColors !== []) {
    foreach ($decodedCoreColors as $coreColor) {
        $coreColor = strtolower(trim((string) $coreColor));
        if ($coreColor === '') {
            $coreColor = $lineColor;
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $coreColor)) {
            json_response(false, 'Each core color must be a valid color.');
        }
        $coreColors[] = $coreColor;
    }
    $coreColors = array_slice($coreColors, 0, $fiberCount);
    while (count($coreColors) < $fiberCount) {
        $coreColors[] = $lineColor;
    }
    $coreColorsJson = json_encode($coreColors);
}

if ($fromNodeId !== null && db_fetch_one('SELECT id FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $fromNodeId]) === null) {
    json_response(false, 'Selected From node does not exist.');
}
if ($toNodeId !== null && db_fetch_one('SELECT id FROM nodes WHERE id = :id AND deleted_at IS NULL', ['id' => $toNodeId]) === null) {
    json_response(false, 'Selected To node does not exist.');
}

$status = 'active';
if (isset($input['status'])) {
    $status = $input['status'] === 'inactive' ? 'inactive' : 'active';
} elseif (!isset($input['is_active'])) {
    $status = 'inactive';
}

if ($code !== '') {
    $clashParams = ['code' => $code];
    $clashSql = 'SELECT id FROM cables WHERE code = :code AND deleted_at IS NULL';
    if ($id > 0) {
        $clashSql .= ' AND id <> :id';
        $clashParams['id'] = $id;
    }
    if (db_fetch_one($clashSql, $clashParams) !== null) {
        json_response(false, 'Cable name/code already exists.');
    }
}
if (strlen($code) > 50) {
    json_response(false, 'Cable name/code must be at most 50 characters.');
}

$data = [
    'fiber_count' => $fiberCount,
    'line_color' => $lineColor,
    'route_json' => json_encode($routePoints),
    'core_colors_json' => $coreColorsJson,
    'from_node_id' => $fromNodeId,
    'to_node_id' => $toNodeId,
    'status' => $status,
    'notes' => $notes !== '' ? $notes : null,
];

try {
    if ($id > 0) {
        $existing = db_fetch_one('SELECT * FROM cables WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
        if ($existing === null) {
            json_response(false, 'Cable not found.');
        }
        if ($code === '') {
            $code = (string) ($existing['code'] ?? '');
        }
        $data['code'] = $code !== '' ? $code : null;
        db_update('cables', audit_update_columns($data), 'id = :id', ['id' => $id]);
        $new = db_fetch_one('SELECT * FROM cables WHERE id = :id', ['id' => $id]);
        audit_log('cables', 'update', 'Updated fiber cable ' . ($new['code'] ?: ('#' . $id)) . ' (' . $fiberCount . ' cores)', audit_encode($existing), audit_encode($new));
        $cableId = $id;
    } else {
        $data['code'] = $code !== '' ? $code : null;
        $cableId = db_insert('cables', audit_add_columns($data));
        if ($code === '') {
            $code = 'FC-' . $cableId . '-' . $fiberCount . 'C';
            db_update('cables', ['code' => $code], 'id = :id', ['id' => $cableId]);
        }
        $new = db_fetch_one('SELECT * FROM cables WHERE id = :id', ['id' => $cableId]);
        audit_log('cables', 'add', 'Added fiber cable ' . $code . ' (' . $fiberCount . ' cores)', null, audit_encode($new));
    }
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}

json_response(true, $id > 0 ? 'Fiber cable updated successfully.' : 'Fiber cable added successfully.', [
    'id' => $cableId,
    'code' => $code,
    'fiber_count' => $fiberCount,
    'line_color' => $lineColor,
    'route' => $routePoints,
    'core_colors' => $coreColors,
    'from_node_id' => $fromNodeId,
    'to_node_id' => $toNodeId,
    'status' => $status,
    'notes' => $notes,
]);
