(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    initTechMap();
  });

  function initTechMap() {
    var mapEl = document.getElementById("techMap");
    if (!mapEl) return;

    if (typeof L === "undefined") {
      console.warn("Leaflet not loaded.");
      return;
    }

    var data = window.NX_TECH_MAP || { points: [] };
    var points = data.points || [];

    var map = L.map("techMap");

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);

    if (points.length === 0) {
      map.setView([14.6, 121.0], 11);
      return;
    }

    var statusColor = {
      open: "#2563eb",
      in_progress: "#d97706",
      pending: "#7c3aed",
      resolved: "#16a34a",
      closed: "#6b7280"
    };
    var statusBadge = {
      open: "primary",
      in_progress: "warning",
      pending: "info",
      resolved: "success",
      closed: "secondary"
    };
    var priColor = { low: "secondary", medium: "info", high: "warning", urgent: "danger" };

    var bounds = [];

    points.forEach(function (pt) {
      var lat = parseFloat(pt.latitude);
      var lng = parseFloat(pt.longitude);
      if (isNaN(lat) || isNaN(lng)) return;

      var color = statusColor[pt.status] || "#6b7280";

      var marker = L.circleMarker([lat, lng], {
        radius: 8,
        color: "#fff",
        weight: 2,
        fillColor: color,
        fillOpacity: 0.9
      });

      var html =
        '<div class="team-ticket-subject">' + escHtml(pt.subject || ("Ticket #" + pt.id)) + "</div>" +
        (pt.subscriber_name ? "<div><strong>Subscriber:</strong> " + escHtml(pt.subscriber_name) + "</div>" : "") +
        "<div><strong>Status:</strong> <span class='badge bg-" + (statusBadge[pt.status] || "secondary") + "'>" + escHtml(pt.status) + "</span> " +
        "<span class='badge bg-" + (priColor[pt.priority] || "secondary") + "'>" + escHtml(pt.priority) + "</span></div>" +
        (pt.scheduled_at ? "<div><strong>Scheduled:</strong> " + escHtml(pt.scheduled_at) + "</div>" : "") +
        '<div><a href="' + (window.BASE_URL || "") + '/pages/tickets/view.php?id=' + pt.id + '" target="_blank">View ticket</a></div>';

      marker.bindPopup(html, { minWidth: 230 });
      marker.addTo(map);

      bounds.push([lat, lng]);
    });

    if (bounds.length === 1) {
      map.setView(bounds[0], 14);
    } else if (bounds.length > 1) {
      map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
    }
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
