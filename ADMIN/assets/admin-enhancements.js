(function () {
  function ready(fn) {
    if (document.readyState !== "loading") {
      fn();
    } else {
      document.addEventListener("DOMContentLoaded", fn);
    }
  }

  function q(sel, root) {
    return (root || document).querySelector(sel);
  }

  function qa(sel, root) {
    return Array.from((root || document).querySelectorAll(sel));
  }

  function text(el) {
    return (el ? el.textContent : "").trim();
  }

  ready(function () {
    var content = q(".content");
    var sidebar = q(".sidebar");
    if (!content || !sidebar) {
      return;
    }

    injectTopbar(content, sidebar);
    enhanceSidebar(sidebar);
    enhanceTables(content);
    buildCommandPalette(sidebar);
    buildDetailDrawer();
    patchEmptyStates(content);
  });

  function injectTopbar(content, sidebar) {
    if (q(".admin-topbar")) {
      return;
    }
    var topbar = document.createElement("div");
    topbar.className = "admin-topbar";

    var left = document.createElement("div");
    left.className = "admin-topbar-left";

    var toggleBtn = document.createElement("button");
    toggleBtn.className = "admin-nav-toggle";
    toggleBtn.type = "button";
    toggleBtn.textContent = "Menu";
    toggleBtn.addEventListener("click", function () {
      if (window.matchMedia("(max-width: 980px)").matches) {
        document.body.classList.toggle("sidebar-open");
      } else {
        document.body.classList.toggle("sidebar-collapsed");
      }
    });
    left.appendChild(toggleBtn);

    var search = document.createElement("input");
    search.className = "admin-search";
    search.type = "search";
    search.placeholder = "Search table rows... (Ctrl+K for quick jump)";
    search.addEventListener("input", function () {
      var table = q(".content table");
      if (!table) return;
      filterTableRows(table, search.value);
    });
    left.appendChild(search);

    var kbd = document.createElement("span");
    kbd.className = "admin-kbd";
    kbd.textContent = "Ctrl+K";
    left.appendChild(kbd);

    var right = document.createElement("div");
    right.className = "admin-topbar-right";

    qa("nav a", sidebar)
      .slice(0, 4)
      .forEach(function (link) {
        var quick = document.createElement("a");
        quick.href = link.getAttribute("href");
        quick.className = "admin-quick-btn";
        quick.textContent = text(link);
        right.appendChild(quick);
      });

    topbar.appendChild(left);
    topbar.appendChild(right);
    content.insertBefore(topbar, content.firstChild);
  }

  function enhanceSidebar(sidebar) {
    qa("nav a", sidebar).forEach(function (a) {
      var label = text(a);
      a.setAttribute("data-short", label.slice(0, 3).toUpperCase());
    });

    document.addEventListener("click", function (e) {
      if (!window.matchMedia("(max-width: 980px)").matches) {
        return;
      }
      if (!sidebar.contains(e.target) && !e.target.closest(".admin-nav-toggle")) {
        document.body.classList.remove("sidebar-open");
      }
    });
  }

  function enhanceTables(content) {
    qa("table", content).forEach(function (table, idx) {
      if (!table.parentElement.classList.contains("table-shell")) {
        var wrapper = document.createElement("div");
        wrapper.className = "table-shell";
        table.parentElement.insertBefore(wrapper, table);
        wrapper.appendChild(table);
      }

      buildTableTools(table, idx);
      buildStatusChips(table);
      makeRowsInspectable(table);
    });
  }

  function buildTableTools(table, idx) {
    var tbody = q("tbody", table);
    if (!tbody) return;
    var rows = qa("tr", tbody).filter(function (r) {
      return !q("td[colspan]", r);
    });
    if (!rows.length) return;

    var tools = document.createElement("div");
    tools.className = "table-tools";

    var left = document.createElement("div");
    var rowSearch = document.createElement("input");
    rowSearch.type = "search";
    rowSearch.placeholder = "Filter this table";
    left.appendChild(rowSearch);

    var right = document.createElement("div");
    right.className = "table-pagination";
    var size = document.createElement("select");
    [10, 20, 50].forEach(function (n) {
      var o = document.createElement("option");
      o.value = String(n);
      o.textContent = n + "/page";
      size.appendChild(o);
    });
    var prev = document.createElement("button");
    prev.type = "button";
    prev.textContent = "Prev";
    var info = document.createElement("span");
    info.textContent = "1/1";
    var next = document.createElement("button");
    next.type = "button";
    next.textContent = "Next";
    right.appendChild(size);
    right.appendChild(prev);
    right.appendChild(info);
    right.appendChild(next);

    tools.appendChild(left);
    tools.appendChild(right);
    table.closest(".table-shell").insertAdjacentElement("beforebegin", tools);

    var state = {
      page: 1,
      size: parseInt(size.value, 10),
      query: ""
    };

    function render() {
      var filtered = rows.filter(function (r) {
        return text(r).toLowerCase().indexOf(state.query.toLowerCase()) !== -1;
      });
      var totalPages = Math.max(1, Math.ceil(filtered.length / state.size));
      if (state.page > totalPages) state.page = totalPages;
      var start = (state.page - 1) * state.size;
      var end = start + state.size;

      rows.forEach(function (r) {
        r.style.display = "none";
      });
      filtered.slice(start, end).forEach(function (r) {
        r.style.display = "";
      });

      info.textContent = state.page + "/" + totalPages;
      prev.disabled = state.page <= 1;
      next.disabled = state.page >= totalPages;
    }

    rowSearch.addEventListener("input", function () {
      state.query = rowSearch.value;
      state.page = 1;
      render();
    });
    size.addEventListener("change", function () {
      state.size = parseInt(size.value, 10);
      state.page = 1;
      render();
    });
    prev.addEventListener("click", function () {
      state.page -= 1;
      render();
    });
    next.addEventListener("click", function () {
      state.page += 1;
      render();
    });
    render();
  }

  function buildStatusChips(table) {
    var statusEls = qa(".status, .status-badge, .message-status", table);
    if (!statusEls.length) return;
    var map = {};
    statusEls.forEach(function (el) {
      var key = text(el).toLowerCase().replace(/\s+/g, "_");
      map[key] = (map[key] || 0) + 1;
    });
    var keys = Object.keys(map);
    if (!keys.length) return;

    var group = document.createElement("div");
    group.className = "status-chip-group";

    var all = chip("all", "All (" + statusEls.length + ")");
    all.classList.add("active");
    group.appendChild(all);
    keys.forEach(function (k) {
      group.appendChild(chip(k, pretty(k) + " (" + map[k] + ")"));
    });

    function chip(value, label) {
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "status-chip";
      btn.dataset.status = value;
      btn.textContent = label;
      btn.addEventListener("click", function () {
        qa(".status-chip", group).forEach(function (x) {
          x.classList.remove("active");
        });
        btn.classList.add("active");
        filterStatus(table, value);
      });
      return btn;
    }

    table.closest(".table-shell").insertAdjacentElement("beforebegin", group);
  }

  function filterStatus(table, value) {
    var rows = qa("tbody tr", table);
    rows.forEach(function (row) {
      var statusCell = q(".status, .status-badge, .message-status", row);
      if (!statusCell || value === "all") {
        row.style.display = "";
        return;
      }
      var key = text(statusCell).toLowerCase().replace(/\s+/g, "_");
      row.style.display = key === value ? "" : "none";
    });
  }

  function filterTableRows(table, query) {
    var rows = qa("tbody tr", table);
    rows.forEach(function (row) {
      if (q("td[colspan]", row)) return;
      var visible = text(row).toLowerCase().indexOf(query.toLowerCase()) !== -1;
      row.style.display = visible ? "" : "none";
    });
  }

  function buildCommandPalette(sidebar) {
    var links = qa("nav a", sidebar).map(function (a) {
      return { label: text(a), href: a.getAttribute("href") };
    });
    if (!links.length) return;

    var overlay = document.createElement("div");
    overlay.className = "admin-modal-overlay";
    overlay.id = "adminCommandOverlay";
    overlay.innerHTML =
      '<div class="admin-modal admin-command">' +
      '<h3>Quick Navigation</h3>' +
      '<input type="search" id="adminCommandInput" placeholder="Type to find a page..." />' +
      '<div class="admin-command-list" id="adminCommandList"></div>' +
      "</div>";
    document.body.appendChild(overlay);

    var input = q("#adminCommandInput", overlay);
    var list = q("#adminCommandList", overlay);
    var cursor = 0;
    var filtered = links.slice();

    function render() {
      list.innerHTML = "";
      filtered.forEach(function (item, idx) {
        var a = document.createElement("a");
        a.className = "admin-command-item" + (idx === cursor ? " active" : "");
        a.href = item.href;
        a.textContent = item.label;
        list.appendChild(a);
      });
    }

    function open() {
      overlay.classList.add("show");
      input.value = "";
      filtered = links.slice();
      cursor = 0;
      render();
      input.focus();
    }

    function close() {
      overlay.classList.remove("show");
    }

    document.addEventListener("keydown", function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === "k") {
        e.preventDefault();
        open();
      } else if (e.key === "Escape" && overlay.classList.contains("show")) {
        close();
      } else if (overlay.classList.contains("show") && e.key === "ArrowDown") {
        e.preventDefault();
        cursor = Math.min(filtered.length - 1, cursor + 1);
        render();
      } else if (overlay.classList.contains("show") && e.key === "ArrowUp") {
        e.preventDefault();
        cursor = Math.max(0, cursor - 1);
        render();
      } else if (overlay.classList.contains("show") && e.key === "Enter") {
        if (filtered[cursor]) {
          window.location.href = filtered[cursor].href;
        }
      }
    });

    input.addEventListener("input", function () {
      var qv = input.value.toLowerCase();
      filtered = links.filter(function (item) {
        return item.label.toLowerCase().indexOf(qv) !== -1;
      });
      cursor = 0;
      render();
    });

    overlay.addEventListener("click", function (e) {
      if (e.target === overlay) close();
    });
  }

  function buildDetailDrawer() {
    var drawer = document.createElement("aside");
    drawer.className = "admin-drawer";
    drawer.id = "adminDetailDrawer";
    drawer.innerHTML =
      '<button type="button" class="admin-nav-toggle" style="float:right" id="closeAdminDrawer">Close</button>' +
      "<h3>Record Details</h3>" +
      "<dl id=\"adminDrawerBody\"></dl>";
    document.body.appendChild(drawer);
    q("#closeAdminDrawer", drawer).addEventListener("click", function () {
      drawer.classList.remove("open");
    });
  }

  function makeRowsInspectable(table) {
    var headers = qa("thead th", table).map(function (h) {
      return text(h) || "Field";
    });
    qa("tbody tr", table).forEach(function (row) {
      if (q("td[colspan]", row)) return;
      row.style.cursor = "pointer";
      row.addEventListener("click", function (e) {
        if (e.target.closest("button, a, input, select, textarea, form")) {
          return;
        }
        var cells = qa("td", row).map(function (c) {
          return text(c);
        });
        var dl = q("#adminDrawerBody");
        if (!dl) return;
        dl.innerHTML = "";
        cells.forEach(function (val, idx) {
          var dt = document.createElement("dt");
          dt.textContent = headers[idx] || "Field " + (idx + 1);
          var dd = document.createElement("dd");
          dd.textContent = val || "-";
          dl.appendChild(dt);
          dl.appendChild(dd);
        });
        q("#adminDetailDrawer").classList.add("open");
      });
    });
  }

  function patchEmptyStates(content) {
    qa("td[colspan], .empty-messages", content).forEach(function (el) {
      if (q(".admin-empty-cta", el)) return;
      var a = document.createElement("a");
      a.href = "dashboard_admin.php";
      a.className = "admin-empty-cta";
      a.textContent = "Go To Dashboard";
      el.appendChild(a);
    });
  }

  function pretty(value) {
    return value
      .split("_")
      .map(function (x) {
        return x.charAt(0).toUpperCase() + x.slice(1);
      })
      .join(" ");
  }

  window.adminConfirm = function (message, onConfirm) {
    var overlay = document.createElement("div");
    overlay.className = "admin-modal-overlay show";
    var modal = document.createElement("div");
    modal.className = "admin-modal";
    var h3 = document.createElement("h3");
    h3.textContent = "Please Confirm";
    var p = document.createElement("p");
    p.textContent = String(message || "Are you sure?");
    var actions = document.createElement("div");
    actions.className = "admin-modal-actions";
    var cancelBtn = document.createElement("button");
    cancelBtn.type = "button";
    cancelBtn.id = "cancelAdminConfirm";
    cancelBtn.textContent = "Cancel";
    var okBtn = document.createElement("button");
    okBtn.type = "button";
    okBtn.className = "danger";
    okBtn.id = "okAdminConfirm";
    okBtn.textContent = "Confirm";
    actions.appendChild(cancelBtn);
    actions.appendChild(okBtn);
    modal.appendChild(h3);
    modal.appendChild(p);
    modal.appendChild(actions);
    overlay.appendChild(modal);
    document.body.appendChild(overlay);
    q("#cancelAdminConfirm", overlay).addEventListener("click", function () {
      overlay.remove();
    });
    q("#okAdminConfirm", overlay).addEventListener("click", function () {
      overlay.remove();
      if (typeof onConfirm === "function") onConfirm();
    });
    overlay.addEventListener("click", function (e) {
      if (e.target === overlay) overlay.remove();
    });
  };
})();
