(function () {
    "use strict";

    var modalEl = document.getElementById("technicianMapModal");
    if (!modalEl) {
        return;
    }

    var map = null;
    var markers = {};
    var ticketData = [];
    var techData = [];
    var selectedTechId = null;
    var needsLoad = false;
    var pendingBranch = "";
    var pendingTech = "";

    var GRAY = "#6b7280";
    var GREEN = "#16a34a";

    function esc(value) {
        if (value === null || value === undefined) {
            return "";
        }
        return String(value)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function toast(icon, title) {
        if (window.Swal) {
            Swal.fire({
                icon: icon,
                title: title,
                toast: true,
                position: "top-end",
                timer: 2500,
                showConfirmButton: false,
                timerProgressBar: true
            });
        }
    }

    function ensureMap() {
        if (map || typeof L === "undefined") {
            return;
        }
        map = L.map("technicianMap");
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(map);
    }

    function loadData() {
        var $wrap = $("#techListWrap");
        $wrap.html('<div class="p-2 text-muted small">Loading technicians...</div>');
        $.ajax({
            url: (window.BASE_URL || "") + "/ajax/tickets/technician_location.php",
            method: "POST",
            dataType: "json",
            data: {
                csrf_token: window.NX_CSRF,
                branch_id: pendingBranch,
                technician_id: pendingTech
            },
            success: function (res) {
                if (!res || !res.success) {
                    toast("error", (res && res.message) || "Failed to load technician locations.");
                    return;
                }
                techData = res.technicians || [];
                ticketData = res.tickets || [];
                selectedTechId = null;
                if (pendingTech !== "") {
                    var match = techData.some(function (t) { return String(t.id) === String(pendingTech); });
                    if (match) {
                        selectedTechId = String(pendingTech);
                    }
                }
                renderPanel();
                renderMarkers();
                if (map) {
                    map.invalidateSize();
                }
            },
            error: function () {
                toast("error", "Request failed. Please try again.");
            }
        });
    }

    function renderPanel() {
        var $list = $("#techList").empty();
        if (techData.length === 0) {
            $list.html('<div class="p-2 text-muted small">No technicians found for this branch.</div>');
            return;
        }
        $.each(techData, function (i, t) {
            var $item = $("<div>")
                .addClass("tech-item")
                .attr("data-id", String(t.id))
                .appendTo($list);
            $item.html(
                '<div class="tech-name">' + esc(t.name) + "</div>" +
                '<div class="small d-flex flex-wrap gap-3 mt-1">' +
                '   <span class="text-muted"><i class="bi bi-calendar-check me-1"></i>Today: <strong>' + esc(t.today) + "</strong></span>" +
                '   <span class="text-danger"><i class="bi bi-clock-history me-1"></i>Overdue: <strong>' + esc(t.overdue) + "</strong></span>" +
                "</div>" +
                '<div class="d-flex gap-2 mt-2">' +
                '   <button type="button" class="btn btn-sm btn-outline-primary btn-tech-select flex-fill">Select</button>' +
                '   <button type="button" class="btn btn-sm btn-outline-success btn-tech-highlight flex-fill"><i class="bi bi-pin-angle me-1"></i>Pin</button>' +
                "</div>"
            );
        });
        updatePanelActive();
    }

    function selectTech(id) {
        selectedTechId = selectedTechId === id ? null : id;
        updatePanelActive();
        updateMarkers();
    }

    function updatePanelActive() {
        $("#techList .tech-item").each(function () {
            $(this).toggleClass("active", String($(this).data("id")) === selectedTechId);
        });
    }

    function ticketById(id) {
        for (var i = 0; i < ticketData.length; i++) {
            if (String(ticketData[i].id) === String(id)) {
                return ticketData[i];
            }
        }
        return null;
    }

    function isSelectedTech(tk) {
        return selectedTechId !== null && tk.assigned_to !== null && String(tk.assigned_to) === selectedTechId;
    }

    function updateMarkers() {
        $.each(markers, function (ticketId, marker) {
            var tk = ticketById(ticketId);
            marker.setStyle({
                fillColor: tk && isSelectedTech(tk) ? GREEN : GRAY,
                color: "#ffffff"
            });
        });
    }

    function popupHtml(tk) {
        var statusColor = { open: "primary", in_progress: "warning", resolved: "success", closed: "secondary" };
        var priColor = { low: "secondary", medium: "info", high: "warning", urgent: "danger" };
        var html = '<div class="fw-bold mb-1">' + esc(tk.subject || ("Ticket #" + tk.id)) + "</div>";
        if (tk.subscriber_name) {
            html += "<div><strong>Subscriber:</strong> " + esc(tk.subscriber_name) + "</div>";
        }
        html += "<div><strong>Status:</strong> <span class='badge bg-" + (statusColor[tk.status] || "secondary") + "'>" + esc(tk.status) + "</span> " +
            "<span class='badge bg-" + (priColor[tk.priority] || "secondary") + "'>" + esc(tk.priority) + "</span></div>";
        if (tk.scheduled_at) {
            html += "<div><strong>Scheduled:</strong> " + esc(tk.scheduled_at) + "</div>";
        }
        if (tk.assigned_to !== null) {
            for (var i = 0; i < techData.length; i++) {
                if (String(techData[i].id) === String(tk.assigned_to)) {
                    html += "<div><strong>Technician:</strong> " + esc(techData[i].name) + "</div>";
                    break;
                }
            }
        }
        return html;
    }

    function renderMarkers() {
        $.each(markers, function (id, marker) {
            map.removeLayer(marker);
        });
        markers = {};

        var bounds = [];
        $.each(ticketData, function (i, tk) {
            var lat = parseFloat(tk.latitude);
            var lng = parseFloat(tk.longitude);
            if (isNaN(lat) || isNaN(lng)) {
                return;
            }
            var marker = L.circleMarker([lat, lng], {
                radius: 8,
                color: "#ffffff",
                weight: 2,
                fillColor: isSelectedTech(tk) ? GREEN : GRAY,
                fillOpacity: 0.95
            });
            marker.bindPopup(popupHtml(tk), { minWidth: 220 });
            marker.addTo(map);
            markers[String(tk.id)] = marker;
            bounds.push([lat, lng]);
        });

        if (bounds.length === 0) {
            map.setView([14.6, 121.0], 11);
            return;
        }
        if (bounds.length === 1) {
            map.setView(bounds[0], 15);
        } else {
            map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
        }
    }

    modalEl.addEventListener("shown.bs.modal", function () {
        if (!needsLoad) {
            return;
        }
        needsLoad = false;
        ensureMap();
        loadData();
    });

    $(function () {
        $("#techList")
            .on("click", ".tech-item", function (e) {
                if ($(e.target).closest("button").length) {
                    return;
                }
                selectTech(String($(this).data("id")));
            })
            .on("click", ".btn-tech-select", function () {
                selectTech(String($(this).closest(".tech-item").data("id")));
            })
            .on("click", ".btn-tech-highlight", function () {
                selectTech(String($(this).closest(".tech-item").data("id")));
            });
    });

    window.NXTechLocationMap = {
        open: function (opts) {
            opts = opts || {};
            pendingBranch = opts.branchId || "";
            pendingTech = opts.technicianId || "";
            needsLoad = true;
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };
})();
