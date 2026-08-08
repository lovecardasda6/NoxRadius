<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';

auth_require_permission('tickets.create');

$subscribers = db_fetch_all(
    'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix, s.plan_id, p.name AS plan_name
     FROM subscribers s
     LEFT JOIN internet_plans p ON p.id = s.plan_id
     WHERE s.deleted_at IS NULL
     ORDER BY s.first_name'
);
$employees = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name, branch_id FROM employees WHERE deleted_at IS NULL ORDER BY first_name');
$branches = db_fetch_all('SELECT id, name FROM branches WHERE deleted_at IS NULL ORDER BY name');
$plans = db_fetch_all('SELECT id, name FROM internet_plans WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name');

$pageTitle = 'New Ticket';
$activePage = 'ticket-new';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Ticket - NoxRadius</title>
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
            <span class="text-muted-c small">Create a new support ticket</span>
            <a href="index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Tickets
            </a>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-1"></i> New Ticket</div>
            <div class="card-body">
                <form id="newTicketForm" novalidate>
                    <?= csrf_field() ?>

                    <div class="d-flex gap-2 mb-4" role="tablist" id="serviceTypeTabs">
                        <input type="radio" class="btn-check" name="type" id="typeRepair" value="repair" checked>
                        <label class="btn btn-outline-primary px-4" for="typeRepair">
                            <i class="bi bi-tools me-1"></i> Repair
                        </label>
                        <input type="radio" class="btn-check" name="type" id="typeInstall" value="install">
                        <label class="btn btn-outline-primary px-4" for="typeInstall">
                            <i class="bi bi-plus-square me-1"></i> Install
                        </label>
                    </div>

                    <!-- REPAIR TAB -->
                    <div id="tabRepair" class="service-tab">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="subscriberSearch" class="form-label">Subscriber or Account ID</label>
                                <div class="position-relative">
                                    <input type="text" class="form-control" id="subscriberSearch" placeholder="Type name or account ID (ACCT-xxxxx)..." autocomplete="off">
                                    <input type="hidden" name="subscriber_id" id="subscriber_id" value="">
                                    <ul class="list-group position-absolute w-100 d-none" id="subscriberList" style="z-index:1050;max-height:220px;overflow-y:auto;"></ul>
                                </div>
                                <div class="form-text" id="subscriberCurrent">No subscriber selected.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="scheduled_at" class="form-label">Date &amp; Time of Repair</label>
                                <input type="datetime-local" class="form-control" id="scheduled_at" name="scheduled_at">
                            </div>
                            <div class="col-md-6">
                                <label for="repair_plan_id" class="form-label">Subscription</label>
                                <select class="form-select" id="repair_plan_id" name="repair_plan_id">
                                    <option value="">— Select subscription —</option>
                                    <?php foreach ($plans as $pl): ?>
                                        <option value="<?= (int) $pl['id'] ?>"><?= htmlspecialchars($pl['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Auto-filled from the subscriber's current plan.</div>
                            </div>
                            <div class="col-12">
                                <label for="repair_description" class="form-label">Description</label>
                                <textarea class="form-control" id="repair_description" name="repair_description" rows="5"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- INSTALL TAB -->
                    <div id="tabInstall" class="service-tab d-none">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="contact_person" class="form-label">Contact Person</label>
                                <input type="text" class="form-control" id="contact_person" name="contact_person" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" class="form-control" id="contact_number" name="contact_number" autocomplete="off">
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Full Address <span class="text-muted-c small">(with landmark)</span></label>
                                <textarea class="form-control" id="address" name="address" rows="2"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label for="subject" class="form-label">Subject <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="subject" name="subject" autocomplete="off">
                            </div>
                            <div class="col-md-6">
                                <label for="branch_id" class="form-label">Assigned Branch</label>
                                <select class="form-select" id="branch_id" name="branch_id">
                                    <option value="">— Select branch —</option>
                                    <?php foreach ($branches as $b): ?>
                                        <option value="<?= (int) $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="assigned_to" class="form-label">Assigned Personnel</label>
                                <select class="form-select" id="assigned_to" name="assigned_to">
                                    <option value="">— Unassigned —</option>
                                    <?php foreach ($employees as $emp): ?>
                                        <option value="<?= (int) $emp['id'] ?>"><?= htmlspecialchars($emp['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="agent_name" class="form-label">Agent Name</label>
                                <input type="text" class="form-control" id="agent_name" name="agent_name" autocomplete="off">
                            </div>
                            <div class="col-12">
                                <label for="remarks" class="form-label">Remarks</label>
                                <textarea class="form-control" id="remarks" name="remarks" rows="3"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-4" id="statusFieldCol">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="open" selected>Open</option>
                                <option value="in_progress">In Progress</option>
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="priority" class="form-label">Priority</label>
                            <select class="form-select" id="priority" name="priority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-md-4" id="categoryFieldCol">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="billing">Billing</option>
                                <option value="technical" selected>Technical</option>
                                <option value="installation">Installation</option>
                                <option value="internal">Internal</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary" id="newTicketSaveBtn">Create Ticket</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    var TICKET_SUBSCRIBERS = <?= json_encode(array_map(function ($s) {
        return [
            'id' => (int) $s['id'],
            'account_id' => 100000 + (int) $s['id'],
            'name' => trim($s['first_name'] . ' ' . $s['middle_name'] . ' ' . $s['last_name'] . ($s['suffix'] !== '' ? ' ' . $s['suffix'] : '')),
            'plan_id' => (int) ($s['plan_id'] ?? 0),
            'plan_name' => $s['plan_name'] ?? '',
        ];
    }, $subscribers)) ?>;
    var TICKET_EMPLOYEES = <?= json_encode(array_map(function ($e) {
        return [
            'id' => (int) $e['id'],
            'name' => $e['name'],
            'branch_id' => (int) ($e['branch_id'] ?? 0),
        ];
    }, $employees)) ?>;

    $(function () {
        function renderSubscriberList(items) {
            var $list = $("#subscriberList").empty();
            if (!items.length) {
                $("<li>").addClass("list-group-item text-muted-c").text("No subscribers found.").appendTo($list);
            } else {
                $.each(items, function (i, item) {
                    $("<li>").addClass("list-group-item list-group-item-action subscriber-option")
                        .attr("data-id", String(item.id))
                        .html('<span class="fw-semibold">' + item.name + '</span> <span class="text-muted-c small">ACCT-' + item.account_id + "</span><br><small>" + (item.plan_name || 'No plan') + "</small>")
                        .appendTo($list);
                });
            }
            $list.removeClass("d-none");
        }

        function searchSubscribers(term) {
            var q = term.toLowerCase();
            var acctMatch = /^\d+$/.test(term);
            renderSubscriberList($.grep(TICKET_SUBSCRIBERS, function (s) {
                if (acctMatch) {
                    return String(s.account_id).indexOf(q) !== -1;
                }
                return s.name.toLowerCase().indexOf(q) !== -1;
            }).slice(0, 20));
        }

        var subTimer = null;
        $("#subscriberSearch").on("input", function () {
            var term = $(this).val().trim();
            $("#subscriber_id").val("");
            $("#subscriberCurrent").text("No subscriber selected.");
            clearTimeout(subTimer);
            if (term === "") {
                $("#subscriberList").addClass("d-none");
                return;
            }
            subTimer = setTimeout(function () { searchSubscribers(term); }, 150);
        });

        $("#subscriberSearch").on("focus", function () {
            var term = $(this).val().trim();
            if (term !== "" && $("#subscriberList").children().length === 0) {
                searchSubscribers(term);
            }
        });

        $("#subscriberSearch").on("keydown", function (e) {
            if (e.key === "Escape") {
                $("#subscriberList").addClass("d-none");
            }
        });

        $("#subscriberList").on("mousedown", ".subscriber-option", function (e) {
            e.preventDefault();
            var id = String($(this).data("id"));
            $("#subscriber_id").val(id);
            $("#subscriberSearch").val($(this).find(".fw-semibold").text());
            $("#subscriberCurrent").text("Selected: " + $(this).text());
            $("#subscriberList").addClass("d-none");
            var sub = $.grep(TICKET_SUBSCRIBERS, function (s) { return String(s.id) === id; })[0];
            if (sub && sub.plan_id) {
                $("#repair_plan_id").val(String(sub.plan_id));
            }
        });

        $(document).on("mousedown", function (e) {
            if (!$(e.target).closest("#subscriberSearch, #subscriberList").length) {
                $("#subscriberList").addClass("d-none");
            }
        });

        $("input[name='type']").on("change", function () {
            var isInstall = $(this).val() === "install";
            $("#tabInstall").toggleClass("d-none", !isInstall);
            $("#tabRepair").toggleClass("d-none", isInstall);
            $("#categoryFieldCol").toggleClass("d-none", isInstall);
            $("#statusFieldCol").toggleClass("d-none", isInstall);
            if (isInstall && $("#subject").val() === "") {
                $("#subject").focus();
            }
        });

        $("#branch_id").on("change", function () {
            var branchId = $(this).val() || "";
            var $sel = $("#assigned_to").html('<option value="">— Unassigned —</option>');
            $.each(TICKET_EMPLOYEES, function (i, emp) {
                if (branchId === "" || String(emp.branch_id) === String(branchId)) {
                    $("<option>").attr("value", emp.id).text(emp.name).appendTo($sel);
                }
            });
        });

        CRUD.initNewTicket();
    });
</script>
</body>
</html>
