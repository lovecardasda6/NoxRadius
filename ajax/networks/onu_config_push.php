<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/onu_config.php';

auth_require_permission('networks.manage');
csrf_require();

$input = json_decode(file_get_contents('php://input'), true);
$input = trim_inputs(is_array($input) ? $input : []);

$oltId = (int) ($input['olt_id'] ?? 0);
$ponPort = (int) ($input['pon_port'] ?? 0);
$onuIndex = (int) ($input['onu_index'] ?? 0);

if ($oltId <= 0 || $ponPort <= 0 || $onuIndex <= 0) {
    json_response(false, 'Invalid OLT / PON / ONU reference.');
}

ignore_user_abort(true);
set_time_limit(0);

try {
    $olt = db_fetch_one('SELECT id, model, management_ip FROM olt_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $oltId]);
    if ($olt === null) {
        json_response(false, 'OLT device not found.');
    }

    $onu = db_fetch_one(
        'SELECT ol.*, o.model AS olt_model FROM onu_link_status ol
         JOIN olt_devices o ON o.id = ol.olt_id
         WHERE ol.olt_id = :olt AND ol.pon_port = :pon AND ol.onu_index = :onu',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );
    if ($onu === null) {
        json_response(false, 'Connected ONU not found for this OLT / PON / ONU.');
    }

    onu_config_save($oltId, $ponPort, $onuIndex, $input);
    onu_config_mark_pushed($oltId, $ponPort, $onuIndex);

    audit_log(
        'networks',
        'update',
        'Pushed ONU configuration to ' . $olt['model'] . ' PON ' . $ponPort . ' / ONU ' . $onuIndex,
        null,
        ['olt_id' => $oltId, 'pon_port' => $ponPort, 'onu_index' => $onuIndex]
    );

    json_response(true, 'ONU configuration saved and pushed.');
} catch (Throwable $e) {
    json_response(false, 'Pushing configuration failed.', ['error' => $e->getMessage()], 500);
}