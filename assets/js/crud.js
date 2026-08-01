(function (global) {
  "use strict";

  var CRUD = {};

  CRUD.initTable = function (selector) {
    if (typeof $.fn.DataTable === "undefined") return null;

    return $(selector).DataTable({
      pageLength: 10,
      lengthChange: true,
      order: [[1, "asc"]],
      language: {
        search: "Search:",
        info: "Showing _START_ to _END_ of _TOTAL_ records",
        infoEmpty: "Showing 0 to 0 of 0 records",
        infoFiltered: "(filtered from _MAX_ total records)"
      },
      columnDefs: [{ orderable: false, targets: [0] }],
      drawCallback: function () {
        var api = this.api();
        api.column(0, { order: "index" })
          .nodes()
          .each(function (cell, i) {
            cell.innerHTML = api.page.info().start + i + 1;
          });
      }
    });
  };

  CRUD.toast = function (icon, title) {
    if (typeof Swal === "undefined") return;
    Swal.fire({ icon: icon, title: title, toast: true, position: "top-end", timer: 2500, showConfirmButton: false, timerProgressBar: true });
  };

  CRUD.confirm = function (message, callback) {
    if (typeof Swal === "undefined") return callback(false);
    Swal.fire({
      title: "Are you sure?",
      text: message,
      icon: "warning",
      showCancelButton: true,
      confirmButtonColor: "#dc2626",
      cancelButtonColor: "#6b7280",
      confirmButtonText: "Yes, delete"
    }).then(function (result) {
      callback(result.isConfirmed);
    });
  };

  function crudPost(url, data, successMsg, errorMsg) {
    $.ajax({
      url: url,
      method: "POST",
      data: data,
      dataType: "json"
    })
      .done(function (res) {
        if (res && res.success) {
          CRUD.toast("success", successMsg);
          setTimeout(function () { location.reload(); }, 700);
        } else {
          CRUD.toast("error", (res && res.message) || errorMsg);
        }
      })
      .fail(function () {
        CRUD.toast("error", errorMsg);
      });
  }

  CRUD.initBranches = function () {
    CRUD.initTable("#branchesTable");

    var branchData = {};

    $(".btn-edit").off("click").on("click", function () {
      var id = $(this).data("id");
      var row = $(this).closest("tr");
      var cells = row.find("td");

      branchData = {
        id: id,
        code: $.trim(cells.eq(1).text()),
        name: $.trim(cells.eq(2).text()),
        address: $.trim(cells.eq(3).text()),
        city: $.trim(cells.eq(4).text()),
        status: $.trim(cells.eq(5).text().toLowerCase())
      };

      $("#branchModalTitle").text("Edit Branch");
      $("#branchId").val(branchData.id);
      $("#code").val(branchData.code);
      $("#name").val(branchData.name);
      $("#address").val(branchData.address);
      $("#city").val(branchData.city);
      $("#status").val(branchData.status);
      $("#branchModal").modal("show");
    });

    $("#addBranchBtn").off("click").on("click", function () {
      $("#branchModalTitle").text("Add Branch");
      $("#branchForm")[0].reset();
      $("#branchId").val("");
      $("#status").val("active");
    });

    $("#branchForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var data = $(this).serialize();
      crudPost("../../ajax/branches/save.php", data, "Branch saved!", "Failed to save branch.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirm("Delete branch \"" + name + "\"?", function (ok) {
        if (!ok) return;
        crudPost("../../ajax/branches/delete.php", { id: id, csrf_token: global.NX_CSRF }, "Branch deleted!", "Failed to delete branch.");
      });
    });
  };

  CRUD.initEmployees = function () {
    CRUD.initTable("#employeesTable");

    $(".btn-edit").off("click").on("click", function () {
      var id = $(this).data("id");
      var row = $(this).closest("tr");
      var cells = row.find("td");

      var name = $.trim(cells.eq(1).text()).split(" ");
      var firstName = name[0] || "";
      var lastName = name.slice(1).join(" ");
      var branchName = $.trim(cells.eq(5).text());
      var branchId = "";

      if (branchName && branchName !== "Unassigned" && global.NX_BRANCHES) {
        global.NX_BRANCHES.forEach(function (b) {
          if (b.name === branchName) branchId = b.id;
        });
      }

      $("#employeeModalTitle").text("Edit Employee");
      $("#employeeId").val(id);
      $("#first_name").val(firstName);
      $("#last_name").val(lastName);
      $("#email").val($.trim(cells.eq(2).text()));
      $("#phone").val($.trim(cells.eq(3).text()));
      $("#position").val($.trim(cells.eq(4).text()));
      $("#branch_id").val(branchId);
      $("#status").val($.trim(cells.eq(6).text().toLowerCase()));
      $("#employeeModal").modal("show");
    });

    $("#addEmployeeBtn").off("click").on("click", function () {
      $("#employeeModalTitle").text("Add Employee");
      $("#employeeForm")[0].reset();
      $("#employeeId").val("");
      $("#status").val("active");
    });

    $("#employeeForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var data = $(this).serialize();
      crudPost("../../ajax/employees/save.php", data, "Employee saved!", "Failed to save employee.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirm("Delete employee \"" + name + "\"?", function (ok) {
        if (!ok) return;
        crudPost("../../ajax/employees/delete.php", { id: id, csrf_token: global.NX_CSRF }, "Employee deleted!", "Failed to delete employee.");
      });
    });
  };

  CRUD.initAudit = function () {
    CRUD.initTable("#auditTable");

    $(".btn-view").off("click").on("click", function () {
      var prev = $(this).data("prev") || "— no previous record —";
      var next = $(this).data("new") || "— no new record —";

      try {
        var parsed = JSON.parse(prev);
        prev = JSON.stringify(parsed, null, 2);
      } catch (e) { /* keep raw */ }

      try {
        var parsedNew = JSON.parse(next);
        next = JSON.stringify(parsedNew, null, 2);
      } catch (e) { /* keep raw */ }

      $("#prevRecord").text(prev);
      $("#newRecord").text(next);
      $("#recordModal").modal("show");
    });
  };

  global.initCrud = function (module) {
    $(function () {
      if (typeof CRUD["init" + module[0].toUpperCase() + module.slice(1)] === "function") {
        CRUD["init" + module[0].toUpperCase() + module.slice(1)]();
      }
    });
  };
})(window);
