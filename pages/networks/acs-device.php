<?php

declare(strict_types=1);

require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../helpers/tr069.php';

auth_require_permission('networks.view');

$canManage = auth_can('networks.manage');
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$deviceId = (int) ($_GET['id'] ?? 0);
$device = db_fetch_one('SELECT * FROM acs_devices WHERE id = :id AND deleted_at IS NULL', ['id' => $deviceId]);

if ($device === null) {
    http_response_code(404);
    exit('Device not found.');
}

$parameters = db_fetch_all('SELECT * FROM acs_parameters WHERE device_id = :id ORDER BY name', ['id' => $deviceId]);
$tasks = db_fetch_all(
    'SELECT t.*, u.username AS created_by_username
     FROM acs_tasks t
     LEFT JOIN users u ON u.id = t.created_by
     WHERE t.device_id = :id
     ORDER BY t.id DESC LIMIT 200',
    ['id' => $deviceId]
);
$events = db_fetch_all(
    'SELECT * FROM acs_events WHERE device_id = :id ORDER BY id DESC LIMIT 200',
    ['id' => $deviceId]
);

$isOnline = !empty($device['last_contact_at'])
    && strtotime((string) $device['last_contact_at']) >= time() - ACS_ONLINE_WINDOW_SECONDS;

$taskTypes = acs_task_types();

$statusBadge = static function (string $status): string {
    return match ($status) {
        'pending' => 'text-bg-warning',
        'processing' => 'text-bg-info',
        'done' => 'text-bg-success',
        'failed' => 'text-bg-danger',
        'cancelled' => 'text-bg-secondary',
        default => 'text-bg-secondary',
    };
};

