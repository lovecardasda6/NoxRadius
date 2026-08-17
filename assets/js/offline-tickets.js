(function () {
    "use strict";

    var DB_NAME = "NoxRadiusOffline";
    var DB_VERSION = 1;
    var STORE_TICKETS = "tickets";
    var STORE_META = "meta";

    var db = null;

    function openDb(callback) {
        if (db) { callback(db); return; }
        var req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = function (e) {
            var d = e.target.result;
            if (!d.objectStoreNames.contains(STORE_TICKETS)) {
                d.createObjectStore(STORE_TICKETS, { keyPath: "id" });
            }
            if (!d.objectStoreNames.contains(STORE_META)) {
                d.createObjectStore(STORE_META, { keyPath: "key" });
            }
        };
        req.onsuccess = function (e) { db = e.target.result; callback(db); };
        req.onerror = function () { callback(null); };
    }

    function saveTickets(tickets, downloadedAt, callback) {
        openDb(function (d) {
            if (!d) { if (callback) callback(false); return; }
            var tx = d.transaction([STORE_TICKETS, STORE_META], "readwrite");
            var ts = tx.objectStore(STORE_TICKETS);
            var ms = tx.objectStore(STORE_META);

            ts.clear();
            tickets.forEach(function (t) { ts.put(t); });

            ms.put({ key: "downloaded_at", value: downloadedAt });
            ms.put({ key: "count", value: tickets.length });

            tx.oncomplete = function () { if (callback) callback(true); };
            tx.onerror = function () { if (callback) callback(false); };
        });
    }

    function loadTickets(callback) {
        openDb(function (d) {
            if (!d) { callback([], null); return; }
            var tx = d.transaction([STORE_TICKETS, STORE_META], "readonly");
            var ts = tx.objectStore(STORE_TICKETS);
            var ms = tx.objectStore(STORE_META);
            var req = ts.getAll();
            var metaReq = ms.get("downloaded_at");
            req.onsuccess = function () {
                var tickets = req.result || [];
                metaReq.onsuccess = function () {
                    var downloadedAt = metaReq.result ? metaReq.result.value : null;
                    callback(tickets, downloadedAt);
                };
            };
            req.onerror = function () { callback([], null); };
        });
    }

    function fetchFromServer(callback) {
        $.ajax({
            url: (window.BASE_URL || "") + "/ajax/technician/ticket_download.php",
            method: "POST",
            data: { csrf_token: window.NX_CSRF || "" },
            dataType: "json"
        })
        .done(function (res) {
            if (res && res.success) {
                callback(res.tickets || [], res.downloaded_at || null);
            } else {
                callback([], null);
            }
        })
        .fail(function () { callback([], null); });
    }

    function updateStatusUI(tickets, downloadedAt) {
        var statusEl = document.getElementById("offlineStatus");
        if (!statusEl) return;
        if (tickets.length === 0) {
            statusEl.innerHTML = '<span class="text-muted-c">No tickets saved. Tap <strong>Download Tickets</strong> to save ticket locations for offline use.</span>';
        } else {
            statusEl.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>' +
                '<strong>' + tickets.length + '</strong> tickets saved' +
                (downloadedAt ? ' on <strong>' + downloadedAt + '</strong>' : '') +
                ' &middot; <span class="text-muted-c">Available offline</span>';
        }
    }

    function initDownloadButtons() {
        var downloadBtn = document.getElementById("btnDownloadTickets");
        var refreshBtn = document.getElementById("btnRefreshTickets");
        var viewMapBtn = document.getElementById("btnViewOfflineMap");

        if (downloadBtn) {
            downloadBtn.addEventListener("click", function () {
                var btn = $(this);
                btn.prop("disabled", true).html('<i class="bi bi-arrow-down-circle me-1"></i> Downloading...');
                fetchFromServer(function (tickets, downloadedAt) {
                    if (tickets.length === 0) {
                        CRUD.toast("info", "No open tickets found to download.");
                        btn.prop("disabled", false).html('<i class="bi bi-arrow-down-circle me-1"></i> Download Tickets');
                        return;
                    }
                    saveTickets(tickets, downloadedAt, function (ok) {
                        if (ok) {
                            CRUD.toast("success", tickets.length + " tickets saved for offline use.");
                            updateStatusUI(tickets, downloadedAt);
                        } else {
                            CRUD.toast("error", "Failed to save tickets locally.");
                        }
                        btn.prop("disabled", false).html('<i class="bi bi-arrow-down-circle me-1"></i> Download Tickets');
                    });
                });
            });
        }

        if (refreshBtn) {
            refreshBtn.addEventListener("click", function () {
                var btn = $(this);
                btn.prop("disabled", true).html('<i class="bi bi-arrow-repeat me-1"></i> Refreshing...');
                fetchFromServer(function (tickets, downloadedAt) {
                    if (tickets.length === 0) {
                        CRUD.toast("info", "No open tickets found.");
                        btn.prop("disabled", false).html('<i class="bi bi-arrow-repeat me-1"></i> Refresh');
                        return;
                    }
                    saveTickets(tickets, downloadedAt, function (ok) {
                        if (ok) {
                            CRUD.toast("success", tickets.length + " tickets refreshed.");
                            updateStatusUI(tickets, downloadedAt);
                        } else {
                            CRUD.toast("error", "Failed to refresh tickets.");
                        }
                        btn.prop("disabled", false).html('<i class="bi bi-arrow-repeat me-1"></i> Refresh');
                    });
                });
            });
        }

        if (viewMapBtn) {
            viewMapBtn.addEventListener("click", function () {
                loadTickets(function (tickets, downloadedAt) {
                    if (tickets.length === 0) {
                        CRUD.toast("info", "No saved tickets. Download tickets first.");
                        return;
                    }
                    openOfflineMap(tickets);
                });
            });
        }
    }

    function openOfflineMap(tickets) {
        var modalEl = document.getElementById("offlineTicketMapModal");
        if (!modalEl || typeof L === "undefined") return;

        var mapEl = document.getElementById("offlineTicketMap");
        var map = L.map(mapEl, { zoomControl: true });
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(map);

        var statusColor = { open: "#2563eb", in_progress: "#f59e0b", resolved: "#16a34a", closed: "#6b7280" };
        var bounds = [];

        tickets.forEach(function (t) {
            var lat = parseFloat(t.latitude);
            var lng = parseFloat(t.longitude);
            if (isNaN(lat) || isNaN(lng)) return;

            var color = statusColor[t.status] || "#6b7280";
            var icon = L.divIcon({
                className: "nx-map-pin",
                html: '<i class="bi bi-geo-alt-fill" style="font-size:1.3rem;color:' + color + ';filter:drop-shadow(0 1px 2px rgba(0,0,0,.4));"></i>',
                iconSize: [20, 28],
                iconAnchor: [10, 28],
                popupAnchor: [0, -24]
            });
            var m = L.marker([lat, lng], { icon: icon });
            var popup = '<div class="fw-bold mb-1">#' + t.id + " &mdash; " + (t.subject || "") + "</div>";
            if (t.subscriber_name) {
                popup += "<div>" + t.subscriber_name + "</div>";
            }
            popup += "<div><span class='text-capitalize'>" + (t.status || "") + "</span> &middot; " + (t.priority || "") + "</div>";
            popup += "<div class='text-muted small'>" + lat + ", " + lng + "</div>";
            m.bindPopup(popup, { minWidth: 200 });
            m.addTo(map);
            bounds.push([lat, lng]);
        });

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

        modalEl.addEventListener("hidden.bs.modal", function handler() {
            map.remove();
            modalEl.removeEventListener("hidden.bs.modal", handler);
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        initDownloadButtons();
        openDb(function () {
            loadTickets(function (tickets, downloadedAt) {
                updateStatusUI(tickets, downloadedAt);
            });
        });
    });
})();
