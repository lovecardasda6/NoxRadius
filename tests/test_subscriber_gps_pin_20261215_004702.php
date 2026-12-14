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

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];

// --------------------------------------------------------------------- page
$page = file_get_contents($root . '/pages/subscribers/view.php');
check('subscriber view page exists', $page !== false);
check('page still requires subscribers.view', strpos($page, "auth_require_permission('subscribers.view')") !== false);
check('GPS Coordinate pin button present', strpos($page, 'id="btnPinGps"') !== false && strpos($page, 'Pin location on map') !== false);
check('pin button is manager-gated in the GPS Coordinate stat', strpos($page, 'id="btnPinGps"') !== false && substr_count($page, '$canManage') >= 3);
check('Installation Address pin button present', strpos($page, 'id="btnPinGpsForm"') !== false && strpos($page, 'Pin on Map') !== false);
check('GPS pin modal present', strpos($page, 'id="gpsPinModal"') !== false && strpos($page, 'id="gpsPinMap"') !== false);
check('pin modal has lat/lng readout + confirm + clear controls', strpos($page, 'id="gpsPinLat"') !== false && strpos($page, 'id="gpsPinLng"') !== false && strpos($page, 'id="btnUseGpsPin"') !== false && strpos($page, 'id="btnClearGpsPin"') !== false);
check('Leaflet assets loaded only for managers', strpos($page, 'leaflet@1.9.4/dist/leaflet.css') !== false && strpos($page, 'leaflet@1.9.4/dist/leaflet.js') !== false);
check('page exposes NAP coordinates as picker fallback center', strpos($page, 'node_latitude:') !== false && strpos($page, 'node_longitude:') !== false);

// ----------------------------------------------------------------------- JS
check('JS opens pin modal in save and form modes', strpos($page, 'function openGpsPinModal(mode)') !== false && strpos($page, 'openGpsPinModal("save")') !== false && strpos($page, 'openGpsPinModal("form")') !== false);
check('JS click on map drops/moves the pin', strpos($page, 'gpsPinMap.on("click"') !== false && strpos($page, 'gpsPinSet(e.latlng)') !== false);
check('JS pin marker is draggable with live readout', strpos($page, 'gpsPinMarker.on("drag"') !== false && strpos($page, 'gpsPinMarker.on("dragend"') !== false && strpos($page, 'function gpsPinReadout()') !== false);
check('JS saves pins through existing quick_update location endpoint', strpos($page, 'ajax/subscribers/quick_update.php') !== false && strpos($page, 'field: "location"') !== false && strpos($page, 'latitude: lat') !== false && strpos($page, 'longitude: lng') !== false);
check('JS form mode fills profile lat/lng inputs instead of saving', strpos($page, '$("#latitude").val(lat)') !== false && strpos($page, '$("#longitude").val(lng)') !== false);
check('JS clear pin posts empty coordinates with confirmation', strpos($page, 'gpsPinSave("", ""') !== false && strpos($page, 'Clear the GPS pin?') !== false);
check('JS centers on subscriber, then NAP, then default view', strpos($page, 'subData.node_latitude') !== false && strpos($page, 'L.latLng(12.8797, 121.774)') !== false);
check('JS falls back to first mapped node when subscriber/NAP have no GPS', strpos($page, 'fallback_latitude:') !== false && strpos($page, 'subData.fallback_latitude') !== false && strpos($page, '$gpsFallbackNode') !== false);

// ----------------------------------------------------------------- endpoint
$endpoint = file_get_contents($root . '/ajax/subscribers/quick_update.php');
check('quick_update requires subscribers.manage + CSRF', strpos($endpoint, "auth_require_permission('subscribers.manage')") !== false && strpos($endpoint, 'csrf_require()') !== false);
check('quick_update location case validates lat/lng together', strpos($endpoint, "case 'location':") !== false && strpos($endpoint, 'Latitude and longitude must be provided together.') !== false);
check('quick_update location case validates ranges', strpos($endpoint, 'Invalid latitude.') !== false && strpos($endpoint, 'Invalid longitude.') !== false);
check('quick_update audits location updates', strpos($endpoint, "audit_log('subscribers', 'update'") !== false);

