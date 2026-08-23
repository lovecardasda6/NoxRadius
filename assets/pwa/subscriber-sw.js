"use strict";

// Subscriber portal service worker.
// All URLs are RELATIVE to this file (/assets/pwa/) so the worker works
// whether the app is deployed at a domain root or a subfolder.
var CACHE_NAME = "noxradius-subscriber-v1";

var PRECACHE_URLS = [
  "./icon-192.png",
  "./icon-512.png",
  "../css/auth.css",
  "../css/dashboard.css",
  "../js/main.js",
  "../js/dashboard.js",
  "../js/subscriber-portal.js",
  "../js/subscriber-pwa.js"
];

self.addEventListener("install", function (event) {
  event.waitUntil(
    caches.open(CACHE_NAME).then(function (cache) {
      return Promise.all(
        PRECACHE_URLS.map(function (url) {
          return cache.add(url).catch(function () {
            // Skip assets that fail to fetch so one bad request
            // does not fail the whole install.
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
            return key.indexOf("noxradius-subscriber-") === 0 && key !== CACHE_NAME;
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

// Network-first for subscriber portal pages (billing data must be fresh when
// online, last-seen copy shown offline); cache-first for the static shell.
self.addEventListener("fetch", function (event) {
  var request = event.request;

  if (request.method !== "GET") {
    return;
  }

  var url = new URL(request.url);

  if (
    request.mode === "navigate" ||
    url.pathname.indexOf("/pages/subscriber-portal/") !== -1
  ) {
    event.respondWith(
      fetch(request)
        .then(function (response) {
          if (response && response.status === 200 && response.type === "basic") {
            var copy = response.clone();
            caches.open(CACHE_NAME).then(function (cache) {
              cache.put(request, copy);
            });
          }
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
