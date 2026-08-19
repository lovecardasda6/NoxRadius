<?php require_once __DIR__ . '/_ticket_setup.php'; ?>
<?php include __DIR__ . '/_ticket_page_start.php'; ?>

            <div class="col-lg-8">
                <?php include __DIR__ . '/_ticket_status_cards.php'; ?>

                <div class="card mb-3 status-card d-none" id="cardComplete">
                    <div class="card-header bg-success text-white">
                        <span class="fw-semibold"><i class="bi bi-check-circle me-1"></i> Complete Ticket</span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted-c small mb-3">Fill in the details below to complete this ticket.</p>

                        <div class="mb-2">
                            <label for="completeResolution" class="form-label">Resolution Summary <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="completeResolution" name="complete_resolution" rows="2" placeholder="What was done to resolve this ticket?"></textarea>
                        </div>
                        <div class="mb-2">
                            <label for="completeFindings" class="form-label">Findings</label>
                            <textarea class="form-control" id="completeFindings" name="complete_findings" rows="2" placeholder="Any findings or observations during the work..."></textarea>
                        </div>

                        <hr>

                        <div class="mb-3">
                            <label class="form-label">Team Composition <span class="text-muted-c small">(personnel who performed the work)</span></label>
                            <input type="hidden" name="team_composition" id="teamComposition" value="">
                            <div id="teamCompositionRows"></div>
                            <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="addTeamMemberBtn"><i class="bi bi-plus-lg me-1"></i>Add Personnel</button>
                        </div>

                        <div class="d-flex gap-2 mt-3">
                            <button type="button" class="btn btn-success" id="completeTicketBtn"><i class="bi bi-check-circle me-1"></i> Complete Ticket</button>
                        </div>
                    </div>
                </div>

                <?php include __DIR__ . '/_ticket_process_form.php'; ?>

<?php include __DIR__ . '/_ticket_page_end.php'; ?>

<script>
    $(function () {
        $("#completeTicketBtn").on("click", function () {
            var feedback = $("#ticketStatusFeedback");
            var missing = [];
            if (!$("#completeResolution").val().trim()) missing.push("Resolution Summary");
            if (missing.length) {
                CRUD.toast("error", "Required: " + missing.join(", "));
                return;
            }
            var btn = $(this).prop("disabled", true);
            feedback.text("Saving...").removeClass("text-danger text-success");
            var fd = new FormData();
            fd.append("csrf_token", window.NX_CSRF);
            fd.append("id", window.NX_TICKET_ID);
            fd.append("ticket_status", "complete");
            var activeCard = $("#cardComplete");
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
                        CRUD.toast("success", res.message || "Ticket completed!");
                        setTimeout(function () { location.reload(); }, 700);
                    } else {
                        CRUD.toast("error", (res && res.message) || "Failed to complete.");
                        btn.prop("disabled", false);
                    }
                })
                .fail(function () {
                    CRUD.toast("error", "Failed to complete ticket.");
                    btn.prop("disabled", false);
                });
        });
    });
</script>
