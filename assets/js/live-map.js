(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    initLiveMap();
  });

  function initLiveMap() {
    var mapEl = document.getElementById("liveMap");
    if (!mapEl) return;

    if (typeof L === "undefined") {
      console.warn("Leaflet not loaded.");
      return;
    }

    var naps = window.NX_NAPS || [];
    var isEmpty = !!window.NX_LIVE_MAP_EMPTY;
    var focus = window.NX_FOCUS || null;
    var hasFocus = !!(focus && typeof focus.lat === "number" && typeof focus.lng === "number" && isFinite(focus.lat) && isFinite(focus.lng));

    var map = L.map("liveMap");

    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    if (hasFocus) {
      L.circleMarker([focus.lat, focus.lng], {
        radius: 12,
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
    }

    if (isEmpty || naps.length === 0) {
      map.setView([focus.lat, focus.lng], 16);
      return;
    }

    var bounds = [];
    var markers = [];

    naps.forEach(function (nap) {
      var lat = parseFloat(nap.latitude);
      var lng = parseFloat(nap.longitude);
      if (isNaN(lat) || isNaN(lng)) return;

      var active = parseInt(nap.is_active, 10) === 1;
      var lineColor = nap.line_color || "#2563eb";
      var markerColor = active ? "#2563eb" : "#dc2626";

      var marker = L.circleMarker([lat, lng], {
        radius: 9,
        color: "#fff",
        weight: 2,
        fillColor: markerColor,
        fillOpacity: active ? 0.9 : 0.4,
        className: "nap-marker" + (active ? "" : " inactive")
      });

      var parentLat = parseFloat(nap.parent_latitude);
      var parentLng = parseFloat(nap.parent_longitude);
      if (nap.parent_name && !isNaN(parentLat) && !isNaN(parentLng)) {
        L.polyline([[lat, lng], [parentLat, parentLng]], {
          color: lineColor,
          weight: 2,
          opacity: active ? 0.8 : 0.35
        }).addTo(map);
        bounds.push([parentLat, parentLng]);
      }

      var popupHtml =
        '<div class="nap-name">' + escHtml(nap.name) + "</div>" +
        "<div><strong>Type:</strong> " + escHtml(nap.type) + "</div>" +
        (nap.parent_name ? "<div><strong>Parent:</strong> " + escHtml(nap.parent_name) + "</div>" : "") +
        "<div><strong>Coverage:</strong> " + (nap.coverage_m ? nap.coverage_m + " m" : "—") + "</div>" +
        "<div><strong>Status:</strong> <span class='badge bg-" + (active ? "success" : "secondary") + "'>" + (active ? "Active" : "Inactive") + "</span></div>" +
        "<div><strong>Coords:</strong> " + lat.toFixed(6) + ", " + lng.toFixed(6) + "</div>" +
        (nap.note ? "<div><strong>Note:</strong> " + escHtml(nap.note) + "</div>" : "");

      marker.bindPopup(popupHtml, { minWidth: 220 });
      marker.addTo(map);

      var coverage = parseFloat(nap.coverage_m);
      if (!isNaN(coverage) && coverage > 0) {
        L.circle([lat, lng], {
          radius: coverage,
          color: markerColor,
          weight: 1,
          fillColor: markerColor,
          fillOpacity: active ? 0.08 : 0.04
        }).addTo(map);
      }

      bounds.push([lat, lng]);
      markers.push(marker);
    });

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
