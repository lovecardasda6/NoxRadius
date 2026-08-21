<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/subscribers.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('subscribers.view');

$canManage = auth_can('subscribers.manage');
$canTicket = auth_can('tickets.create');

// Suspended subscribers straight from the existing subscribers table, enriched
// with how many times they were already contacted (retention_interactions).
$suspended = db_fetch_all(
    'SELECT s.id, s.first_name, s.middle_name, s.last_name, s.suffix,
            s.email, s.phone, s.expiration_date,
            s.house_no, s.street, s.subdivision, s.barangay, s.city, s.province,
            p.name AS plan_name, p.monthly_fee,
            COALESCE(ri.interaction_count, 0) AS interaction_count,
            ri.last_interaction_at,
            COALESCE(po.pullout_count, 0) AS pullout_count,
            po.last_pullout_at
     FROM subscribers s
     LEFT JOIN internet_plans p ON p.id = s.plan_id AND p.deleted_at IS NULL
     LEFT JOIN (
         SELECT subscriber_id, COUNT(*) AS interaction_count, MAX(created_at) AS last_interaction_at
         FROM retention_interactions
         WHERE deleted_at IS NULL
         GROUP BY subscriber_id
     ) ri ON ri.subscriber_id = s.id
     LEFT JOIN (
         SELECT subscriber_id, COUNT(*) AS pullout_count, MAX(created_at) AS last_pullout_at
         FROM tickets
         WHERE deleted_at IS NULL AND subject LIKE "Pull-Out - %"
         GROUP BY subscriber_id
     ) po ON po.subscriber_id = s.id
     WHERE s.status = :status AND s.deleted_at IS NULL
     ORDER BY COALESCE(ri.last_interaction_at, "1970-01-01") ASC, s.last_name ASC, s.first_name ASC',
    ['status' => 'suspended']
);

$totalSuspended = count($suspended);
$contacted = count(array_filter($suspended, static fn (array $r): bool => (int) $r['interaction_count'] > 0));
$neverContacted = $totalSuspended - $contacted;

$pullOutRow = db_fetch_one(
    'SELECT COUNT(*) AS c FROM tickets WHERE deleted_at IS NULL AND subject LIKE :subject',
    ['subject' => 'Pull-Out - %']
);
$pullOutCount = (int) ($pullOutRow['c'] ?? 0);

function retention_outcome_badge(string $outcome): string
{
    $map = [
        'contacted' => ['success', 'bi-check2-circle'],
        'no_answer' => ['secondary', 'bi-slash-circle'],
        'promised_to_pay' => ['primary', 'bi-cash'],
        'callback_later' => ['info', 'bi-clock-history'],
        'changed_provider' => ['danger', 'bi-arrow-left-right'],
        'refused' => ['dark', 'bi-x-circle'],
    ];
    [$color, $icon] = $map[$outcome] ?? ['secondary', 'bi-tag'];

    return '<span class="badge bg-' . $color . '"><i class="bi ' . $icon . ' me-1"></i>'
        . htmlspecialchars(str_replace('_', ' ', ucfirst($outcome))) . '</span>';
}

function retention_type_icon(string $type): string
{
    return match ($type) {
        'call' => 'bi-telephone-fill',
        'email' => 'bi-envelope-fill',
        'text' => 'bi-chat-dots-fill',
        default => 'bi-tag',
    };
}

