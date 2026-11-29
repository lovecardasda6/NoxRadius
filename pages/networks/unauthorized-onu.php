<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';

require_once __DIR__ . '/../../helpers/olt.php';

auth_require_permission('networks.view');

$unauthorizedRows = db_fetch_all(
    'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     LEFT JOIN subscriber_onu so
            ON (ol.ont_serial IS NOT NULL AND so.ont_serial = ol.ont_serial)
            OR (ol.ont_serial IS NULL AND so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index)
     WHERE so.id IS NULL
     ORDER BY ol.olt_id, ol.pon_port, ol.onu_index'
);

$napNodes = db_fetch_all(
    'SELECT id, name, type, ports
     FROM nodes
     WHERE deleted_at IS NULL AND type IN ("NAP", "Access Point")
     ORDER BY name'
);

$total = count($unauthorizedRows);
$online = 0;
foreach ($unauthorizedRows as &$row) {
    if ($row['state'] === 'online') {
        $online++;
    }
}
unset($row);

$offline = $total - $online;
$canTag = auth_can('subscribers.manage');
$canRemove = auth_can('networks.manage');

$pageTitle = 'Unauthorized ONU';
$activePage = 'unauthorized-onu';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unauthorized ONU - <?= htmlspecialchars(company_name()) ?></title>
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
            <span class="text-muted-c small">ONUs detected on the network that are not yet connected to any subscriber</span>
            <button class="btn btn-sm btn-outline-primary" id="refreshBtn">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </button>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #b91c1c;"><i class="bi bi-shield-slash"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $total ?></div>
                        <div class="stat-label">Unauthorized</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #16a34a;"><i class="bi bi-wifi"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $online ?></div>
                        <div class="stat-label">Online</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-tile">
                    <div class="stat-icon" style="background-color: #d97706;"><i class="bi bi-wifi-off"></i></div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $offline ?></div>
                        <div class="stat-label">Offline</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-shield-slash me-1"></i> Unauthorized ONUs</span>
                <?php if ($total > 0): ?>
                    <span class="badge bg-danger ms-1"><?= $total ?> ONU<?= $total !== 1 ? 's' : '' ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="unauthorizedOnuTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>OLT</th>
                                <th>PON / ONU</th>
                                <th>ONT Serial</th>
                                <th>MAC Address</th>
                                <th>State</th>
                                <th>Last Seen</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($unauthorizedRows as $i => $row): ?>
                                <tr>
                                    <td></td>
                                    <td>
                                        <?= htmlspecialchars($row['olt_model']) ?>
                                        <?php if ($row['olt_ip'] !== null && $row['olt_ip'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($row['olt_ip']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= (int) $row['pon_port'] ?> / <?= (int) $row['onu_index'] ?></td>
                                    <td><?= $row['ont_serial'] !== null ? htmlspecialchars($row['ont_serial']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $row['mac_address'] !== null ? htmlspecialchars($row['mac_address']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><span class="badge" style="background-color: <?= olt_state_color($row['state']) ?>;"><?= htmlspecialchars(olt_state_label($row['state'])) ?></span></td>
                                    <td><?= $row['last_seen'] !== null ? htmlspecialchars($row['last_seen']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td>
                                        <a href="unauthorized-onu-view.php?olt_id=<?= (int) $row['olt_id'] ?>&amp;pon_port=<?= (int) $row['pon_port'] ?>&amp;onu_index=<?= (int) $row['onu_index'] ?><?= ($row['ont_serial'] ?? '') !== '' ? '&amp;ont_serial=' . rawurlencode((string) $row['ont_serial']) : '' ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye me-1"></i> View
                                        </a>
                                        <?php if ($canTag): ?>
                                            <button class="btn btn-sm btn-outline-success btn-unauth-tag ms-1"
                                                    data-olt-id="<?= (int) $row['olt_id'] ?>"
                                                    data-pon-port="<?= (int) $row['pon_port'] ?>"
                                                    data-onu-index="<?= (int) $row['onu_index'] ?>"
                                                    data-ont-serial="<?= htmlspecialchars((string) ($row['ont_serial'] ?? ''), ENT_QUOTES) ?>"
                                                    data-mac-address="<?= htmlspecialchars((string) ($row['mac_address'] ?? ''), ENT_QUOTES) ?>"
                                                    data-olt-model="<?= htmlspecialchars($row['olt_model'], ENT_QUOTES) ?>">
                                                <i class="bi bi-person-plus"></i> Tag
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($canRemove): ?>
                                            <button class="btn btn-sm btn-outline-danger btn-unauth-remove ms-1"
                                                    data-olt-id="<?= (int) $row['olt_id'] ?>"
                                                    data-pon-port="<?= (int) $row['pon_port'] ?>"
                                                    data-onu-index="<?= (int) $row['onu_index'] ?>"
                                                    data-olt-model="<?= htmlspecialchars($row['olt_model'], ENT_QUOTES) ?>"
                                                    data-ont-serial="<?= htmlspecialchars((string) ($row['ont_serial'] ?? ''), ENT_QUOTES) ?>">
                                                <i class="bi bi-trash"></i> Remove
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($total === 0): ?>
                                <tr><td colspan="8" class="text-center text-muted-c py-4">No unauthorized ONUs detected right now.</td></tr>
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
            <input type="hidden" name="mac_address" id="tagMacAddress" value="">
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
                        <div class="small text-muted-c" id="tagMacLabel"></div>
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
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="tagNapNode" class="form-label">NAP Box <span class="text-danger">*</span></label>
                        <select class="form-select" id="tagNapNode" name="node_id" required>
                            <option value="">Select NAP box...</option>
                            <?php foreach ($napNodes as $nap): ?>
                                <option value="<?= (int) $nap['id'] ?>"><?= htmlspecialchars($nap['name']) ?> (<?= htmlspecialchars($nap['type']) ?>)<?= (int) ($nap['ports'] ?? 0) > 0 ? ' &mdash; ' . (int) $nap['ports'] . ' ports' : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (count($napNodes) === 0): ?>
                            <div class="form-text text-danger">No NAP / Access Point nodes yet. Add one under Networks &rsaquo; Nodes.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <label for="tagNapPort" class="form-label">NAP Port <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="tagNapPort" name="port_number" maxlength="50" placeholder="e.g. 1, 2A" required>
                        <div class="form-text">Port where this ONU is inserted.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Tag Subscriber</button>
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
            var table = $("#unauthorizedOnuTable").DataTable({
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

        $("#unauthorizedOnuTable").on("click", ".btn-unauth-tag", function () {
            var $btn = $(this);
            $("#tagOltId").val($btn.data("olt-id"));
            $("#tagPonPort").val($btn.data("pon-port"));
            $("#tagOnuIndex").val($btn.data("onu-index"));
            $("#tagOntSerial").val($btn.data("ont-serial") || "");
            $("#tagMacAddress").val($btn.data("mac-address") || "");
            $("#tagOltLabel").text($btn.data("olt-model"));
            $("#tagPonLabel").text($btn.data("pon-port"));
            $("#tagOnuLabel").text($btn.data("onu-index"));
            $("#tagSerialLabel").text($btn.data("ont-serial") ? ("ONT Serial: " + $btn.data("ont-serial")) : "");
            $("#tagMacLabel").text($btn.data("mac-address") ? ("MAC: " + $btn.data("mac-address")) : "");
            $("#tagSubscriberSearch").val("");
            $("#tagSubscriberId").val("");
            $("#tagSubscriberDatalist").empty();
            $("#tagSubscriberCurrent").text("No subscriber selected.");
            $("#tagNapNode").val("");
            $("#tagNapPort").val("");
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
            if (!$("#tagNapNode").val()) {
                tagToast("error", "Select the NAP box this ONU is inserted into.");
                return;
            }
            if ($.trim($("#tagNapPort").val()) === "") {
                tagToast("error", "Enter the NAP port number.");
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

        $("#unauthorizedOnuTable").on("click", ".btn-unauth-remove", function () {
            var $btn = $(this);
            var oltModel = $btn.data("olt-model");
            var ponPort = $btn.data("pon-port");
            var onuIndex = $btn.data("onu-index");
            var ontSerial = $btn.data("ont-serial") || "";
            var label = oltModel + " PON " + ponPort + " / ONU " + onuIndex + (ontSerial ? " (" + ontSerial + ")" : "");

            Swal.fire({
                title: "Remove ONU?",
                html: "This will remove <strong>" + label + "</strong> from the unauthorized list.<br><br>The OLT poller may re-detect it on the next cycle if it is still physically connected.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonColor: "#dc2626",
                confirmButtonText: "Yes, remove it",
                cancelButtonText: "Cancel"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $btn.prop("disabled", true);
                $.ajax({
                    url: BASE_URL + "/ajax/networks/unauthorized_onu_remove.php",
                    method: "POST",
                    data: {
                        csrf_token: window.NX_CSRF || "",
                        olt_id: $btn.data("olt-id"),
                        pon_port: ponPort,
                        onu_index: onuIndex
                    },
                    dataType: "json"
                })
                    .done(function (res) {
                        if (res && res.success) {
                            tagToast("success", res.message || "ONU removed.", function () { location.reload(); });
                        } else {
                            tagToast("error", (res && res.message) || "Failed to remove.");
                            $btn.prop("disabled", false);
                        }
                    })
                    .fail(function () {
                        tagToast("error", "Request failed. Please try again.");
                        $btn.prop("disabled", false);
                    });
            });
        });
    });
</script>
</body>
</html>