        </div>
    </div>
</main>

<div id="nxToast"></div>

<div class="modal fade" id="techTicketMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title" id="techTicketMapModalLabel">Ticket Location</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="techTicketMap"></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="../../assets/js/dashboard.js"></script>
<script src="../../assets/js/crud.js"></script>
<script src="../../assets/js/technician.js"></script>
<script src="../../assets/js/tech-ticket-map.js"></script>
<script src="../../assets/js/pwa-register.js"></script>
<script>
    window.NX_CSRF = <?= json_encode(csrf_token()) ?>;
    window.NX_TICKET_ID = <?= (int) $ticket['id'] ?>;
    window.NX_TICKET_PROCESS_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/ticket_process.php";
    window.NX_TICKET_HEALTH_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/ticket_health.php";
    window.NX_TICKET_SEARCH_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/ticket_subscriber_search.php";
    window.NX_TICKET_ACCOUNT_LOOKUP_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/ticket_account_lookup.php";
    window.NX_TICKET_TAG_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/ticket_tag_subscriber.php";
    window.NX_TICKET_BASE_URL = "<?= htmlspecialchars(BASE_URL) ?>";
    window.NX_IS_INSTALL = <?= ($ticket['type'] ?? 'repair') === 'install' ? 'true' : 'false' ?>;
    window.NX_HAS_SUBSCRIBER = <?= $ticket['subscriber_id'] !== null ? 'true' : 'false' ?>;
    window.NX_EMPLOYEES = <?= json_encode(array_map(fn($e) => ['id' => (int) $e['id'], 'name' => $e['name']], $employeeList)) ?>;
    window.NX_DEFAULT_TEAM = <?= json_encode(array_map(fn($m) => ['employee_id' => (int) $m['employee_id'], 'role' => $m['team_role'] === 'team_leader' ? 'Team Leader' : 'Technician'], $currentTeamMembers)) ?>;
