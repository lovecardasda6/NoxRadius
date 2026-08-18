(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    initSubscribersMap();
  });

  function initSubscribersMap() {
    var mapEl = document.getElementById("subscribersMap");
    if (!mapEl) return;

    if (typeof L === "undefined") {
      console.warn("Leaflet not loaded.");
      return;
    }

    var points = window.NX_SUB_MAP_POINTS || [];
    var naps = window.NX_SUB_MAP_NAPS || [];
    var focus = window.NX_FOCUS || null;
    var hasFocus = !!(focus && typeof focus.lat === "number" && typeof focus.lng === "number" && isFinite(focus.lat) && isFinite(focus.lng));

    var map = L.map("subscribersMap");

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: "&copy; OpenStreetMap contributors"
    }).addTo(map);

    var bounds = [];

    var napsById = {};
    naps.forEach(function (nap) {
      var lat = parseFloat(nap.latitude);
      var lng = parseFloat(nap.longitude);
      if (isNaN(lat) || isNaN(lng)) return;
      if (parseInt(nap.is_active, 10) !== 1) return;

      napsById[nap.id] = { lat: lat, lng: lng, line_color: nap.line_color || "#2563eb" };

      var color = nap.line_color || "#2563eb";
      var coverage = parseFloat(nap.coverage_m);

      if (!isNaN(coverage) && coverage > 0) {
        L.circle([lat, lng], {
          radius: coverage,
          color: "#16a34a",
          weight: 1.5,
          fillColor: "#16a34a",
          fillOpacity: 0.08,
          opacity: 0.5
        }).bindPopup(
          '<div class="nap-name">' + escHtml(nap.name) + " Coverage</div>" +
          "<div><strong>Radius:</strong> " + escHtml(nap.coverage_m) + "m</div>",
          { minWidth: 160 }
        ).addTo(map);
      }

      L.marker([lat, lng], {
        icon: L.divIcon({
          className: "nap-square",
          html: "",
          iconSize: [14, 14],
          iconAnchor: [7, 7]
        }),
        title: nap.name
      }).bindPopup(
        '<div class="nap-name">' + escHtml(nap.name) + "</div>" +
        "<div><strong>Type:</strong> " + escHtml(nap.type) + "</div>" +
        "<div><strong>Status:</strong> <span class='badge bg-success'>Active</span></div>" +
        (!isNaN(coverage) && coverage > 0 ? "<div><strong>Coverage:</strong> " + escHtml(nap.coverage_m) + "m</div>" : "") +
        "<div><strong>Coords:</strong> " + lat.toFixed(6) + ", " + lng.toFixed(6) + "</div>",
        { minWidth: 200 }
      ).addTo(map);

      bounds.push([lat, lng]);

      var parentLat = parseFloat(nap.parent_latitude);
      var parentLng = parseFloat(nap.parent_longitude);
      if (nap.parent_name && !isNaN(parentLat) && !isNaN(parentLng)) {
        L.polyline([[lat, lng], [parentLat, parentLng]], {
          color: nap.line_color || "#2563eb",
          weight: 2,
          opacity: 0.8
        }).addTo(map);
        bounds.push([parentLat, parentLng]);
      }
    });

    if (hasFocus) {
      L.circleMarker([focus.lat, focus.lng], {
        radius: 14,
        color: "#fff",
        weight: 3,
        fillColor: "#d97706",
        fillOpacity: 0.95,
        className: "nap-marker"
      }).bindPopup(
        '<div class="nap-name">' + escHtml(focus.name || "Focus Location") + "</div>" +
        "<div><strong>Coords:</strong> " + focus.lat.toFixed(6) + ", " + focus.lng.toFixed(6) + "</div>",
        { minWidth: 200 }
      ).addTo(map);
      bounds.push([focus.lat, focus.lng]);
    }

    points.forEach(function (pt) {
      var lat = parseFloat(pt.latitude);
      var lng = parseFloat(pt.longitude);
      if (isNaN(lat) || isNaN(lng)) return;

      var statusLower = (pt.status || "").toLowerCase();
      var online = !!pt.online;
      var color = pt.color || "#6b7280";
      var statusBadge = statusLower === "active" ? "success" : (statusLower === "suspended" ? "warning" : "secondary");
      var onlineBadge = online ? "success" : "secondary";
      var onlineText = online ? "Online" : "Offline";
      if (pt.offline_cause) {
        onlineText = "Offline · " + (pt.offline_cause === "offline/po" ? "Power" : (pt.offline_cause === "offline/los" ? "LOS" : "Unknown"));
        onlineBadge = pt.offline_cause === "offline/po" ? "secondary" : "danger";
      }

      var marker = L.marker([lat, lng], {
        icon: L.divIcon({
          className: "nx-map-pin",
          html: '<i class="bi bi-geo-alt-fill" style="font-size:1.5rem;color:' + color + ';filter:drop-shadow(0 1px 3px rgba(0,0,0,.5));"></i>',
          iconSize: [24, 32],
          iconAnchor: [12, 32],
          popupAnchor: [0, -28]
        })
      });

      var popupHtml =
        '<div class="nap-name">' + escHtml(pt.name) + "</div>" +
        "<div><span class='badge bg-" + statusBadge + "'>" + escHtml(statusLower.toUpperCase()) + "</span> " +
        "<span class='badge bg-" + onlineBadge + "'>" + escHtml(onlineText) + "</span></div>" +
        (pt.plan_name ? "<div><strong>Plan:</strong> " + escHtml(pt.plan_name) + "</div>" : "") +
        (pt.branch_name ? "<div><strong>Branch:</strong> " + escHtml(pt.branch_name) + "</div>" : "") +
        "<div><strong>Coords:</strong> " + lat.toFixed(6) + ", " + lng.toFixed(6) + "</div>" +
        '<div><a href="' + escHtml((window.NX_SUB_PROFILE_BASE || "") + pt.id) + '" target="_blank">View Profile</a></div>';

      marker.bindPopup(popupHtml, { minWidth: 220 });
      marker.addTo(map);
      bounds.push([lat, lng]);

      var nap = napsById[pt.node_id];
      if (nap) {
        L.polyline([[lat, lng], [nap.lat, nap.lng]], {
          color: nap.line_color,
          weight: 2,
          opacity: 0.8
        }).addTo(map);
      }
    });

    if (points.length === 0 && !hasFocus) {
      map.setView([14.5995, 120.9842], 11);
      return;
    }

    if (hasFocus) {
      map.setView([focus.lat, focus.lng], 16);
    } else if (bounds.length === 1) {
      map.setView(bounds[0], 14);
    } else if (bounds.length > 1) {
      map.fitBounds(bounds, { padding: [40, 40] });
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
