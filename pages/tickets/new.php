<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('tickets.create');

// The Locate Team map shows the selected branch's teams (members from the
// `teams` roster), each member's live position pulled from the `team` table,
// and the branch's repair tickets pinned at their subscriber coordinates.
// Locating is an admin-only capability (only admins create tickets).
$canLocateTeam = auth_user_role() === 'admin';

$subscribers = db_fetch_all(
    'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix, s.plan_id, p.name AS plan_name,
            s.branch_id, b.name AS branch_name
     FROM subscribers s
     LEFT JOIN internet_plans p ON p.id = s.plan_id
     LEFT JOIN branches b ON b.id = s.branch_id
     WHERE s.deleted_at IS NULL
     ORDER BY s.first_name'
);

// Optional deep-link from pages like LOS Subscribers: new.php?affected=1,2,3
// pre-selects those subscribers and &desc= pre-fills the repair description.
$preselectedIds = [];
if (isset($_GET['affected']) && trim((string) $_GET['affected']) !== '') {
    foreach (explode(',', (string) $_GET['affected']) as $part) {
        $sid = (int) $part;
        if ($sid > 0) {
            $preselectedIds[] = $sid;
        }
    }
    $preselectedIds = array_values(array_unique($preselectedIds));
    if ($preselectedIds !== []) {
        $in = implode(',', $preselectedIds);
        $found = db_fetch_all('SELECT id FROM subscribers WHERE id IN (' . $in . ') AND deleted_at IS NULL');
        $foundIds = array_map('intval', array_column($found, 'id'));
        $preselectedIds = array_values(array_intersect($preselectedIds, $foundIds));
    }
}
$preselectedDescription = trim((string) ($_GET['desc'] ?? ''));
$employees = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name, branch_id FROM employees WHERE deleted_at IS NULL ORDER BY first_name');
$branches = db_fetch_all('SELECT id, name FROM branches WHERE deleted_at IS NULL ORDER BY name');
$teams = db_fetch_all('SELECT id, name, branch_id FROM teams WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name');

