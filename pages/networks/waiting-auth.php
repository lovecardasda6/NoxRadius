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

$waitingRows = db_fetch_all(
    'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip, o.node_id AS olt_node_id,
            so.subscriber_id, s.first_name, s.last_name, s.suffix
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     LEFT JOIN subscriber_onu so
            ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
            OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
     LEFT JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     WHERE ol.state = "wait_auth"
     ORDER BY ol.olt_id, ol.pon_port, ol.onu_index'
);

$total = count($waitingRows);
$mapped = 0;
foreach ($waitingRows as &$row) {
    if ($row['subscriber_id'] !== null) {
        $mapped++;
    }
    $row['subscriber_name'] = $row['subscriber_id'] !== null
        ? trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))
        : '';
}
unset($row);

$canTag = auth_can('subscribers.manage');

$pageTitle = 'Waiting Auth';
$activePage = 'waiting-auth';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiting Auth - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">ONUs connected to the network that are still waiting for authorization on the OLT</span>
            <button class="btn btn-sm btn-outline-primary" id="refreshBtn">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </button>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-shield-exclamation"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $total ?></div>
                        <div class="stat-label">Waiting Auth</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #b91c1c;"><i class="bi bi-shield-slash"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $total - $mapped ?></div>
                        <div class="stat-label">Unmapped</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-person-check"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $mapped ?></div>
                        <div class="stat-label">Mapped</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-shield-exclamation me-1"></i> Waiting Auth ONUs</span>
                <?php if ($total > 0): ?>
                    <span class="badge bg-warning text-dark ms-1"><?= $total ?> ONU<?= $total !== 1 ? 's' : '' ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="waitingAuthTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>OLT</th>
                                <th>PON / ONU</th>
                                <th>ONT Serial</th>
                                <th>State</th>
                                <th>Subscriber</th>
                                <th>Last Change</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($waitingRows as $i => $row): ?>
                                <tr data-olt-id="<?= (int) $row['olt_id'] ?>"
                                    data-pon-port="<?= (int) $row['pon_port'] ?>"
                                    data-onu-index="<?= (int) $row['onu_index'] ?>"
                                    data-ont-serial="<?= htmlspecialchars((string) ($row['ont_serial'] ?? ''), ENT_QUOTES) ?>"
                                    data-olt-model="<?= htmlspecialchars((string) $row['olt_model'], ENT_QUOTES) ?>"
                                    data-olt-ip="<?= htmlspecialchars((string) $row['olt_ip'], ENT_QUOTES) ?>">
                                    <td></td>
                                    <td>
                                        <?= htmlspecialchars($row['olt_model']) ?>
                                        <?php if ($row['olt_ip'] !== null && $row['olt_ip'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($row['olt_ip']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int) $row['pon_port'] ?> / <?= (int) $row['onu_index'] ?></td>
                                    <td><?= $row['ont_serial'] !== null ? htmlspecialchars($row['ont_serial']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td><span class="badge" style="background-color: <?= olt_state_color('wait_auth') ?>;"><?= htmlspecialchars(olt_state_label('wait_auth')) ?></span></td>
                                    <td>
                                        <?php if ($row['subscriber_id'] !== null): ?>
                                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $row['subscriber_id'] ?>"><?= htmlspecialchars((string) $row['subscriber_name']) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted-c">Unauthorized</span>
                                            <?php if ($canTag): ?>
                                                <button class="btn btn-sm btn-outline-primary btn-tag ms-1" data-olt-id="<?= (int) $row['olt_id'] ?>" data-pon-port="<?= (int) $row['pon_port'] ?>" data-onu-index="<?= (int) $row['onu_index'] ?>" data-ont-serial="<?= htmlspecialchars((string) ($row['ont_serial'] ?? ''), ENT_QUOTES) ?>">
                                                    <i class="bi bi-person-plus"></i> Tag
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $row['last_change'] !== null ? htmlspecialchars($row['last_change']) : '<span class="text-muted-c">—</span>' ?></td>
                                    <td>
                                        <?php if ($row['subscriber_id'] === null): ?>
                                            <?php if ($canTag): ?>
                                                <a href="onu-authorize.php?olt_id=<?= (int) $row['olt_id'] ?>&amp;pon_port=<?= (int) $row['pon_port'] ?>&amp;onu_index=<?= (int) $row['onu_index'] ?><?= ($row['ont_serial'] ?? '') !== '' ? '&amp;ont_serial=' . rawurlencode((string) $row['ont_serial']) : '' ?>" class="btn btn-sm btn-primary btn-authorize">
                                                    <i class="bi bi-check2-circle me-1"></i> Authorize
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted-c">—</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted-c">Authorized</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($total === 0): ?>
                                <tr><td colspan="8" class="text-center text-muted-c py-4">No ONUs waiting for authorization right now.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<div class="modal fade" id="tagModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="tagForm">
            <?= csrf_field() ?>
            <input type="hidden" name="olt_id" id="tagOltId" value="">
            <input type="hidden" name="pon_port" id="tagPonPort" value="">
            <input type="hidden" name="onu_index" id="tagOnuIndex" value="">
            <input type="hidden" name="subscriber_id" id="tagSubscriberId" value="">
            <input type="hidden" name="ont_serial" id="tagOntSerial" value="">
            <div class="modal-header">
                <h5 class="modal-title">Tag ONU to Subscriber</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Connected ONU</label>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="small"><i class="bi bi-hdd-stack me-1"></i><span id="tagOltLabel"></span></div>
                        <div class="small text-muted-c">PON <span id="tagPonLabel"></span> / ONU <span id="tagOnuLabel"></span></div>
                        <div class="small text-muted-c" id="tagSerialLabel"></div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="tagSubscriberSearch" class="form-label">Subscriber <span class="text-danger">*</span></label>
                    <div class="autocomplete-wrap">
                        <input type="text" class="form-control" id="tagSubscriberSearch" placeholder="Type to search a subscriber..." list="tagSubscriberDatalist" autocomplete="off">
                        <datalist id="tagSubscriberDatalist"></datalist>
                    </div>
                    <div class="form-text" id="tagSubscriberCurrent">No subscriber selected.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Tag Subscriber</button>
            </div>
        </form>
    </div>
</div>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;

    $(function () {
        var hasRows = <?= $total > 0 ? 'true' : 'false' ?>;

        if (hasRows) {
            var table = $("#waitingAuthTable").DataTable({
                columnDefs: [{ orderable: false, targets: [0, 7] }],
                order: [[1, "asc"], [2, "asc"]]
            });
            table.on("order.dt search.dt", function () {
                table.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                    cell.innerHTML = i + 1;
                });
            }).draw();
        }

        $("#refreshBtn").on("click", function () {
            location.reload();
        });

        setTimeout(function () {
            location.reload();
        }, 60000);

        // --- Tag to subscriber ---
        var tagModal = new bootstrap.Modal(document.getElementById("tagModal"));
        var tagSubscriberMap = {};

        function tagToast(icon, title, cb) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true }).then(cb);
        }

        function tagResolve(term) {
            var m = tagSubscriberMap[term.toLowerCase().trim()];
            if (m) {
                $("#tagSubscriberId").val(m.id);
                $("#tagSubscriberCurrent").text("Selected: " + m.name + (m.pppoe_username ? " (" + m.pppoe_username + ")" : ""));
            } else {
                $("#tagSubscriberId").val("");
                $("#tagSubscriberCurrent").text("No subscriber selected.");
            }
        }

        $("#waitingAuthTable").on("click", ".btn-tag", function () {
            var $btn = $(this);
            $("#tagOltId").val($btn.data("olt-id"));
            $("#tagPonPort").val($btn.data("pon-port"));
            $("#tagOnuIndex").val($btn.data("onu-index"));
            $("#tagOntSerial").val($btn.data("ont-serial") || "");
            $("#tagOltLabel").text($btn.closest("tr").find("td:eq(1)").text().trim());
            $("#tagPonLabel").text($btn.data("pon-port"));
            $("#tagOnuLabel").text($btn.data("onu-index"));
            $("#tagSerialLabel").text($btn.data("ont-serial") ? ("ONT: " + $btn.data("ont-serial")) : "");
            $("#tagSubscriberSearch").val("");
            $("#tagSubscriberId").val("");
            $("#tagSubscriberDatalist").empty();
            $("#tagSubscriberCurrent").text("No subscriber selected.");
            tagModal.show();
        });

        $("#tagSubscriberSearch").on("input", function () {
            var term = $(this).val().trim();
            if (term === "") {
                $("#tagSubscriberId").val("");
                $("#tagSubscriberCurrent").text("No subscriber selected.");
                return;
            }
            $.getJSON(BASE_URL + "/ajax/subscribers/search.php", { term: term }, function (data) {
                tagSubscriberMap = {};
                var $dl = $("#tagSubscriberDatalist").empty();
                (data || []).forEach(function (item) {
                    tagSubscriberMap[item.name.toLowerCase()] = item;
                    $dl.append('<option value="' + item.name + '">' + item.name + " (" + item.pppoe_username + ")</option>");
                });
            });
        });

        $("#tagSubscriberSearch").on("change", function () {
            tagResolve($(this).val());
        });

        $("#tagForm").on("submit", function (e) {
            e.preventDefault();
            var $btn = $("#tagForm button[type=submit]");
            if (!$("#tagSubscriberId").val()) {
                tagToast("error", "Select a subscriber from the list.");
                return;
            }
            $btn.prop("disabled", true);
            $.ajax({
                url: BASE_URL + "/ajax/networks/tag_onu.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        tagModal.hide();
                        tagToast("success", res.message, function () { location.reload(); });
                    } else {
                        tagToast("error", (res && res.message) || "Failed to tag.");
                        $btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    tagToast("error", "Request failed. Please try again.");
                    $btn.prop("disabled", false);
                });
        });
    });
</script>
</body>
</html>