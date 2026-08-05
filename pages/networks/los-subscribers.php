<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/olt.php';
require_once __DIR__ . '/../../helpers/sms_gateway.php';

auth_require_permission('networks.view');

$losRows = db_fetch_all(
    'SELECT ol.*, o.model AS olt_model, o.management_ip AS olt_ip,
            s.id AS subscriber_id, s.first_name, s.last_name, s.suffix,
            s.mobile_number, s.secondary_mobile_number,
            z.id AS zone_id, z.zone_code
     FROM onu_link_status ol
     JOIN olt_devices o ON o.id = ol.olt_id
     JOIN subscriber_onu so
            ON so.olt_id = ol.olt_id AND so.pon_port = ol.pon_port AND so.onu_index = ol.onu_index
     JOIN subscribers s ON s.id = so.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN zones z ON z.id = s.zone_id AND z.deleted_at IS NULL
     WHERE ol.state = "offline_los"
     ORDER BY z.zone_code, s.last_name, s.first_name'
);

$losSubscribers = [];

foreach ($losRows as $row) {
    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '') . ($row['suffix'] ? ' ' . $row['suffix'] : ''));
    $losSubscribers[] = [
        'subscriber_id' => (int) $row['subscriber_id'],
        'name' => $name,
        'zone_id' => $row['zone_id'] !== null ? (int) $row['zone_id'] : null,
        'zone_code' => $row['zone_id'] !== null ? (string) $row['zone_code'] : 'Unassigned',
        'olt_model' => (string) ($row['olt_model'] ?? ''),
        'olt_ip' => (string) ($row['olt_ip'] ?? ''),
        'pon_port' => (int) $row['pon_port'],
        'onu_index' => (int) $row['onu_index'],
        'ont_serial' => $row['ont_serial'] !== null ? (string) $row['ont_serial'] : '',
        'last_change' => (string) ($row['last_change'] ?? ''),
        'mobile_number' => (string) ($row['mobile_number'] ?? ''),
        'secondary_mobile_number' => (string) ($row['secondary_mobile_number'] ?? ''),
    ];
}

$losByZone = [];

foreach ($losSubscribers as $sub) {
    $zoneKey = $sub['zone_id'] ?? 0;
    if (!isset($losByZone[$zoneKey])) {
        $losByZone[$zoneKey] = [
            'zone_id' => $sub['zone_id'],
            'zone_code' => $sub['zone_code'],
            'subscribers' => [],
            'recipients' => [],
        ];
    }
    $losByZone[$zoneKey]['subscribers'][] = $sub;

    foreach (['mobile_number', 'secondary_mobile_number'] as $field) {
        $raw = (string) ($sub[$field] ?? '');
        if ($raw === '') {
            continue;
        }
        $phone = sms_normalize_phone($raw);
        if (preg_match('/^\+?[0-9]{7,15}$/', $phone)) {
            $losByZone[$zoneKey]['recipients'][$phone] = true;
        }
    }
}

usort($losByZone, function ($a, $b) {
    return strcmp($a['zone_code'], $b['zone_code']);
});

foreach ($losByZone as $zoneKey => $zone) {
    $losByZone[$zoneKey]['recipients'] = array_keys($zone['recipients']);
}

$canSms = auth_can('sms_gateway.manage');
$smsGatewayConfigured = sms_gateway_config() !== null;

$smsTemplates = array_values(array_filter(sms_templates_list(), function ($t) {
    return (int) $t['is_active'] === 1;
}));

