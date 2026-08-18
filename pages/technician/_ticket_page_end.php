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
    window.NX_TICKET_TAG_URL = "<?= htmlspecialchars(BASE_URL) ?>/ajax/technician/ticket_tag_subscriber.php";
    window.NX_IS_INSTALL = <?= ($ticket['type'] ?? 'repair') === 'install' ? 'true' : 'false' ?>;
    window.NX_HAS_SUBSCRIBER = <?= $ticket['subscriber_id'] !== null ? 'true' : 'false' ?>;
</script>
<script>
    $(function () {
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
