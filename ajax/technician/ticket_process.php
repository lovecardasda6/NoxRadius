<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/technician.php';
require_once __DIR__ . '/../../helpers/audit.php';
require_once __DIR__ . '/../../helpers/subscribers.php';

tech_require();
tech_require_permission('tickets.process');
csrf_require();

$input = trim_inputs($_POST);
$userId = tech_user_id();
$id = (int) ($input['id'] ?? 0);

if ($id <= 0) {
    json_response(false, 'Invalid ticket ID.');
}

$existing = db_fetch_one('SELECT * FROM tickets WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
if ($existing === null) {
    json_response(false, 'Ticket not found.');
}

$validStatuses = ['open', 'in_progress', 'resolved', 'closed', 'complete'];
$status = isset($input['status']) && in_array($input['status'], $validStatuses, true) ? $input['status'] : $existing['status'];

$validPriorities = ['low', 'medium', 'high', 'urgent'];
$priority = isset($input['priority']) && in_array($input['priority'], $validPriorities, true) ? $input['priority'] : $existing['priority'];

$validTicketStatuses = ['on_going', 'delayed', 'rescheduled', 'cancelled', 'escalate', 'complete'];
$hasTicketStatus = array_key_exists('ticket_status', $input);
$ticketStatus = $hasTicketStatus
    ? (in_array($input['ticket_status'], $validTicketStatuses, true) ? $input['ticket_status'] : null)
    : ($existing['ticket_status'] ?? null);

$data = [
    'status' => $status,
    'priority' => $priority,
    'description' => $input['description'] ?? $existing['description'],
    'resolved_at' => in_array($status, ['resolved', 'complete'], true) ? date('Y-m-d H:i:s') : ($status !== 'resolved' && $existing['status'] === 'resolved' ? null : $existing['resolved_at']),
];

if ($hasTicketStatus) {
    $data['ticket_status'] = $ticketStatus;
}

$isComplete = ($ticketStatus ?? '') === 'complete';

if ($isComplete && $status !== 'complete' && $status !== 'resolved' && $status !== 'closed') {
    $data['status'] = 'complete';
    $data['resolved_at'] = date('Y-m-d H:i:s');
    $status = 'complete';
}
$isInstall = ($existing['type'] ?? '') === 'install';

try {
    db_update('tickets', audit_update_columns($data), 'id = :id', ['id' => $id]);

    if ($isComplete && $isInstall) {
        $formSubId = (int) ($input['tag_subscriber_id'] ?? 0);

        if ($formSubId > 0) {
            $sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $formSubId]);
            if ($sub === null) {
                json_response(false, 'Subscriber not found.');
            }
            $subscriberId = $formSubId;
            if ((int) ($existing['subscriber_id'] ?? 0) !== $subscriberId) {
                db_update('tickets', audit_update_columns(['subscriber_id' => $subscriberId]), 'id = :id', ['id' => $id]);
                $existing['subscriber_id'] = $subscriberId;
            }
        } else {
            if (!empty($existing['subscriber_id'])) {
                db_update('tickets', audit_update_columns(['subscriber_id' => null]), 'id = :id', ['id' => $id]);
                $existing['subscriber_id'] = null;
            }
            $subscriberId = 0;
            json_response(false, 'Tag a subscriber before completing this install ticket.');
        }

        $napId = ($input['complete_nap_id'] ?? '') === '' ? null : (int) $input['complete_nap_id'];
        $napPort = trim((string) ($input['complete_nap_port'] ?? ''));
        $onuSerial = trim((string) ($input['complete_onu_serial'] ?? ''));
        $resolution = trim((string) ($input['complete_resolution'] ?? ''));
        $findings = trim((string) ($input['complete_findings'] ?? ''));
        $rxPower = ($input['complete_rx_power'] ?? '') === '' ? null : (float) $input['complete_rx_power'];
        $txPower = ($input['complete_tx_power'] ?? '') === '' ? null : (float) $input['complete_tx_power'];
        $pppoeUser = trim((string) ($input['complete_pppoe_user'] ?? ''));
        $speedTest = trim((string) ($input['complete_speed_test'] ?? ''));

        if ($napId !== null) {
            $nap = db_fetch_one('SELECT id FROM nodes WHERE id = :id AND deleted_at IS NULL AND type IN ("NAP", "Access Point")', ['id' => $napId]);
            if ($nap === null) {
                json_response(false, 'Invalid NAP.');
            }
        }

        $sub = db_fetch_one('SELECT * FROM subscribers WHERE id = :id AND deleted_at IS NULL', ['id' => $subscriberId]);
        if ($sub !== null) {
            $subUpdate = [];

            if ($napId !== null) {
                $subUpdate['node_id'] = $napId;
            }
            if ($napPort !== '') {
                $subUpdate['port_number'] = $napPort;
            }

            $completeLat = ($input['complete_latitude'] ?? '') === '' ? null : (float) $input['complete_latitude'];
            $completeLng = ($input['complete_longitude'] ?? '') === '' ? null : (float) $input['complete_longitude'];
            if ($completeLat !== null && $completeLng !== null) {
                $subUpdate['latitude'] = $completeLat;
                $subUpdate['longitude'] = $completeLng;
            }

            if ($pppoeUser !== '' && $pppoeUser !== ($sub['pppoe_username'] ?? '')) {
                $dup = db_fetch_one('SELECT id FROM subscribers WHERE pppoe_username = :u AND id <> :id', ['u' => $pppoeUser, 'id' => $subscriberId]);
                if ($dup !== null) {
                    json_response(false, 'PPPoE username is already taken.');
                }
                $subUpdate['pppoe_username'] = $pppoeUser;
            }

            if (empty($sub['pppoe_username'])) {
                $genUser = subscriber_generate_username($sub['first_name'] ?? '', $sub['last_name'] ?? '', $sub['middle_name'] ?? null);
                $base = $genUser;
                $attempt = 0;
                while (true) {
                    $candidate = $attempt === 0 ? $base : $base . $attempt;
                    $dup = db_fetch_one('SELECT id FROM subscribers WHERE pppoe_username = :u AND id <> :id', ['u' => $candidate, 'id' => $subscriberId]);
                    if ($dup === null) {
                        $subUpdate['pppoe_username'] = $candidate;
                        break;
                    }
                    $attempt++;
                    if ($attempt > 999) {
                        break;
                    }
                }
            }

            if (empty($sub['radius_password'])) {
                $subUpdate['radius_password'] = subscriber_generate_pin();
            }

            if (empty($sub['auth_type'])) {
                $subUpdate['auth_type'] = 'pppoe';
            }
            if (empty($sub['auth_field'])) {
                $subUpdate['auth_field'] = 'radius';
            }
            if (($sub['simultaneous_use'] ?? null) === null) {
                $subUpdate['simultaneous_use'] = 1;
            }
            if (($sub['status'] ?? '') !== 'active') {
                $subUpdate['status'] = 'active';
            }

            if (!empty($subUpdate)) {
                db_update('subscribers', audit_update_columns($subUpdate), 'id = :id', ['id' => $subscriberId]);
            }
        }

        if ($onuSerial !== '') {
            $existingOnu = db_fetch_one('SELECT id FROM subscriber_onu WHERE subscriber_id = :id', ['id' => $subscriberId]);
            if ($existingOnu === null) {
                $dupSerial = db_fetch_one('SELECT id FROM subscriber_onu WHERE ont_serial = :serial AND subscriber_id <> :id', ['serial' => $onuSerial, 'id' => $subscriberId]);
                if ($dupSerial === null) {
                    db_insert('subscriber_onu', [
                        'subscriber_id' => $subscriberId,
                        'ont_serial' => $onuSerial,
                        'created_by' => $userId,
                    ]);
                }
            } else {
                db_update('subscriber_onu', [
                    'ont_serial' => $onuSerial,
                    'updated_by' => $userId,
                ], 'id = :id', ['id' => (int) $existingOnu['id']]);
            }
        }

        $ticketImages = $_POST['ticket_images'] ?? [];
        if (!is_array($ticketImages)) {
            $ticketImages = [];
        }
        $ticketImages = array_slice($ticketImages, 0, 5);
        foreach ($ticketImages as $imgData) {
            $imgData = trim((string) $imgData);
            if ($imgData === '') continue;
            $mimeType = 'image/jpeg';
            if (preg_match('/^data:([^;]+);/', $imgData, $m)) {
                $mimeType = $m[1];
            }
            db_insert('ticket_images', [
                'ticket_id' => $id,
                'image_data' => $imgData,
                'file_name' => 'ticket_' . $id . '_' . microtime(true),
                'mime_type' => $mimeType,
                'created_by' => $userId,
            ]);
            if ($subscriberId > 0) {
                db_insert('subscriber_documents', [
                    'subscriber_id' => $subscriberId,
                    'ticket_id' => $id,
                    'document_type' => 'image',
                    'image_data' => $imgData,
                    'file_name' => 'ticket_' . $id . '_' . microtime(true),
                    'mime_type' => $mimeType,
                    'created_by' => $userId,
                ]);
            }
        }

        $appFormImg = trim((string) ($_POST['application_form_image'] ?? ''));
        if ($appFormImg !== '' && $subscriberId > 0) {
            $mimeType = 'image/jpeg';
            if (preg_match('/^data:([^;]+);/', $appFormImg, $m)) {
                $mimeType = $m[1];
            }
            db_insert('subscriber_documents', [
                'subscriber_id' => $subscriberId,
                'ticket_id' => $id,
                'document_type' => 'application_form',
                'image_data' => $appFormImg,
                'file_name' => 'app_form_' . $id . '_' . microtime(true),
                'mime_type' => $mimeType,
                'created_by' => $userId,
            ]);
        }
    }

    if ($isComplete) {
        $completeLatitude = ($input['complete_latitude'] ?? '') === '' ? null : (float) $input['complete_latitude'];
        $completeLongitude = ($input['complete_longitude'] ?? '') === '' ? null : (float) $input['complete_longitude'];
        $gpsUpdate = [];
        if ($completeLatitude !== null) {
            $gpsUpdate['complete_latitude'] = $completeLatitude;
        }
        if ($completeLongitude !== null) {
            $gpsUpdate['complete_longitude'] = $completeLongitude;
        }

        $teamCompRaw = trim((string) ($input['team_composition'] ?? ''));
        if ($teamCompRaw !== '') {
            $teamComp = json_decode($teamCompRaw, true);
            if (is_array($teamComp)) {
                $gpsUpdate['team_composition'] = json_encode($teamComp);
            }
        }
        if (!empty($gpsUpdate)) {
            db_update('tickets', audit_update_columns($gpsUpdate), 'id = :id', ['id' => $id]);
        }
    }

    $new = db_fetch_one('SELECT * FROM tickets WHERE id = :id', ['id' => $id]);
    audit_log('tickets', 'process', 'Processed ticket #' . $id . ' -> ' . ($ticketStatus ?? $status), audit_encode($existing), audit_encode($new));

    json_response(true, 'Ticket processed successfully.', ['id' => $id, 'status' => $status]);
} catch (Throwable $e) {
    json_response(false, 'Database error occurred.', [], 500);
}
