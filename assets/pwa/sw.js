"use strict";

var CACHE_NAME = "noxradius-field-v1";

var PRECACHE_URLS = [
  "/NoxRadius/pages/technician/login.php",
  "/NoxRadius/pages/technician/dashboard.php",
  "/NoxRadius/pages/technician/tickets.php",
  "/NoxRadius/assets/css/technician.css",
  "/NoxRadius/assets/css/dashboard.css",
  "/NoxRadius/assets/css/auth.css",
  "/NoxRadius/assets/js/technician.js",
  "/NoxRadius/assets/js/pwa-register.js",
  "/NoxRadius/assets/js/dashboard.js",
  "/NoxRadius/assets/js/crud.js",
  "/NoxRadius/assets/pwa/icon-192.png",
  "/NoxRadius/assets/pwa/icon-512.png"
];

self.addEventListener("install", function (event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function (cache) {
      return Promise.all(
        PRECACHE_URLS.map(function (url) {
          return cache.add(url).catch(function () {
            // Skip assets that fail to fetch (e.g. session-protected pages)
            // so one bad request does not fail the whole install.
          });
        })
      );
    }).then(function () {
      return self.skipWaiting();
    })
  );
});

self.addEventListener("activate", function (event) {
  event.waitUntil(
    caches.keys().then(function (keys) {
      return Promise.all(
        keys
          .filter(function (key) {
            return key.indexOf("noxradius-field-") === 0 && key !== CACHE_NAME;
          })
          .map(function (key) {
            return caches.delete(key);
          })
      );
    }).then(function () {
      return self.clients.claim();
    })
  );
});

// Cache-first for the small shell assets; network-first for ticket data pages
// so freshly fetched tickets are always shown when online.
self.addEventListener("fetch", function (event) {
  var request = event.request;

  if (request.method !== "GET") {
    return;
  }

  var url = new URL(request.url);

  if (url.pathname.indexOf("/NoxRadius/pages/technician/dashboard.php") !== -1) {
    event.respondWith(
      fetch(request)
        .then(function (response) {
          var copy = response.clone();
          caches.open(CACHE_NAME).then(function (cache) {
            cache.put(request, copy);
          });
          return response;
        })
        .catch(function () {
          return caches.match(request);
        })
    );
    return;
  }

  event.respondWith(
    caches.match(request).then(function (cached) {
      return (
        cached ||
        fetch(request).then(function (response) {
          if (response && response.status === 200 && response.type === "basic") {
            var copy = response.clone();
            caches.open(CACHE_NAME).then(function (cache) {
              cache.put(request, copy);
            });
          }
          return response;
        })
      );
    })
  );
});