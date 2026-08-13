(function () {
  "use strict";

  // Register the technician portal service worker so the field leader app is
  // usable offline / installable as a PWA.
  if ("serviceWorker" in navigator) {
    window.addEventListener("load", function () {
      navigator.serviceWorker
        .register("../../assets/pwa/sw.js")
        .then(function () {
          // registration ok
        })
        .catch(function () {
          // offline environments degrade gracefully to a normal page
        });
    });
  }
})();