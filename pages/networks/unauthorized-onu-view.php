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

$canTag = auth_can('subscribers.manage');

$oltId = (int) ($_GET['olt_id'] ?? 0);
$ponPort = (int) ($_GET['pon_port'] ?? 0);
$onuIndex = (int) ($_GET['onu_index'] ?? 0);
$ontSerial = trim((string) ($_GET['ont_serial'] ?? ''));

if ($oltId <= 0 || $ponPort <= 0 || $onuIndex <= 0) {
    http_response_code(400);
    exit('Invalid OLT / PON / ONU reference.');
}

$onu = db_fetch_one(
    'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     WHERE ol.olt_id = :olt AND ol.pon_port = :pon AND ol.onu_index = :onu',
    ['olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
);

if ($onu === null) {
    http_response_code(404);
    exit('ONU not found.');
}

$subscriberRow = db_fetch_one(
    'SELECT so.*, s.first_name, s.last_name, s.suffix, s.id AS sub_id
     FROM subscriber_onu so
     JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     WHERE (so.ont_serial IS NOT NULL AND so.ont_serial = :serial)
        OR (so.olt_id = :olt AND so.pon_port = :pon AND so.onu_index = :onu)',
    ['serial' => $onu['ont_serial'] ?? '', 'olt' => $oltId, 'pon' => $ponPort, 'onu' => $onuIndex]
);

$isTagged = $subscriberRow !== null;
$subscriberName = $isTagged ? trim(($subscriberRow['first_name'] ?? '') . ' ' . ($subscriberRow['last_name'] ?? '')) : '';

$pageTitle = 'Unauthorized ONU - View';
$activePage = 'unauthorized-onu';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ONU View - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<main class="main" style="margin-left: 0;">
    <div class="page-content" style="padding: 1.5rem;">
        <div class="mb-3">
            <a href="unauthorized-onu.php" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Unauthorized ONU List
            </a>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="bi bi-hdd-stack me-1"></i> ONU Details
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label text-muted-c small">OLT</label>
                                <div class="fw-semibold"><?= htmlspecialchars($onu['olt_model']) ?></div>
                                <?php if ($onu['olt_ip'] !== null && $onu['olt_ip'] !== ''): ?>
                                    <div class="text-muted-c small"><?= htmlspecialchars($onu['olt_ip']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-muted-c small">PON Number</label>
                                <div class="fw-semibold"><?= (int) $onu['pon_port'] ?></div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label text-muted-c small">ONU Index</label>
                                <div class="fw-semibold"><?= (int) $onu['onu_index'] ?></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted-c small">ONT Serial Number</label>
                                <div class="fw-semibold font-monospace"><?= $onu['ont_serial'] !== null ? htmlspecialchars($onu['ont_serial']) : '<span class="text-muted-c">&mdash;</span>' ?></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted-c small">MAC Address</label>
                                <div class="fw-semibold font-monospace"><?= $onu['mac_address'] !== null ? htmlspecialchars($onu['mac_address']) : '<span class="text-muted-c">&mdash;</span>' ?></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted-c small">State</label>
                                <div><span class="badge" style="background-color: <?= olt_state_color($onu['state']) ?>;"><?= htmlspecialchars(olt_state_label($onu['state'])) ?></span></div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label text-muted-c small">Last Seen</label>
                                <div class="fw-semibold"><?= $onu['last_seen'] !== null ? htmlspecialchars($onu['last_seen']) : '<span class="text-muted-c">&mdash;</span>' ?></div>
                            </div>
                            <?php if ($onu['last_regist_at'] !== null): ?>
                                <div class="col-md-6">
                                    <label class="form-label text-muted-c small">Last Registered</label>
                                    <div class="fw-semibold"><?= htmlspecialchars($onu['last_regist_at']) ?></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($onu['last_deregist_at'] !== null): ?>
                                <div class="col-md-6">
                                    <label class="form-label text-muted-c small">Last Deregistered</label>
                                    <div class="fw-semibold"><?= htmlspecialchars($onu['last_deregist_at']) ?></div>
                                    <?php if ($onu['last_deregist_reason'] !== null): ?>
                                        <div class="text-muted-c small">Reason: <?= htmlspecialchars($onu['last_deregist_reason']) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($onu['onu_rx'] !== null || $onu['olt_rx'] !== null): ?>
                                <div class="col-md-6">
                                    <label class="form-label text-muted-c small">Signal</label>
                                    <div class="fw-semibold">
                                        <?php if ($onu['onu_rx'] !== null): ?>
                                            ONU Rx: <?= htmlspecialchars($onu['onu_rx']) ?> dBm
                                        <?php endif; ?>
                                        <?php if ($onu['olt_rx'] !== null): ?>
                                            <br>OLT Rx: <?= htmlspecialchars($onu['olt_rx']) ?> dBm
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($isTagged): ?>
                    <div class="alert alert-success d-flex align-items-center" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <div>
                            This ONU is already tagged to
                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $subscriberRow['sub_id'] ?>" class="alert-link"><?= htmlspecialchars($subscriberName) ?></a>.
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card mb-4">
                        <div class="card-header">
                            <i class="bi bi-person-plus me-1"></i> Tag to Subscriber
                        </div>
                        <div class="card-body">
                            <?php if ($canTag): ?>
                                <form id="viewTagForm">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="olt_id" value="<?= (int) $oltId ?>">
                                    <input type="hidden" name="pon_port" value="<?= (int) $ponPort ?>">
                                    <input type="hidden" name="onu_index" value="<?= (int) $onuIndex ?>">
                                    <input type="hidden" name="ont_serial" value="<?= htmlspecialchars($onu['ont_serial'] ?? '') ?>">
                                    <input type="hidden" name="mac_address" value="<?= htmlspecialchars($onu['mac_address'] ?? '') ?>">
                                    <input type="hidden" name="subscriber_id" id="viewTagSubscriberId" value="">
                                    <div class="mb-3">
                                        <label for="viewTagSubscriberSearch" class="form-label">Subscriber <span class="text-danger">*</span></label>
                                        <div class="autocomplete-wrap">
                                            <input type="text" class="form-control" id="viewTagSubscriberSearch" placeholder="Type to search a subscriber..." list="viewTagSubscriberDatalist" autocomplete="off">
                                            <datalist id="viewTagSubscriberDatalist"></datalist>
                                        </div>
                                        <div class="form-text" id="viewTagSubscriberCurrent">No subscriber selected.</div>
                                    </div>
                                    <button type="submit" class="btn btn-success">
                                        <i class="bi bi-person-plus me-1"></i> Tag to Subscriber
                                    </button>
                                </form>
                            <?php else: ?>
                                <p class="text-muted-c">You do not have permission to tag ONUs to subscribers.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="bi bi-info-circle me-1"></i> Quick Info
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <td class="text-muted-c" style="width: 40%;">OLT Model</td>
                                <td class="fw-semibold"><?= htmlspecialchars($onu['olt_model']) ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted-c">PON / ONU</td>
                                <td class="fw-semibold"><?= (int) $onu['pon_port'] ?> / <?= (int) $onu['onu_index'] ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted-c">Serial</td>
                                <td class="fw-semibold font-monospace"><?= $onu['ont_serial'] !== null ? htmlspecialchars($onu['ont_serial']) : '&mdash;' ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted-c">MAC</td>
                                <td class="fw-semibold font-monospace"><?= $onu['mac_address'] !== null ? htmlspecialchars($onu['mac_address']) : '&mdash;' ?></td>
                            </tr>
                            <tr>
                                <td class="text-muted-c">Status</td>
                                <td><span class="badge" style="background-color: <?= olt_state_color($onu['state']) ?>;"><?= htmlspecialchars(olt_state_label($onu['state'])) ?></span></td>
                            </tr>
                        </table>
                    </div>
                </div>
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
        var viewSubscriberMap = {};

        function viewTagToast(icon, title) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
        }

        function viewTagResolve(term) {
            var m = viewSubscriberMap[term.toLowerCase().trim()];
            if (m) {
                $("#viewTagSubscriberId").val(m.id);
                $("#viewTagSubscriberCurrent").text("Selected: " + m.name + (m.pppoe_username ? " (" + m.pppoe_username + ")" : ""));
            } else {
                $("#viewTagSubscriberId").val("");
                $("#viewTagSubscriberCurrent").text("No subscriber selected.");
            }
        }

        $("#viewTagSubscriberSearch").on("input", function () {
            var term = $(this).val().trim();
            if (term === "") {
                $("#viewTagSubscriberId").val("");
                $("#viewTagSubscriberCurrent").text("No subscriber selected.");
                return;
            }
            $.getJSON(BASE_URL + "/ajax/subscribers/search.php", { term: term }, function (data) {
                viewSubscriberMap = {};
                var $dl = $("#viewTagSubscriberDatalist").empty();
                (data || []).forEach(function (item) {
                    viewSubscriberMap[item.name.toLowerCase()] = item;
                    $dl.append('<option value="' + item.name + '">' + item.name + " (" + item.pppoe_username + ")</option>");
                });
            });
        });

        $("#viewTagSubscriberSearch").on("change", function () {
            viewTagResolve($(this).val());
        });

        $("#viewTagForm").on("submit", function (e) {
            e.preventDefault();
            var $btn = $("#viewTagForm button[type=submit]");
            if (!$("#viewTagSubscriberId").val()) {
                viewTagToast("error", "Select a subscriber from the list.");
                return;
            }
            $btn.prop("disabled", true);
            $.ajax({
                url: BASE_URL + "/ajax/networks/unauthorized_onu_tag.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        viewTagToast("success", res.message);
                        setTimeout(function () { location.reload(); }, 1500);
                    } else {
                        viewTagToast("error", (res && res.message) || "Failed to tag.");
                        $btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    viewTagToast("error", "Request failed. Please try again.");
                    $btn.prop("disabled", false);
                });
        });
    });
</script>
</body>
</html>