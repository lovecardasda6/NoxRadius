(function () {
  "use strict";

  document.addEventListener("DOMContentLoaded", function () {
    var form = document.getElementById("addAccountForm");
    if (!form) return;

    var feedback = document.getElementById("addAccountFeedback");
    var submitBtn = document.getElementById("addAccountSubmitBtn");
    var modalEl = document.getElementById("addAccountModal");
    var input = document.getElementById("account_id_input");

    if (typeof jQuery !== "function") return;
    var $form = $(form);

    modalEl.addEventListener("shown.bs.modal", function () {
      input.focus();
    });

    modalEl.addEventListener("hidden.bs.modal", function () {
      form.reset();
      setFeedback("", "");
      submitBtn.disabled = false;
    });

    $form.off("submit").on("submit", function onAddAccountSubmit(e) {
      e.preventDefault();

      var value = String(input.value || "").trim();
      if (value === "") {
        setFeedback("Please enter your Account ID number.", "text-danger");
        input.focus();
        return;
      }

      submitBtn.disabled = true;
      setFeedback("Adding account...", "text-muted-c");

      $.ajax({
        url: window.NX_PORTAL_ADD_ACCOUNT_URL,
        method: "POST",
        data: { account_id: value, csrf_token: window.NX_CSRF },
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            setFeedback(res.message || "Account added.", "text-success");
            setTimeout(function () {
              window.location.reload();
            }, 700);
          } else {
            setFeedback((res && res.message) || "Unable to add the account.", "text-danger");
            submitBtn.disabled = false;
          }
        })
        .fail(function (xhr) {
          var msg = "Unable to add the account right now.";
          if (xhr.responseJSON && xhr.responseJSON.message) {
            msg = xhr.responseJSON.message;
          }
          if (xhr.status === 401) {
            setTimeout(function () {
              window.location.href = window.NX_PORTAL_LOGIN_URL;
            }, 900);
          }
          setFeedback(msg, "text-danger");
          submitBtn.disabled = false;
        });
    });

    function setFeedback(text, cls) {
      feedback.className = "form-text mt-2 " + cls;
      feedback.textContent = text;
    }
  });
})();
