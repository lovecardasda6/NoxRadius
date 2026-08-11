(function () {
  "use strict";

  var mapRef = null;
  var ticketMarkers = {};
  var palette = ["#2563eb", "#16a34a", "#d97706", "#dc2626", "#0891b2", "#7c3aed"];

  document.addEventListener("DOMContentLoaded", function () {
    initTeamMap();

    window.NXTeamMap = {
      focusTicket: function (ticketId) {
        var marker = ticketMarkers[ticketId];
        if (!mapRef || !marker) return;
        var latLng = marker.getLatLng();
        mapRef.flyTo([latLng.lat, latLng.lng], 16, { duration: 1.2 });
        setTimeout(function () {
          marker.openPopup();
        }, 1300);
      },
      resize: function () {
        if (!mapRef) return;
        mapRef.invalidateSize();
      }
    };
  });

  function initTeamMap() {
    var mapEl = document.getElementById("teamMap");
    if (!mapEl) return;

    if (typeof L === "undefined") {
      console.warn("Leaflet not loaded.");
      return;
    }

    var data = window.NX_TEAM_MAP || { points: [], members: [] };
    var points = data.points || [];
    var members = data.members || [];

    var memberColor = {};
    members.forEach(function (member, i) {
      memberColor[String(member.employee_id)] = palette[i % palette.length];
    });

    var map = L.map("teamMap");
    mapRef = map;

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);

    if (points.length === 0) {
      map.setView([14.6, 121.0], 11);
      return;
    }

    var bounds = [];

    points.forEach(function (pt) {
      var lat = parseFloat(pt.latitude);
      var lng = parseFloat(pt.longitude);
      if (isNaN(lat) || isNaN(lng)) return;

      var color = pt.assigned_to !== null ? (memberColor[String(pt.assigned_to)] || "#6b7280") : "#6b7280";

      var marker = L.circleMarker([lat, lng], {
        radius: 8,
        color: "#fff",
        weight: 2,
        fillColor: color,
        fillOpacity: 0.9
      });

      var statusColor = { open: "primary", in_progress: "warning", resolved: "success", closed: "secondary" };
      var priColor = { low: "secondary", medium: "info", high: "warning", urgent: "danger" };

      var html =
        '<div class="team-ticket-subject">' + escHtml(pt.subject || ("Ticket #" + pt.id)) + "</div>" +
        (pt.subscriber_name ? "<div><strong>Subscriber:</strong> " + escHtml(pt.subscriber_name) + "</div>" : "") +
        "<div><strong>Status:</strong> <span class='badge bg-" + (statusColor[pt.status] || "secondary") + "'>" + escHtml(pt.status) + "</span> " +
        "<span class='badge bg-" + (priColor[pt.priority] || "secondary") + "'>" + escHtml(pt.priority) + "</span></div>" +
        (pt.assigned_name ? "<div><strong>Technician:</strong> " + escHtml(pt.assigned_name) + "</div>" : "") +
        (pt.scheduled_at ? "<div><strong>Scheduled:</strong> " + escHtml(pt.scheduled_at) + "</div>" : "") +
        '<div><a href="' + baseUrl() + '/pages/tickets/view.php?id=' + pt.id + '" target="_blank">View ticket</a></div>';

      marker.bindPopup(html, { minWidth: 230 });
      marker.addTo(map);

      ticketMarkers[String(pt.id)] = marker;
      bounds.push([lat, lng]);
    });

    if (bounds.length === 1) {
      map.setView(bounds[0], 14);
    } else if (bounds.length > 1) {
      map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
    }
  }

  function baseUrl() {
    return window.BASE_URL || "";
  }

  function escHtml(str) {
    if (str === null || str === undefined) return "";
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  }
})();
