<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/db_helper.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/csrf.php';
require_once __DIR__ . '/../../helpers/company.php';

auth_require_permission('tickets.view');

$canManage = auth_can('tickets.manage');

$tickets = db_fetch_all(
    'SELECT t.*, CONCAT(s.first_name, " ", s.last_name) AS subscriber_name,
            CONCAT(e.first_name, " ", e.last_name) AS assigned_name,
            cu.full_name AS closed_by_name,
            (SELECT COUNT(*) FROM ticket_subscribers ts
             WHERE ts.ticket_id = t.id AND ts.deleted_at IS NULL) AS affected_count
     FROM tickets t
     LEFT JOIN subscribers s ON s.id = t.subscriber_id AND s.deleted_at IS NULL
     LEFT JOIN employees e ON e.id = t.assigned_to AND e.deleted_at IS NULL
     LEFT JOIN users cu ON cu.id = t.closed_by AND cu.deleted_at IS NULL
     WHERE t.deleted_at IS NULL AND t.status = "complete"
     ORDER BY t.created_at DESC'
);
$employeeList = db_fetch_all('SELECT id, CONCAT(first_name, " ", last_name) AS name FROM employees WHERE deleted_at IS NULL ORDER BY first_name');

$employeeMap = [];
foreach ($employeeList as $emp) {
    $employeeMap[(int) $emp['id']] = $emp['name'];
}

