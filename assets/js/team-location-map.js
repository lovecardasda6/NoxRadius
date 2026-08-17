(function () {
    "use strict";

    var modalEl = document.getElementById("teamMapModal");
    if (!modalEl) {
        return;
    }

    var map = null;
    var teamMarkers = {};
    var repairMarkers = {};
    var teamData = [];
    var repairData = [];
    var selectedTeamId = null;
    var needsLoad = false;
    var pendingBranch = "";
    var onAssignCallback = null;

    var TEAM_ROSE = "#e11d48";
    var REPAIR_GRAY = "#6b7280";
    var REPAIR_GREEN = "#16a34a";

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
        map = L.map("teamMap");
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(map);
    }

    function loadData() {
        $("#teamList").html('<div class="p-2 text-muted small">Loading teams...</div>');
        $.ajax({
            url: (window.BASE_URL || "") + "/ajax/tickets/team_location.php",
            method: "POST",
            dataType: "json",
            data: {
                csrf_token: window.NX_CSRF,
                branch_id: pendingBranch
            },
            success: function (res) {
                if (!res || !res.success) {
                    toast("error", (res && res.message) || "Failed to load team locations.");
                    return;
                }
                teamData = res.teams || [];
                repairData = res.repairs || [];
                selectedTeamId = null;
                renderPanel();
                renderMarkers();
                colorRepairMarkers();
                if (map) {
                    map.invalidateSize();
                }
            },
            error: function () {
                toast("error", "Request failed. Please try again.");
            }
        });
    }

    function teamGpsStatus(team) {
        if (team.latitude !== null && team.longitude !== null) {
            return '<span class="text-success"><i class="bi bi-geo-alt-fill me-1"></i>Live</span>';
        }
        return '<span class="text-muted"><i class="bi bi-signal-slash me-1"></i>No location</span>';
    }

    function memberBadge(m) {
        return m.position === "leader"
            ? '<i class="bi bi-star-fill text-warning me-1"></i>'
            : '<i class="bi bi-person-fill text-muted me-1"></i>';
    }

    function renderPanel() {
        var $list = $("#teamList").empty();
        if (teamData.length === 0) {
            $list.html('<div class="p-2 text-muted small">No teams found for this branch.</div>');
            return;
        }
        $.each(teamData, function (i, team) {
            var $block = $("<div>")
                .addClass("tech-item")
                .attr("data-team", String(team.id))
                .appendTo($list);
            var badge = '<span class="badge bg-secondary-subtle text-secondary ms-1">' +
                esc(team.ticket_count) + " ticket" + (team.ticket_count === 1 ? "" : "s") + " · " +
                esc(team.open_count) + " open</span>";
            $block.append(
                $("<div>").addClass("tech-name").html(esc(team.name) + badge),
                $("<div>").addClass("small text-muted-c mb-1 d-flex justify-content-between align-items-center")
                    .append(
                        $("<span>").text(team.branch_name || ""),
                        $("<span>").html(teamGpsStatus(team))
                    )
            );
            $block.append(
                $("<div>").addClass("mb-1 ps-1")
                    .append(
                        $("<button>")
                            .addClass("btn btn-outline-secondary btn-sm select-team-btn")
                            .attr("data-team", String(team.id))
                            .html('<i class="bi bi-check2-circle me-1"></i>Select')
                    )
            );
            if (!team.members.length) {
                $block.append('<div class="small text-muted-c ps-3">No members assigned.</div>');
            }
            $.each(team.members, function (j, m) {
                $block.append(
                    $("<div>")
                        .addClass("member-row small d-flex justify-content-between align-items-center gap-2 ps-3 pe-1 py-1")
                        .html(
                            '<span class="text-truncate">' + memberBadge(m) + esc(m.name) + "</span>" +
                            '<span class="text-end text-nowrap">' +
                                (m.position === "leader"
                                    ? '<span class="badge bg-warning-subtle text-warning">Leader</span>'
                                    : '<span class="text-muted">Member</span>') +
                            "</span>"
                        )
                );
            });
        });
        updatePanelActive();
    }

    function teamBounds(team) {
        var bounds = [];
        if (team.latitude !== null && team.longitude !== null) {
            bounds.push([team.latitude, team.longitude]);
        }
        return bounds;
    }

    function focusTeam(teamId) {
        var team = $.grep(teamData, function (t) { return String(t.id) === String(teamId); })[0];
        if (!team) {
            return;
        }
        var bounds = teamBounds(team);
        if (bounds.length === 0) {
            toast("info", "No team member locations to show.");
            return;
        }
        if (bounds.length === 1) {
            map.setView(bounds[0], 15);
        } else {
            map.fitBounds(bounds, { padding: [50, 50], maxZoom: 16 });
        }
    }

    function selectTeam(teamId) {
        selectedTeamId = selectedTeamId === teamId ? null : teamId;
        updatePanelActive();
        colorRepairMarkers();
        if (selectedTeamId !== null && teamMarkers[selectedTeamId]) {
            teamMarkers[selectedTeamId].openPopup();
        }
    }

    function updatePanelActive() {
        $("#teamList .tech-item").each(function () {
            var teamId = String($(this).data("team"));
            $(this).toggleClass("active", teamId === selectedTeamId);
        });
        $("#teamList .select-team-btn").each(function () {
            var teamId = String($(this).data("team"));
            var isActive = teamId === selectedTeamId;
            $(this).toggleClass("btn-success", isActive)
                .toggleClass("btn-outline-secondary", !isActive)
                .html(isActive
                    ? '<i class="bi bi-check-circle-fill me-1"></i>Selected'
                    : '<i class="bi bi-check2-circle me-1"></i>Select');
        });
    }

    function teamPopupHtml(team) {
        var html = '<div class="fw-bold mb-1">' + esc(team.name) + "</div>";
        html += "<div><i class=\"bi bi-people me-1\"></i> " + (team.members.length || 0) + " member" + (team.members.length === 1 ? "" : "s") + "</div>";
        if (team.latitude !== null && team.longitude !== null) {
            html += "<div><i class=\"bi bi-geo-alt-fill text-success me-1\"></i> " + esc(team.latitude) + ", " + esc(team.longitude) + "</div>";
        } else {
            html += "<div class='text-muted'><i class='bi bi-signal-slash me-1'></i> No location broadcast yet.</div>";
        }
        if (team.members.length) {
            html += '<div class="mt-1 small">';
            $.each(team.members, function (i, m) {
                html += "<div>" + memberBadge(m) + esc(m.name) + "</div>";
            });
            html += "</div>";
        }
        if (onAssignCallback) {
            html += '<div class="mt-2"><button class="btn btn-sm btn-primary assign-team-btn" data-team-id="' + esc(team.id) + '" data-team-name="' + esc(team.name) + '"><i class="bi bi-check2-circle me-1"></i>Assign to this team</button></div>';
        }
        return html;
    }

    function repairPopupHtml(t) {
        var html = '<div class="fw-bold mb-1">#' + esc(t.id) + " — " + esc(t.subject) + "</div>";
        if (t.subscriber_name) {
            html += "<div>" + esc(t.subscriber_name) + "</div>";
        }
        html += '<div><span class="text-capitalize">' + esc(t.status) + "</span> · " + esc(t.priority) + "</div>";
        html += "<div class='text-muted small'>" + esc(t.created_at) + "</div>";
        return html;
    }

    function repairIcon(color) {
        return L.divIcon({
            className: "nx-map-pin",
            html: '<i class="bi bi-geo-alt-fill" style="font-size:1.3rem;color:' + color + ';filter:drop-shadow(0 1px 2px rgba(0,0,0,.4));"></i>',
            iconSize: [20, 28],
            iconAnchor: [10, 28],
            popupAnchor: [0, -24]
        });
    }

    function colorRepairMarkers() {
        $.each(repairData, function (i, t) {
            var key = "repair-" + String(t.id);
            var marker = repairMarkers[key];
            if (!marker) {
                return;
            }
            var assigned = selectedTeamId !== null && String(t.team_id) === String(selectedTeamId);
            marker.setIcon(repairIcon(assigned ? REPAIR_GREEN : REPAIR_GRAY));
        });
    }

    function renderMarkers() {
        $.each(teamMarkers, function (key, marker) { map.removeLayer(marker); });
        $.each(repairMarkers, function (key, marker) { map.removeLayer(marker); });
        teamMarkers = {};
        repairMarkers = {};

        var bounds = [];
        $.each(teamData, function (i, team) {
            if (team.latitude === null || team.longitude === null) {
                return;
            }
            var icon = L.divIcon({
                className: "nx-map-pin",
                html: '<i class="bi bi-geo-alt-fill" style="font-size:1.6rem;color:' + TEAM_ROSE + ';filter:drop-shadow(0 1px 2px rgba(0,0,0,.4));"></i>',
                iconSize: [24, 32],
                iconAnchor: [12, 32],
                popupAnchor: [0, -28]
            });
            var marker = L.marker([team.latitude, team.longitude], { icon: icon });
            marker.bindPopup(teamPopupHtml(team), { minWidth: 200 });
            marker.on("click", function () {
                selectTeam(String(team.id));
            });
            marker.addTo(map);
            teamMarkers[String(team.id)] = marker;
            bounds.push([team.latitude, team.longitude]);
        });

        $.each(repairData, function (i, t) {
            var marker = L.marker([t.latitude, t.longitude], { icon: repairIcon(REPAIR_GRAY) });
            marker.bindPopup(repairPopupHtml(t), { minWidth: 200 });
            marker.addTo(map);
            repairMarkers["repair-" + String(t.id)] = marker;
            bounds.push([t.latitude, t.longitude]);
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
        $("#teamList")
            .on("click", ".tech-item", function (e) {
                if ($(e.target).closest(".select-team-btn").length) {
                    return;
                }
                var teamId = String($(this).data("team"));
                selectTeam(teamId);
                focusTeam(teamId);
            })
            .on("click", ".select-team-btn", function (e) {
                e.stopPropagation();
                var teamId = String($(this).data("team"));
                selectTeam(teamId);
            });

        $(modalEl).on("click", ".assign-team-btn", function (e) {
            e.preventDefault();
            var teamId = String($(this).data("team-id"));
            var teamName = String($(this).data("team-name"));
            if (typeof onAssignCallback === "function") {
                onAssignCallback(teamId, teamName);
            }
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) {
                modal.hide();
            }
        });
    });

    window.NXTeamMap = {
        open: function (opts) {
            opts = opts || {};
            pendingBranch = opts.branchId || "";
            onAssignCallback = typeof opts.onAssign === "function" ? opts.onAssign : null;
            needsLoad = true;
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };
})();