$pageTitle = 'LOS Subscribers';
$activePage = 'los-subscribers';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LOS Subscribers - NoxRadius</title>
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
            <span class="text-muted-c small">Subscribers with an active LOS alarm (fiber cut / no optical signal), grouped by zone</span>
            <button class="btn btn-sm btn-outline-primary" id="refreshBtn">
                <i class="bi bi-arrow-clockwise me-1"></i> Refresh
            </button>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <span><i class="bi bi-signal-slash me-1"></i> LOS by Zone</span>
                <?php if (count($losByZone) > 0): ?>
                    <span class="badge bg-danger ms-1"><?= count($losByZone) ?> zone<?= count($losByZone) !== 1 ? 's' : '' ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <?php if (count($losByZone) === 0): ?>
                    <p class="text-muted-c mb-0">No LOS alarms mapped to subscribers.</p>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($losByZone as $zoneKey => $zone): ?>
                            <?php $totalRecipients = count($zone['recipients']); ?>
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="border rounded-3 p-3 h-100">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="fw-semibold"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($zone['zone_code']) ?></span>
                                        <span class="badge text-bg-danger"><?= count($zone['subscribers']) ?> subscriber<?= count($zone['subscribers']) !== 1 ? 's' : '' ?></span>
                                    </div>
                                    <div class="mb-2">
                                        <?php foreach ($zone['subscribers'] as $sub): ?>
                                            <a class="d-block text-truncate" href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $sub['subscriber_id'] ?>"><?= htmlspecialchars($sub['name']) ?></a>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span class="text-muted-c small"><?= $totalRecipients ?> phone<?= $totalRecipients !== 1 ? 's' : '' ?></span>
                                        <button type="button"
                                                class="btn btn-sm btn-danger los-blast"
                                                data-zone="<?= htmlspecialchars($zone['zone_code']) ?>"
                                                data-recipients="<?= htmlspecialchars(json_encode($zone['recipients'])) ?>"
                                                <?= !$canSms || $totalRecipients === 0 || !$smsGatewayConfigured ? 'disabled' : '' ?>
                                                title="<?= !$canSms ? 'No SMS permission' : ($totalRecipients === 0 ? 'No valid phone numbers' : (!$smsGatewayConfigured ? 'SMS gateway not configured' : 'Blast SMS to this zone')) ?>">
                                            <i class="bi bi-chat-dots me-1"></i> Blast SMS
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <span><i class="bi bi-collection me-1"></i> Zones</span>
            </div>
            <div class="card-body p-3">
                <div class="row g-2">
                    <div class="col-6 col-md-3 col-xl-2">
                        <div class="stat-tile monitor-tile zone-tile active" data-zone="">
                            <div class="stat-body">
                                <div class="stat-value"><?= count($losSubscribers) ?></div>
                                <div class="stat-label">All Zones</div>
                            </div>
                        </div>
                    </div>
                    <?php foreach ($losByZone as $zone): ?>
                        <div class="col-6 col-md-3 col-xl-2">
                            <div class="stat-tile monitor-tile zone-tile" data-zone="<?= htmlspecialchars($zone['zone_code']) ?>">
                                <div class="stat-body">
                                    <div class="stat-value"><?= count($zone['subscribers']) ?></div>
                                    <div class="stat-label"><?= htmlspecialchars($zone['zone_code']) ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <span><i class="bi bi-exclamation-triangle me-1"></i> LOS Subscribers</span>
                <?php if (count($losSubscribers) > 0): ?>
                    <span class="badge bg-danger ms-1"><?= count($losSubscribers) ?> subscriber<?= count($losSubscribers) !== 1 ? 's' : '' ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="losTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Subscriber</th>
                                <th>Zone</th>
                                <th>OLT</th>
                                <th>PON / ONU</th>
                                <th>ONT Serial</th>
                                <th>Last Change</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($losSubscribers as $i => $sub): ?>
                                <tr data-zone="<?= htmlspecialchars($sub['zone_code']) ?>">
                                    <td></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $sub['subscriber_id'] ?>"><?= htmlspecialchars($sub['name']) ?></a>
                                    </td>
                                    <td><span class="badge text-bg-light border"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($sub['zone_code']) ?></span></td>
                                    <td>
                                        <?= htmlspecialchars($sub['olt_model']) ?>
                                        <?php if ($sub['olt_ip'] !== ''): ?>
                                            <div class="text-muted-c small"><?= htmlspecialchars($sub['olt_ip']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $sub['pon_port'] ?> / <?= $sub['onu_index'] ?></td>
                                    <td><?= $sub['ont_serial'] !== '' ? htmlspecialchars($sub['ont_serial']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= htmlspecialchars($sub['last_change']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (count($losSubscribers) === 0): ?>
                                <tr><td colspan="7" class="text-center text-muted-c py-4">No LOS alarms mapped to subscribers.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<div class="modal fade" id="blastModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" id="blastForm">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-chat-dots me-1"></i>Blast SMS — <span id="blastZoneName" class="text-danger"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="blastRecipients">Recipients <span class="text-muted-c small">(one per line)</span></label>
                    <textarea class="form-control font-monospace" id="blastRecipients" rows="6" required></textarea>
                </div>
                <div class="mb-1">
                    <label class="form-label" for="blastTemplate">Use Template</label>
                    <select class="form-select" id="blastTemplate">
                        <option value="">— Select a template —</option>
                        <?php foreach ($smsTemplates as $t): ?>
                            <option value="<?= (int) $t['id'] ?>" data-body="<?= htmlspecialchars($t['body'], ENT_QUOTES) ?>"><?= htmlspecialchars($t['template_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-1 mt-3">
                    <label class="form-label" for="blastMessage">Message</label>
                    <textarea class="form-control" id="blastMessage" rows="4" maxlength="160" required></textarea>
                </div>
                <div class="d-flex justify-content-end">
                    <span class="text-muted-c small" id="blastCharCount">0 / 160</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger"><i class="bi bi-send me-1"></i>Send Blast</button>
            </div>
        </form>
    </div>
</div>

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
        var hasRows = <?= count($losSubscribers) > 0 ? 'true' : 'false' ?>;
        var zoneFilter = '';

        $.fn.dataTable.ext.search.push(function (settings, searchData, dataIndex) {
            if (!zoneFilter) return true;
            var node = settings.aoData[dataIndex].nTr;
            return $(node).attr('data-zone') === zoneFilter;
        });

        if (hasRows) {
            var table = $("#losTable").DataTable({
                columnDefs: [{ orderable: false, targets: 0 }],
                order: [[1, "asc"]]
            });
            table.on("order.dt search.dt", function () {
                table.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                    cell.innerHTML = i + 1;
                });
            }).draw();

            $(".zone-tile").on("click", function () {
                var $tile = $(this);
                zoneFilter = $tile.data("zone") || '';
                $(".zone-tile").removeClass("active");
                $tile.addClass("active");
                table.draw();
            });
        }

        $("#refreshBtn").on("click", function () {
            location.reload();
        });

        function nxToast(icon, title) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
        }

        var blastModal = new bootstrap.Modal(document.getElementById("blastModal"));

        $(".los-blast").on("click", function () {
            var $btn = $(this);
            $("#blastZoneName").text($btn.data("zone"));
            $("#blastRecipients").val($btn.data("recipients").join("\n"));
            $("#blastTemplate").val("");
            $("#blastMessage").val("");
            $("#blastCharCount").text("0 / 160");
            blastModal.show();
        });

        $("#blastTemplate").on("change", function () {
            $("#blastMessage").val($(this).find("option:selected").data("body") || "").trigger("input");
        });

        $("#blastMessage").on("input", function () {
            $("#blastCharCount").text($(this).val().length + " / 160");
        });

        $("#blastForm").on("submit", function (e) {
            e.preventDefault();

            var recipients = $("#blastRecipients").val().trim();
            var message = $("#blastMessage").val().trim();

            if (recipients === "") {
                nxToast("error", "Recipients are required.");
                return;
            }
            if (message === "") {
                nxToast("error", "Message is required.");
                return;
            }

            $.ajax({
                url: BASE_URL + "/ajax/sms-gateway/send.php",
                method: "POST",
                dataType: "json",
                headers: { "X-Requested-With": "XMLHttpRequest" },
                data: {
                    csrf_token: window.NX_CSRF,
                    recipients: recipients,
                    message: message
                },
                beforeSend: function () {
                    $("#blastForm button[type=submit]").prop("disabled", true);
                },
                success: function (res) {
                    if (res.success) {
                        nxToast("success", res.message);
                        blastModal.hide();
                    } else {
                        nxToast("error", res.message);
                    }
                },
                error: function () {
                    nxToast("error", "Request failed. Please try again.");
                },
                complete: function () {
                    $("#blastForm button[type=submit]").prop("disabled", false);
                }
            });
        });

        setTimeout(function () {
            location.reload();
        }, 60000);
    });
</script>
</body>
</html>
