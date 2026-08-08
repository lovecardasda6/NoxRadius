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

// --- page renders without runtime/SQL errors ---
ob_start();
include 'C:/laragon/www/NoxRadius/pages/main/monitoring.php';
$html = ob_get_clean();

check('page renders', strlen($html) > 1000);
check('page has Poll All OLTs button', strpos($html, 'id="pollAllBtn"') !== false);
check('page keeps monitoring permission guard', strpos(file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php'), "auth_require_permission('networks.view')") !== false);

// --- Authorized tab: subscriber-centric table ---
check('page has Authorized section', strpos($html, 'id="sectionAuthorized"') !== false);
check('page has subscriber table', strpos($html, 'id="authorizedTable"') !== false);
check('page has Account ID column', strpos($html, '>Account ID</th>') !== false);
check('page has Subscriber column', strpos($html, '>Subscriber</th>') !== false);
check('page has Status column', strpos($html, '>Status</th>') !== false);
check('page has OLT column', strpos($html, '>OLT</th>') !== false);
check('page has PON / ONU column', strpos($html, '>PON / ONU</th>') !== false);
check('page has Serial column', strpos($html, '>Serial</th>') !== false);
check('page has ONU Status column', strpos($html, '>ONU Status</th>') !== false);
check('page has Last Regist column', strpos($html, '>Last Regist</th>') !== false);
check('page has Last Deregist column', strpos($html, '>Last Deregist</th>') !== false);
check('page has Deregist Reason column', strpos($html, '>Deregist Reason</th>') !== false);
check('page has Alive Time column', strpos($html, '>Alive Time</th>') !== false);
check('page has ONU Rx column', strpos($html, '>ONU Rx</th>') !== false);
check('page has OLT Rx column', strpos($html, '>OLT Rx</th>') !== false);
check('page has Authorized stat tile', strpos($html, 'Authorized Accounts') !== false);

// --- Authorized data: active + suspended only, ONU status mapped to profile ---
$src = file_get_contents('C:/laragon/www/NoxRadius/pages/main/monitoring.php');
check('query filters to active subscribers only', strpos($src, 's.status = "active"') !== false && strpos($src, 's.status IN ("active", "suspended")') === false);
check('unauthorized excludes mapped ONUs regardless of account status', strpos($src, "\$onu['subscriber_id'] !== null") !== false);

// --- single current ONU row per subscriber (serial + slot tiebreak) ---
check('authorized join resolves one current ONU row per subscriber', strpos($src, 'SELECT ol2.id') !== false && strpos($src, 'FROM onu_link_status ol2') !== false && strpos($src, 'LIMIT 1') !== false);
check('authorized join prefers the row at the mapped ONU slot', strpos($src, 'ol2.pon_port = so.pon_port AND ol2.onu_index = so.onu_index') !== false);
check('authorized join orders by last_seen fallback', strpos($src, 'ol2.last_seen DESC') !== false);
check('authorized query keeps serial-first identity', strpos($src, 'ol2.ont_serial = so.ont_serial') !== false);
check('authorized query keeps PON/ONU slot fallback for serial-less rows', strpos($src, 'so.ont_serial IS NULL AND so.olt_id IS NOT NULL') !== false);

// --- DB: authorized query never yields duplicate subscriber rows ---
$dbIds = array_column(
    db_fetch_all(
        'SELECT s.id
         FROM subscribers s
         LEFT JOIN subscriber_onu so ON so.subscriber_id = s.id
         LEFT JOIN onu_link_status ol ON (
                (so.ont_serial IS NOT NULL
                 AND ol.ont_serial = so.ont_serial
                 AND ol.olt_id = IFNULL(so.olt_id, ol.olt_id)
                 AND ol.id = (
                     SELECT ol2.id
                     FROM onu_link_status ol2
                     WHERE ol2.ont_serial = so.ont_serial
                       AND ol2.olt_id = IFNULL(so.olt_id, ol2.olt_id)
                     ORDER BY
                            (ol2.olt_id = so.olt_id AND ol2.pon_port = so.pon_port AND ol2.onu_index = so.onu_index) DESC,
                            ol2.last_seen DESC,
                            ol2.id DESC
                     LIMIT 1
                 ))
                OR (so.ont_serial IS NULL AND so.olt_id IS NOT NULL
                    AND ol.olt_id = so.olt_id AND ol.pon_port = so.pon_port AND ol.onu_index = so.onu_index)
         )
         WHERE s.deleted_at IS NULL AND s.status = "active"'
    ),
    'id'
);
check('DB: no duplicate subscriber rows in authorized query', count($dbIds) === count(array_unique($dbIds)));
check('DB: active accounts returned by authorized query', count($dbIds) > 0);
check('query soft-delete filter on subscribers', strpos($src, 's.deleted_at IS NULL') !== false);
check('query maps subscriber_onu to onu_link_status', strpos($src, 'LEFT JOIN onu_link_status') !== false && strpos($src, 'subscriber_onu so') !== false);
check('query joins olt_devices for OLT label', strpos($src, 'LEFT JOIN olt_devices o') !== false);
check('authorized table row number column wired', strpos($html, 'api.column(0, { order: "applied" }).nodes()') !== false);
check('authorized table default order by name', strpos($html, 'order: [[2, "asc"]]') !== false);

// --- Authorized rows map ONU status + live PON index ---
check('authorized rows carry live PON/ONU mapping', strpos($src, '$livePon') !== false && strpos($src, '$liveOnu') !== false);
check('authorized rows link to ONU info', strpos($src, 'btn-view-onu') !== false && strpos($src, 'onu-info.php?olt_id=') !== false);
check('authorized rows link to subscriber profile', strpos($src, '/pages/subscribers/view.php?id=') !== false);
check('authorized rows show offline reason (raw state)', strpos($src, 'link_raw') !== false);
check('authorized rows show deregist reason when offline', strpos($src, 'last_deregist_reason') !== false);
check('authorized rows use state color/label helpers', strpos($src, 'olt_state_color') !== false && strpos($src, 'olt_state_label') !== false);
check('no ONT badge for unmapped', strpos($src, 'No ONT') !== false);
check('Unknown badge when no polled link', strpos($src, 'Unknown') !== false);

// --- Unauthorized tab: ONLY polled ONUs not mapped to a subscriber's ONT serial ---
check('page has Unauthorized section', strpos($html, 'id="sectionUnauthorized"') !== false);
check('unauthorized filters to serials not mapped to a subscriber', strpos($src, "\$onu['subscriber_id'] !== null") !== false && strpos($src, 'continue; // serial is mapped to a subscriber') !== false);
check('unauthorized keeps per-OLT ONU tables', strpos($src, 'olt-onu-table') !== false);
check('unauthorized keeps unregistered badge style', strpos($src, 'bg-unregistered') !== false);
check('unauthorized keeps per-OLT poll button', strpos($src, 'btn-poll-olt') !== false);
check('unauthorized tab hidden when every serial is mapped', strpos($src, '$unauthorizedTotal > 0') !== false && strpos($src, 'id="tabUnauthorizedBtn"') !== false);
check('unauthorized tab badge uses unmapped count', strpos($src, '$unauthorizedTotal') !== false);

// --- DB: only unmapped ONUs belong in the Unauthorized tab ---
$dbUnmapped = db_fetch_all(
    'SELECT ol.id
     FROM onu_link_status ol
     LEFT JOIN subscriber_onu so ON
            (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
            OR (ol.ont_serial IS NULL
                AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
     LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     WHERE so.subscriber_id IS NULL'
);
$dbUnmappedCount = count($dbUnmapped);
if ($dbUnmappedCount === 0) {
    check('DB: no unmapped ONUs -> Unauthorized tab not rendered', strpos($html, 'id="tabUnauthorizedBtn"') === false);
} else {
    check('DB: unmapped ONUs render the Unauthorized tab with the right badge', strpos($html, 'id="tabUnauthorizedBtn"') !== false && strpos($html, (string) $dbUnmappedCount) !== false);
}

// --- tab wiring ---
check('page wires authorized/unauthorized tab switcher', strpos($html, 'applyMonitorTab') !== false);
check('page keeps authorized data-tab attribute', strpos($html, 'data-tab="authorized"') !== false);

echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
