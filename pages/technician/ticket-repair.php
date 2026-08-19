<?php require_once __DIR__ . '/_ticket_setup.php'; ?>
<?php include __DIR__ . '/_ticket_page_start.php'; ?>

            <div class="col-lg-8">
                <?php include __DIR__ . '/_ticket_status_cards.php'; ?>

                <div class="card mb-3 status-card d-none" id="cardComplete">
                    <div class="card-header bg-success text-white">
                        <span class="fw-semibold"><i class="bi bi-check-circle me-1"></i> Complete Ticket</span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted-c small mb-3">Fill in the repair details below to complete this ticket.</p>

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
                            <label class="form-label">Upload Images <span class="text-muted-c small">(optional, max 5)</span></label>
                            <input type="file" class="form-control" id="completeImageInput" accept="image/*" multiple>
                            <div id="completeImagePreview" class="d-flex flex-wrap gap-2 mt-2"></div>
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
                <?php include __DIR__ . '/_ticket_affected_table.php'; ?>

<?php include __DIR__ . '/_ticket_page_end.php'; ?>

<script>
    $(function () {
        window.__ticketImages = [];

        function renderTicketImagePreviews() {
            var row = document.getElementById("completeImagePreview");
            if (!row) return;
            row.innerHTML = "";
            window.__ticketImages.forEach(function (img, i) {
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

        var ticketImgInput = document.getElementById("completeImageInput");
        if (ticketImgInput) {
            ticketImgInput.addEventListener("change", function () {
                var files = Array.prototype.slice.call(ticketImgInput.files || []);
                var remaining = 5 - window.__ticketImages.length;
                if (files.length > remaining) {
                    CRUD.toast("error", "Maximum 5 images allowed.");
                    files = files.slice(0, remaining);
                }
                files.forEach(function (file) {
                    if (!/^image\//.test(file.type)) return;
                    var reader = new FileReader();
                    reader.onload = function () {
                        if (window.__ticketImages.length >= 5) return;
                        window.__ticketImages.push({ data: reader.result, name: file.name });
                        renderTicketImagePreviews();
                    };
                    reader.readAsDataURL(file);
                });
                ticketImgInput.value = "";
            });
        }
        $(document).off("click", "#completeImagePreview .btn-danger").on("click", "#completeImagePreview .btn-danger", function () {
            var idx = parseInt($(this).attr("data-index"), 10);
            window.__ticketImages.splice(idx, 1);
            renderTicketImagePreviews();
        });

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
            if (window.__ticketImages && window.__ticketImages.length) {
                window.__ticketImages.forEach(function (img) {
                    fd.append("ticket_images[]", img.data);
                });
            }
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
