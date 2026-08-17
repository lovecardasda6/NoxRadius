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
    var selectedMemberKey = null;
    var selectedTeamId = null;
    var needsLoad = false;
    var pendingBranch = "";
    var pendingTeam = "";

    var TEAM_RED = "#dc2626";
    var TEAM_RED_ACTIVE = "#b91c1c";
    var REPAIR_OPEN = "#f59e0b";
    var REPAIR_DONE = "#16a34a";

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
                branch_id: pendingBranch,
                team_id: pendingTeam
            },
            success: function (res) {
                if (!res || !res.success) {
                    toast("error", (res && res.message) || "Failed to load team locations.");
                    return;
                }
                teamData = res.teams || [];
                repairData = res.repairs || [];
                selectedMemberKey = null;
                selectedTeamId = null;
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

    function memberStatus(m) {
        if (m.latitude !== null && m.longitude !== null) {
            return '<span class="text-success"><i class="bi bi-geo-alt-fill me-1"></i>Live · ' + esc(m.recorded_at) + "</span>";
        }
        return '<span class="text-muted"><i class="bi bi-signal-slash me-1"></i>No location yet</span>';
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
                $("<div>").addClass("small text-muted-c mb-1").text(team.branch_name || "")
            );
            if (!team.members.length) {
                $block.append('<div class="small text-muted-c ps-3">No members assigned.</div>');
            }
            $.each(team.members, function (j, m) {
                var icon = m.position === "leader"
                    ? '<i class="bi bi-star-fill text-warning me-1"></i>'
                    : '<i class="bi bi-person-fill text-muted me-1"></i>';
                var key = String(team.id) + "-" + String(m.employee_id);
                $block.append(
                    $("<div>")
                        .addClass("member-row small d-flex justify-content-between align-items-center gap-2 ps-3 pe-1 py-1")
                        .attr("data-member", key)
                        .html(
                            '<span class="text-truncate">' + icon + esc(m.name) + "</span>" +
                            '<span class="text-end text-nowrap">' + memberStatus(m) + "</span>"
                        )
                );
            });
        });
        updatePanelActive();
    }

    function teamBounds(team) {
        var bounds = [];
        $.each(team.members || [], function (i, m) {
            if (m.latitude !== null && m.longitude !== null) {
                bounds.push([m.latitude, m.longitude]);
            }
        });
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

    function selectMember(key) {
        selectedMemberKey = selectedMemberKey === key ? null : key;
        updatePanelActive();
        updateMarkers();
        if (selectedMemberKey !== null && teamMarkers[selectedMemberKey]) {
            teamMarkers[selectedMemberKey].openPopup();
        }
    }

    function updatePanelActive() {
        $("#teamList .tech-item").each(function () {
            var teamId = String($(this).data("team"));
            $(this).toggleClass("active", teamId === selectedTeamId);
        });
        $("#teamList .member-row").each(function () {
            $(this).toggleClass("text-primary fw-semibold", String($(this).data("member")) === selectedMemberKey);
        });
    }

    function updateMarkers() {
        $.each(teamMarkers, function (key, marker) {
            marker.setStyle({
                fillColor: key === selectedMemberKey ? TEAM_RED_ACTIVE : TEAM_RED,
                color: "#ffffff"
            });
        });
    }

    function teamPopupHtml(m) {
        var html = '<div class="fw-bold mb-1">' + esc(m.name) + "</div>";
        html += "<div><i class=\"bi bi-star-fill text-warning me-1\"></i> " + (m.position === "leader" ? "Team Leader" : "Team Member") + "</div>";
        if (m.latitude !== null && m.longitude !== null) {
            html += "<div><strong>Last update:</strong> " + esc(m.recorded_at) + "</div>";
        } else {
            html += "<div class='text-muted'>No location broadcast yet.</div>";
        }
        return html;
    }

    function repairColor(t) {
        return (t.status === "resolved" || t.status === "closed") ? REPAIR_DONE : REPAIR_OPEN;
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

    function renderMarkers() {
        $.each(teamMarkers, function (key, marker) { map.removeLayer(marker); });
        $.each(repairMarkers, function (key, marker) { map.removeLayer(marker); });
        teamMarkers = {};
        repairMarkers = {};

        var bounds = [];
        $.each(teamData, function (i, team) {
            $.each(team.members || [], function (j, m) {
                if (m.latitude === null || m.longitude === null) {
                    return;
                }
                var key = String(team.id) + "-" + String(m.employee_id);
                var marker = L.circleMarker([m.latitude, m.longitude], {
                    radius: 9,
                    color: "#ffffff",
                    weight: 2,
                    fillColor: TEAM_RED,
                    fillOpacity: 0.95
                });
                marker.bindPopup(teamPopupHtml(m), { minWidth: 200 });
                marker.addTo(map);
                teamMarkers[key] = marker;
                bounds.push([m.latitude, m.longitude]);
            });
        });

        $.each(repairData, function (i, t) {
            var marker = L.circleMarker([t.latitude, t.longitude], {
                radius: 7,
                color: "#ffffff",
                weight: 1.5,
                fillColor: repairColor(t),
                fillOpacity: 0.9
            });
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
                if ($(e.target).closest(".member-row").length) {
                    return;
                }
                var teamId = String($(this).data("team"));
                selectedTeamId = selectedTeamId === teamId ? null : teamId;
                updatePanelActive();
                focusTeam(teamId);
            })
            .on("click", ".member-row", function (e) {
                e.stopPropagation();
                selectMember(String($(this).data("member")));
            });
    });

    window.NXTeamMap = {
        open: function (opts) {
            opts = opts || {};
            pendingBranch = opts.branchId || "";
            pendingTeam = opts.teamId || "";
            needsLoad = true;
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };
})();
