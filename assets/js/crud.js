(function (global) {
  "use strict";

  var CRUD = {};

  CRUD.escHtml = function (str) {
    if (str === null || str === undefined) return "";
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;");
  };

  CRUD.initTable = function (selector, extraOptions) {
    if (typeof $.fn.DataTable === "undefined") return null;

    var defaults = {
      pageLength: 10,
      lengthChange: true,
      order: [[1, "asc"]],
      language: {
        search: "Search:",
        info: "Showing _START_ to _END_ of _TOTAL_ records",
        infoEmpty: "Showing 0 to 0 of 0 records",
        infoFiltered: "(filtered from _MAX_ total records)",
        zeroRecords: "No records found."
      },
      columnDefs: [{ orderable: false, targets: [0] }],
      drawCallback: function () {
        var api = this.api();
        if (api.rows({ filter: "applied" }).count() === 0) return;
        api.column(0, { order: "index" })
          .nodes()
          .each(function (cell, i) {
            cell.innerHTML = api.page.info().start + i + 1;
          });
      }
    };

    return $(selector).DataTable($.extend(true, {}, defaults, extraOptions || {}));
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

  CRUD.confirmDelete = function (message, callback) {
    if (typeof Swal === "undefined") return callback(false);
    Swal.fire({
      title: "Are you sure?",
      text: message,
      icon: "warning",
      input: "text",
      inputPlaceholder: "Reason (optional)",
      inputAttributes: { maxlength: 255 },
      showCancelButton: true,
      confirmButtonColor: "#dc2626",
      cancelButtonColor: "#6b7280",
      confirmButtonText: "Yes, delete"
    }).then(function (result) {
      if (!result.isConfirmed) return callback(false);
      callback(true, result.value || "");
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
      CRUD.confirmDelete("Delete branch \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/branches/delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Branch deleted!", "Failed to delete branch.");
      });
    });
  };

  CRUD.initTeams = function () {
    CRUD.initTable("#teamsTable");

    $(".btn-edit").off("click").on("click", function () {
      var $btn = $(this);
      $("#teamModalTitle").text("Edit Team");
      $("#teamId").val($btn.data("id"));
      $("#name").val($btn.data("name"));
      $("#description").val($btn.data("description"));
      $("#branch_id").val($btn.data("branch-id") || "");
      $("#username").val($btn.data("username"));
      $("#password").val("");
      $("#passwordHelp").text("Leave blank to keep the current password.");
      $("#latitude").val($btn.data("latitude"));
      $("#longitude").val($btn.data("longitude"));
      $("#status").val($btn.data("status") === 0 ? "0" : "1");
      $(".gps-field").show();
      $("#teamModal").modal("show");
    });

    $("#addTeamBtn").off("click").on("click", function () {
      $("#teamModalTitle").text("Add Team");
      $("#teamForm")[0].reset();
      $("#teamId").val("");
      $("#passwordHelp").text("Required when creating a new team.");
      $("#status").val("1");
      $(".gps-field").hide();
    });

    $("#teamForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var data = $(this).serialize();
      crudPost("../../ajax/teams/save.php", data, "Team saved!", "Failed to save team.");
    });

    $(".btn-toggle").off("click").on("click", function () {
      var $btn = $(this);
      var id = $btn.data("id");
      var name = $btn.data("name");
      var active = parseInt($btn.data("active"), 10) === 1;
      var action = active ? "disable" : "enable";
      if (typeof Swal === "undefined") return;
      Swal.fire({
        title: "Are you sure?",
        text: "Do you want to " + action + " team \"" + name + "\"?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: active ? "#dc2626" : "#16a34a",
        cancelButtonColor: "#6b7280",
        confirmButtonText: "Yes, " + action
      }).then(function (result) {
        if (!result.isConfirmed) return;
        crudPost("../../ajax/teams/toggle.php", { id: id, csrf_token: global.NX_CSRF }, "Team " + action + "d!", "Failed to " + action + " team.");
      });
    });
  };

  CRUD.initUsers = function () {
    CRUD.initTable("#usersTable");

    var branchSelect = $("#branch_id");
    var employeeIdInput = $("#employee_id");
    var searchTimer = null;

    function setEmployee(id, name, branchId) {
      employeeIdInput.val(id ? String(id) : "");
      if (id) {
        $("#full_name").val(name || "").prop("readonly", true);
        if (branchId) {
          branchSelect.val(String(branchId));
          branchSelect.prop("disabled", true);
          $("#branchHelp").text("Branch is set from the linked employee.");
        } else {
          branchSelect.prop("disabled", false);
          $("#branchHelp").text("Required. Auto-filled when linked to an employee.");
        }
      } else {
        $("#full_name").val("").prop("readonly", false);
        branchSelect.prop("disabled", false);
        $("#branchHelp").text("Required. Auto-filled when linked to an employee.");
      }
    }

    function loadEmployees(term) {
      $.getJSON("../../ajax/users/employee_search.php", {
        term: term,
        current_user_id: $("#userId").val() || 0
      }, function (data) {
        var tbody = $("#employeePickerTable tbody").empty();
        if (!data || !data.length) {
          tbody.append('<tr><td colspan="5" class="text-center text-muted-c py-4">No employees found.</td></tr>');
          return;
        }
        data.forEach(function (emp, i) {
          var name = CRUD.escHtml((emp.first_name || "") + " " + (emp.last_name || ""));
          var position = CRUD.escHtml(emp.position || "—");
          var branch = CRUD.escHtml(emp.branch_name || "Unassigned");
          var hasUser = parseInt(emp.user_id, 10) > 0;
          var row = $("<tr>")
            .append($("<td>").text(i + 1))
            .append($("<td>").addClass("fw-semibold").html(name))
            .append($("<td>").text(position))
            .append($("<td>").text(branch));
          if (hasUser) {
            row.append($("<td>").html('<span class="badge bg-secondary">Assigned</span>'));
          } else {
            var btn = $("<button>")
              .addClass("btn btn-sm btn-primary btn-select-employee")
              .attr("data-id", emp.id)
              .attr("data-name", (emp.first_name || "") + " " + (emp.last_name || ""))
              .attr("data-branch-id", emp.branch_id || "")
              .html('<i class="bi bi-check-lg"></i> Select');
            row.append($("<td>").append(btn));
          }
          tbody.append(row);
        });
      });
    }

    $("#connectEmployeeBtn").off("click").on("click", function () {
      $("#employeePickerModal").modal("show");
      $("#employeeSearchInput").val("");
      loadEmployees("");
    });

    $("#employeeSearchInput").off("input").on("input", function () {
      var term = $(this).val();
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        loadEmployees(term);
      }, 250);
    });

    $(document).off("click", ".btn-select-employee").on("click", ".btn-select-employee", function () {
      var btn = $(this);
      setEmployee(btn.data("id"), btn.data("name"), btn.data("branch-id"));
      $("#employeePickerModal").modal("hide");
      CRUD.toast("success", "Employee linked.");
    });

    $("#clearEmployeeBtn").off("click").on("click", function () {
      setEmployee("", "", "");
    });

    $(".btn-edit").off("click").on("click", function () {
      var btn = $(this);

      $("#userModalTitle").text("Edit User");
      $("#userId").val(btn.data("id"));
      $("#username").val(btn.data("username"));
      $("#role").val(btn.data("role"));
      $("#is_active").val(String(btn.data("active")) === "1" ? "1" : "0");
      $("#password").val("");
      $("#passwordHelp").text("Leave blank to keep the current password. Minimum 8 characters.");
      if (btn.data("employee-id")) {
        setEmployee(btn.data("employee-id"), btn.data("employee-name"), btn.data("employee-branch-id") || btn.data("branch-id"));
      } else {
        setEmployee("", "", "");
        $("#full_name").val(btn.data("full-name") || "");
        branchSelect.val(btn.data("branch-id") || "");
        $("#full_name").prop("readonly", false);
      }
      $("#userModal").modal("show");
    });

    $("#addUserBtn").off("click").on("click", function () {
      $("#userModalTitle").text("Add User");
      $("#userForm")[0].reset();
      $("#userId").val("");
      $("#role").val("staff");
      $("#is_active").val("1");
      $("#passwordHelp").text("Required when adding a user. Minimum 8 characters.");
      setEmployee("", "", "");
    });

    $("#userForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      if (!employeeIdInput.val() && !branchSelect.val()) {
        CRUD.toast("error", "A branch is required. Select a branch or link the user to an employee.");
        return;
      }
      branchSelect.prop("disabled", false);
      var data = $(this).serialize();
      crudPost("../../ajax/users/save.php", data, "User saved!", "Failed to save user.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete user \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/users/delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "User deleted!", "Failed to delete user.");
      });
    });
  };

  CRUD.initRoles = function () {
    CRUD.initTable("#rolesTable");

    function clearPermChecks() {
      $("#permGrid .perm-check").prop("checked", false);
    }

    function setPermChecks(perms) {
      clearPermChecks();
      if (!perms || perms.indexOf("*") !== -1) return;
      $.each(perms, function (i, p) {
        $("#permGrid input.perm-check[value='" + p + "']").prop("checked", true);
      });
    }

    $(".btn-edit").off("click").on("click", function () {
      var id = $(this).data("id");
      var row = $(this).closest("tr");
      var cells = row.find("td");
      var isSystem = String(global.NX_ROLE_SYSTEM[id]) === "1" || global.NX_ROLE_SYSTEM[id] === 1;

      $("#roleModalTitle").text("Edit Role");
      $("#roleId").val(id);
      $("#role_name").val($.trim(cells.eq(1).text()));
      $("#description").val($.trim(cells.eq(2).text()));
      $("#is_active").val($.trim(cells.eq(5).text().toLowerCase()) === "active" ? "1" : "0");

      var isAdmin = $.trim(cells.eq(1).text()) === "admin";
      $("#role_name").prop("disabled", isSystem);
      $("#permGrid .perm-check").prop("disabled", isAdmin);
      $("#permLockedNote").text(isAdmin ? "Full access is locked for the system admin role." : (isSystem ? "This is a system role." : ""));

      setPermChecks(global.NX_ROLE_PERMS[id] || []);
      $("#roleModal").modal("show");
    });

    $("#addRoleBtn").off("click").on("click", function () {
      $("#roleModalTitle").text("Add Role");
      $("#roleForm")[0].reset();
      $("#roleId").val("");
      $("#role_name").prop("disabled", false);
      $("#permGrid .perm-check").prop("disabled", false);
      $("#is_active").val("1");
      $("#permLockedNote").text("");
      clearPermChecks();
    });

    $("#roleForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      $("#role_name").prop("disabled", false);
      $("#permGrid .perm-check").prop("disabled", false);
      var data = $(this).serialize();
      crudPost("../../ajax/roles/save.php", data, "Role saved!", "Failed to save role.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete role \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/roles/delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Role deleted!", "Failed to delete role.");
      });
    });
  };

  CRUD.initEmployees = function () {
    CRUD.initTable("#employeesTable");

    function setAccountVisibility(show) {
      $("#has_account").prop("checked", !!show);
      $("#accountFields").toggle(!!show);
      $("#password").prop("required", !!show);
      $("#passwordHelp").text(show ? "Min 8 characters. Leave blank on edit to keep the current password." : "No login account will be created.");
    }

    $("#has_account").off("change").on("change", function () {
      setAccountVisibility($(this).is(":checked"));
    });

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

      var hasAccount = $(this).data("has-account") === "1" || $(this).data("has-account") === 1;

      $("#employeeModalTitle").text("Edit Employee");
      $("#employeeId").val(id);
      $("#first_name").val(firstName);
      $("#last_name").val(lastName);
      $("#email").val($.trim(cells.eq(2).text()));
      $("#phone").val($.trim(cells.eq(3).text()));
      $("#position").val($.trim(cells.eq(4).text()));
      $("#branch_id").val(branchId);
      $("#status").val($.trim(cells.eq(7).text().toLowerCase()));
      $("#username").val($(this).data("username") || "");
      $("#role").val($(this).data("role") || (global.NX_ROLES && global.NX_ROLES[0]));
      $("#password").val("");
      $("#passwordHelp").text("Leave blank to keep the current password.");
      setAccountVisibility(hasAccount);
      $("#employeeModal").modal("show");
    });

    $("#addEmployeeBtn").off("click").on("click", function () {
      $("#employeeModalTitle").text("Add Employee");
      $("#employeeForm")[0].reset();
      $("#employeeId").val("");
      $("#status").val("active");
      $("#role").val((global.NX_ROLES && global.NX_ROLES[0]) || "");
      setAccountVisibility(true);
    });

    $("#employeeForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var data = $(this).serialize();
      crudPost("../../ajax/employees/save.php", data, "Employee saved!", "Failed to save employee.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete employee \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/employees/delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Employee deleted!", "Failed to delete employee.");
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

  CRUD.initNodes = function () {
    CRUD.initTable("#nodesTable");
    CRUD.initTable("#unconfirmedTable");

    var parentSearchEl = $("#parent_search");
    var parentDatalist = $("#parentDatalist");
    var parentIdInput = $("#parent_id");
    var parentCurrent = $("#parentCurrent");
    var clearParent = $("#clearParent");
    var searchTimer = null;
    var parentMap = {};

    function setParent(id, name) {
      parentIdInput.val(id ? String(id) : "");
      parentSearchEl.val(name || "");
      if (id) {
        parentCurrent.html('<i class="bi bi-link-45deg"></i> Parent: <strong>' + CRUD.escHtml(name) + '</strong> <a href="javascript:void(0)" id="clearParent">Clear</a>');
        parentSearchEl.addClass("is-valid");
      } else {
        parentCurrent.html("No parent selected. <a href=\"javascript:void(0)\" id=\"clearParent\" class=\"d-none\">Clear</a>");
        parentSearchEl.removeClass("is-valid");
      }
      bindClearParent();
    }

    function bindClearParent() {
      $("#clearParent").off("click").on("click", function () {
        setParent("", "");
      });
    }

    function resolveParent(term) {
      var key = term.toLowerCase().trim();
      var match = parentMap[key];
      if (match) {
        setParent(String(match.id), match.name);
      } else {
        parentIdInput.val("");
        parentSearchEl.removeClass("is-valid");
      }
    }

    function parentSearch(term) {
      $.getJSON("../../ajax/networks/search_nodes.php", { term: term }, function (data) {
        parentMap = {};
        parentDatalist.empty();
        (data || []).forEach(function (item) {
          parentMap[item.name.toLowerCase()] = item;
          $('<option value="' + CRUD.escHtml(item.name) + '">' + CRUD.escHtml(item.type) + (parseInt(item.is_active, 10) === 1 ? "" : " (inactive)") + "</option>").appendTo(parentDatalist);
        });
      });
    }

    parentSearchEl.off("input").on("input", function () {
      var term = $(this).val();
      clearTimeout(searchTimer);
      if (term === "") {
        parentIdInput.val("");
        parentSearchEl.removeClass("is-valid");
        return;
      }
      searchTimer = setTimeout(function () {
        parentSearch(term);
      }, 300);
    });

    parentSearchEl.off("change").on("change", function () {
      resolveParent($(this).val());
    });

    function syncColorHex() {
      var color = $("#line_color").val() || "#2563eb";
      $("#line_color_hex").val(color);
    }

    $("#line_color").off("input").on("input", syncColorHex);
    $("#line_color_hex").off("input").on("input", function () {
      var val = $(this).val();
      if (/^#[0-9a-fA-F]{6}$/.test(val)) {
        $("#line_color").val(val);
      }
    });

    $("#btnAutoLocate").off("click").on("click", function () {
      if (!navigator.geolocation) {
        CRUD.toast("error", "Geolocation is not supported by this browser.");
        return;
      }
      navigator.geolocation.getCurrentPosition(
        function (pos) {
          $("#latitude").val(pos.coords.latitude.toFixed(7));
          $("#longitude").val(pos.coords.longitude.toFixed(7));
          CRUD.toast("success", "Coordinates set.");
        },
        function () {
          CRUD.toast("error", "Unable to get your location. Check browser permissions.");
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    });

    $(".btn-edit").off("click").on("click", function () {
      var row = $(this).closest("tr");

      $("#nodeModalTitle").text("Edit Node");
      $("#nodeId").val(row.data("id"));
      $("#name").val(row.data("name"));
      $("#type").val(row.data("type"));
      if (!$("#type").val()) {
        var wantedType = String(row.data("type") || "").trim().toLowerCase();
        $("#type option").each(function () {
          if (String($(this).val()).trim().toLowerCase() === wantedType) $("#type").val($(this).val());
        });
      }
      setParent(row.data("parent-id"), row.data("parent-name"));
      $("#ports").val(row.data("ports") !== "" ? row.data("ports") : "");
      $("#in_reading").val(row.data("in-reading") !== "" ? row.data("in-reading") : "");
      $("#out_reading").val(row.data("out-reading") !== "" ? row.data("out-reading") : "");
      $("#port_reading").val(row.data("port-reading") !== "" ? row.data("port-reading") : "");
      $("#latitude").val(row.data("lat"));
      $("#longitude").val(row.data("lng"));
      $("#coverage_m").val(row.data("coverage") !== "" ? row.data("coverage") : "");
      $("#line_color").val(row.data("color") || "#2563eb");
      $("#line_color_hex").val(row.data("color") || "#2563eb");
      $("#zone_id").val(row.data("zone-id") !== "" ? row.data("zone-id") : "");
      $("#note").val(row.data("note"));
      $("#is_active").prop("checked", parseInt(row.data("active"), 10) === 1);
      if (typeof syncZoneField === "function") { syncZoneField(); }
      window.__nodeImages = [];
      window.__nodeDeletedImageIds = [];
      renderNodeImagePreviews();
      $.getJSON("../../ajax/networks/node_images.php", { node_id: row.data("id") }, function (imgs) {
        (imgs || []).forEach(function (img) {
          window.__nodeImages.push({ data: img.image_data, name: img.file_name, existing_id: img.id });
          renderNodeImagePreviews();
        });
      });
      $("#nodeModal").modal("show");
    });

    $("#addNodeBtn").off("click").on("click", function () {
      $("#nodeModalTitle").text("Add Node");
      $("#nodeForm")[0].reset();
      $("#nodeId").val("");
      $("#line_color").val("#2563eb");
      $("#line_color_hex").val("#2563eb");
      $("#zone_id").val("");
      $("#is_active").prop("checked", true);
      setParent("", "");
      window.__nodeImages = [];
      window.__nodeDeletedImageIds = [];
      renderNodeImagePreviews();
      if (typeof syncZoneField === "function") { syncZoneField(); }
    });

    window.__nodeImages = [];
    window.__nodeDeletedImageIds = [];

    function renderNodeImagePreviews() {
      var row = document.getElementById("nodeImagePreview");
      if (!row) return;
      row.innerHTML = "";
      window.__nodeImages.forEach(function (img, i) {
        var wrap = document.createElement("div");
        wrap.style.position = "relative";
        wrap.className = "d-inline-block";
        var el = document.createElement("img");
        el.src = img.data;
        el.width = 72; el.height = 72;
        el.className = "border rounded object-fit-cover";
        var rm = document.createElement("button");
        rm.type = "button";
        rm.className = "btn btn-sm btn-danger";
        rm.style.cssText = "position:absolute;top:-6px;right:-6px;border-radius:50%;line-height:1;";
        rm.innerHTML = '<i class="bi bi-x"></i>';
        rm.setAttribute("data-index", String(i));
        wrap.appendChild(el);
        wrap.appendChild(rm);
        row.appendChild(wrap);
      });
    }

    var nodeImgInput = document.getElementById("nodeImageInput");
    if (nodeImgInput) {
      nodeImgInput.addEventListener("change", function () {
        var files = Array.prototype.slice.call(nodeImgInput.files || []);
        var remaining = 5 - window.__nodeImages.length;
        if (files.length > remaining) {
          CRUD.toast("error", "Maximum 5 images allowed.");
          files = files.slice(0, remaining);
        }
        files.forEach(function (file) {
          if (!/^image\//.test(file.type)) return;
          var reader = new FileReader();
          reader.onload = function () {
            if (window.__nodeImages.length >= 5) return;
            window.__nodeImages.push({ data: reader.result, name: file.name });
            renderNodeImagePreviews();
          };
          reader.readAsDataURL(file);
        });
        nodeImgInput.value = "";
      });
    }
    $(document).off("click", "#nodeImagePreview .btn-danger").on("click", "#nodeImagePreview .btn-danger", function () {
      var idx = parseInt($(this).attr("data-index"), 10);
      var removed = window.__nodeImages.splice(idx, 1)[0];
      if (removed && removed.existing_id) {
        window.__nodeDeletedImageIds.push(removed.existing_id);
      }
      renderNodeImagePreviews();
    });

    $("#nodeForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var fd = new FormData(this);
      fd.append("csrf_token", window.NX_CSRF);
      if (window.__nodeImages && window.__nodeImages.length) {
        window.__nodeImages.forEach(function (img) {
          fd.append("node_images[]", img.data);
        });
      }
      if (window.__nodeDeletedImageIds && window.__nodeDeletedImageIds.length) {
        window.__nodeDeletedImageIds.forEach(function (did) {
          fd.append("deleted_image_ids[]", did);
        });
      }
      $.ajax({
        url: "../../ajax/networks/save.php",
        method: "POST",
        data: fd,
        processData: false,
        contentType: false,
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", "Node saved!");
            setTimeout(function () { location.reload(); }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to save node.");
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to save node.");
        });
    });

    $(".btn-approve-node").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      if (typeof Swal === "undefined") {
        crudPost("../../ajax/networks/node_approve.php", { id: id, csrf_token: global.NX_CSRF }, "Node approved!", "Failed to approve node.");
        return;
      }
      Swal.fire({
        title: "Approve node?",
        text: "Approve \"" + name + "\"? It will move to the Nodes list.",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#2563eb",
        cancelButtonColor: "#6b7280",
        confirmButtonText: "Yes, approve"
      }).then(function (result) {
        if (!result.isConfirmed) return;
        crudPost("../../ajax/networks/node_approve.php", { id: id, csrf_token: global.NX_CSRF }, "Node approved!", "Failed to approve node.");
      });
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete node \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/networks/delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Node deleted!", "Failed to delete node.");
      });
    });
  };

  CRUD.initNas = function () {
    CRUD.initTable("#nasTable");

    $("#toggleSecret").off("click").on("click", function () {
      var input = $("#secret");
      var icon = $(this).find("i");
      if (input.attr("type") === "password") {
        input.attr("type", "text");
        icon.removeClass("bi-eye").addClass("bi-eye-slash");
      } else {
        input.attr("type", "password");
        icon.removeClass("bi-eye-slash").addClass("bi-eye");
      }
    });

    $("#toggleLoginPassword").off("click").on("click", function () {
      var input = $("#login_password");
      var icon = $(this).find("i");
      if (input.attr("type") === "password") {
        input.attr("type", "text");
        icon.removeClass("bi-eye").addClass("bi-eye-slash");
      } else {
        input.attr("type", "password");
        icon.removeClass("bi-eye-slash").addClass("bi-eye");
      }
    });

    $(".btn-edit").off("click").on("click", function () {
      var row = $(this).closest("tr");

      $("#nasModalTitle").text("Edit NAS");
      $("#nasId").val(row.data("id"));
      $("#nasname").val(row.data("nasname"));
      $("#shortname").val(row.data("shortname"));
      $("#type").val(row.data("type") || "other");
      $("#ports").val(row.data("ports") !== "" ? row.data("ports") : "");
      $("#secret").val(row.data("secret"));
      $("#server").val(row.data("server"));
      $("#community").val(row.data("community"));
      $("#login_protocol").val(row.data("login-protocol") || "");
      $("#login_username").val(row.data("login-username"));
      $("#login_password").val(row.data("login-password"));
      $("#description").val(row.data("description"));
      $("#nasModal").modal("show");
    });

    $("#addNasBtn").off("click").on("click", function () {
      $("#nasModalTitle").text("Add NAS");
      $("#nasForm")[0].reset();
      $("#nasId").val("");
      $("#type").val("other");
    });

    $("#nasForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var data = $(this).serialize();
      crudPost("../../ajax/networks/save_nas.php", data, "NAS saved!", "Failed to save NAS.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete NAS \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/networks/delete_nas.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "NAS deleted!", "Failed to delete NAS.");
      });
    });
  };

  CRUD.initNasProfiles = function () {
    CRUD.initTable("#nasPppProfilesTable");

    $("#addPppProfileBtn").off("click").on("click", function () {
      $("#pppProfileModalTitle").text("Add PPP Profile");
      $("#pppProfileForm")[0].reset();
      $("#pppProfileId").val("");
      $("#pppProfileModal").modal("show");
    });

    $(".btn-edit").off("click").on("click", function () {
      var row = $(this).closest("tr");

      $("#pppProfileModalTitle").text("Edit PPP Profile");
      $("#pppProfileId").val(row.data("id"));
      $("#ppp_name").val(row.data("name"));
      $("#pppProfileModal").modal("show");
    });

    $("#pppProfileForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var data = $(this).serialize();
      crudPost("../../ajax/networks/ppp_profile_save.php", data, "PPP profile saved!", "Failed to save PPP profile.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete PPP profile \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/networks/ppp_profile_delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "PPP profile deleted!", "Failed to delete PPP profile.");
      });
    });
  };

  CRUD.initSmsGateway = function () {
    CRUD.initTable("#smsLogTable");
    CRUD.initTable("#smsTemplateTable");

    var sendBtn = $("#smsSendSubmitBtn");
    var configBtn = $("#smsConfigSaveBtn");

    $("#toggleAuthToken").off("click").on("click", function () {
      var input = $("#auth_token");
      var icon = $(this).find("i");
      if (input.attr("type") === "password") {
        input.attr("type", "text");
        icon.removeClass("bi-eye").addClass("bi-eye-slash");
      } else {
        input.attr("type", "password");
        icon.removeClass("bi-eye-slash").addClass("bi-eye");
      }
    });

    $("#message").off("input").on("input", function () {
      var len = $(this).val().length;
      $("#messageCount").text(len + " / 160");
      $("#messageCount").toggleClass("text-danger", len > 160);
    });

    function countRecipients(value) {
      var text = String(value || "").replace(/,|;/g, "\n");
      var parts = text.split(/\r\n|\r|\n/);
      var n = 0;
      for (var i = 0; i < parts.length; i++) {
        if (parts[i].trim() !== "") n++;
      }
      return n;
    }

    $("#recipients").off("input").on("input", function () {
      var n = countRecipients($(this).val());
      $("#recipientsCount").text(n + (n === 1 ? " recipient" : " recipients"));
    });

    $("#templateSelect").off("change").on("change", function () {
      var body = $("#templateSelect option:selected").data("body") || "";
      $("#message").val(body).trigger("input");
    });

    $(".btn-use-template").off("click").on("click", function () {
      $("#message").val($(this).data("body") || "").trigger("input");
      CRUD.toast("success", "Template loaded.");
    });

    $("#template_body").off("input").on("input", function () {
      var len = $(this).val().length;
      $("#templateBodyCount").text(len + " / 160");
      $("#templateBodyCount").toggleClass("text-danger", len > 160);
    });

    $("#addTemplateBtn").off("click").on("click", function () {
      $("#smsTemplateModalTitle").text("Add Template");
      $("#smsTemplateForm")[0].reset();
      $("#templateId").val("");
      $("#template_active").prop("checked", true);
      $("#templateBodyCount").text("0 / 160").removeClass("text-danger");
    });

    $(".btn-edit").off("click").on("click", function () {
      $("#smsTemplateModalTitle").text("Edit Template");
      $("#templateId").val($(this).data("id"));
      $("#template_name").val($(this).data("name"));
      $("#template_body").val($(this).data("body") || "");
      $("#template_active").prop("checked", parseInt($(this).data("active"), 10) === 1);
      var len = String($(this).data("body") || "").length;
      $("#templateBodyCount").text(len + " / 160").removeClass("text-danger");
      $("#smsTemplateModal").modal("show");
    });

    $("#smsTemplateForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      crudPost("../../ajax/sms-gateway/template_save.php", $(this).serialize(), "Template saved!", "Failed to save template.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete SMS template \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/sms-gateway/template_delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Template deleted!", "Failed to delete template.");
      });
    });

    $("#smsConfigForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      if (configBtn.length) {
        configBtn.prop("disabled", true);
      }
      $.ajax({
        url: "../../ajax/sms-gateway/config_save.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Configuration saved!");
            setTimeout(function () { location.reload(); }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to save configuration.");
            if (configBtn.length) {
              configBtn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to save configuration.");
          if (configBtn.length) {
            configBtn.prop("disabled", false);
          }
        });
    });

    $("#smsSendForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      if (sendBtn.length) {
        sendBtn.prop("disabled", true);
      }
      $.ajax({
        url: "../../ajax/sms-gateway/send.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
      .done(function (res) {
        if (res && res.success) {
          if (res.failed > 0) {
            CRUD.toast("warning", res.message || "Some SMS messages failed.");
          } else {
            CRUD.toast("success", res.message || "SMS sent!");
          }
          setTimeout(function () { location.reload(); }, 900);
        } else {
          CRUD.toast("error", (res && res.message) || "Failed to send SMS.");
          if (sendBtn.length) {
            sendBtn.prop("disabled", false);
          }
        }
      })
        .fail(function () {
          CRUD.toast("error", "Failed to send SMS.");
          if (sendBtn.length) {
            sendBtn.prop("disabled", false);
          }
        });
    });

    $(".btn-view").off("click").on("click", function () {
      $("#smsDetailRecipient").text($(this).data("recipient"));

      var status = $(this).data("status");
      var statusEl = $("#smsDetailStatus");
      statusEl.empty();
      var badge = $('<span class="badge"></span>');
      badge.addClass(status === "sent" ? "bg-success" : "bg-danger").text(status);
      statusEl.append(badge);

      $("#smsDetailMessage").text($(this).data("message") || "— no message —");
      $("#smsDetailResponse").text($(this).data("response") || "— no response —");
      $("#smsDetailError").text($(this).data("error") || "— no error —");
      $("#smsDetailsModal").modal("show");
    });
  };

  CRUD.initEmailGateway = function () {
    CRUD.initTable("#emailLogTable");

    var configBtn = $("#emailConfigSaveBtn");
    var testBtn = $("#sendTestSubmitBtn");

    $("#toggleSmtpPassword").off("click").on("click", function () {
      var input = $("#smtp_password");
      var icon = $(this).find("i");
      if (input.attr("type") === "password") {
        input.attr("type", "text");
        icon.removeClass("bi-eye").addClass("bi-eye-slash");
      } else {
        input.attr("type", "password");
        icon.removeClass("bi-eye-slash").addClass("bi-eye");
      }
    });

    $("#emailConfigForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      if (configBtn.length) {
        configBtn.prop("disabled", true);
      }
      $.ajax({
        url: "../../ajax/email-gateway/config_save.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Configuration saved!");
            setTimeout(function () { location.reload(); }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to save configuration.");
            if (configBtn.length) {
              configBtn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to save configuration.");
          if (configBtn.length) {
            configBtn.prop("disabled", false);
          }
        });
    });

    $("#sendTestForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      if (testBtn.length) {
        testBtn.prop("disabled", true);
      }
      $.ajax({
        url: "../../ajax/email-gateway/send_test.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Test email sent!");
            setTimeout(function () { location.reload(); }, 900);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to send test email.");
            if (testBtn.length) {
              testBtn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to send test email.");
          if (testBtn.length) {
            testBtn.prop("disabled", false);
          }
        });
    });

    $(".btn-view-log").off("click").on("click", function () {
      $("#logDetailRecipient").text($(this).data("recipient"));
      $("#logDetailSubject").text($(this).data("subject") || "—");

      var status = $(this).data("status");
      var statusEl = $("#logDetailStatus");
      statusEl.empty();
      var badge = $('<span class="badge"></span>');
      badge.addClass(status === "sent" ? "bg-success" : "bg-danger").text(status);
      statusEl.append(badge);

      $("#logDetailResponse").text($(this).data("response") || "— no response —");
      $("#logDetailError").text($(this).data("error") || "— no error —");
      $("#emailLogDetailsModal").modal("show");
    });
  };

  CRUD.initCronJobs = function () {
    CRUD.initTable("#cronJobsTable");
    CRUD.initTable("#cronRunsTable");
    CRUD.initTable("#pingTargetsTable");

    $(".btn-run-cron").off("click").on("click", function () {
      var btn = $(this);
      var key = btn.data("key");
      var name = btn.data("name");
      if (btn.prop("disabled")) return;
      btn.prop("disabled", true);

      $.ajax({
        url: "../../ajax/cron-jobs/run.php",
        method: "POST",
        data: { script_key: key, csrf_token: global.NX_CSRF },
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Cron job ran successfully!");
            setTimeout(function () { location.reload(); }, 900);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to run cron job.");
            btn.prop("disabled", false);
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to run cron job.");
          btn.prop("disabled", false);
        });
    });

    $(".btn-run-view").off("click").on("click", function () {
      $("#cronRunScript").text($(this).data("script") || "—");

      var status = $(this).data("status");
      var statusEl = $("#cronRunStatus");
      statusEl.empty();
      var badge = $('<span class="badge"></span>');
      badge.addClass(status === "success" ? "bg-success" : "bg-danger").text(status || "—");
      statusEl.append(badge);

      var duration = $(this).data("duration");
      $("#cronRunDuration").text(duration ? duration + " ms" : "—");
      $("#cronRunOutput").text($(this).data("output") || "— no output —");
      $("#cronRunError").text($(this).data("error") || "— no error —");
      $("#cronRunModal").modal("show");
    });

    $("#addCronJobBtn").off("click").on("click", function () {
      $("#cronJobModalTitle").text("Add Cron Job");
      $("#cronJobForm")[0].reset();
      $("#cronJobId").val("");
      $("#is_active").prop("checked", true);
    });

    $(".btn-edit-cron").off("click").on("click", function () {
      var btn = $(this);
      $("#cronJobModalTitle").text("Edit Cron Job");
      $("#cronJobId").val(btn.data("id"));
      $("#job_name").val(btn.data("name"));
      $("#command").val(btn.data("command"));
      $("#schedule").val(btn.data("schedule"));
      $("#description").val(btn.data("description"));
      $("#is_active").prop("checked", String(btn.data("active")) === "1");
      $("#cronJobModal").modal("show");
    });

    $("#cronJobForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      crudPost("../../ajax/cron-jobs/save.php", $(this).serialize(), "Cron job saved!", "Failed to save cron job.");
    });

    $(".btn-delete-cron").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete cron job \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/cron-jobs/delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Cron job deleted!", "Failed to delete cron job.");
      });
    });

    $("#addPingTargetBtn").off("click").on("click", function () {
      $("#pingTargetModalTitle").text("Add Device");
      $("#pingTargetForm")[0].reset();
      $("#pingTargetId").val("");
      $("#packet_count").val(10);
      $("#interval_seconds").val(20);
      $("#ping_is_active").prop("checked", true);
    });

    $(".btn-edit-ping").off("click").on("click", function () {
      var btn = $(this);
      $("#pingTargetModalTitle").text("Edit Device");
      $("#pingTargetId").val(btn.data("id"));
      $("#ping_name").val(btn.data("name"));
      $("#ping_target").val(btn.data("target"));
      $("#packet_count").val(btn.data("packets"));
      $("#interval_seconds").val(btn.data("interval"));
      $("#timeout_action").val(btn.data("timeout"));
      $("#success_action").val(btn.data("success"));
      $("#ping_is_active").prop("checked", String(btn.data("active")) === "1");
      $("#pingTargetModal").modal("show");
    });

    $("#pingTargetForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var btn = $("#pingTargetSaveBtn");
      if (btn.length) {
        btn.prop("disabled", true);
      }
      $.ajax({
        url: "../../ajax/cron-jobs/ping_save.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Ping target saved!");
            setTimeout(function () { location.reload(); }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to save ping target.");
            if (btn.length) {
              btn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to save ping target.");
          if (btn.length) {
            btn.prop("disabled", false);
          }
        });
    });

    $(".btn-delete-ping").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete ping target \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/cron-jobs/ping_delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Ping target deleted!", "Failed to delete ping target.");
      });
    });

    $(".btn-ping-check").off("click").on("click", function () {
      var btn = $(this);
      var id = btn.data("id");
      var name = btn.data("name");
      if (btn.prop("disabled")) return;
      btn.prop("disabled", true);

      Swal.fire({
        title: "Checking " + name + "...",
        text: "Pinging the device now.",
        allowOutsideClick: false,
        didOpen: function () {
          Swal.showLoading();
        }
      });

      $.ajax({
        url: "../../ajax/cron-jobs/ping_check.php",
        method: "POST",
        data: { id: id, csrf_token: global.NX_CSRF },
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            Swal.close();
            Swal.fire({ icon: "success", title: "Online", text: res.message || "Device is online." });
          } else {
            Swal.close();
            Swal.fire({ icon: "error", title: "Offline", text: (res && res.message) || "Device is offline." });
          }
          setTimeout(function () { location.reload(); }, 1200);
        })
        .fail(function () {
          Swal.close();
          CRUD.toast("error", "Failed to check the device.");
          btn.prop("disabled", false);
        });
    });
  };

  CRUD.initOnuAlert = function () {
    CRUD.initTable("#onuAlertsTable", { language: { emptyTable: "No OLT ONU alerts recorded yet." } });

    $("#onuAlertConfigForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var btn = $("#onuAlertConfigSaveBtn");
      if (btn.length) {
        btn.prop("disabled", true);
      }
      $.ajax({
        url: "../../ajax/cron-jobs/onu_alert_config_save.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Configuration saved!");
            setTimeout(function () { location.reload(); }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to save configuration.");
            if (btn.length) {
              btn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to save configuration.");
          if (btn.length) {
            btn.prop("disabled", false);
          }
        });
    });

    $(".btn-alert-detail").off("click").on("click", function () {
      Swal.fire({
        title: "Alert Message",
        text: $(this).data("message") || "—",
        icon: "info",
        confirmButtonText: "OK"
      });
    });

    $(".btn-alert-resolve").off("click").on("click", function () {
      var btn = $(this);
      var id = btn.data("id");
      Swal.fire({
        title: "Resolve alert #" + id + "?",
        text: "Mark this ONU alert as resolved.",
        icon: "question",
        input: "text",
        inputPlaceholder: "Optional resolution note",
        showCancelButton: true,
        confirmButtonText: "Resolve",
        cancelButtonText: "Cancel"
      }).then(function (result) {
        if (!result.isConfirmed) return;
        $.ajax({
          url: "../../ajax/cron-jobs/onu_alert_resolve.php",
          method: "POST",
          data: { id: id, reason: result.value || "", csrf_token: global.NX_CSRF },
          dataType: "json"
        })
          .done(function (res) {
            if (res && res.success) {
              CRUD.toast("success", res.message || "Alert resolved!");
              setTimeout(function () { location.reload(); }, 700);
            } else {
              CRUD.toast("error", (res && res.message) || "Failed to resolve alert.");
            }
          })
          .fail(function () {
            CRUD.toast("error", "Failed to resolve alert.");
          });
      });
    });
  };

  CRUD.initInternal = function () {
    CRUD.initTable("#ipConfigsTable");

    function resetIpConfigForm() {
      $("#ipConfigForm")[0].reset();
      $("#ipConfigId").val("");
    }

    $("#addIpConfigBtn").off("click").on("click", function () {
      resetIpConfigForm();
      $("#ipConfigModalTitle").text("Add IP Configuration");
      $("#ipConfigSaveBtn").text("Save IP Configuration");
    });

    $(".btn-edit-ip").off("click").on("click", function () {
      var btn = $(this);
      resetIpConfigForm();
      $("#ipConfigModalTitle").text("Edit IP Configuration");
      $("#ipConfigSaveBtn").text("Update IP Configuration");
      $("#ipConfigId").val(btn.data("id"));
      $("#cidr").val(btn.data("cidr"));
      $("#ipRangeFrom").val(btn.data("from") || "");
      $("#ipRangeTo").val(btn.data("to") || "");
      $("#ip_notes").val(btn.data("notes"));
      $("#ipConfigModal").modal("show");
    });

    $("#ipConfigForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      crudPost("../../ajax/internal/ip_config_save.php", $(this).serialize(), "IP configuration saved!", "Failed to save IP configuration.");
    });

    $(".btn-delete-ip").off("click").on("click", function () {
      var id = $(this).data("id");
      var cidr = $(this).data("cidr");
      CRUD.confirmDelete("Delete IP configuration \"" + cidr + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/internal/ip_config_delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "IP configuration deleted!", "Failed to delete IP configuration.");
      });
    });

    var editId = new URLSearchParams(window.location.search).get("edit");
    if (editId) {
      var $editBtn = $('.btn-edit-ip[data-id="' + parseInt(editId, 10) + '"]');
      if ($editBtn.length) {
        $editBtn.trigger("click");
      }
    }
  };

  CRUD.initInternalNotes = function () {
    function resetNoteForm() {
      $("#ipConfigNoteForm")[0].reset();
      $("#ipConfigNoteId").val("");
    }

    $("#addIpConfigNoteBtn").off("click").on("click", function () {
      resetNoteForm();
      $("#ipConfigNoteModalTitle").text("Add Note");
      $("#ipConfigNoteSaveBtn").text("Save Note");
    });

    $(".btn-note-edit").off("click").on("click", function () {
      var btn = $(this);
      resetNoteForm();
      $("#ipConfigNoteModalTitle").text("Edit Note");
      $("#ipConfigNoteSaveBtn").text("Update Note");
      $("#ipConfigNoteId").val(btn.data("id"));
      $("#ipConfigNoteCidr").val(btn.data("cidr"));
      $("#ipConfigNoteFrom").val(btn.data("from") || "");
      $("#ipConfigNoteTo").val(btn.data("to") || "");
      $("#ipConfigNoteNotes").val(btn.data("notes") || "");
      $("#ipConfigNoteModal").modal("show");
    });

    $("#ipConfigNoteForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      crudPost("../../ajax/internal/ip_config_note_save.php", $(this).serialize(), "Note saved!", "Failed to save note.");
    });

    $(".btn-note-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var cidr = $(this).data("cidr");
      CRUD.confirmDelete("Delete note \"" + cidr + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/internal/ip_config_note_delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Note deleted!", "Failed to delete note.");
      });
    });

    $(".btn-note-move").off("click").on("click", function () {
      var btn = $(this);
      if (btn.is(":disabled")) return;
      crudPost("../../ajax/internal/ip_config_note_move.php", { id: btn.data("id"), direction: btn.data("direction"), csrf_token: global.NX_CSRF }, "Note re-ordered!", "Failed to re-order note.");
    });
  };

  CRUD.initSubscribers = function () {
    CRUD.initTable("#subscribersTable");
  };

  CRUD.initSubscriberForm = function () {
    var $first = $("#first_name");
    var $last = $("#last_name");
    var $username = $("#pppoe_username");
    var $password = $("#radius_password");

    function slugifyName() {
      var f = String($first.val() || "").trim().toLowerCase().replace(/[^a-z0-9]/g, "");
      var l = String($last.val() || "").trim().toLowerCase().replace(/[^a-z0-9]/g, "");
      return (f + l);
    }

    function randomPin() {
      return String(Math.floor(1000000000 + Math.random() * 9000000000));
    }

    var usernameTouched = false;
    if ($username.length) {
      if ($username.val() === "") {
        $username.val(slugifyName() || "subscriber");
      }
      usernameTouched = $username.val() !== "";

      $username.off("input").on("input", function () { usernameTouched = true; });

      $first.add($last).off("input").on("input", function () {
        if (!usernameTouched && !$username.is(":focus")) {
          $username.val(slugifyName() || "subscriber");
        }
      });

      $("#btnRegenUsername").off("click").on("click", function () {
        $username.val(slugifyName() || "subscriber");
        usernameTouched = true;
        CRUD.toast("success", "Username generated.");
      });
    }

    if ($password.length) {
      if ($password.val() === "") {
        $password.val(randomPin());
      }

      $("#btnRegenPin").off("click").on("click", function () {
        $password.val(randomPin());
        CRUD.toast("success", "Password generated.");
      });
    }

    $("#btnAutoLocateSub").off("click").on("click", function () {
      if (!navigator.geolocation) {
        CRUD.toast("error", "Geolocation is not supported by this browser.");
        return;
      }
      navigator.geolocation.getCurrentPosition(
        function (pos) {
          $("#latitude").val(pos.coords.latitude.toFixed(7));
          $("#longitude").val(pos.coords.longitude.toFixed(7));
          CRUD.toast("success", "Coordinates set.");
        },
        function () {
          CRUD.toast("error", "Unable to get your location. Check browser permissions.");
        },
        { enableHighAccuracy: true, timeout: 10000 }
      );
    });

    $("#subscriberForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var btn = $("#subscriberSaveBtn");
      if (btn.length) {
        btn.prop("disabled", true);
      }
      $.ajax({
        url: "../../ajax/subscribers/save.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Subscriber saved!");
            setTimeout(function () {
              window.location.href = res.id ? "view.php?id=" + res.id : "index.php";
            }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to save subscriber.");
            if (btn.length) {
              btn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to save subscriber.");
          if (btn.length) {
            btn.prop("disabled", false);
          }
        });
    });
  };

  CRUD.initTickets = function () {
    CRUD.initTable("#ticketsTable");

    function teamsByBranch() {
      var branchId = $("#branch_id").val() || "";
      var current = $("#team_id").val() || "";
      var $sel = $("#team_id");
      var $currentOpt = $sel.find("option[value='" + current + "']");
      var currentBranch = $currentOpt.length ? String($currentOpt.data("branch") || "") : "";
      $sel.find("option").prop("disabled", false).each(function () {
        if ($(this).val() === "") return;
        var b = String($(this).data("branch") || "");
        if (branchId !== "" && b !== branchId) {
          $(this).prop("disabled", true);
        }
      });
      if (branchId !== "" && current !== "" && currentBranch !== branchId) {
        $sel.val("");
      }
    }

    $(".btn-edit").off("click").on("click", function () {
      var $btn = $(this);
      $("#ticketModalTitle").text("Edit Ticket");
      $("#ticketId").val($btn.data("id"));
      $("#subject").val($btn.data("subject"));
      $("#subscriber_id").val($btn.data("subscriber-id") || "");
      $("#description").val($btn.data("description"));
      $("#status").val($btn.data("status"));
      $("#priority").val($btn.data("priority"));
      $("#category").val($btn.data("category"));
      $("#branch_id").val($btn.data("branch-id") || "");
      $("#team_id").val($btn.data("team-id") || "");
      teamsByBranch();
      $("#ticketModal").modal("show");
    });

    $("#addTicketBtn").off("click").on("click", function () {
      $("#ticketModalTitle").text("Add Ticket");
      $("#ticketForm")[0].reset();
      $("#ticketId").val("");
      $("#priority").val("medium");
      $("#status").val("open");
    });

    $("#branch_id").off("change").on("change", teamsByBranch);

    $("#ticketForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var data = $(this).serialize();
      crudPost("../../ajax/tickets/save.php", data, "Ticket saved!", "Failed to save ticket.");
    });

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("subject");
      CRUD.confirmDelete("Delete ticket \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/tickets/delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Ticket deleted!", "Failed to delete ticket.");
      });
    });
  };

  CRUD.initTicket = function () {
    function updateCounter() {
      var len = $("#description").val().length;
      $("#descriptionCounter").text(len + " / 1000");
      $("#descriptionCounter").toggleClass("text-danger", len > 1000);
    }

    $("#description").off("input").on("input", updateCounter);
    updateCounter();

    $("#processForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var btn = $("#processSaveBtn");
      if (btn.length) btn.prop("disabled", true);
      $.ajax({
        url: "../../ajax/tickets/process.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Ticket processed!");
            setTimeout(function () { location.reload(); }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to process ticket.");
            if (btn.length) btn.prop("disabled", false);
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to process ticket.");
          if (btn.length) btn.prop("disabled", false);
        });
    });

    $("#deleteTicketBtn").off("click").on("click", function () {
      var id = $(this).data("id");
      var subject = $(this).data("subject");
      CRUD.confirmDelete("Delete ticket \"" + subject + "\"?", function (ok, remarks) {
        if (!ok) return;
        $.ajax({
          url: "../../ajax/tickets/delete.php",
          method: "POST",
          data: { id: id, remarks: remarks, csrf_token: global.NX_CSRF },
          dataType: "json"
        })
          .done(function (res) {
            if (res && res.success) {
              CRUD.toast("success", "Ticket deleted!");
              setTimeout(function () { location.href = "index.php"; }, 700);
            } else {
              CRUD.toast("error", (res && res.message) || "Failed to delete ticket.");
            }
          })
          .fail(function () {
            CRUD.toast("error", "Failed to delete ticket.");
          });
      });
    });
  };
  CRUD.initNewTicket = function () {
    $("#newTicketForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var btn = $("#newTicketSaveBtn");
      if (btn.length) btn.prop("disabled", true);

      var type = $("input[name='type']:checked").val() || "repair";
      var data = {
        csrf_token: window.NX_CSRF || "",
        type: type,
        status: (type === "install" || type === "internal") ? "open" : $("#status").val(),
        priority: $("#priority").val(),
        category: type === "install" ? "installation" : (type === "internal" ? "internal" : $("#category").val())
      };

      if (type === "repair") {
        data.subscriber_id = $("#subscriber_id").val();
        data.affected_subscribers = $.map($("input[name='affected_subscribers[]']"), function (el) { return $(el).val(); });
        data.scheduled_at = $("#scheduled_at").val();
        data.branch_id = $("#repair_branch_id").val();
        data.team_id = $("#repair_team_id").val();
        data.description = $("#repair_description").val();
      } else if (type === "internal") {
        var iMissing = [];
        if (!$("#internal_subject").val().trim()) iMissing.push("Subject");
        if (!$("#internal_description").val().trim()) iMissing.push("Description");
        if (iMissing.length) {
          CRUD.toast("error", "Required: " + iMissing.join(", "));
          if (btn.length) btn.prop("disabled", false);
          return;
        }
        data.subject = $("#internal_subject").val();
        data.description = $("#internal_description").val();
        data.scheduled_at = $("#internal_date").val();
        data.branch_id = $("#internal_branch_id").val();
        data.team_id = $("#internal_team_id").val();
      } else {
        data.contact_person = $("#contact_person").val();
        data.contact_number = $("#contact_number").val();
        data.address = $("#address").val();
        data.scheduled_at = $("#installation_date").val();
        data.branch_id = $("#branch_id").val();
        data.team_id = $("#team_id").val();
        data.agent_name = $("#agent_name").val();
        data.remarks = $("#remarks").val();
      }

      $.ajax({
        url: "../../ajax/tickets/save.php",
        method: "POST",
        data: data,
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Ticket created!");
            setTimeout(function () { window.location.href = "index.php"; }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to create ticket.");
            if (btn.length) btn.prop("disabled", false);
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to create ticket.");
          if (btn.length) btn.prop("disabled", false);
        });
    });
  };

  CRUD.initItems = function () {
    CRUD.initTable("#internetPlansTable");

    $(".btn-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirmDelete("Delete internet plan \"" + name + "\"?", function (ok, remarks) {
        if (!ok) return;
        crudPost("../../ajax/items/plan_delete.php", { id: id, remarks: remarks, csrf_token: global.NX_CSRF }, "Internet plan deleted!", "Failed to delete internet plan.");
      });
    });
  };

  CRUD.initPlanForm = function () {
    var checkRowHtml = function () {
      return (
        '<tr>' +
        '<td><input type="text" class="form-control form-control-sm check-attr" name="check_attribute[]" placeholder="Attribute name"></td>' +
        '<td><select class="form-select form-select-sm check-op" name="check_op[]">' +
        '<option value=":=">:=</option><option value="==">==</option><option value="=">=</option><option value="+=">+=</option>' +
        '<option value="!=">!=</option><option value="&gt;=">&gt;=</option><option value="&gt;">&gt;</option><option value="&lt;=">&lt;=</option><option value="&lt;">&lt;</option>' +
        '</select></td>' +
        '<td><input type="text" class="form-control form-control-sm check-value" name="check_value[]" placeholder="Value"></td>' +
        '<td><button type="button" class="btn btn-sm btn-outline-danger remove-check-row" title="Remove row"><i class="bi bi-trash"></i></button></td>' +
        '</tr>'
      );
    };

    var replyRowHtml = function () {
      return (
        '<tr>' +
        '<td><input type="text" class="form-control form-control-sm reply-attr" name="attr_attribute[]" placeholder="Attribute name"></td>' +
        '<td><select class="form-select form-select-sm reply-op" name="attr_op[]">' +
        '<option value="=">=</option><option value=":=">:=</option><option value="==">==</option><option value="+=">+=</option>' +
        '</select></td>' +
        '<td><input type="text" class="form-control form-control-sm reply-value" name="attr_value[]" placeholder="Value"></td>' +
        '<td><button type="button" class="btn btn-sm btn-outline-danger remove-reply-row" title="Remove row"><i class="bi bi-trash"></i></button></td>' +
        '</tr>'
      );
    };

    $("#addCheckRow").off("click").on("click", function () {
      $("#checkAttrsTable tbody").append(checkRowHtml());
    });

    $(document).off("click", ".remove-check-row").on("click", ".remove-check-row", function () {
      $(this).closest("tr").remove();
    });

    $("#addReplyRow").off("click").on("click", function () {
      $("#replyAttrsTable tbody").append(replyRowHtml());
    });

    $(document).off("click", ".remove-reply-row").on("click", ".remove-reply-row", function () {
      $(this).closest("tr").remove();
    });

    var planFormAction = "save_profile";

    function resetPlanForm() {
      var form = $("#planForm")[0];
      if (form) {
        form.reset();
      }
      $("#planId").val("");
      $("#category").val("Postpaid").trigger("change");
      $("#is_active").val("1");
      $("#duration_days").val("");
      $("#checkAttrsTable tbody").empty().append(checkRowHtml());
      $("#replyAttrsTable tbody").empty().append(replyRowHtml());
      $("#name").trigger("focus");
    }

    $(document).off("click", "#planForm button[type='submit']").on("click", "#planForm button[type='submit']", function () {
      planFormAction = $(this).data("action") || "save_profile";
    });

    $("#planForm").off("submit").on("submit", function (e) {
      e.preventDefault();

      var btn = $("#planSaveBtn");
      if (btn.length) {
        btn.prop("disabled", true);
      }
      var isNew = !$("#planId").val();
      $.ajax({
        url: "../../ajax/items/plan_save.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Internet plan saved!");
            if (isNew && res.id) {
              if (planFormAction === "save_new") {
                resetPlanForm();
              } else {
                setTimeout(function () {
                  window.location.href = "internet-plan-form.php?id=" + encodeURIComponent(res.id);
                }, 700);
                return;
              }
            } else if (res.id && !$("#planId").val()) {
              $("#planId").val(res.id);
            }
            if (btn.length) {
              btn.prop("disabled", false);
            }
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to save internet plan.");
            if (btn.length) {
              btn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to save internet plan.");
          if (btn.length) {
            btn.prop("disabled", false);
          }
        });
    });
  };

  CRUD.initDbBackup = function () {
    CRUD.initTable("#dbBackupsTable", { language: { emptyTable: "No database backups recorded yet. Click \"Backup Now\" to create the first snapshot." } });

    $("#backupNowBtn").off("click").on("click", function () {
      $("#backup_notes").val("");
    });

    $("#dbBackupForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var btn = $("#dbBackupCreateBtn");
      if (btn.length) {
        btn.prop("disabled", true);
      }
      $.ajax({
        url: "../../ajax/database-backup/create.php",
        method: "POST",
        data: $(this).serialize(),
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Database backup created!");
            $("#dbBackupModal").modal("hide");
            setTimeout(function () { location.reload(); }, 900);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to create backup.");
            if (btn.length) {
              btn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to create backup.");
          if (btn.length) {
            btn.prop("disabled", false);
          }
        });
    });

    $(".btn-backup-delete").off("click").on("click", function () {
      var id = $(this).data("id");
      var name = $(this).data("name");
      CRUD.confirm("Delete backup \"" + name + "\"? The file will be removed from storage.", function (ok) {
        if (!ok) return;
        crudPost("../../ajax/database-backup/delete.php", { id: id, csrf_token: global.NX_CSRF }, "Backup deleted!", "Failed to delete backup.");
      });
    });
  };

  CRUD.initFinancePayments = function () {
    CRUD.initTable("#pendingTechsTable", { order: [[3, "desc"]] });
    CRUD.initRemitFlow();
  };

  CRUD.initRemitFlow = function () {
    var currentTotal = 0;

    function formatDate(value) {
      if (!value) return "—";
      var d = new Date(String(value).replace(" ", "T"));
      if (isNaN(d.getTime())) return "—";
      return ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth() + 1)).slice(-2) + "/" + d.getFullYear();
    }

    function populatePayments(tbody, payments) {
      tbody.empty();
      payments.forEach(function (p, i) {
        tbody.append(
          $("<tr>")
            .append($("<td>").text(i + 1))
            .append(
              $("<td>").html(
                '<div class="fw-semibold">' + CRUD.escHtml(p.subscriber || "—") +
                '</div><div class="text-muted-c small">' + CRUD.escHtml(p.account_id || "") + "</div>"
              )
            )
            .append($("<td>").addClass("fw-semibold").text("PHP " + Number(p.amount || 0).toFixed(2)))
            .append($("<td>").text(formatDate(p.payment_date)))
        );
      });
    }

    $(document).off("click", ".btn-view-remit").on("click", ".btn-view-remit", function () {
      var btn = $(this);
      var payments = btn.data("payments") || [];

      currentTotal = parseFloat(btn.data("total") || 0);
      $("#remitTechnicianId").val(btn.data("id") || "");
      $("#remitDateFrom").val(btn.data("date-from") || "");
      $("#remitDateTo").val(btn.data("date-to") || "");
      $("#remitTechName").text(btn.data("name") || "");
      $("#remitExpectedTotal").text("PHP " + currentTotal.toFixed(2));
      $("#remitAmount").val(currentTotal.toFixed(2));
      $("#remittanceRef").val("");
      $("#remittanceNote").val("");

      populatePayments($("#remitPaymentsBody"), payments);

      $("#remitModal").modal("show");
    });

    $("#remitForm").off("submit").on("submit", function (e) {
      e.preventDefault();

      var btn = $("#remitSubmitBtn");
      var amount = parseFloat($("#remitAmount").val());
      var expected = currentTotal;
      var mismatched = isFinite(amount) && isFinite(expected) && Math.abs(amount - expected) > 0.004;

      function submit() {
        if (btn.length) btn.prop("disabled", true);
        $.ajax({
          url: global.NX_REMIT_URL,
          method: "POST",
          data: $("#remitForm").serialize(),
          dataType: "json"
        })
          .done(function (res) {
            if (res && res.success) {
              Swal.fire({
                icon: res.matched ? "success" : "warning",
                title: res.message || "Payment acknowledged.",
                timer: 2200,
                showConfirmButton: false
              });
              setTimeout(function () { window.location.reload(); }, 1100);
            } else {
              CRUD.toast("error", (res && res.message) || "Failed to acknowledge payment.");
              if (btn.length) btn.prop("disabled", false);
            }
          })
          .fail(function () {
            CRUD.toast("error", "Failed to acknowledge payment.");
            if (btn.length) btn.prop("disabled", false);
          });
      }

      if (mismatched) {
        Swal.fire({
          icon: "warning",
          title: "Amount mismatch",
          html: "System total is <strong>PHP " + expected.toFixed(2) + "</strong> but the turned-over amount is <strong>PHP " + amount.toFixed(2) + "</strong>.<br>The discrepancy will be recorded on the payment.",
          showCancelButton: true,
          confirmButtonColor: "#16a34a",
          cancelButtonColor: "#6b7280",
          confirmButtonText: "Yes, acknowledge"
        }).then(function (result) {
          if (result.isConfirmed) submit();
        });
        return;
      }

      submit();
    });
  };

  CRUD.initTechPaymentDetail = function () {
    CRUD.initTable("#techPaymentDetailTable", { order: [[4, "desc"]] });
    CRUD.initProofViewer();
    CRUD.initRemitFlow();
  };

  CRUD.initProofViewer = function () {
    $(document).off("click", ".btn-view-proof").on("click", ".btn-view-proof", function () {
      var btn = $(this);

      $("#proofSubscriber").text(btn.data("subscriber") || "");
      $("#proofSignature").addClass("d-none").removeAttr("src");
      $("#proofImagesRow").html('<span class="text-muted-c small">Loading proof...</span>');
      $("#proofModal").modal("show");

      $.getJSON(global.NX_PROOFS_URL, { payment_id: btn.data("payment-id"), csrf_token: global.NX_CSRF || "" })
        .done(function (res) {
          if (!res || !res.success) {
            $("#proofImagesRow").html('<span class="text-muted-c small">Unable to load proof.</span>');
            return;
          }

          var signature = res.signature || "";
          if (signature) {
            $("#proofSignature").removeClass("d-none").attr("src", signature);
          }

          var row = $("#proofImagesRow").empty();
          if (res.proofs && res.proofs.length) {
            res.proofs.forEach(function (proof) {
              $("<img>")
                .attr("src", proof.image_data)
                .addClass("proof-view-img img-fluid border rounded")
                .attr("style", "max-height: 200px;")
                .appendTo(row);
            });
          } else if (!signature) {
            row.html('<span class="text-muted-c small">No proof recorded for this payment.</span>');
          } else {
            row.html('<span class="text-muted-c small">No additional proof images.</span>');
          }
        })
        .fail(function () {
          $("#proofImagesRow").html('<span class="text-muted-c small">Unable to load proof.</span>');
        });
    });
  };

  CRUD.initFinanceProofs = function () {
    CRUD.initTable("#financeProofsTable", { order: [[4, "desc"]] });
    CRUD.initProofViewer();
  };

  CRUD.initOfficePayment = function () {
    var subscriberId = document.getElementById("officeSubscriberId");
    var display = document.getElementById("officeSubscriberDisplay");
    var planBox = document.getElementById("officePlan");
    var amount = document.getElementById("officeAmount");
    var modeSel = document.getElementById("officePaymentMode");
    var ref = document.getElementById("officePaymentReference");
    var provider = document.getElementById("officeProvider");
    var cardHolder = document.getElementById("officeCardHolder");
    var recordBtn = document.getElementById("recordOfficePaymentBtn");
    var searchBtn = document.getElementById("btnOfficeSubscriberSearch");
    var pickerSearch = document.getElementById("officeSubscriberPickerSearch");
    var pickerTable = document.getElementById("officeSubscriberPickerTable");
    var form = document.getElementById("officePaymentForm");
    if (!subscriberId || !recordBtn || !pickerTable || !pickerSearch || !searchBtn || !form) return;

    var selected = null;
    var timer = null;
    var dt = null;

    function ensureTable() {
      if (dt) return dt;
      if (typeof $.fn.DataTable === "undefined") return null;
      dt = $(pickerTable).DataTable({
        pageLength: 10,
        lengthChange: false,
        searching: false,
        info: false,
        order: [],
        columnDefs: [
          { targets: 0, orderable: false },
          { targets: -1, orderable: false }
        ],
        drawCallback: function () {
          var api = this.api();
          api.column(0, { order: "index" })
            .nodes()
            .each(function (cell, i) {
              cell.innerHTML = api.page.info().start + i + 1;
            });
        },
        language: {
          emptyTable: "No subscribers found."
        }
      });
      return dt;
    }

    function render(list) {
      var table = ensureTable();
      if (!table) return;
      table.clear();
      list.forEach(function (s) {
        var fee = Number(s.plan_fee || 0);
        var duration = Number(s.plan_duration_days || 0);
        var prepaid = !!s.prepaid;
        var planCell = CRUD.escHtml(s.plan_name || "No plan");
        if (prepaid) {
          planCell += ' <span class="badge bg-info text-dark">Prepaid &middot; ' + duration + ' day(s)</span>';
        }
        var btn = $("<button>")
          .addClass("btn btn-sm btn-primary btn-pick-office-subscriber")
          .attr("data-id", s.id)
          .attr("data-name", s.name || "")
          .attr("data-account", s.account_id || "")
          .attr("data-plan", (s.plan_name || "No plan") + " - PHP " + fee.toFixed(2))
          .attr("data-fee", fee.toFixed(2))
          .attr("data-category", prepaid ? "Prepaid" : "")
          .attr("data-duration", duration)
          .attr("data-expiration", s.expiration_date || "")
          .html('<i class="bi bi-check-lg me-1"></i>Select');
        table.row.add([
          "",
          '<div class="fw-semibold small">' + CRUD.escHtml(s.name) +
            ' <span class="text-muted-c small">' + CRUD.escHtml(s.account_id || "") + "</span></div>",
          planCell,
          "PHP " + fee.toFixed(2),
          s.expiration_date
            ? '<span class="small text-muted-c text-nowrap">' + CRUD.escHtml(s.expiration_date) + "</span>"
            : '<span class="text-muted-c">—</span>',
          btn.prop("outerHTML")
        ]);
      });
      table.draw();
    }

    function officeAddDays(dateStr, days) {
      var base = String(dateStr || "").replace(/^(\d{4}-\d{2}-\d{2}).*$/, "$1");
      var d = new Date(base + "T00:00:00");
      d.setDate(d.getDate() + days);
      var m = String(d.getMonth() + 1).padStart(2, "0");
      var day = String(d.getDate()).padStart(2, "0");
      return d.getFullYear() + "-" + m + "-" + day;
    }

    function officeTodayStr() {
      var d = new Date();
      var m = String(d.getMonth() + 1).padStart(2, "0");
      var day = String(d.getDate()).padStart(2, "0");
      return d.getFullYear() + "-" + m + "-" + day;
    }

    function updateOfficePrepaidHint() {
      var hint = document.getElementById("officePrepaidHint");
      if (!hint) return;
      if (!selected || selected.category !== "Prepaid" || selected.duration < 1) {
        hint.classList.add("d-none");
        hint.innerHTML = "";
        return;
      }
      var base = selected.expiration && selected.expiration >= officeTodayStr() ? selected.expiration : officeTodayStr();
      var to = officeAddDays(base, selected.duration);
      hint.className = "mb-3 alert alert-info py-2";
      hint.innerHTML = '<i class="bi bi-calendar-plus me-1"></i>Prepaid ' + selected.duration +
        ' day(s): this payment will move the account expiration to <strong>' + CRUD.escHtml(to) +
        "</strong>.";
    }

    function load(term) {
      $.getJSON(window.NX_OFFICE_SEARCH_URL, { term: term || "", limit: 200, category: "Postpaid", csrf_token: window.NX_CSRF || "" })
        .done(function (res) { render((res && res.subscribers) || []); })
        .fail(function () { render([]); });
    }

    function applyMode() {
      var mode = modeSel ? modeSel.value : "cash";
      $(".office-mode-fields").toggleClass("d-none", mode !== "ecash" && mode !== "card");
      $(".office-card-holder").toggleClass("d-none", mode !== "card");
      var refNeeded = mode === "ecash" || mode === "card";
      document.getElementById("officeRefRequired").style.display = refNeeded ? "inline" : "none";
      if (ref) ref.required = refNeeded;
      if (cardHolder) cardHolder.required = mode === "card";
    }

    recordBtn.addEventListener("click", function () {
      form.reset();
      subscriberId.value = "";
      display.value = "";
      planBox.value = "";
      selected = null;
      var hint = document.getElementById("officePrepaidHint");
      if (hint) {
        hint.classList.add("d-none");
        hint.innerHTML = "";
      }
      applyMode();
      $("#officePaymentModal").modal("show");
    });

    if (modeSel) modeSel.addEventListener("change", applyMode);

    searchBtn.addEventListener("click", function () {
      $("#officeSubscriberPickerModal").modal("show");
      pickerSearch.value = "";
      load("");
    });

    pickerSearch.addEventListener("input", function () {
      var term = pickerSearch.value.trim();
      clearTimeout(timer);
      timer = setTimeout(function () { load(term); }, 300);
    });

    $(document).off("click", ".btn-pick-office-subscriber").on("click", ".btn-pick-office-subscriber", function () {
      var btn = $(this);
      selected = {
        id: btn.data("id"),
        name: btn.data("name"),
        account_id: btn.data("account"),
        plan_name: btn.data("plan"),
        plan_fee: Number(btn.data("fee") || 0),
        category: btn.data("category") || "",
        duration: Number(btn.data("duration") || 0),
        expiration: btn.data("expiration") || ""
      };
      subscriberId.value = selected.id;
      display.value = selected.name + " (" + selected.account_id + ")";
      planBox.value = selected.plan_name;
      amount.value = selected.plan_fee.toFixed(2);
      updateOfficePrepaidHint();
      $("#officeSubscriberPickerModal").modal("hide");
      CRUD.toast("success", "Subscriber selected.");
    });

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var btn = document.getElementById("officePaymentSaveBtn");
      var idVal = subscriberId.value;
      var amountVal = amount.value.trim();
      var modeVal = modeSel ? modeSel.value : "cash";

      if (!selected || !idVal) {
        CRUD.toast("error", "Please search and select a subscriber.");
        return;
      }
      if (amountVal === "" || isNaN(parseFloat(amountVal)) || parseFloat(amountVal) <= 0) {
        CRUD.toast("error", "Enter a valid amount.");
        return;
      }
      if ((modeVal === "ecash" || modeVal === "card") && !ref.value.trim()) {
        CRUD.toast("error", "Payment reference is required for this mode.");
        return;
      }
      if (modeVal === "card" && !cardHolder.value.trim()) {
        CRUD.toast("error", "Please enter the cardholder name.");
        return;
      }

      if (btn) btn.disabled = true;

      var data = {
        csrf_token: window.NX_CSRF || "",
        subscriber_id: idVal,
        amount: amountVal,
        payment_mode: modeVal,
        payment_reference: ref ? ref.value.trim() : "",
        provider_name: provider ? provider.value.trim() : "",
        card_holder: cardHolder ? cardHolder.value.trim() : "",
        notes: document.getElementById("officeNotes") ? document.getElementById("officeNotes").value : "",
        use_or: document.getElementById("officeUseOr") && document.getElementById("officeUseOr").checked ? 1 : 0
      };

      $.ajax({
        url: window.NX_OFFICE_PAYMENT_SAVE_URL,
        method: "POST",
        data: data,
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Office payment recorded!");
            setTimeout(function () { window.location.reload(); }, 900);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to record payment.");
            if (btn) btn.disabled = false;
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to record payment.");
          if (btn) btn.disabled = false;
        });
    });
  };

  CRUD.initPrepaidPayment = function () {
    var subscriberId = document.getElementById("prepaidSubscriberId");
    var display = document.getElementById("prepaidSubscriberDisplay");
    var infoBox = document.getElementById("prepaidSubscriberInfo");
    var planSel = document.getElementById("prepaidPlan");
    var amount = document.getElementById("prepaidAmount");
    var expiration = document.getElementById("prepaidExpiration");
    var expirationHint = document.getElementById("prepaidExpirationHint");
    var modeSel = document.getElementById("prepaidPaymentMode");
    var ref = document.getElementById("prepaidPaymentReference");
    var provider = document.getElementById("prepaidProvider");
    var cardHolder = document.getElementById("prepaidCardHolder");
    var recordBtn = document.getElementById("recordPrepaidPaymentBtn");
    var searchBtn = document.getElementById("btnPrepaidSubscriberSearch");
    var pickerSearch = document.getElementById("prepaidSubscriberPickerSearch");
    var pickerTable = document.getElementById("prepaidSubscriberPickerTable");
    var form = document.getElementById("prepaidPaymentForm");
    if (!subscriberId || !recordBtn || !pickerTable || !pickerSearch || !searchBtn || !form || !planSel || !amount || !expiration) return;

    var selected = null;
    var timer = null;
    var dt = null;

    function ensureTable() {
      if (dt) return dt;
      if (typeof $.fn.DataTable === "undefined") return null;
      dt = $(pickerTable).DataTable({
        pageLength: 10,
        lengthChange: false,
        searching: false,
        info: false,
        order: [],
        columnDefs: [
          { targets: 0, orderable: false },
          { targets: -1, orderable: false }
        ],
        drawCallback: function () {
          var api = this.api();
          api.column(0, { order: "index" })
            .nodes()
            .each(function (cell, i) {
              cell.innerHTML = api.page.info().start + i + 1;
            });
        },
        language: {
          emptyTable: "No subscribers found."
        }
      });
      return dt;
    }

    function render(list) {
      var table = ensureTable();
      if (!table) return;
      table.clear();
      list.forEach(function (s) {
        var fee = Number(s.plan_fee || 0);
        var duration = Number(s.plan_duration_days || 0);
        var prepaid = !!s.prepaid;
        var planCell = CRUD.escHtml(s.plan_name || "No plan");
        if (prepaid) {
          planCell += ' <span class="badge bg-info text-dark">Prepaid &middot; ' + duration + ' day(s)</span>';
        }
        var btn = $("<button>")
          .addClass("btn btn-sm btn-primary btn-pick-prepaid-subscriber")
          .attr("data-id", s.id)
          .attr("data-name", s.name || "")
          .attr("data-account", s.account_id || "")
          .attr("data-plan-id", s.plan_id || "")
          .attr("data-plan-name", s.plan_name || "")
          .attr("data-fee", fee.toFixed(2))
          .attr("data-category", prepaid ? "Prepaid" : "")
          .attr("data-duration", duration)
          .attr("data-expiration", s.expiration_date || "")
          .attr("data-auth", s.auth_type || "pppoe")
          .html('<i class="bi bi-check-lg me-1"></i>Select');
        table.row.add([
          "",
          '<div class="fw-semibold small">' + CRUD.escHtml(s.name) +
            ' <span class="text-muted-c small">' + CRUD.escHtml(s.account_id || "") + "</span></div>",
          planCell,
          "PHP " + fee.toFixed(2),
          s.expiration_date
            ? '<span class="small text-muted-c text-nowrap">' + CRUD.escHtml(s.expiration_date) + "</span>"
            : '<span class="text-muted-c">—</span>',
          btn.prop("outerHTML")
        ]);
      });
      table.draw();
    }

    function pad(n) {
      return String(n).padStart(2, "0");
    }

    function nowPlusDays(days) {
      var d = new Date();
      d.setDate(d.getDate() + Number(days || 0));
      return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate()) +
        "T" + pad(d.getHours()) + ":" + pad(d.getMinutes());
    }

    function applyPlan() {
      var opt = planSel.options[planSel.selectedIndex];
      if (!opt || !opt.value) {
        amount.value = "";
        expiration.value = "";
        if (expirationHint) expirationHint.textContent = "Auto-filled as today + plan duration. You may set it manually.";
        return;
      }
      amount.value = opt.getAttribute("data-price") || "";
      var days = Number(opt.getAttribute("data-days") || 0);
      expiration.value = nowPlusDays(days);
      if (expirationHint) {
        expirationHint.textContent = "Auto-filled as today + " + days + " day(s). You may set it manually.";
      }
    }

    function applyMode() {
      var mode = modeSel ? modeSel.value : "cash";
      $(".prepaid-mode-fields").toggleClass("d-none", mode !== "ecash" && mode !== "card");
      $(".prepaid-card-holder").toggleClass("d-none", mode !== "card");
      var refNeeded = mode === "ecash" || mode === "card";
      var refLabel = document.getElementById("prepaidRefRequired");
      if (refLabel) refLabel.style.display = refNeeded ? "inline" : "none";
      if (ref) ref.required = refNeeded;
      if (cardHolder) cardHolder.required = mode === "card";
    }

    function load(term) {
      $.getJSON(window.NX_OFFICE_SEARCH_URL, { term: term || "", limit: 200, category: "Prepaid", csrf_token: window.NX_CSRF || "" })
        .done(function (res) { render((res && res.subscribers) || []); })
        .fail(function () { render([]); });
    }

    function clearSubscriber() {
      selected = null;
      subscriberId.value = "";
      display.value = "";
      if (infoBox) infoBox.innerHTML = "";
    }

    recordBtn.addEventListener("click", function () {
      form.reset();
      clearSubscriber();
      planSel.value = "";
      amount.value = "";
      expiration.value = "";
      if (expirationHint) expirationHint.textContent = "Auto-filled as today + plan duration. You may set it manually.";
      applyMode();
      $("#prepaidPaymentModal").modal("show");
    });

    if (modeSel) modeSel.addEventListener("change", applyMode);

    planSel.addEventListener("change", applyPlan);

    searchBtn.addEventListener("click", function () {
      $("#prepaidSubscriberPickerModal").modal("show");
      pickerSearch.value = "";
      load("");
    });

    pickerSearch.addEventListener("input", function () {
      var term = pickerSearch.value.trim();
      clearTimeout(timer);
      timer = setTimeout(function () { load(term); }, 300);
    });

    $(document).off("click", ".btn-pick-prepaid-subscriber").on("click", ".btn-pick-prepaid-subscriber", function () {
      var btn = $(this);
      selected = {
        id: btn.data("id"),
        name: btn.data("name"),
        account_id: btn.data("account"),
        plan_id: btn.data("plan-id") || "",
        plan_name: btn.data("plan-name") || "",
        plan_fee: Number(btn.data("fee") || 0),
        category: btn.data("category") || "",
        duration: Number(btn.data("duration") || 0),
        expiration: btn.data("expiration") || "",
        auth_type: btn.data("auth") || "pppoe"
      };
      subscriberId.value = selected.id;
      display.value = selected.name + " (" + selected.account_id + ")";

      if (infoBox) {
        var chips = '<span class="badge ' + (selected.auth_type === "ipoe" ? "bg-dark" : "bg-secondary") + ' me-1">' +
          CRUD.escHtml(selected.auth_type === "ipoe" ? "IPoE" : "PPPoE") + "</span>";
        if (selected.category === "Prepaid") {
          chips += '<span class="badge bg-info text-dark me-1">Prepaid &middot; ' + selected.duration + " day(s)</span>";
        }
        chips += selected.expiration
          ? '<span class="text-muted-c small ms-1">Current expiry: ' + CRUD.escHtml(selected.expiration) + "</span>"
          : "";
        infoBox.innerHTML = chips;
      }

      // Pre-select the subscriber's current plan when it is a prepaid plan.
      if (selected.plan_id && selected.category === "Prepaid") {
        planSel.value = String(selected.plan_id);
        applyPlan();
      }

      $("#prepaidSubscriberPickerModal").modal("hide");
      CRUD.toast("success", "Subscriber selected.");
    });

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var btn = document.getElementById("prepaidPaymentSaveBtn");
      var idVal = subscriberId.value;
      var amountVal = amount.value.trim();
      var modeVal = modeSel ? modeSel.value : "cash";

      if (!selected || !idVal) {
        CRUD.toast("error", "Please search and select a subscriber.");
        return;
      }
      if (!planSel.value) {
        CRUD.toast("error", "Please choose an internet plan.");
        return;
      }
      if (amountVal === "" || isNaN(parseFloat(amountVal)) || parseFloat(amountVal) <= 0) {
        CRUD.toast("error", "Enter a valid amount.");
        return;
      }
      if (!expiration.value) {
        CRUD.toast("error", "Please set the expiration date and time.");
        return;
      }
      if ((modeVal === "ecash" || modeVal === "card") && !ref.value.trim()) {
        CRUD.toast("error", "Payment reference is required for this mode.");
        return;
      }
      if (modeVal === "card" && !cardHolder.value.trim()) {
        CRUD.toast("error", "Please enter the cardholder name.");
        return;
      }

      if (btn) btn.disabled = true;

      var data = {
        csrf_token: window.NX_CSRF || "",
        subscriber_id: idVal,
        plan_id: planSel.value,
        amount: amountVal,
        payment_mode: modeVal,
        expiration_date: expiration.value,
        payment_reference: ref ? ref.value.trim() : "",
        provider_name: provider ? provider.value.trim() : "",
        card_holder: cardHolder ? cardHolder.value.trim() : "",
        notes: document.getElementById("prepaidNotes") ? document.getElementById("prepaidNotes").value : "",
        use_or: document.getElementById("prepaidUseOr") && document.getElementById("prepaidUseOr").checked ? 1 : 0
      };

      $.ajax({
        url: window.NX_PREPAID_SAVE_URL,
        method: "POST",
        data: data,
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Prepaid payment recorded!");
            setTimeout(function () { window.location.reload(); }, 1100);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to record prepaid payment.");
            if (btn) btn.disabled = false;
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to record prepaid payment.");
          if (btn) btn.disabled = false;
        });
    });
  };

  CRUD.initFinanceTeamView = function () {
    var modal = document.getElementById("teamModal");
    var composition = document.getElementById("teamComposition");
    if (!modal || !composition) return;

    $(document).off("click", ".btn-view-team").on("click", ".btn-view-team", function () {
      var btn = $(this);
      var team = btn.data("team") || { leader_id: null, leader_name: null, members: [] };
      $("#teamCollector").text(btn.data("collector") || "—");

      var html = "";
      if (team.leader_id) {
        html += '<div class="d-flex align-items-center gap-2 mb-2">' +
          '<i class="bi bi-star-fill text-warning"></i>' +
          '<span class="fw-semibold">' + CRUD.escHtml(team.leader_name || "—") + '</span>' +
          '<span class="badge bg-warning text-dark">Leader</span></div>';
      }
      if (team.members && team.members.length) {
        html += '<div class="ps-4">';
        team.members.forEach(function (m) {
          html += '<div class="d-flex align-items-center gap-2 mb-1">' +
            '<i class="bi bi-person-fill text-muted-c"></i>' +
            CRUD.escHtml(m.name || "—") + '</div>';
        });
        html += '</div>';
      }
      composition.innerHTML = html ||
        '<span class="text-muted-c">No team composition recorded for this payment.</span>';

      $("#teamModal").modal("show");
    });
  };

  CRUD.initCompanyInfo = function () {
    var logoData = null;

    $("#companyLogoBtn").off("click").on("click", function () {
      $("#companyLogoInput").trigger("click");
    });

    $("#companyLogoInput").off("change").on("change", function () {
      var file = this.files[0];
      if (!file) return;
      if (file.size > 2 * 1024 * 1024) {
        CRUD.toast("error", "Logo must be 2MB or smaller.");
        return;
      }
      if (!/^image\/(jpeg|png|gif|webp)$/.test(file.type)) {
        CRUD.toast("error", "Logo must be a JPEG, PNG, GIF, or WebP image.");
        return;
      }
      var reader = new FileReader();
      reader.onload = function () {
        logoData = reader.result;
        $("#logoPlaceholder").addClass("d-none");
        $("#logoPreviewImg").removeClass("d-none").attr("src", logoData);
        $("#companyLogoRemove").removeClass("d-none");
      };
      reader.readAsDataURL(file);
    });

    $("#companyLogoRemove").off("click").on("click", function () {
      logoData = null;
      $("#companyLogoInput").val("");
      $("#logoPreviewImg").addClass("d-none").attr("src", "");
      $("#logoPlaceholder").removeClass("d-none");
      $(this).addClass("d-none");
    });

    $("#companyInfoForm").off("submit").on("submit", function (e) {
      e.preventDefault();
      var btn = $("#companyInfoSaveBtn");
      if (btn.length) {
        btn.prop("disabled", true);
      }
      var data = $(this).serialize();
      if (logoData) {
        data += "&company_logo_data=" + encodeURIComponent(logoData);
      }
      $.ajax({
        url: "../../ajax/company-info/config_save.php",
        method: "POST",
        data: data,
        dataType: "json"
      })
        .done(function (res) {
          if (res && res.success) {
            CRUD.toast("success", res.message || "Company information saved!");
            setTimeout(function () { location.reload(); }, 700);
          } else {
            CRUD.toast("error", (res && res.message) || "Failed to save.");
            if (btn.length) {
              btn.prop("disabled", false);
            }
          }
        })
        .fail(function () {
          CRUD.toast("error", "Failed to save company information.");
          if (btn.length) {
            btn.prop("disabled", false);
          }
        });
    });
  };

  global.initCrud = function (module) {
    $(function () {
      if (typeof CRUD["init" + module[0].toUpperCase() + module.slice(1)] === "function") {
        CRUD["init" + module[0].toUpperCase() + module.slice(1)]();
      }
    });
  };

  global.CRUD = CRUD;
})(window);