$pageTitle = 'ACS Device - ' . (string) $device['serial_number'];
$activePage = 'acs-devices';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ACS Device - <?= $e(company_name()) ?></title>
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
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <a href="acs-devices.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i> Back to ACS Devices
            </a>
            <?php if ($canManage): ?>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-secondary" id="btnConnectionRequest" data-id="<?= (int) $device['id'] ?>">
                        <i class="bi bi-broadcast"></i> Connection Request
                    </button>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#taskModal" id="btnQueueTask">
                        <i class="bi bi-plus-lg"></i> Queue Task
                    </button>
                    <button class="btn btn-outline-danger" id="btnDeleteDevice" data-id="<?= (int) $device['id'] ?>" data-name="<?= $e(acs_device_label($device)) ?>">
                        <i class="bi bi-trash"></i> Remove
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-hdd-network me-1"></i> Device</span>
                <span class="badge <?= $isOnline ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $isOnline ? 'Online' : 'Offline' ?></span>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4"><div class="text-muted-c small">Serial Number</div><div class="fw-semibold"><?= $e($device['serial_number']) ?></div></div>
                    <div class="col-md-4"><div class="text-muted-c small">OUI / Product Class</div><div><?= $e($device['oui']) ?> / <?= $e($device['product_class']) ?></div></div>
                    <div class="col-md-4"><div class="text-muted-c small">Manufacturer / Model</div><div><?= $e($device['manufacturer'] ?? '—') ?> / <?= $e($device['model_name'] ?? '—') ?></div></div>
                    <div class="col-md-4"><div class="text-muted-c small">Software Version</div><div><?= $e($device['software_version'] ?? '—') ?></div></div>
                    <div class="col-md-4"><div class="text-muted-c small">Hardware Version</div><div><?= $e($device['hardware_version'] ?? '—') ?></div></div>
                    <div class="col-md-4"><div class="text-muted-c small">Last IP</div><div><?= $e($device['last_ip'] ?? '—') ?></div></div>
                    <div class="col-md-4"><div class="text-muted-c small">Last Inform</div><div><?= $e($device['last_inform_at'] ?? '—') ?></div></div>
                    <div class="col-md-4"><div class="text-muted-c small">Last Contact</div><div><?= $e($device['last_contact_at'] ?? '—') ?></div></div>
                    <div class="col-md-4"><div class="text-muted-c small">Connection Request URL</div><div class="text-break"><?= $e($device['connection_request_url'] ?? 'Not reported yet') ?></div></div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-sliders me-1"></i> Parameters <span class="badge text-bg-secondary ms-1"><?= count($parameters) ?></span></span>
                <?php if ($canManage): ?>
                    <button class="btn btn-primary btn-sm" id="btnAddParameter">
                        <i class="bi bi-plus-lg"></i> Add Parameter
                    </button>
                <?php endif; ?>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="acsParametersTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Name</th>
                                <th>Value</th>
                                <th>Type</th>
                                <th>Updated</th>
                                <?php if ($canManage): ?><th style="width: 90px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($parameters as $parameter): ?>
                                <?php $fullValue = (string) ($parameter['value'] ?? ''); ?>
                                <tr>
                                    <td></td>
                                    <td><code class="text-break"><?= $e($parameter['name']) ?></code></td>
                                    <td title="<?= $e($fullValue) ?>"><?= $e(mb_strimwidth($fullValue, 0, 120, '…')) ?></td>
                                    <td><?= $parameter['data_type'] !== null ? $e($parameter['data_type']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $e($parameter['updated_at']) ?></td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <button class="icon-btn btn-edit-parameter" title="Edit / push value"
                                                    data-name="<?= $e($parameter['name']) ?>"
                                                    data-value="<?= $e($fullValue) ?>">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-list-check me-1"></i> Task Queue</div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="acsTasksTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Created By</th>
                                <th>Created</th>
                                <th>Completed</th>
                                <th>Result</th>
                                <th style="width: 90px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tasks as $task): ?>
                                <tr data-id="<?= (int) $task['id'] ?>">
                                    <td></td>
                                    <td><?= $e($taskTypes[$task['task_type']] ?? $task['task_type']) ?></td>
                                    <td><span class="badge <?= $statusBadge((string) $task['status']) ?>"><?= $e($task['status']) ?></span></td>
                                    <td><?= $task['created_by_username'] !== null ? $e($task['created_by_username']) : '<span class="text-muted-c">system</span>' ?></td>
                                    <td><?= $e($task['created_at']) ?></td>
                                    <td><?= $task['completed_at'] !== null ? $e($task['completed_at']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td>
                                        <?php if ((string) $task['last_error'] !== '' && $task['last_error'] !== null): ?>
                                            <span class="text-danger small" title="<?= $e($task['last_error']) ?>"><?= $e(mb_strimwidth((string) $task['last_error'], 0, 80, '…')) ?></span>
                                        <?php elseif ($task['result'] !== null): ?>
                                            <span class="text-muted-c small">Response received</span>
                                        <?php else: ?>
                                            <span class="text-muted-c">&mdash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($canManage && (string) $task['status'] === 'pending'): ?>
                                            <button class="icon-btn text-danger btn-cancel-task" data-id="<?= (int) $task['id'] ?>" title="Cancel">
                                                <i class="bi bi-x-circle"></i>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header"><i class="bi bi-journal-text me-1"></i> Events</div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="acsEventsTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Time</th>
                                <th>Event</th>
                                <th>Message</th>
                                <th>Command Key</th>
                                <th>IP</th>
                                <th>Payload</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                                <?php $payload = (string) ($event['payload'] ?? ''); ?>
                                <tr>
                                    <td></td>
                                    <td><?= $e($event['created_at']) ?></td>
                                    <td><?= $event['event_name'] !== null ? $e($event['event_name']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $event['message_type'] !== null ? $e($event['message_type']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $event['command_key'] !== null ? $e($event['command_key']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td><?= $event['ip_address'] !== null ? $e($event['ip_address']) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                    <td title="<?= $e($payload) ?>"><?= $payload !== '' ? $e(mb_strimwidth($payload, 0, 80, '…')) : '<span class="text-muted-c">&mdash;</span>' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php if ($canManage): ?>
<div class="modal fade" id="taskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="taskForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="device_id" value="<?= (int) $device['id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title">Queue TR-069 Task</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="taskType" class="form-label">Task Type <span class="text-danger">*</span></label>
                    <select class="form-select" id="taskType" name="task_type" required>
                        <?php foreach ($taskTypes as $typeKey => $typeLabel): ?>
                            <option value="<?= $e($typeKey) ?>"><?= $e($typeLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3 task-fields" id="taskGetFields">
                    <label for="parameterNames" class="form-label">Parameter Names / Paths <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="parameterNames" name="parameter_names" rows="4" placeholder="InternetGatewayDevice.">InternetGatewayDevice.</textarea>
                    <div class="form-text">One name or partial path per line (max 50).</div>
                </div>

                <div class="mb-3 task-fields d-none" id="taskSetFields">
                    <label for="parameterValues" class="form-label">Parameter Values <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="parameterValues" name="parameter_values" rows="4" placeholder="InternetGatewayDevice.ManagementServer.PeriodicInformEnable=true"></textarea>
                    <div class="form-text">One <code>Name=Value</code> pair per line. Values are sent as xsd:string.</div>
                </div>

                <div class="d-none" id="taskDownloadFields">
                    <div class="mb-3">
                        <label for="downloadUrl" class="form-label">File URL <span class="text-danger">*</span></label>
                        <input type="url" class="form-control" id="downloadUrl" name="url" placeholder="https://example.com/firmware.bin">
                    </div>
                    <div class="mb-3">
                        <label for="downloadFileType" class="form-label">File Type</label>
                        <select class="form-select" id="downloadFileType" name="file_type">
                            <option value="1">1 - Firmware Upgrade Image</option>
                            <option value="2">2 - Web Content</option>
                            <option value="3">3 - Vendor Configuration File</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label for="downloadUsername" class="form-label">HTTP Username</label>
                            <input type="text" class="form-control" id="downloadUsername" name="username">
                        </div>
                        <div class="col-md-6">
                            <label for="downloadPassword" class="form-label">HTTP Password</label>
                            <input type="password" class="form-control" id="downloadPassword" name="password">
                        </div>
                    </div>
                    <div class="mb-0">
                        <label for="downloadTarget" class="form-label">Target File Name</label>
                        <input type="text" class="form-control" id="downloadTarget" name="target_file_name" placeholder="Optional">
                    </div>
                </div>

                <div class="alert alert-warning mb-0 mt-3">
                    <i class="bi bi-exclamation-triangle"></i> The task runs on the device's next CWMP session. Reboot and Factory Reset will interrupt the device.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="taskSaveBtn">Queue Task</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="parameterModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form class="modal-content" id="parameterForm" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="device_id" value="<?= (int) $device['id'] ?>">
            <div class="modal-header">
                <h5 class="modal-title" id="parameterModalTitle">Add Parameter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="parameterName" class="form-label">Parameter Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="parameterName" maxlength="255" placeholder="InternetGatewayDevice.ManagementServer.PeriodicInformInterval">
                    <div class="form-text">The exact TR-069 parameter path. Cannot be changed when editing an existing parameter.</div>
                </div>
                <div class="mb-3">
                    <label for="parameterValue" class="form-label">Value</label>
                    <textarea class="form-control" id="parameterValue" rows="3" placeholder="300"></textarea>
                    <div class="form-text">Sent as <code>xsd:string</code> in a SetParameterValues task. Must be a single line.</div>
                </div>
                <div class="alert alert-info mb-0">
                    <i class="bi bi-info-circle"></i> This queues a <strong>Set Parameter Values</strong> task - it runs on the device's next CWMP session. The stored value here updates when the ONU responds.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="parameterSaveBtn">Queue Push</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;

    $(function () {
        function initNumberedTable(selector, orderColumn) {
            var table = $(selector).DataTable({
                columnDefs: [{ orderable: false, targets: 0 }],
                order: orderColumn !== null ? [[orderColumn, "desc"]] : [],
                pageLength: 25
            });
            table.on("order.dt search.dt", function () {
                table.column(0, { search: "applied", order: "applied" }).nodes().each(function (cell, i) {
                    cell.innerHTML = i + 1;
                });
            }).draw();
            return table;
        }

        initNumberedTable("#acsParametersTable", 1);
        initNumberedTable("#acsTasksTable", 4);
        initNumberedTable("#acsEventsTable", 1);

        function toast(icon, title) {
            Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
        }

        function syncTaskFields() {
            var type = $("#taskType").val();
            $(".task-fields").addClass("d-none");
            $("#taskDownloadFields").addClass("d-none");
            if (type === "get_parameter_values") $("#taskGetFields").removeClass("d-none");
            if (type === "set_parameter_values") $("#taskSetFields").removeClass("d-none");
            if (type === "download") $("#taskDownloadFields").removeClass("d-none");
        }
        $("#taskType").on("change", syncTaskFields);
        syncTaskFields();

        $("#taskForm").off("submit").on("submit", function (event) {
            event.preventDefault();
            var btn = $("#taskSaveBtn");
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/acs_task_save.php",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            }).done(function (res) {
                if (res && res.success) {
                    $("#taskModal").modal("hide");
                    toast("success", res.message);
                    setTimeout(function () { location.reload(); }, 700);
                } else {
                    toast("error", (res && res.message) || "Failed to queue task.");
                    btn.prop("disabled", false);
                }
            }).fail(function () {
                toast("error", "Failed to queue task.");
                btn.prop("disabled", false);
            });
        });

        $("#parameterForm").off("submit").on("submit", function (event) {
            event.preventDefault();
            var name = $.trim($("#parameterName").val() || "");
            var value = $("#parameterValue").val() || "";
            if (name === "") {
                toast("error", "Parameter name is required.");
                return;
            }
            if (/[\r\n]/.test(value)) {
                toast("error", "Value must be a single line.");
                return;
            }
            var btn = $("#parameterSaveBtn").prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/acs_task_save.php",
                method: "POST",
                data: {
                    csrf_token: window.NX_CSRF,
                    device_id: $("#parameterForm input[name=device_id]").val(),
                    task_type: "set_parameter_values",
                    parameter_values: name + "=" + value
                },
                dataType: "json"
            }).done(function (res) {
                if (res && res.success) {
                    $("#parameterModal").modal("hide");
                    toast("success", res.message);
                    setTimeout(function () { location.reload(); }, 700);
                } else {
                    toast("error", (res && res.message) || "Failed to queue task.");
                    btn.prop("disabled", false);
                }
            }).fail(function () {
                toast("error", "Failed to queue task.");
                btn.prop("disabled", false);
            });
        });

        function openParameterModal(name, value) {
            $("#parameterModalTitle").text(name ? "Edit Parameter" : "Add Parameter");
            // attr() instead of data() so numeric-looking values ("00123") keep their exact text
            $("#parameterName").val(name || "").prop("readonly", !!name);
            $("#parameterValue").val(value || "");
            $("#parameterModal").modal("show");
        }

        $("#btnAddParameter").on("click", function () {
            openParameterModal("", "");
        });

        $("#acsParametersTable").on("click", ".btn-edit-parameter", function () {
            openParameterModal($(this).attr("data-name") || "", $(this).attr("data-value") || "");
        });

        $("#parameterModal").on("hidden.bs.modal", function () {
            $("#parameterForm")[0].reset();
            $("#parameterName").prop("readonly", false);
            $("#parameterSaveBtn").prop("disabled", false);
        });

        $("#btnConnectionRequest").on("click", function () {
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: "../../ajax/networks/acs_connection_request.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF, device_id: btn.data("id") },
                dataType: "json"
            }).done(function (res) {
                toast(res && res.success ? "success" : "error", (res && res.message) || "Done.");
                btn.prop("disabled", false);
            }).fail(function () {
                toast("error", "Connection request failed.");
                btn.prop("disabled", false);
            });
        });

        $("#acsTasksTable").on("click", ".btn-cancel-task", function () {
            var id = $(this).data("id");
            $.ajax({
                url: "../../ajax/networks/acs_task_cancel.php",
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: id },
                dataType: "json"
            }).done(function (res) {
                toast(res && res.success ? "success" : "error", (res && res.message) || "Done.");
                if (res && res.success) {
                    setTimeout(function () { location.reload(); }, 700);
                }
            });
        });

        $("#btnDeleteDevice").on("click", function () {
            var id = $(this).data("id");
            var name = $(this).data("name");
            Swal.fire({
                title: "Remove device?",
                text: name + " will be soft-deleted and its pending tasks cancelled.",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Remove"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                $.ajax({
                    url: "../../ajax/networks/acs_device_delete.php",
                    method: "POST",
                    data: { csrf_token: window.NX_CSRF, id: id },
                    dataType: "json"
                }).done(function (res) {
                    toast(res && res.success ? "success" : "error", (res && res.message) || "Done.");
                    if (res && res.success) {
                        setTimeout(function () { window.location.href = "acs-devices.php"; }, 700);
                    }
                });
            });
        });
    });
</script>
</body>
</html>