$pageTitle = 'New Ticket';
$activePage = 'ticket-new';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Ticket - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet">
    <style>
        #teamMapModal .modal-dialog {
            width: 75vw;
            max-width: 75vw;
            height: 75vh;
            max-height: 75vh;
            margin: auto;
        }
        #teamMapModal .modal-content {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        #teamMapModal .modal-body {
            flex: 1 1 auto;
            padding: 0;
            overflow: hidden;
        }
        #teamMapModal .modal-body .row {
            height: 100%;
        }
        #teamMap {
            height: 100%;
            width: 100%;
            z-index: 1;
        }
        .tech-item {
            padding: 0.6rem 0.75rem;
            border-bottom: 1px solid var(--nx-border);
            cursor: pointer;
        }
        .tech-item:hover {
            background-color: rgba(37, 99, 235, 0.06);
        }
        .tech-item.active {
            background-color: rgba(37, 99, 235, 0.14);
            border-left: 3px solid #2563eb;
        }
        .tech-item .tech-name {
            font-weight: 600;
            font-size: 0.85rem;
        }
        .member-row {
            border-radius: 0.375rem;
            cursor: pointer;
        }
        .member-row:hover {
            background-color: rgba(37, 99, 235, 0.06);
        }
        .nx-map-pin {
            background: none;
            border: none;
        }
        @media (max-width: 991.98px) {
            #teamMapModal .modal-dialog {
                width: 90vw;
                max-width: 90vw;
                height: 90vh;
                max-height: 90vh;
                margin: 0;
            }
        }
    </style>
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
                        <input type="radio" class="btn-check" name="type" id="typeInternal" value="internal">
                        <label class="btn btn-outline-primary px-4" for="typeInternal">
                            <i class="bi bi-building me-1"></i> Internal
                        </label>
                    </div>

                    <!-- REPAIR TAB -->
                    <div id="tabRepair" class="service-tab">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="subscriberSearch" class="form-label">Affected Subscribers <span class="text-muted-c small">(search by name or account ID)</span></label>
                                <div class="position-relative">
                                    <input type="text" class="form-control" id="subscriberSearch" placeholder="Type name or account ID (ACCT-xxxxx) to add a subscriber..." autocomplete="off">
                                    <input type="hidden" name="subscriber_id" id="subscriber_id" value="">
                                    <ul class="list-group position-absolute w-100 d-none" id="subscriberList" style="z-index:1050;max-height:220px;overflow-y:auto;"></ul>
                                </div>
                                <div id="affectedSubscriberChips" class="d-flex flex-wrap gap-2 mt-2"></div>
                                <div class="form-text" id="subscriberCurrent">No affected subscribers added yet. Add every subscriber hit by this issue — the technician can verify they are back online after the repair.</div>
                            </div>
                            <div class="col-12">
                                <label for="scheduled_at" class="form-label">Date &amp; Time of Repair</label>
                                <input type="datetime-local" class="form-control" id="scheduled_at" name="scheduled_at">
                            </div>
                            <div class="col-md-6">
                                <label for="repair_branch_id" class="form-label">Assigned Branch</label>
                                <select class="form-select" id="repair_branch_id" name="repair_branch_id">
                                    <option value="">— Select branch —</option>
                                    <?php foreach ($branches as $b): ?>
                                        <option value="<?= (int) $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="repair_team_id" class="form-label">Assign Team</label>
                                <div class="d-flex gap-2">
                                    <select class="form-select" id="repair_team_id" name="repair_team_id">
                                        <option value="">— No team —</option>
                                    </select>
                                    <?php if ($canLocateTeam): ?>
                                    <button type="button" class="btn btn-outline-primary text-nowrap" id="locateTeamBtn" title="View team locations on a map">
                                        <i class="bi bi-geo-alt-fill me-1"></i>Locate Team
                                    </button>
                                    <?php endif; ?>
                                </div>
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
                                <label for="install_location" class="form-label">Location Longitude, Latitude <span class="text-muted-c small">(optional)</span></label>
                                <input type="text" class="form-control" id="install_location" name="install_location" placeholder="e.g. 124.6472, 8.4822" autocomplete="off">
                                <div class="form-text">Enter as <code>longitude, latitude</code>. Used to pin the installation location on the map.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="installation_date" class="form-label">Installation Date</label>
                                <input type="datetime-local" class="form-control" id="installation_date" name="installation_date">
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
                                <label for="team_id" class="form-label">Assign Team</label>
                                <div class="d-flex gap-2">
                                    <select class="form-select" id="team_id" name="team_id">
                                        <option value="">— No team —</option>
                                    </select>
                                    <?php if ($canLocateTeam): ?>
                                    <button type="button" class="btn btn-outline-primary text-nowrap" id="locateTeamBtnInstall" title="View team locations on a map">
                                        <i class="bi bi-geo-alt-fill me-1"></i>Locate Team
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="remarks" class="form-label">Remarks</label>
                                <textarea class="form-control" id="remarks" name="remarks" rows="3"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- INTERNAL TAB -->
                    <div id="tabInternal" class="service-tab d-none">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="internal_subject" class="form-label">Subject <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="internal_subject" name="internal_subject" placeholder="e.g. Office network maintenance" autocomplete="off" required>
                            </div>
                            <div class="col-md-6">
                                <label for="internal_date" class="form-label">Scheduled Date</label>
                                <input type="datetime-local" class="form-control" id="internal_date" name="internal_date">
                            </div>
                            <div class="col-md-6">
                                <label for="internal_branch_id" class="form-label">Assigned Branch</label>
                                <select class="form-select" id="internal_branch_id" name="internal_branch_id">
                                    <option value="">— Select branch —</option>
                                    <?php foreach ($branches as $b): ?>
                                        <option value="<?= (int) $b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="internal_team_id" class="form-label">Assign Team</label>
                                <div class="d-flex gap-2">
                                    <select class="form-select" id="internal_team_id" name="internal_team_id">
                                        <option value="">— No team —</option>
                                    </select>
                                    <?php if ($canLocateTeam): ?>
                                    <button type="button" class="btn btn-outline-primary text-nowrap" id="locateTeamBtnInternal" title="View team locations on a map">
                                        <i class="bi bi-geo-alt-fill me-1"></i>Locate Team
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <label for="internal_description" class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="internal_description" name="internal_description" rows="5" placeholder="Describe the internal task or issue..." required></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-1">
                        <div class="col-md-3" id="categoryFieldCol">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="billing">Billing</option>
                                <option value="technical" selected>Technical</option>
                                <option value="qos">Quality Of Service - QoS</option>
                                <option value="installation">Installation</option>
                                <option value="internal">Internal</option>
                            </select>
                        </div>
                        <div class="col-md-3" id="statusFieldCol">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="open" selected>Open</option>
                                <option value="in_progress">In Progress</option>
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="priority" class="form-label">Priority</label>
                            <select class="form-select" id="priority" name="priority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="agent_name" class="form-label">Agent Name</label>
                            <input type="text" class="form-control" id="agent_name" name="agent_name" autocomplete="off">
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

