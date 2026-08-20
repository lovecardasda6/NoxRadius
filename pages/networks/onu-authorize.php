<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('networks.view');

$canManage = auth_can('subscribers.manage');

$oltId = (int) ($_GET['olt_id'] ?? 0);
$ponPort = (int) ($_GET['pon_port'] ?? 0);
$onuIndex = (int) ($_GET['onu_index'] ?? 0);
$ontSerial = trim((string) ($_GET['ont_serial'] ?? ''));

if ($oltId <= 0 || ($ontSerial === '' && ($ponPort <= 0 || $onuIndex <= 0))) {
    header('Location: waiting-auth.php');
    exit;
}

if ($ontSerial !== '') {
    $onu = db_fetch_one(
        'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip, o.node_id AS olt_node_id
         FROM onu_link_status ol
         JOIN olt_devices o ON o.id = ol.olt_id
         WHERE ol.olt_id = :olt AND ol.ont_serial = :serial
         ORDER BY ol.last_seen DESC, ol.id DESC LIMIT 1',
        ['olt' => $oltId, 'serial' => strtoupper($ontSerial)]
    );
} else {
    $onu = db_fetch_one(
        'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip, o.node_id AS olt_node_id
         FROM onu_link_status ol
         JOIN olt_devices o ON o.id = ol.olt_id
         WHERE ol.olt_id = :olt AND ol.pon_port = :pon AND ol.onu_index = :onu',
        ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
    );
}

if ($onu === null) {
    header('Location: waiting-auth.php');
    exit;
}

$ponPort = (int) $onu['pon_port'];
$onuIndex = (int) $onu['onu_index'];

$tagged = db_fetch_one(
    'SELECT so.*, s.first_name, s.last_name, s.suffix
     FROM subscriber_onu so
     LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     WHERE so.olt_id = :olt
       AND ((:serial IS NOT NULL AND so.ont_serial = :serial)
            OR (so.pon_port = :pon AND so.onu_index = :onu))
     ORDER BY (:serial IS NOT NULL AND so.ont_serial = :serial) DESC
     LIMIT 1',
    ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex, 'serial' => $onu['ont_serial']]
);

$zones = db_fetch_all('SELECT id, zone_code FROM zones WHERE deleted_at IS NULL ORDER BY zone_code');
$plans = db_fetch_all('SELECT id, name, speed FROM internet_plans WHERE deleted_at IS NULL ORDER BY name');
$vlans = db_fetch_all('SELECT id, vlan_id, name FROM vlans WHERE deleted_at IS NULL ORDER BY vlan_id');
$napNodes = db_fetch_all(
    'SELECT id, name, type FROM nodes WHERE deleted_at IS NULL AND type IN ("NAP", "Access Point") ORDER BY name'
);

