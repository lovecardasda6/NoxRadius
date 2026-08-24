(function () {
  "use strict";

  // Subscriber portal PWA: service worker registration + install prompt.

  if ("serviceWorker" in navigator) {
    window.addEventListener("load", function () {
      navigator.serviceWorker
        .register("../../assets/pwa/subscriber-sw.js")
        .then(function () {
          // registration ok
        })
        .catch(function () {
          // offline environments degrade gracefully to a normal page
        });
    });
  }

  window.addEventListener("beforeinstallprompt", function (e) {
    e.preventDefault();
    var deferredPrompt = e;
    var btn = document.getElementById("installAppBtn");
    if (!btn) return;
    btn.classList.remove("d-none");
    btn.addEventListener("click", function () {
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(function () {
        deferredPrompt = null;
        btn.classList.add("d-none");
      });
    });
  });
})();