</script>
<script>
    $(function () {
        window.__teamMembers = [];
        function renderTeamComposition() {
            var $wrap = $("#teamCompositionRows").empty();
            window.__teamMembers.forEach(function (m, i) {
                var $row = $('<div class="d-flex gap-2 mb-2 align-items-center"></div>');
                var $sel = $('<select class="form-select form-select-sm" style="max-width:250px;"></select>');
                $sel.append('<option value="">— Select personnel —</option>');
                $.each(window.NX_EMPLOYEES || [], function (j, emp) {
                    $sel.append('<option value="' + emp.id + '" ' + (String(emp.id) === String(m.employee_id) ? 'selected' : '') + '>' + emp.name + '</option>');
                });
                var $role = $('<select class="form-select form-select-sm" style="max-width:180px;"></select>');
                var roles = ['Team Leader', 'Technician', 'Assistant', 'Driver'];
                $.each(roles, function (j, r) {
                    $role.append('<option value="' + r + '" ' + (m.role === r ? 'selected' : '') + '>' + r + '</option>');
                });
                var $rm = $('<button type="button" class="btn btn-sm btn-outline-danger flex-shrink-0"><i class="bi bi-x-lg"></i></button>');
                $rm.attr("data-index", i);
                $row.append($sel, $role, $rm);
                $wrap.append($row);
            });
            syncTeamComposition();
        }
        function syncTeamComposition() {
            var arr = [];
            $("#teamCompositionRows .d-flex").each(function () {
                var empId = $(this).find("select").eq(0).val();
                var role = $(this).find("select").eq(1).val();
                if (empId) arr.push({ employee_id: parseInt(empId, 10), role: role });
            });
            window.__teamMembers = arr;
            $("#teamComposition").val(JSON.stringify(arr));
        }
        $(document).on("change", "#teamCompositionRows select", syncTeamComposition);
        $(document).on("click", "#teamCompositionRows .btn-outline-danger", function () {
            var idx = parseInt($(this).data("index"), 10);
            window.__teamMembers.splice(idx, 1);
            renderTeamComposition();
        });
        $("#addTeamMemberBtn").on("click", function () {
            window.__teamMembers.push({ employee_id: 0, role: 'Technician' });
            renderTeamComposition();
            var $lastRow = $("#teamCompositionRows .d-flex").last();
            $lastRow.find("select").eq(0).focus();
        });

        if (window.NX_DEFAULT_TEAM && window.NX_DEFAULT_TEAM.length > 0 && window.__teamMembers.length === 0) {
            window.__teamMembers = window.NX_DEFAULT_TEAM.map(function (m) {
                return { employee_id: m.employee_id, role: m.role };
            });
            renderTeamComposition();
        }

        $("#getGpsBtn").on("click", function () {
            var btn = $(this);
            if (!navigator.geolocation) {
                CRUD.toast("error", "Geolocation is not supported by your browser.");
                return;
            }
            btn.prop("disabled", true).html('<span class="spinner-border spinner-border-sm"></span>');
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    $("#completeLatitude").val(pos.coords.latitude.toFixed(7));
                    $("#completeLongitude").val(pos.coords.longitude.toFixed(7));
                    btn.prop("disabled", false).html('<i class="bi bi-crosshair"></i>');
                    CRUD.toast("success", "GPS coordinates captured.");
                },
                function (err) {
                    CRUD.toast("error", "Failed to get location: " + err.message);
                    btn.prop("disabled", false).html('<i class="bi bi-crosshair"></i>');
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
            );
        });
        var descEl = document.getElementById("description");
        var counterEl = document.getElementById("descriptionCounter");
        function updateCounter() {
            var len = (descEl.value || "").length;
            counterEl.textContent = len + " / 1000";
            counterEl.className = "form-text" + (len > 1000 ? " text-danger" : "");
        }
        if (descEl) { descEl.addEventListener("input", updateCounter); updateCounter(); }

        $("#affectedSubscribersTable").each(function () {
            var table = $(this);
            if ($.fn.DataTable && table.find("tbody tr").length > 0) {
                table.DataTable({
                    pageLength: 10,
                    lengthChange: false,
                    order: [[1, "asc"]],
                    columnDefs: [{ orderable: false, targets: [0, 2, 3, 4, 5, 6, 7] }],
                    language: {
                        info: "Showing _START_ to _END_ of _TOTAL_ subscribers",
                        infoEmpty: "No affected subscribers",
                        infoFiltered: "(filtered from _MAX_)"
                    },
                    drawCallback: function () {
                        var api = this.api();
                        api.column(0, { order: "applied" }).nodes().each(function (cell, i) {
                            cell.innerHTML = api.page.info().start + i + 1;
                        });
                    }
                });
            }
        });

        $("#processForm").on("submit", function (e) {
            e.preventDefault();
            var btn = $("#processSaveBtn");
            btn.prop("disabled", true);
            $.ajax({
                url: window.NX_TICKET_PROCESS_URL,
                method: "POST",
                data: $(this).serialize(),
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        CRUD.toast("success", res.message || "Ticket updated!");
                        setTimeout(function () { location.reload(); }, 700);
                    } else {
                        CRUD.toast("error", (res && res.message) || "Failed to save.");
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    CRUD.toast("error", "Failed to save.");
                    btn.prop("disabled", false);
                });
        });

        $("#checkHealthBtn").on("click", function () {
            var btn = $(this);
            btn.prop("disabled", true);
            $.ajax({
                url: window.NX_TICKET_HEALTH_URL,
                method: "POST",
                data: { csrf_token: window.NX_CSRF, id: window.NX_TICKET_ID },
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        CRUD.toast("success", res.message || "Health check recorded.");
                        setTimeout(function () { location.reload(); }, 800);
                    } else {
                        CRUD.toast("error", (res && res.message) || "Failed to run health check.");
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    CRUD.toast("error", "Failed to run health check.");
                    btn.prop("disabled", false);
                });
        });

        function toggleStatusCards(val) {
            $(".status-card").addClass("d-none");
            var map = {
                on_going:    "#cardOnGoing",
                delayed:     "#cardDelayed",
                rescheduled: "#cardRescheduled",
                cancelled:   "#cardCancelled",
                escalate:    "#cardEscalate",
                complete:    "#cardComplete"
            };
            if (map[val]) $(map[val]).removeClass("d-none");
        }
        toggleStatusCards($("#ticketStatus").val());

        function applyReadOnly() {
            var isComplete = $("#ticketStatus").val() === "complete";
            if (isComplete) {
                $(".page-content input, .page-content textarea, .page-content select").each(function () {
                    if (this.id !== "ticketStatus") {
                        $(this).prop("disabled", true);
                    }
                });
                $(".page-content .btn").not(".btn-close").each(function () {
                    $(this).prop("disabled", true).addClass("disabled");
                });
                $(".page-content .icon-btn").each(function () {
                    $(this).prop("disabled", true).addClass("disabled");
                });
                var banner = $("<div>").addClass("alert alert-success d-flex align-items-center mb-3")
                    .html('<i class="bi bi-check-circle-fill me-2"></i><strong>This ticket is complete.</strong> All fields are read-only.');
                banner.insertBefore($(".page-content .row.g-3").first());
            }
        }
        applyReadOnly();

        $("#ticketStatus").on("change", function () {
            var val = $(this).val();
            toggleStatusCards(val);
            var feedback = $("#ticketStatusFeedback");

            if (val === "complete") {
                feedback.text("");
                return;
            }

            feedback.text("Saving...").removeClass("text-danger text-success");
            var fd = new FormData();
            fd.append("csrf_token", window.NX_CSRF);
            fd.append("id", window.NX_TICKET_ID);
            fd.append("ticket_status", val);
            var activeCard = $(".status-card:not(.d-none)");
            activeCard.find("input, textarea, select").each(function () {
                if (this.name) fd.append(this.name, $(this).val());
            });
            $.ajax({
                url: window.NX_TICKET_PROCESS_URL,
                method: "POST",
                data: fd,
                processData: false,
                contentType: false,
                dataType: "json"
            })
                .done(function (res) {
                    if (res && res.success) {
                        feedback.text("Saved").addClass("text-success").removeClass("text-danger");
                    } else {
                        feedback.text((res && res.message) || "Failed to save.").addClass("text-danger").removeClass("text-success");
                    }
                })
                .fail(function () {
                    feedback.text("Failed to save.").addClass("text-danger").removeClass("text-success");
                });
        });
    });
</script>
</body>
</html>