<?php if ($canLocateTeam): ?>
<div class="modal fade" id="teamMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <span class="modal-title"><i class="bi bi-geo-alt me-1"></i>Locate Team</span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-0">
                    <div class="col-10 position-relative">
                        <div id="teamMap"></div>
                    </div>
                    <div class="col-2 d-flex flex-column border-start">
                        <div class="tech-panel-title px-3 py-2 fw-semibold border-bottom">
                            <i class="bi bi-people me-1"></i> Teams
                        </div>
                        <div class="flex-grow-1 overflow-auto" id="teamListWrap">
                            <div id="teamList"></div>
                        </div>
                        <div class="p-2 border-top small text-muted-c">Rose pins are team locations; gray pins are repair tickets (green when assigned to the selected team).</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/team-location-map.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.BASE_URL = <?= json_encode(BASE_URL) ?>;
    var TICKET_PRESELECTED = <?= json_encode($preselectedIds) ?>;
    var TICKET_PRESELECTED_DESC = <?= json_encode($preselectedDescription) ?>;
    var TICKET_SUBSCRIBERS = <?= json_encode(array_map(function ($s) {
        return [
            'id' => (int) $s['id'],
            'account_id' => 100000 + (int) $s['id'],
            'name' => trim($s['first_name'] . ' ' . $s['middle_name'] . ' ' . $s['last_name'] . ($s['suffix'] !== '' ? ' ' . $s['suffix'] : '')),
            'plan_id' => (int) ($s['plan_id'] ?? 0),
            'plan_name' => $s['plan_name'] ?? '',
            'branch_id' => (int) ($s['branch_id'] ?? 0),
            'branch_name' => $s['branch_name'] ?? '',
        ];
    }, $subscribers)) ?>;
    var TICKET_EMPLOYEES = <?= json_encode(array_map(function ($e) {
        return [
            'id' => (int) $e['id'],
            'name' => $e['name'],
            'branch_id' => (int) ($e['branch_id'] ?? 0),
        ];
    }, $employees)) ?>;
    var TICKET_TEAMS = <?= json_encode(array_map(function ($t) {
        return [
            'id' => (int) $t['id'],
            'name' => $t['name'],
            'branch_id' => (int) ($t['branch_id'] ?? 0),
        ];
    }, $teams)) ?>;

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

        var selectedAffected = [];

        function autoAssignRepairTeam(sub) {
            if (!sub || sub.branch_id <= 0) return;
            $("#repair_branch_id").val(String(sub.branch_id));
            filterTeamsByBranch($("#repair_branch_id"), $("#repair_team_id"));
            var firstTeam = $("#repair_team_id option").not('[value=""]').first();
            if (firstTeam.length) {
                $("#repair_team_id").val(firstTeam.val());
            }
        }

        function prefillAffectedFromQuery() {
            $.each(TICKET_PRESELECTED || [], function (i, id) {
                var sub = $.grep(TICKET_SUBSCRIBERS, function (s) { return String(s.id) === String(id); })[0];
                if (!sub) return;
                if (selectedAffected.length === 0) {
                    autoAssignRepairTeam(sub);
                }
                selectedAffected.push(sub);
            });
            if (TICKET_PRESELECTED_DESC) {
                $("#repair_description").val(TICKET_PRESELECTED_DESC);
            }
            if (selectedAffected.length > 0) {
                renderAffectedChips();
            }
        }

        function renderAffectedChips() {
            var $wrap = $("#affectedSubscriberChips").empty();
            $.each(selectedAffected, function (i, item) {
                $("<span>").addClass("badge bg-secondary-subtle text-secondary border d-inline-flex align-items-center gap-2 py-2 px-3")
                    .append(
                        $("<span>").html('<span class="fw-semibold text-dark">' + item.name + '</span> <span class="small">ACCT-' + item.account_id + "</span>"),
                        $("<button>").addClass("btn-close btn-sm ms-1").attr("type", "button")
                            .attr("aria-label", "Remove " + item.name)
                            .attr("data-id", String(item.id))
                    )
                    .appendTo($wrap);
            });
            if (selectedAffected.length > 0) {
                $("#subscriber_id").val(selectedAffected[0].id);
                $("#subscriberCurrent").text(selectedAffected.length + " subscriber" + (selectedAffected.length > 1 ? "s" : "") + " selected for monitoring.");
            } else {
                $("#subscriber_id").val("");
                $("#subscriberCurrent").text("No affected subscribers added yet. Add every subscriber hit by this issue — the technician can verify they are back online after the repair.");
            }
            $.each(selectedAffected, function (i, item) {
                $("<input>").attr({ type: "hidden", name: "affected_subscribers[]", value: item.id }).appendTo($wrap);
            });
        }

        var subTimer = null;
        $("#subscriberSearch").on("input", function () {
            var term = $(this).val().trim();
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
            if ($.grep(selectedAffected, function (s) { return String(s.id) === id; }).length > 0) {
                $("#subscriberSearch").val("");
                $("#subscriberList").addClass("d-none");
                return;
            }
            var sub = $.grep(TICKET_SUBSCRIBERS, function (s) { return String(s.id) === id; })[0];
            if (!sub) {
                return;
            }
            if (selectedAffected.length === 0) {
                autoAssignRepairTeam(sub);
            }
            selectedAffected.push(sub);
            $("#subscriberSearch").val("");
            $("#subscriberList").addClass("d-none");
            renderAffectedChips();
        });

        $("#affectedSubscriberChips").on("click", ".btn-close", function () {
            var id = String($(this).data("id"));
            selectedAffected = $.grep(selectedAffected, function (s) { return String(s.id) !== id; });
            renderAffectedChips();
        });

        $(document).on("mousedown", function (e) {
            if (!$(e.target).closest("#subscriberSearch, #subscriberList").length) {
                $("#subscriberList").addClass("d-none");
            }
        });

        $("input[name='type']").on("change", function () {
            var val = $(this).val();
            $("#tabRepair").toggleClass("d-none", val !== "repair");
            $("#tabInstall").toggleClass("d-none", val !== "install");
            $("#tabInternal").toggleClass("d-none", val !== "internal");
            $("#categoryFieldCol").toggleClass("d-none", val === "install" || val === "internal");
            $("#statusFieldCol").toggleClass("d-none", val === "install" || val === "internal");
        });

        function filterTeamsByBranch($branchSel, $teamSel) {
            var branchId = $branchSel.val() || "";
            $teamSel.html('<option value="">— No team —</option>');
            $.each(TICKET_TEAMS, function (i, t) {
                if (branchId === "" || String(t.branch_id) === String(branchId)) {
                    $("<option>").attr("value", t.id).text(t.name).appendTo($teamSel);
                }
            });
        }

        $("#branch_id").on("change", function () {
            filterTeamsByBranch($(this), $("#team_id"));
        });

        $("#repair_branch_id").on("change", function () {
            filterTeamsByBranch($(this), $("#repair_team_id"));
        });

        $("#locateTeamBtn").on("click", function () {
            if (window.NXTeamMap && typeof window.NXTeamMap.open === "function") {
                window.NXTeamMap.open({
                    branchId: $("#repair_branch_id").val() || "",
                    onAssign: function (teamId, teamName) {
                        filterTeamsByBranch($("#repair_branch_id"), $("#repair_team_id"));
                        $("#repair_team_id").val(teamId);
                    }
                });
            }
        });

        $("#locateTeamBtnInstall").on("click", function () {
            if (window.NXTeamMap && typeof window.NXTeamMap.open === "function") {
                window.NXTeamMap.open({
                    branchId: $("#branch_id").val() || "",
                    onAssign: function (teamId, teamName) {
                        filterTeamsByBranch($("#branch_id"), $("#team_id"));
                        $("#team_id").val(teamId);
                    }
                });
            }
        });

        $("#internal_branch_id").on("change", function () {
            filterTeamsByBranch($(this), $("#internal_team_id"));
        });

        $("#locateTeamBtnInternal").on("click", function () {
            if (window.NXTeamMap && typeof window.NXTeamMap.open === "function") {
                window.NXTeamMap.open({
                    branchId: $("#internal_branch_id").val() || "",
                    onAssign: function (teamId, teamName) {
                        filterTeamsByBranch($("#internal_branch_id"), $("#internal_team_id"));
                        $("#internal_team_id").val(teamId);
                    }
                });
            }
        });

        prefillAffectedFromQuery();

        CRUD.initNewTicket();
    });
</script>
</body>
</html>