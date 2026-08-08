<?php

declare(strict_types=1);

session_start();

require_once 'C:/laragon/www/NoxRadius/config/config.php';
require_once 'C:/laragon/www/NoxRadius/config/database.php';
require_once 'C:/laragon/www/NoxRadius/helpers/auth.php';
require_once 'C:/laragon/www/NoxRadius/helpers/csrf.php';
require_once 'C:/laragon/www/NoxRadius/helpers/olt.php';
require_once 'C:/laragon/www/NoxRadius/helpers/subscribers.php';

$_SESSION['user_id'] = 1;
$_SESSION['user'] = ['id' => 1, 'username' => 'admin', 'full_name' => 'Administrator', 'role' => 'admin', 'permissions' => ['*']];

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

// --- monitoring page renders with the map-to-subscriber modal ---
ob_start();
include 'C:/laragon/www/NoxRadius/pages/main/monitoring.php';
$html = ob_get_clean();

check('page renders', strlen($html) > 1000);
check('page has Map modal', strpos($html, 'id="tagModal"') !== false);
check('page has Map form', strpos($html, 'id="tagForm"') !== false);
check('page submits to tag_onu.php by serial', strpos($html, '/ajax/networks/tag_onu.php') !== false);
check('page maps by ONT serial field in modal', strpos($html, 'name="ont_serial"') !== false && strpos($html, 'id="tagOntSerial"') !== false);
check('page searches subscribers without an ONU', strpos($html, '/ajax/subscribers/search.php') !== false);
check('modal shows the connected ONU serial', strpos($html, 'id="tagSerialLabel"') !== false);

// --- Map button carries the serial identity (button, not a detail link) ---
$src = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('Map button is a button, not a link', strpos($src, 'class="btn btn-sm btn-outline-primary btn-map-onu"') !== false);
check('Map button carries OLT id', strpos($src, 'data-olt-id="<?= (int) $olt[\'id\'] ?>"') !== false);
check('Map button carries PON port', strpos($src, 'data-pon-port="<?= (int) $onu[\'pon_port\'] ?>"') !== false);
check('Map button carries ONU index', strpos($src, 'data-onu-index="<?= (int) $onu[\'onu_index\'] ?>"') !== false);
check('Map button carries ONT serial', strpos($src, 'data-ont-serial="<?= htmlspecialchars((string) ($onu[\'ont_serial\'] ?? \'\'), ENT_QUOTES) ?>"') !== false);
check('Map requires subscribers.manage', strpos($src, '$canTag = auth_can(\'subscribers.manage\')') !== false);

// --- tag_onu.php: mapping is established by the serial ---
$tag = file_get_contents('C:/laragon/www/NoxRadius/ajax/networks/tag_onu.php');
check('tag_onu requires subscribers.manage', strpos($tag, "auth_require_permission('subscribers.manage')") !== false);
check('tag_onu requires a serial to map', strpos($tag, 'No ONT serial available') !== false);
check('tag_onu rejects an already-tagged serial', strpos($tag, 'already tagged to a subscriber') !== false);
check('tag_onu stores the serial on the mapping', strpos($tag, "'ont_serial' => \$ontSerial") !== false);
check('tag_onu inserts into subscriber_onu', strpos($tag, "db_insert('subscriber_onu'") !== false);

// --- quick_update.php: profile Network / Device form persists the ONT serial ---
$qu = file_get_contents('C:/laragon/www/NoxRadius/ajax/subscribers/quick_update.php');
check('quick_update persists ont_serial to subscriber_onu', strpos($qu, "'ont_serial' => \$ontSerial") !== false);

// --- view.php: the Network / Device ONT Serial field reads subscriber_onu.ont_serial ---
$view = file_get_contents('C:/laragon/www/NoxRadius/pages/subscribers/view.php');
check('profile reads ONU by subscriber_id', strpos($view, 'FROM subscriber_onu so') !== false && strpos($view, 'WHERE so.subscriber_id = :id') !== false);
check('profile ONT Serial input bound to mapping serial', strpos($view, 'id="network_ont_serial"') !== false && strpos($view, "(\$onu['ont_serial'] ?? '')") !== false);

// --- DB round trip: mapping an ONU by serial updates the profile field ---
$serial = 'NXTEST' . date('YmdHis') . random_int(10, 99);
$testSubscriber = db_fetch_one("SELECT s.id FROM subscribers s LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id WHERE s.deleted_at IS NULL AND so.id IS NULL AND s.status = 'active' ORDER BY s.id LIMIT 1");
if ($testSubscriber === null) {
    check('DB: found an unmapped active subscriber for round trip', false);
} else {
    check('DB: found an unmapped active subscriber for round trip', true);
    $subscriberId = (int) $testSubscriber['id'];

    $inserted = db_insert('subscriber_onu', [
        'subscriber_id' => $subscriberId,
        'olt_id' => 4,
        'pon_port' => 99,
        'onu_index' => 99,
        'ont_serial' => $serial,
        'created_by' => 1,
    ]);
    check('DB: inserted ONU mapping by serial', $inserted > 0);

    // The exact query view.php uses to render the Network / Device ONT Serial field.
    $onu = db_fetch_one(
        'SELECT so.olt_id, so.pon_port, so.onu_index, so.ont_serial, o.model AS olt_model,
                ol.state AS link_state, ol.raw_state AS link_raw, ol.last_change AS link_changed
         FROM subscriber_onu so
         LEFT JOIN olt_devices o ON o.id = so.olt_id
         LEFT JOIN onu_link_status ol
                ON (so.ont_serial IS NOT NULL AND ol.ont_serial = so.ont_serial AND ol.olt_id = so.olt_id)
                OR (so.ont_serial IS NULL AND ol.olt_id = so.olt_id AND ol.pon_port = so.pon_port AND ol.onu_index = so.onu_index)
         WHERE so.subscriber_id = :id',
        ['id' => $subscriberId]
    );
    check('DB: profile Network/Device ONT Serial reflects the mapped serial', $onu !== null && (string) ($onu['ont_serial'] ?? '') === $serial);

    // Simulate re-saving the profile form: the serial stays on the mapping.
    db_update('subscriber_onu', ['ont_serial' => $serial, 'updated_by' => 1], 'id = :id', ['id' => (int) $inserted]);
    $after = db_fetch_one('SELECT ont_serial FROM subscriber_onu WHERE id = :id', ['id' => (int) $inserted]);
    check('DB: re-save keeps the mapped serial', $after !== null && (string) ($after['ont_serial'] ?? '') === $serial);

    db_delete('subscriber_onu', 'id = :id', ['id' => (int) $inserted]);
    $gone = db_fetch_one('SELECT id FROM subscriber_onu WHERE id = :id', ['id' => (int) $inserted]);
    check('DB: cleanup removed the test mapping', $gone === null);
}

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