$pageTitle = 'Quality of Service - QoS';
$activePage = 'ticket-qos';
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quality of Service - <?= htmlspecialchars(company_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../../assets/css/dashboard.css" rel="stylesheet">
    <style>
        .qos-rating .bi { font-size: 1.5rem; cursor: pointer; color: #d1d5db; transition: color .15s; }
        .qos-rating .bi.bi-star-fill.active { color: #f59e0b; }
        .qos-rating .bi.bi-star-fill.hover { color: #fbbf24; }
        .qos-images-preview { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .qos-images-preview .position-relative { display: inline-block; }
        .qos-images-preview img { width: 72px; height: 72px; object-fit: cover; border-radius: 0.375rem; border: 1px solid var(--bs-border-color); }
    </style>
</head>
<body>

<?php include __DIR__ . '/../../templates/partials/sidebar.php'; ?>

<main class="main">
    <?php include __DIR__ . '/../../templates/partials/topbar.php'; ?>

    <div class="page-content">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <span class="text-muted-c small">Completed tickets pending QA review and closure</span>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-speedometer me-1"></i> Quality of Service - Completed Tickets</div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table id="qosTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>Subject</th>
                                <th>Subscriber</th>
                                <th>Category</th>
                                <th>Assigned To</th>
                                <th>Team</th>
                                <th>Completed</th>
                                <th>Status</th>
                                <?php if ($canManage): ?><th style="width: 120px;">Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($tickets as $t): ?>
                                <?php $isClosed = ($t['status'] ?? '') === 'closed'; ?>
                                <tr>
                                    <td></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($t['subject']) ?></td>
                                    <td>
                                        <?php if ((int) $t['affected_count'] > 1): ?>
                                            <span class="badge bg-primary"><i class="bi bi-people me-1"></i>Group</span>
                                        <?php elseif ($t['subscriber_id'] !== null): ?>
                                            <a href="<?= BASE_URL ?>/pages/subscribers/view.php?id=<?= (int) $t['subscriber_id'] ?>"><?= htmlspecialchars($t['subscriber_name']) ?></a>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($t['category']) ?></td>
                                    <td><?= $t['assigned_to'] !== null ? htmlspecialchars($t['assigned_name']) : '<span class="text-muted-c">Unassigned</span>' ?></td>
                                    <td>
                                        <?php
                                        $comp = json_decode((string) ($t['team_composition'] ?? ''), true);
                                        if (is_array($comp) && count($comp) > 0):
                                        ?>
                                            <?php foreach ($comp as $m):
                                                $empId = (int) ($m['employee_id'] ?? 0);
                                                $empName = $employeeMap[$empId] ?? ($m['name'] ?? 'Employee #' . $empId);
                                            ?>
                                                <div class="small"><span class="fw-semibold"><?= htmlspecialchars($empName) ?></span> <span class="text-muted-c">· <?= htmlspecialchars($m['role'] ?? '') ?></span></div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted-c">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) ($t['resolved_at'] ?? $t['created_at'])))) ?></td>
                                    <td>
                                        <?php if ($isClosed): ?>
                                            <span class="badge bg-secondary">Closed</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Complete</span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($canManage): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="view.php?id=<?= (int) $t['id'] ?>" class="icon-btn" title="View ticket"><i class="bi bi-eye"></i></a>
                                                <?php if ($isClosed): ?>
                                                    <button class="icon-btn btn-view-qos"
                                                            data-id="<?= (int) $t['id'] ?>"
                                                            data-subject="<?= htmlspecialchars($t['subject']) ?>"
                                                            data-rating="<?= (int) ($t['technician_rating'] ?? 0) ?>"
                                                            data-close-notes="<?= htmlspecialchars((string) ($t['close_notes'] ?? '')) ?>"
                                                            data-closed-by="<?= htmlspecialchars($t['closed_by_name'] ?? '') ?>"
                                                            data-closed-at="<?= htmlspecialchars($t['closed_at'] ?? '') ?>"
                                                            data-subscriber="<?= htmlspecialchars($t['subscriber_name'] ?? '') ?>"
                                                            title="View QoS review">
                                                        <i class="bi bi-clipboard2-check"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="icon-btn btn-close-ticket"
                                                            data-id="<?= (int) $t['id'] ?>"
                                                            data-subject="<?= htmlspecialchars($t['subject']) ?>"
                                                            data-subscriber="<?= htmlspecialchars($t['subscriber_name'] ?? '') ?>"
                                                            data-assigned="<?= htmlspecialchars($t['assigned_name'] ?? 'Unassigned') ?>"
                                                            title="Close ticket (QoS review)">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    <?php endif; ?>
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
<div class="modal fade" id="closeTicketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-check-circle me-1"></i> Close Ticket</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="closeTicketForm" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="closeTicketId" value="">
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <span class="text-muted-c">Ticket:</span>
                            <span class="fw-semibold" id="closeTicketSubject"></span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-muted-c">Subscriber:</span>
                            <span id="closeTicketSubscriber"></span>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <span class="text-muted-c">Assigned To:</span>
                            <span id="closeTicketAssigned"></span>
                        </div>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <label class="form-label">Technician Rating <span class="text-danger">*</span></label>
                        <div class="qos-rating d-flex gap-1" id="qosRating">
                            <i class="bi bi-star-fill" data-value="1"></i>
                            <i class="bi bi-star-fill" data-value="2"></i>
                            <i class="bi bi-star-fill" data-value="3"></i>
                            <i class="bi bi-star-fill" data-value="4"></i>
                            <i class="bi bi-star-fill" data-value="5"></i>
                        </div>
                        <input type="hidden" name="rating" id="qosRatingValue" value="">
                        <div class="form-text" id="qosRatingText">Click to rate the technician's performance</div>
                    </div>

                    <div class="mb-3">
                        <label for="close_notes" class="form-label">Notes / Remarks <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="close_notes" name="close_notes" rows="4" placeholder="Summary of the conversation with the client, feedback, remarks..."></textarea>
                        <div class="form-text">Record what the client said, any feedback, or summary of the call.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Upload Images <span class="text-muted-c small">(optional, max 10)</span></label>
                        <input type="file" class="form-control" id="qosImageInput" accept="image/*" multiple>
                        <div id="qosImagePreview" class="qos-images-preview mt-2"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="closeTicketSaveBtn">
                        <i class="bi bi-check-circle me-1"></i> Close Ticket
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="viewQosModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-eye me-1"></i> QoS Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <span class="text-muted-c">Ticket:</span>
                        <span class="fw-semibold" id="viewQosSubject"></span>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-muted-c">Subscriber:</span>
                        <span id="viewQosSubscriber"></span>
                    </div>
                </div>
                <hr>
                <div class="mb-3">
                    <span class="text-muted-c">Rating:</span>
                    <span id="viewQosRating"></span>
                </div>
                <div class="mb-3">
                    <span class="text-muted-c">Closed By:</span>
                    <span id="viewQosClosedBy"></span>
                </div>
                <div class="mb-3">
                    <span class="text-muted-c">Closed At:</span>
                    <span id="viewQosClosedAt"></span>
                </div>
                <div class="mb-3">
                    <span class="text-muted-c">Notes:</span>
                    <pre class="record-pre mt-1" id="viewQosNotes" style="white-space:pre-wrap;"></pre>
                </div>
            </div>
        </div>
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
<script src="../../assets/js/crud.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.__qosImages = [];

    function initQosTable() {
        CRUD.initTable("#qosTable");
    }

    function renderQosImages() {
        var row = document.getElementById("qosImagePreview");
        if (!row) return;
        row.innerHTML = "";
        window.__qosImages.forEach(function (img, i) {
            var wrap = document.createElement("div");
            wrap.style.position = "relative";
            wrap.className = "d-inline-block";
            var el = document.createElement("img");
            el.src = img.data;
            el.width = 72; el.height = 72;
            el.className = "border rounded object-fit-cover";
            var rm = document.createElement("button");
            rm.type = "button";
            rm.className = "btn btn-sm btn-danger";
            rm.style.cssText = "position:absolute;top:-6px;right:-6px;border-radius:50%;line-height:1;";
            rm.innerHTML = '<i class="bi bi-x"></i>';
            rm.setAttribute("data-index", String(i));
            wrap.appendChild(el);
            wrap.appendChild(rm);
            row.appendChild(wrap);
        });
    }

    $(function () {
        initQosTable();

        var ratingVal = 0;

        $(".qos-rating .bi").on("mouseenter", function () {
            var val = parseInt($(this).data("value"), 10);
            $(".qos-rating .bi").removeClass("hover");
            $(".qos-rating .bi").each(function () {
                if (parseInt($(this).data("value"), 10) <= val) {
                    $(this).addClass("hover");
                }
            });
        }).on("mouseleave", function () {
            $(".qos-rating .bi").removeClass("hover");
        }).on("click", function () {
            ratingVal = parseInt($(this).data("value"), 10);
            $("#qosRatingValue").val(ratingVal);
            $(".qos-rating .bi").each(function () {
                var v = parseInt($(this).data("value"), 10);
                $(this).toggleClass("active", v <= ratingVal);
            });
            var labels = ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
            $("#qosRatingText").text(labels[ratingVal] || '');
        });

        var qosImgInput = document.getElementById("qosImageInput");
        if (qosImgInput) {
            qosImgInput.addEventListener("change", function () {
                var files = Array.prototype.slice.call(qosImgInput.files || []);
                var remaining = 10 - window.__qosImages.length;
                if (files.length > remaining) {
                    CRUD.toast("error", "Maximum 10 images allowed.");
                    files = files.slice(0, remaining);
                }
                files.forEach(function (file) {
                    if (!/^image\//.test(file.type)) return;
                    var reader = new FileReader();
                    reader.onload = function () {
                        if (window.__qosImages.length >= 10) return;
                        window.__qosImages.push({ data: reader.result, name: file.name });
                        renderQosImages();
                    };
                    reader.readAsDataURL(file);
                });
                qosImgInput.value = "";
            });
        }

        $(document).off("click", "#qosImagePreview .btn-danger").on("click", "#qosImagePreview .btn-danger", function () {
            var idx = parseInt($(this).attr("data-index"), 10);
            window.__qosImages.splice(idx, 1);
            renderQosImages();
        });

        $(".btn-close-ticket").off("click").on("click", function () {
            var btn = $(this);
            $("#closeTicketId").val(btn.data("id"));
            $("#closeTicketSubject").text(btn.data("subject"));
            $("#closeTicketSubscriber").text(btn.data("subscriber") || "—");
            $("#closeTicketAssigned").text(btn.data("assigned"));
            $("#close_notes").val("");
            ratingVal = 0;
            $("#qosRatingValue").val("");
            $(".qos-rating .bi").removeClass("active");
            $("#qosRatingText").text("Click to rate the technician's performance");
            window.__qosImages = [];
            renderQosImages();
            $("#closeTicketModal").modal("show");
        });

        $("#closeTicketForm").off("submit").on("submit", function (e) {
            e.preventDefault();
            if (!ratingVal) {
                CRUD.toast("error", "Please rate the technician's performance.");
                return;
            }
            var notes = $("#close_notes").val().trim();
            if (!notes) {
                CRUD.toast("error", "Please enter notes or remarks from the call.");
                return;
            }
            var btn = $("#closeTicketSaveBtn").prop("disabled", true);
            var fd = new FormData();
            fd.append("csrf_token", window.NX_CSRF);
            fd.append("id", $("#closeTicketId").val());
            fd.append("rating", ratingVal);
            fd.append("close_notes", notes);
            if (window.__qosImages && window.__qosImages.length) {
                window.__qosImages.forEach(function (img) {
                    fd.append("qos_images[]", img.data);
                });
            }
            $.ajax({
                url: "../../ajax/tickets/close.php",
                method: "POST",
                data: fd,
                processData: false,
                contentType: false,
                dataType: "json"
            })
            .done(function (res) {
                if (res && res.success) {
                    CRUD.toast("success", res.message || "Ticket closed!");
                    setTimeout(function () { location.reload(); }, 700);
                } else {
                    CRUD.toast("error", (res && res.message) || "Failed to close ticket.");
                    btn.prop("disabled", false);
                }
            })
            .fail(function () {
                CRUD.toast("error", "Failed to close ticket.");
                btn.prop("disabled", false);
            });
        });

        $(".btn-view-qos").off("click").on("click", function () {
            var btn = $(this);
            $("#viewQosSubject").text(btn.data("subject"));
            $("#viewQosSubscriber").text(btn.data("subscriber") || "—");
            var rating = parseInt(btn.data("rating"), 10);
            var stars = "";
            for (var i = 1; i <= 5; i++) {
                stars += '<i class="bi bi-star-fill" style="color:' + (i <= rating ? '#f59e0b' : '#d1d5db') + ';"></i>';
            }
            var labels = ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
            $("#viewQosRating").html(stars + ' <span class="ms-1">' + (labels[rating] || '—') + '</span>');
            $("#viewQosClosedBy").text(btn.data("closed-by") || "—");
            $("#viewQosClosedAt").text(btn.data("closed-at") || "—");
            $("#viewQosNotes").text(btn.data("close-notes") || "— no notes —");
            $("#viewQosModal").modal("show");
        });
    });
</script>
</body>
</html>