$pageTitle = 'Retention Pipeline';
$activePage = 'retention-pipeline';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retention Pipeline - <?= htmlspecialchars(company_name()) ?></title>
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
        <div class="row g-3 mb-3">
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Suspended Subscribers</div>
                        <div class="fs-3 fw-bold"><?= $totalSuspended ?></div>
                        <div class="text-muted-c small"><i class="bi bi-pause-circle me-1"></i>Awaiting retention contact</div>
                    </div>
                </div>
            </div>
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Contacted At Least Once</div>
                        <div class="fs-3 fw-bold text-success"><?= $contacted ?></div>
                        <div class="text-muted-c small"><i class="bi bi-telephone-outbound me-1"></i>Interaction logged</div>
                    </div>
                </div>
            </div>
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Never Contacted</div>
                        <div class="fs-3 fw-bold text-danger"><?= $neverContacted ?></div>
                        <div class="text-muted-c small"><i class="bi bi-telephone-x me-1"></i>Needs first call</div>
                    </div>
                </div>
            </div>
            <div class="col-sm">
                <div class="card stat-tile">
                    <div class="card-body">
                        <div class="text-muted-c small">Pull-Out Tickets Issued</div>
                        <div class="fs-3 fw-bold"><?= $pullOutCount ?></div>
                        <div class="text-muted-c small"><i class="bi bi-tools me-1"></i>Equipment retrieval</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-arrow-repeat me-1"></i> Suspended Subscribers</span>
                <span class="text-muted-c small">Call, email or text each subscriber, then log the interaction.</span>
            </div>
            <div class="card-body p-4">
                <?php if ($suspended === []): ?>
                    <div class="text-center text-muted-c py-5">
                        <i class="bi bi-emoji-smile fs-1 d-block mb-2"></i>
                        No suspended subscribers. Everyone is connected!
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table id="retentionTable" class="table table-hover align-middle mb-0 w-100">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Subscriber Name / Account-ID</th>
                                    <th>Plan</th>
                                    <th>Contact</th>
                                    <th>Expiration</th>
                                    <th>Times Contacted</th>
                                    <th>Pull-Out</th>
                                    <th>Last Interaction</th>
                                    <th style="width: 150px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($suspended as $row): ?>
                                    <?php
                                    $subId = (int) $row['id'];
                                    $fullName = subscriber_full_name($row);
                                    $accountId = subscriber_account_id($subId);
                                    $phone = trim((string) $row['phone']);
                                    $email = trim((string) $row['email']);
                                    $count = (int) $row['interaction_count'];
                                    $lastAt = (string) ($row['last_interaction_at'] ?? '');
                                    ?>
                                    <tr>
                                        <td></td>
                                        <td>
                                            <div class="fw-semibold"><?= htmlspecialchars($fullName) ?></div>
                                            <div class="text-muted-c small"><?= htmlspecialchars($accountId) ?></div>
                                        </td>
                                        <td>
                                            <div><?= htmlspecialchars((string) ($row['plan_name'] ?? '—')) ?></div>
                                            <div class="text-muted-c small">PHP <?= number_format((float) ($row['monthly_fee'] ?? 0), 2) ?>/mo</div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                <?php if ($phone !== ''): ?>
                                                    <span class="small"><?= htmlspecialchars($phone) ?></span>
                                                    <a class="icon-btn" href="tel:<?= htmlspecialchars($phone) ?>" title="Call"><i class="bi bi-telephone-fill text-success"></i></a>
                                                    <a class="icon-btn" href="sms:<?= htmlspecialchars($phone) ?>" title="Text"><i class="bi bi-chat-dots-fill text-primary"></i></a>
                                                <?php else: ?>
                                                    <span class="text-muted-c small">No phone</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($email !== ''): ?>
                                                <div class="d-flex align-items-center gap-1 mt-1">
                                                    <span class="small text-muted-c"><?= htmlspecialchars($email) ?></span>
                                                    <a class="icon-btn" href="mailto:<?= htmlspecialchars($email) ?>" title="Email"><i class="bi bi-envelope-fill text-warning"></i></a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?= $row['expiration_date'] !== null && $row['expiration_date'] !== ''
                                                ? htmlspecialchars(date('d/m/Y H:i', strtotime((string) $row['expiration_date'])))
                                                : '—' ?>
                                        </td>
                                        <td>
                                            <?php if ($count > 0): ?>
                                                <span class="badge bg-success"><i class="bi bi-telephone-outbound me-1"></i><?= $count ?>x</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger"><i class="bi bi-telephone-x me-1"></i>0x</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php $pullouts = (int) $row['pullout_count']; ?>
                                            <?php if ($pullouts > 0): ?>
                                                <span class="badge bg-danger"><i class="bi bi-tools me-1"></i>Issued<?= $pullouts > 1 ? ' (' . $pullouts . 'x)' : '' ?></span>
                                                <div class="text-muted-c small">
                                                    <?= $row['last_pullout_at'] !== null && $row['last_pullout_at'] !== ''
                                                        ? htmlspecialchars(date('d/m/Y', strtotime((string) $row['last_pullout_at'])))
                                                        : '' ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted-c">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-order="<?= htmlspecialchars($lastAt !== '' ? $lastAt : '1970-01-01') ?>">
                                            <?= $lastAt !== '' ? htmlspecialchars(date('d/m/Y H:i', strtotime($lastAt))) : '—' ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <?php if ($canManage): ?>
                                                    <button type="button"
                                                            class="icon-btn btn-log-interaction"
                                                            data-id="<?= $subId ?>"
                                                            data-name="<?= htmlspecialchars($fullName) ?>"
                                                            data-account="<?= htmlspecialchars($accountId) ?>"
                                                            data-phone="<?= htmlspecialchars($phone) ?>"
                                                            data-email="<?= htmlspecialchars($email) ?>"
                                                            title="Log Interaction">
                                                        <i class="bi bi-journal-plus"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button"
                                                        class="icon-btn btn-view-interactions"
                                                        data-id="<?= $subId ?>"
                                                        data-name="<?= htmlspecialchars($fullName) ?>"
                                                        data-account="<?= htmlspecialchars($accountId) ?>"
                                                        title="Interaction History">
                                                    <i class="bi bi-clock-history"></i>
                                                </button>
                                                <?php if ($canTicket): ?>
                                                    <?php if ($pullouts > 0): ?>
                                                        <span class="icon-btn text-muted-c" title="Pull-out ticket already issued" style="cursor: not-allowed;">
                                                            <i class="bi bi-tools"></i>
                                                        </span>
                                                    <?php else: ?>
                                                        <button type="button"
                                                                class="icon-btn btn-pullout"
                                                                data-id="<?= $subId ?>"
                                                                data-name="<?= htmlspecialchars($fullName) ?>"
                                                                data-account="<?= htmlspecialchars($accountId) ?>"
                                                                title="Issue Pull-Out Ticket">
                                                            <i class="bi bi-tools text-danger"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<!-- Log Interaction Modal -->