$pageTitle = 'Authorize ONU';
$activePage = 'waiting-auth';
$detected = $onu['last_seen'] !== null ? $onu['last_seen'] : ($onu['last_change'] ?? null);
$serial = $onu['ont_serial'] ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Authorize ONU - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Authorize a detected ONU and tag it to a subscriber</span>
            <a href="waiting-auth.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Waiting Auth
            </a>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #2563eb;"><i class="bi bi-hdd-stack"></i></div>
                    <div class="stat-body">
                        <div class="stat-value small"><?= htmlspecialchars($onu['olt_model']) ?></div>
                        <div class="stat-label">OLT</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #0891b2;"><i class="bi bi-diagram-3"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= (int) $onu['pon_port'] ?> / <?= (int) $onu['onu_index'] ?></div>
                        <div class="stat-label">PON / ONU</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #7c3aed;"><i class="bi bi-qr-code"></i></div>
                    <div class="stat-body">
                        <div class="stat-value small"><?= $serial !== '' ? htmlspecialchars($serial) : '—' ?></div>
                        <div class="stat-label">ONT Serial</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-clock-history"></i></div>
                    <div class="stat-body">
                        <div class="stat-value small"><?= $detected !== null ? htmlspecialchars($detected) : '—' ?></div>
                        <div class="stat-label">Detected</div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($tagged !== null): ?>
            <div class="alert alert-info d-flex align-items-center gap-2">
                <i class="bi bi-info-circle-fill"></i>
                <div>
                    This ONU is already authorized to
                    <strong><?= htmlspecialchars(trim(($tagged['first_name'] ?? '') . ' ' . ($tagged['last_name'] ?? ''))) ?></strong>.
                    <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $tagged['subscriber_id'] ?>" class="alert-link">View subscriber</a>.
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><i class="bi bi-check2-circle me-1"></i> Tag &amp; Authorize</div>
            <div class="card-body p-4">
                <?php if ($tagged === null): ?>
                    <form id="authorizeForm" method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="olt_id" value="<?= (int) $onu['olt_id'] ?>">
                        <input type="hidden" name="pon_port" value="<?= (int) $onu['pon_port'] ?>">
                        <input type="hidden" name="onu_index" value="<?= (int) $onu['onu_index'] ?>">
                        <input type="hidden" name="ont_serial" id="authOntSerial" value="<?= htmlspecialchars($serial, ENT_QUOTES) ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="authSubscriberSearch" class="form-label">Subscriber <span class="text-danger">*</span></label>
                                <div class="position-relative">
                                    <input type="text" class="form-control" id="authSubscriberSearch" placeholder="Search subscriber name or account ID..." autocomplete="off">
                                    <input type="hidden" name="subscriber_id" id="authSubscriberId" value="">
                                    <ul class="list-group position-absolute w-100 d-none" id="authSubscriberList" style="z-index:1050;max-height:220px;overflow-y:auto;"></ul>
                                </div>
                                <div class="form-text" id="authSubscriberCurrent">No subscriber selected.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="authZoneId" class="form-label">Zone</label>
                                <select class="form-select" id="authZoneId" name="zone_id">
                                    <option value="">No Zone</option>
                                    <?php foreach ($zones as $zone): ?>
                                        <option value="<?= (int) $zone['id'] ?>"><?= htmlspecialchars($zone['zone_code']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="authVlan" class="form-label">VLAN</label>
                                <select class="form-select" id="authVlan" name="vlan">
                                    <option value="">No VLAN</option>
                                    <?php foreach ($vlans as $vlan): ?>
                                        <option value="<?= (int) $vlan['vlan_id'] ?>"><?= (int) $vlan['vlan_id'] ?><?= $vlan['name'] !== '' ? ' — ' . htmlspecialchars($vlan['name']) : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (count($vlans) === 0): ?>
                                    <div class="form-text">No VLANs yet. Add one under Networks &rsaquo; VLANs.</div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="authPlanId" class="form-label">Internet Plan</label>
                                <select class="form-select" id="authPlanId" name="plan_id">
                                    <option value="">No Plan Assigned</option>
                                    <?php foreach ($plans as $plan): ?>
                                        <option value="<?= (int) $plan['id'] ?>"><?= htmlspecialchars($plan['name']) ?><?= $plan['speed'] !== '' ? ' (' . htmlspecialchars($plan['speed']) . ')' : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="authNodeId" class="form-label">NAP</label>
                                <select class="form-select" id="authNodeId" name="node_id">
                                    <option value="">No NAP</option>
                                    <?php foreach ($napNodes as $n): ?>
                                        <option value="<?= (int) $n['id'] ?>"><?= htmlspecialchars($n['name']) ?> (<?= htmlspecialchars($n['type']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (count($napNodes) === 0): ?>
                                    <div class="form-text">No NAP / Access Point nodes yet. Add one under Networks &rsaquo; Nodes.</div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="authPortNumber" class="form-label">NAP Port</label>
                                <input type="text" class="form-control" id="authPortNumber" name="port_number" placeholder="e.g. 1, 2, 3">
                            </div>
                            <div class="col-12">
                                <label for="authNote" class="form-label">Remarks / Notes</label>
                                <textarea class="form-control" id="authNote" name="note" rows="3" placeholder="Remarks or notes about this authorization..."></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="waiting-auth.php" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary" id="authSaveBtn">
                                <i class="bi bi-check2-circle"></i> Authorize
                            </button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;

    $(function () {
        function toast(icon, title, cb) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true }).then(cb);
        }

        var subTimer = null;

        function renderSubscriberList(items) {
            var $list = $("#authSubscriberList").empty();
            if (!items || items.length === 0) {
                $("<li>").addClass("list-group-item text-muted-c").text("No subscribers found.").appendTo($list);
            } else {
                $.each(items, function (i, item) {
                    $("<li>").addClass("list-group-item list-group-item-action subscriber-option")
                        .attr("data-id", String(item.id))
                        .html('<span class="fw-semibold">' + item.name + '</span> <span class="text-muted-c small">ACCT-' + item.account_id + "</span><br><small>" + item.pppoe_username + "</small>")
                        .appendTo($list);
                });
            }
            $list.removeClass("d-none");
        }

        function searchSubscribers(term) {
            $.getJSON(BASE_URL + "/ajax/subscribers/search.php", { term: term }, function (data) {
                renderSubscriberList(data || []);
            }).fail(function () {
                $("#authSubscriberList").addClass("d-none");
            });
        }

        $("#authSubscriberSearch").on("input", function () {
            var term = $(this).val().trim();
            $("#authSubscriberId").val("");
            $("#authSubscriberCurrent").text("No subscriber selected.");
            clearTimeout(subTimer);
            if (term === "") {
                $("#authSubscriberList").addClass("d-none");
                return;
            }
            subTimer = setTimeout(function () { searchSubscribers(term); }, 250);
        });

        $("#authSubscriberSearch").on("focus", function () {
            var term = $(this).val().trim();
            if (term !== "" && $("#authSubscriberList").children().length === 0) {
                searchSubscribers(term);
            }
        });

        $("#authSubscriberSearch").on("keydown", function (e) {
            if (e.key === "Escape") {
                $("#authSubscriberList").addClass("d-none");
            }
        });

        $("#authSubscriberList").on("mousedown", ".subscriber-option", function (e) {
            e.preventDefault();
            $("#authSubscriberId").val(String($(this).data("id")));
            var text = $(this).find(".fw-semibold").text();
            var acct = $(this).find(".text-muted-c").text();
            var pppoe = $(this).find("small").text();
            $("#authSubscriberSearch").val(text);
            $("#authSubscriberCurrent").text("Selected: " + text + " (" + acct + ")" + (pppoe ? " · " + pppoe : ""));
            $("#authSubscriberList").addClass("d-none");
        });

        $(document).on("mousedown", function (e) {
            if (!$(e.target).closest("#authSubscriberSearch").length && !$(e.target).closest("#authSubscriberList").length) {
                $("#authSubscriberList").addClass("d-none");
            }
        });

        $("#authorizeForm").off("submit").on("submit", function (e) {
            e.preventDefault();
            var $btn = $("#authSaveBtn");
            if (!$("#authSubscriberId").val()) {
                toast("error", "Select a subscriber from the list.");
                return;
            }
            $btn.prop("disabled", true);
            $.ajax({
                url: BASE_URL + "/ajax/networks/onu_authorize.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        toast("success", res.message, function () { window.location.href = "waiting-auth.php"; });
                    } else {
                        toast("error", (res && res.message) || "Failed to authorize.");
                        $btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    toast("error", "Request failed. Please try again.");
                    $btn.prop("disabled", false);
                });
        });
    });
</script>
</body>
</html>