(function () {
    "use strict";

    var modalEl = document.getElementById("techTicketMapModal");
    if (!modalEl) {
        return;
    }

    var map = null;
    var marker = null;
    var markersGroup = null;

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

    function ensureMap() {
        if (map || typeof L === "undefined") {
            return;
        }
        map = L.map("techTicketMap", { zoomControl: true });
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(map);
        markersGroup = L.featureGroup();
        markersGroup.addTo(map);
    }

    function clearMarkers() {
        if (marker) {
            map.removeLayer(marker);
            marker = null;
        }
        markersGroup.clearLayers();
    }

    function pinIcon() {
        return L.divIcon({
            className: "nx-map-pin",
            html: '<i class="bi bi-geo-alt-fill" style="font-size:1.6rem;color:#e11d48;filter:drop-shadow(0 1px 3px rgba(0,0,0,.5));"></i>',
            iconSize: [24, 32],
            iconAnchor: [12, 32],
            popupAnchor: [0, -28]
        });
    }

    function openSinglePin(lat, lng, label) {
        ensureMap();
        clearMarkers();
        var latNum = parseFloat(lat);
        var lngNum = parseFloat(lng);
        if (isNaN(latNum) || isNaN(lngNum)) {
            return;
        }
        var m = L.marker([latNum, lngNum], { icon: pinIcon() });
        if (label) {
            m.bindPopup("<strong>" + esc(label) + "</strong><br>" + esc(lat) + ", " + esc(lng), { minWidth: 180 });
        } else {
            m.bindPopup("<strong>Location</strong><br>" + esc(lat) + ", " + esc(lng), { minWidth: 180 });
        }
        m.addTo(markersGroup);
        map.setView([latNum, lngNum], 15);
        m.openPopup();
        $("#techTicketMapModalLabel").text("Ticket Location");
        modalEl.querySelector(".modal-dialog").className = "modal-dialog modal-dialog-centered";
        var bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        bsModal.show();
        setTimeout(function () { map.invalidateSize(); }, 200);
    }

    function openAllTickets(tickets) {
        ensureMap();
        clearMarkers();
        var bounds = [];
        $.each(tickets, function (i, t) {
            var lat = parseFloat(t.latitude);
            var lng = parseFloat(t.longitude);
            if (isNaN(lat) || isNaN(lng)) {
                return;
            }
            var statusColor = { open: "#2563eb", in_progress: "#f59e0b", resolved: "#16a34a", closed: "#6b7280" };
            var color = statusColor[t.status] || "#6b7280";
            var icon = L.divIcon({
                className: "nx-map-pin",
                html: '<i class="bi bi-geo-alt-fill" style="font-size:1.3rem;color:' + color + ';filter:drop-shadow(0 1px 2px rgba(0,0,0,.4));"></i>',
                iconSize: [20, 28],
                iconAnchor: [10, 28],
                popupAnchor: [0, -24]
            });
            var m = L.marker([lat, lng], { icon: icon });
            var popup = '<div class="fw-bold mb-1">' + esc(t.subject || "Ticket #" + t.id) + "</div>";
            if (t.subscriber_name) {
                popup += "<div><strong>Subscriber:</strong> " + esc(t.subscriber_name) + "</div>";
            }
            popup += "<div><strong>Status:</strong> " + esc(t.status) + " &middot; " + esc(t.priority) + "</div>";
            popup += "<div class='text-muted small'>" + esc(lat) + ", " + esc(lng) + "</div>";
            m.bindPopup(popup, { minWidth: 200 });
            m.addTo(markersGroup);
            bounds.push([lat, lng]);
        });
        $("#techTicketMapModalLabel").text("Ticket Locations Map");
        modalEl.querySelector(".modal-dialog").className = "modal-dialog modal-xl modal-dialog-centered";
        var bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        bsModal.show();
        setTimeout(function () {
            map.invalidateSize();
            if (bounds.length === 0) {
                map.setView([14.6, 121.0], 11);
            } else if (bounds.length === 1) {
                map.setView(bounds[0], 15);
            } else {
                map.fitBounds(bounds, { padding: [40, 40], maxZoom: 16 });
            }
        }, 200);
    }

    window.NXTicketMap = {
        openPin: openSinglePin,
        openAllTickets: openAllTickets
    };
})();
