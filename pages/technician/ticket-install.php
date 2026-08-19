<?php require_once __DIR__ . '/_ticket_setup.php'; ?>
<?php include __DIR__ . '/_ticket_page_start.php'; ?>

            <div class="col-lg-8">
                <?php include __DIR__ . '/_ticket_status_cards.php'; ?>

                <div class="card mb-3 status-card d-none" id="cardComplete">
                    <div class="card-header bg-success text-white">
                        <span class="fw-semibold"><i class="bi bi-check-circle me-1"></i> Complete Ticket</span>
                    </div>
                    <div class="card-body">
                        <p class="text-muted-c small mb-3">Fill in the installation details below to complete this ticket.</p>

                        <div class="mb-3">
                            <label class="form-label">Tag Subscriber <span class="text-danger">*</span></label>
                            <input type="hidden" name="tag_subscriber_id" id="completeTagSubscriberId" value="<?= $ticket['subscriber_id'] !== null ? (int) $ticket['subscriber_id'] : '' ?>">
                            <div id="completeTagSubscriberTagged" <?= $ticket['subscriber_id'] === null ? 'class="d-none"' : '' ?>>
                                <div class="p-2 rounded border bg-success-subtle d-flex align-items-center justify-content-between">
                                    <div>
                                        <i class="bi bi-check-circle-fill text-success me-1"></i>
                                        <span class="fw-semibold" id="completeTagSubscriberName"><?= $h($ticket['subscriber_name'] ?? '') ?></span>
                                        <span class="text-muted-c small ms-1" id="completeTagSubscriberAccountId"><?= subscriber_account_id((int) ($ticket['subscriber_id'] ?? 0)) ?></span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" id="completeTagSubscriberClear" title="Remove subscriber"><i class="bi bi-x-lg"></i></button>
                                </div>
                            </div>
                            <div id="completeTagSubscriberSearchWrap" <?= $ticket['subscriber_id'] !== null ? 'class="d-none"' : '' ?>>
                                <div class="position-relative">
                                    <input type="text" class="form-control" id="completeTagSubscriberSearch" placeholder="Type name or account ID (ACCT-xxxxx) to search..." autocomplete="off">
                                    <ul class="list-group position-absolute w-100 d-none" id="completeTagSubscriberList" style="z-index:1050;max-height:220px;overflow-y:auto;"></ul>
                                </div>
                                <div id="completeTagSubscriberResult" class="mt-2"></div>
                                <div class="form-text" id="completeTagSubscriberFeedback"></div>
                            </div>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label for="completeNapId" class="form-label">NAP Name <span class="text-danger">*</span></label>
                                <select class="form-select" id="completeNapId" name="complete_nap_id">
                                    <option value="">— Select NAP —</option>
                                    <?php foreach ($napList as $nap): ?>
                                        <option value="<?= (int) $nap['id'] ?>" <?= (int) ($ticket['subscriber_node_id'] ?? 0) === (int) $nap['id'] ? 'selected' : '' ?>><?= $h($nap['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="completeNapPort" class="form-label">NAP Port <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="completeNapPort" name="complete_nap_port" placeholder="e.g. PON1, Port 3" value="<?= $h((string) ($ticket['nap_port'] ?? '')) ?>">
                            </div>
                        </div>

                        <div class="mb-2">
                            <label for="completeOnuSerial" class="form-label">ONU Serial Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="completeOnuSerial" name="complete_onu_serial" placeholder="e.g. VSOL0123456789" value="<?= $h((string) ($subscriberOnu['ont_serial'] ?? '')) ?>">
                        </div>

                        <hr>

                        <div class="mb-2">
                            <label for="completeResolution" class="form-label">Resolution Summary <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="completeResolution" name="complete_resolution" rows="2" placeholder="What was done to resolve this ticket?"></textarea>
                        </div>
                        <div class="mb-2">
                            <label for="completeFindings" class="form-label">Findings</label>
                            <textarea class="form-control" id="completeFindings" name="complete_findings" rows="2" placeholder="Any findings or observations during the work..."></textarea>
                        </div>
                        <div class="mb-2">
                            <label for="completeRxPower" class="form-label">Rx Power (dBm) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="completeRxPower" name="complete_rx_power" step="0.01" placeholder="e.g. -18.50">
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-5">
                                <label for="completeLatitude" class="form-label">Latitude <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="completeLatitude" name="complete_latitude" placeholder="e.g. 14.5995124" required>
                            </div>
                            <div class="col-md-5">
                                <label for="completeLongitude" class="form-label">Longitude <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="completeLongitude" name="complete_longitude" placeholder="e.g. 120.9842224" required>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="button" class="btn btn-outline-primary w-100" id="getGpsBtn" title="Get current location"><i class="bi bi-crosshair"></i></button>
                            </div>
                        </div>

                        <hr>

                        <div class="mb-3">
                            <label class="form-label">Upload Images <span class="text-muted-c small">(optional, max 5)</span></label>
                            <input type="file" class="form-control" id="completeImageInput" accept="image/*" multiple>
                            <div id="completeImagePreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Application Form <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="completeAppFormInput" accept="image/*">
                            <div id="completeAppFormPreview" class="mt-2"></div>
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
        function tagShowSearch() {
            $("#completeTagSubscriberId").val("");
            $("#completeTagSubscriberTagged").addClass("d-none");
            $("#completeTagSubscriberSearchWrap").removeClass("d-none");
            $("#completeTagSubscriberSearch").val("").focus();
            $("#completeTagSubscriberResult").empty();
            window.NX_HAS_SUBSCRIBER = false;
        }
        function tagShowTagged(id, name, accountId) {
            $("#completeTagSubscriberId").val(id);
            $("#completeTagSubscriberName").text(name);
            $("#completeTagSubscriberAccountId").text(accountId);
            $("#completeTagSubscriberTagged").removeClass("d-none");
            $("#completeTagSubscriberSearchWrap").addClass("d-none");
            window.NX_HAS_SUBSCRIBER = true;
        }

        $("#completeTagSubscriberClear").on("click", function () {
            tagShowSearch();
        });

        var tagTimer = null;
        var tagSelected = null;

        $("#completeTagSubscriberSearch").on("input", function () {
            var term = $(this).val().trim();
            clearTimeout(tagTimer);
            tagSelected = null;
            $("#completeTagSubscriberId").val("");
            $("#completeTagSubscriberResult").empty();
            if (term === "") { $("#completeTagSubscriberList").addClass("d-none"); return; }
            tagTimer = setTimeout(function () {
                    $.getJSON(window.NX_TICKET_SEARCH_URL, { term: term, limit: 20, ticket_id: window.NX_TICKET_ID }, function (res) {
                    var $list = $("#completeTagSubscriberList").empty();
                    var items = (res && res.success && res.subscribers) ? res.subscribers : [];
                    if (!items.length) {
                        $("<li>").addClass("list-group-item text-muted-c").text("No subscribers found.").appendTo($list);
                    } else {
                        $.each(items, function (i, s) {
                            $("<li>").addClass("list-group-item list-group-item-action tag-sub-option")
                                .attr("data-id", String(s.id))
                                .attr("data-name", s.name)
                                .attr("data-account", 'ACCT-' + (s.account_id || ''))
                                .attr("data-node-id", s.node_id || 0)
                                .attr("data-nap-name", s.nap_name || '')
                                .attr("data-port-number", s.port_number || '')
                                .attr("data-ont-serial", s.ont_serial || '')
                                .attr("data-documents", JSON.stringify(s.documents || []))
                                .html('<span class="fw-semibold">' + s.name + '</span> <span class="text-muted-c small">ACCT-' + (s.account_id || '') + '</span>')
                                .appendTo($list);
                        });
                    }
                    $list.removeClass("d-none");
                });
            }, 200);
        });

        $("#completeTagSubscriberList").on("click", ".tag-sub-option", function (e) {
            e.preventDefault();
            e.stopPropagation();
            var optId = String($(this).data("id"));
            var optName = $(this).data("name") || $(this).find(".fw-semibold").text();
            var optAccount = $(this).data("account") || '';
            tagSelected = { id: optId, label: optName };
            tagShowTagged(optId, optName, optAccount);
            $("#completeTagSubscriberList").addClass("d-none");
            $("#completeTagSubscriberFeedback").text("").removeClass("text-danger text-success");

            var nodeId = parseInt($(this).attr("data-node-id"), 10) || 0;
            var napName = $(this).attr("data-nap-name") || '';
            var portNumber = $(this).attr("data-port-number") || '';
            var ontSerial = $(this).attr("data-ont-serial") || '';
            var documents = [];
            try { documents = JSON.parse($(this).attr("data-documents") || "[]"); } catch (ex) {}

            if (nodeId > 0) {
                $("#completeNapId").val(String(nodeId));
            }
            if (portNumber) {
                $("#completeNapPort").val(portNumber);
            }
            if (ontSerial) {
                $("#completeOnuSerial").val(ontSerial);
            }

            var existingImages = documents.filter(function (d) { return d.document_type === "image"; });
            if (existingImages.length > 0 && window.__ticketImages.length === 0) {
                existingImages.forEach(function (doc) {
                    $.ajax({
                        url: window.NX_TICKET_BASE_URL + "/ajax/technician/document_image.php",
                        method: "GET",
                        data: { id: doc.id },
                        dataType: "json",
                        success: function (res) {
                            if (res && res.success && res.image_data && window.__ticketImages.length < 5) {
                                window.__ticketImages.push({ data: res.image_data, name: doc.file_name });
                                renderTicketImagePreviews();
                            }
                        }
                    });
                });
            }
        });

        $(document).on("mousedown", function (e) {
            if (!$(e.target).closest("#completeTagSubscriberSearch, #completeTagSubscriberList").length) {
                $("#completeTagSubscriberList").addClass("d-none");
            }
        });

        window.__ticketImages = [];
        window.__appFormImage = null;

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

        function renderAppFormPreview() {
            var row = document.getElementById("completeAppFormPreview");
            if (!row) return;
            row.innerHTML = "";
            if (!window.__appFormImage) return;
            var wrap = document.createElement("div");
            wrap.style.position = "relative";
            wrap.className = "d-inline-block";
            var el = document.createElement("img");
            el.src = window.__appFormImage.data;
            el.width = 72; el.height = 72;
            el.className = "border rounded object-fit-cover";
            var rm = document.createElement("button");
            rm.type = "button";
            rm.className = "btn btn-sm btn-danger";
            rm.style.cssText = "position:absolute;top:-6px;right:-6px;border-radius:50%;line-height:1;";
            rm.innerHTML = '<i class="bi bi-x"></i>';
            wrap.appendChild(el);
            wrap.appendChild(rm);
            row.appendChild(wrap);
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

        var appFormInput = document.getElementById("completeAppFormInput");
        if (appFormInput) {
            appFormInput.addEventListener("change", function () {
                var file = appFormInput.files && appFormInput.files[0];
                if (!file || !/^image\//.test(file.type)) return;
                var reader = new FileReader();
                reader.onload = function () {
                    window.__appFormImage = { data: reader.result, name: file.name };
                    renderAppFormPreview();
                };
                reader.readAsDataURL(file);
            });
        }
        $(document).off("click", "#completeAppFormPreview .btn-danger").on("click", "#completeAppFormPreview .btn-danger", function () {
            window.__appFormImage = null;
            renderAppFormPreview();
        });

        $("#completeTicketBtn").on("click", function () {
            var feedback = $("#ticketStatusFeedback");
            if (!window.NX_HAS_SUBSCRIBER && !$("#completeTagSubscriberId").val()) {
                CRUD.toast("error", "Please tag a subscriber first.");
                return;
            }
            var missing = [];
            if (!$("#completeNapId").val()) missing.push("NAP Name");
            if (!$("#completeNapPort").val().trim()) missing.push("NAP Port");
            if (!$("#completeOnuSerial").val().trim()) missing.push("ONU Serial");
            if (!$("#completeResolution").val().trim()) missing.push("Resolution Summary");
            if (!$("#completeRxPower").val()) missing.push("Rx Power");
            if (!$("#completeLatitude").val().trim()) missing.push("Latitude");
            if (!$("#completeLongitude").val().trim()) missing.push("Longitude");
            if (!window.__appFormImage) missing.push("Application Form");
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
            if (window.__appFormImage) {
                fd.append("application_form_image", window.__appFormImage.data);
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

        var existingDocs = <?= json_encode(array_values(array_filter($subscriberDocs, fn($d) => $d['document_type'] === 'image'))) ?>;
        if (existingDocs.length > 0 && window.__ticketImages.length === 0) {
            existingDocs.forEach(function (doc) {
                $.ajax({
                    url: window.NX_TICKET_BASE_URL + "/ajax/technician/document_image.php",
                    method: "GET",
                    data: { id: doc.id },
                    dataType: "json",
                    success: function (res) {
                        if (res && res.success && res.image_data && window.__ticketImages.length < 5) {
                            window.__ticketImages.push({ data: res.image_data, name: doc.file_name });
                            renderTicketImagePreviews();
                        }
                    }
                });
            });
        }
    });
</script>