<div class="modal fade" id="logInteractionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="logInteractionForm" novalidate>
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-journal-plus me-1"></i> Log Interaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="subscriber_id" id="liSubscriberId">
                    <div class="mb-3 p-3 bg-light rounded">
                        <div class="fw-semibold" id="liSubscriberName">—</div>
                        <div class="text-muted-c small" id="liSubscriberAccount">—</div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label" for="liType">Contact Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="liType" name="interaction_type" required>
                                <option value="call" selected>Call</option>
                                <option value="email">Email</option>
                                <option value="text">Text / SMS</option>
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="liOutcome">Outcome <span class="text-danger">*</span></label>
                            <select class="form-select" id="liOutcome" name="outcome" required>
                                <option value="contacted" selected>Contacted</option>
                                <option value="no_answer">No Answer</option>
                                <option value="promised_to_pay">Promised to Pay</option>
                                <option value="callback_later">Will Call Back Later</option>
                                <option value="changed_provider">Changed Provider</option>
                                <option value="refused">Refused to Reconnect</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="liContactValue">Contact Used <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="liContactValue" name="contact_value" maxlength="150" required>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="liNotes">Notes</label>
                        <textarea class="form-control" id="liNotes" name="notes" rows="4" maxlength="2000"
                                  placeholder="What did you discuss? Agreements, promises, complaints..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="liSaveBtn">
                        <i class="bi bi-check2-circle me-1"></i>Save Interaction
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Interaction History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="bi bi-clock-history me-1"></i> Interaction History
                    <span class="badge bg-primary ms-1" id="historyCount">0</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 p-3 bg-light rounded">
                    <div class="fw-semibold" id="histSubscriberName">—</div>
                    <div class="text-muted-c small" id="histSubscriberAccount">—</div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 40px;">#</th>
                                <th>Date Time</th>
                                <th>Type</th>
                                <th>Contact Used</th>
                                <th>Outcome</th>
                                <th>Notes</th>
                                <th>Logged By</th>
                            </tr>
                        </thead>
                        <tbody id="historyTableBody">
                            <tr>
                                <td colspan="7" class="text-center text-muted-c py-4">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div id="nxToast"></div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_INTERACTION_SAVE_URL = '<?= BASE_URL ?>/ajax/finance/retention_interaction_save.php';
    window.NX_INTERACTION_LIST_URL = '<?= BASE_URL ?>/ajax/finance/retention_interactions_list.php';
    window.NX_TICKET_SAVE_URL = '<?= BASE_URL ?>/ajax/tickets/save.php';

    const OUTCOME_BADGES = {
        contacted: ["success", "Contacted"],
        no_answer: ["secondary", "No Answer"],
        promised_to_pay: ["primary", "Promised to Pay"],
        callback_later: ["info", "Will Call Back Later"],
        changed_provider: ["danger", "Changed Provider"],
        refused: ["dark", "Refused to Reconnect"]
    };

    const TYPE_ICONS = { call: "bi-telephone-fill", email: "bi-envelope-fill", text: "bi-chat-dots-fill" };

    function toast(icon, title) {
        Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
    }

    $(function () {
        CRUD.initTable("#retentionTable", {
            order: [[7, "asc"]],
            columnDefs: [{ orderable: false, targets: [0, 8] }]
        });

        // ----- Log Interaction -----
        let logModal = new bootstrap.Modal("#logInteractionModal");

        function prefillContact(type, phone, email) {
            $("#liContactValue").val(type === "email" ? (email || "") : (phone || ""));
        }

        $(document).on("click", ".btn-log-interaction", function () {
            const id = $(this).data("id");
            const phone = String($(this).data("phone") || "");
            const email = String($(this).data("email") || "");
            $("#liSubscriberId").val(id);
            $("#liSubscriberName").text($(this).data("name"));
            $("#liSubscriberAccount").text($(this).data("account"));
            $("#liType").val("call");
            $("#liOutcome").val("contacted");
            $("#liNotes").val("");
            prefillContact("call", phone, email);
            logModal.show();
        });

        $("#liType").on("change", function () {
            const row = $(".btn-log-interaction[data-id='" + $("#liSubscriberId").val() + "']");
            prefillContact($(this).val(), String(row.data("phone") || ""), String(row.data("email") || ""));
        });

        $("#logInteractionForm").off("submit").on("submit", function (e) {
            e.preventDefault();
            const btn = $("#liSaveBtn");
            btn.prop("disabled", true);
            $.ajax({
                url: window.NX_INTERACTION_SAVE_URL,
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        logModal.hide();
                        toast("success", res.message || "Interaction logged.");
                        setTimeout(function () { location.reload(); }, 700);
                    } else {
                        toast("error", (res && res.message) || "Failed to log interaction.");
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    toast("error", "Failed to log interaction.");
                    btn.prop("disabled", false);
                });
        });

        // ----- Interaction History -----
        let historyModal = new bootstrap.Modal("#historyModal");

        $(document).on("click", ".btn-view-interactions", function () {
            const id = $(this).data("id");
            $("#histSubscriberName").text($(this).data("name"));
            $("#histSubscriberAccount").text($(this).data("account"));
            $("#historyCount").text("0");
            $("#historyTableBody").html('<tr><td colspan="7" class="text-center text-muted-c py-4">Loading...</td></tr>');
            historyModal.show();

            $.ajax({
                url: window.NX_INTERACTION_LIST_URL,
                method: "GET",
                data: { subscriber_id: id },
                dataType: "json"
            })
                .done(function (res) {
                    if (!(res && res.success)) {
                        $("#historyTableBody").html('<tr><td colspan="7" class="text-center text-danger py-4">' + ((res && res.message) || "Failed to load.") + '</td></tr>');
                        return;
                    }
                    $("#historyCount").text(res.count || 0);
                    if (!res.interactions || res.interactions.length === 0) {
                        $("#historyTableBody").html('<tr><td colspan="7" class="text-center text-muted-c py-4">No interactions logged yet.</td></tr>');
                        return;
                    }
                    let html = "";
                    $.each(res.interactions, function (i, it) {
                        const outcome = OUTCOME_BADGES[it.outcome] || ["secondary", it.outcome];
                        const notes = (it.notes || "").length > 120 ? (it.notes.substring(0, 120) + "...") : (it.notes || "");
                        html += "<tr>"
                            + "<td>" + (i + 1) + "</td>"
                            + "<td>" + new Date(it.created_at.replace(" ", "T")).toLocaleString("en-PH") + "</td>"
                            + '<td><span class="badge bg-secondary"><i class="bi ' + (TYPE_ICONS[it.interaction_type] || "bi-tag") + ' me-1"></i>' + it.interaction_type + "</span></td>"
                            + "<td>" + $("<div>").text(it.contact_value || "").html() + "</td>"
                            + '<td><span class="badge bg-' + outcome[0] + '">' + outcome[1] + "</span></td>"
                            + '<td class="small">' + $("<div>").text(notes).html() + "</td>"
                            + "<td>" + $("<div>").text(it.logged_by || "—").html() + "</td>"
                            + "</tr>";
                    });
                    $("#historyTableBody").html(html);
                })
                .fail(function () {
                    $("#historyTableBody").html('<tr><td colspan="7" class="text-center text-danger py-4">Failed to load interactions.</td></tr>');
                });
        });

        // ----- Pull-Out Ticket -----
        $(document).on("click", ".btn-pullout", function () {
            const btn = $(this);
            const id = btn.data("id");
            const name = String(btn.data("name"));
            const account = String(btn.data("account"));

            Swal.fire({
                icon: "question",
                title: "Issue Pull-Out Ticket?",
                html: "Create an equipment pull-out ticket for <strong>" + $("<div>").text(name).html()
                    + "</strong> (" + $("<div>").text(account).html() + ")?",
                showCancelButton: true,
                confirmButtonText: "Yes, create ticket",
                confirmButtonColor: "#dc3545"
            }).then(function (result) {
                if (!result.isConfirmed) return;
                btn.prop("disabled", true);
                $.ajax({
                    url: window.NX_TICKET_SAVE_URL,
                    method: "POST",
                    data: {
                        csrf_token: window.NX_CSRF,
                        subscriber_id: id,
                        subject: "Pull-Out - " + name + " (" + account + ")",
                        description: "Subscriber no longer wishes to continue the service (suspended, declined reconnection / changed provider). "
                            + "Retrieve all company equipment (ONU/modem, power adapter, patch cord) from the client premises.",
                        status: "open",
                        priority: "high",
                        category: "technical",
                        type: "repair"
                    },
                    dataType: "json"
                })
                    .done(function (res) {
                        if (res && res.success) {
                            toast("success", res.message || "Pull-out ticket created.");
                            setTimeout(function () { location.reload(); }, 700);
                        } else {
                            toast("error", (res && res.message) || "Failed to create ticket.");
                            btn.prop("disabled", false);
                        }
                    })
                    .fail(function () {
                        toast("error", "Failed to create ticket.");
                        btn.prop("disabled", false);
                    });
            });
        });
    });
</script>
</body>
</html>