foreach (['pages/subscribers/view.php', 'ajax/subscribers/quick_update.php'] as $lintFile) {
    $lintOut = [];
    $lintCode = 0;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($root . '/' . $lintFile) . ' 2>&1', $lintOut, $lintCode);
    check('php -l clean: ' . $lintFile, $lintCode === 0);
}

// ------------------------------------------- endpoint round-trip (restored)
$subscriber = db_fetch_one('SELECT id, latitude, longitude FROM subscribers WHERE deleted_at IS NULL ORDER BY id LIMIT 1');
check('a subscriber exists for the endpoint round-trip', $subscriber !== null);

if ($subscriber !== null) {
    $phaseFile = tempnam(sys_get_temp_dir(), 'gps_pin_phase_') . '.php';
    file_put_contents($phaseFile, <<<'PHP'
<?php
declare(strict_types=1);
$post = json_decode(base64_decode((string) ($argv[1] ?? '')), true);
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin'];
$_SESSION['csrf_token'] = 'test-token-for-gps-pin-check';
$_POST = is_array($post) ? $post : [];
$_POST['csrf_token'] = 'test-token-for-gps-pin-check';
$_SERVER['REQUEST_METHOD'] = 'POST';
require 'ENDPOINT_PATH';
PHP
    );
    $phaseCode = str_replace('ENDPOINT_PATH', $root . '/ajax/subscribers/quick_update.php', (string) file_get_contents($phaseFile));
    file_put_contents($phaseFile, $phaseCode);

    $runPhase = function (array $post) use ($phaseFile): ?array {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($phaseFile) . ' ' . escapeshellarg(base64_encode((string) json_encode($post))) . ' 2>nul';
        $out = [];
        $code = 0;
        exec($cmd, $out, $code);
        $lines = array_values(array_filter(explode("\n", trim(implode("\n", $out))), static fn ($l) => str_starts_with(trim($l), '{')));
        $last = $lines ? trim(end($lines)) : '';
        $decoded = $last !== '' ? json_decode($last, true) : null;
        return is_array($decoded) ? $decoded : null;
    };

    $subId = (int) $subscriber['id'];
    $origLat = $subscriber['latitude'];
    $origLng = $subscriber['longitude'];

    $set = $runPhase(['id' => $subId, 'field' => 'location', 'latitude' => '9.617', 'longitude' => '123.868']);
    check('endpoint saves pinned coordinates', $set !== null && ($set['success'] ?? false) === true);
    $after = db_fetch_one('SELECT latitude, longitude FROM subscribers WHERE id = :id', ['id' => $subId]);
    check('database stores pinned coordinates', $after !== null
        && abs((float) $after['latitude'] - 9.617) < 0.0000001
        && abs((float) $after['longitude'] - 123.868) < 0.0000001);

    // Always restore the subscriber's original coordinates (or clear them).
    $restore = $runPhase([
        'id' => $subId,
        'field' => 'location',
        'latitude' => $origLat === null ? '' : (string) $origLat,
        'longitude' => $origLng === null ? '' : (string) $origLng,
    ]);
    check('endpoint restores original coordinates', $restore !== null && ($restore['success'] ?? false) === true);
    $restored = db_fetch_one('SELECT latitude, longitude FROM subscribers WHERE id = :id', ['id' => $subId]);
    $restoredOk = $restored !== null && (
        ($origLat === null && $restored['latitude'] === null && $restored['longitude'] === null)
        || ($origLat !== null && abs((float) $restored['latitude'] - (float) $origLat) < 0.0000001
            && abs((float) $restored['longitude'] - (float) $origLng) < 0.0000001)
    );
    check('database coordinates restored after round-trip', $restoredOk);

    @unlink($phaseFile);
}

echo "\nResult: $pass passed, $fail failed\n";
exit($fail > 0 ? 1 : 0);
