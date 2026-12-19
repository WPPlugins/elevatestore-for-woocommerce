/*
 * Bulk Product Editor (design step).
 * Plain JS. Everything here works on the sample rows; saving, live data,
 * bulk apply and undo are connected to the server in the next steps.
 * @since 1.0.6
 */
(function () {
  "use strict";

  var cfg = window.esfwBpe || {};
  // The table's current filters (shared with Bulk Edit: "all results of the current filter").
  var bpeState = {};

  function $(selector, root) {
    return (root || document).querySelector(selector);
  }

  function $$(selector, root) {
    return Array.prototype.slice.call((root || document).querySelectorAll(selector));
  }

  function init() {
    var card = document.getElementById("bulk-product-editor-card");

    if (!card) {
      return;
    }

    var module = $(".esfw-bpe", card);

    initLayout(card);
    initToggle(card);
    initSubtabs(card);
    initTable(card, module);
    initColumns(card);
    initBulk(card);
    initModal(card);
    initTerms(card);
    initImages(card);
    initHistory(card);
    initToast();
  }

  /* ---------- Layout: hide the right sidebar on Manage Products and History ---------- */
  function initLayout(card) {
    var layout = $(".esfw-layout");
    var main = $(".esfw-main-content");

    if (!layout || !main) {
      return;
    }

    function sync() {
      var activeTab = $(".esfw-tab.active", card);
      var wide = card.classList.contains("active") && activeTab && activeTab.getAttribute("data-tab") !== "bpe-settings";
      layout.classList.toggle("esfw-bpe-wide", !!wide);
    }

    // The plugin's own tab code changes classes after clicks, so watch for that.
    new MutationObserver(sync).observe(main, { attributes: true, attributeFilter: ["class"], subtree: true });
    sync();
  }

  /* ---------- Master toggle: saved at once (AJAX) ---------- */
  function initToggle(card) {
    var toggle = $(".esfw-bpe-toggle", card);

    if (!toggle || !cfg.ajaxUrl) {
      return;
    }

    toggle.addEventListener("change", function () {
      var status = toggle.checked ? "yes" : "no";
      var body = new URLSearchParams({ action: "esfw_update_bpe_status", status: status, nonce: cfg.nonce });

      toggle.disabled = true;

      fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: body })
        .then(function (response) { return response.json(); })
        .then(function (json) {
          if (!json.success) {
            throw new Error("rejected");
          }

          // The list needs the module to be on: tell the table to load now.
          if (status === "yes") {
            document.dispatchEvent(new CustomEvent("esfw-bpe-enabled"));
          }
          var state = document.getElementById("esfw-bpe-state");

          if (state) {
            state.classList.toggle("is-on", json.data.status === "yes");
            state.classList.toggle("is-off", json.data.status !== "yes");
            state.textContent = json.data.status === "yes" ? (cfg.enabled || "Enabled") : (cfg.disabled || "Disabled");
          }
          var badge = $(".esfw-right-sidebar .esfw-status");

          if (badge) {
            badge.classList.toggle("enabled", json.data.status === "yes");
            badge.classList.toggle("disabled", json.data.status !== "yes");
            badge.textContent = json.data.status === "yes" ? (cfg.enabled || "Enabled") : (cfg.disabled || "Disabled");
          }
        })
        .catch(function () {
          toggle.checked = status !== "yes";
        })
        .then(function () {
          toggle.disabled = false;
        });
    });
  }

  /* ---------- Settings sub-tabs ---------- */
  function initSubtabs(card) {
    var tabs = $$(".esfw-bpe-subtab", card);
    var key = "esfw_bpe_subtab";

    function open(id) {
      if (!document.getElementById(id)) {
        return;
      }

      tabs.forEach(function (tab) {
        tab.classList.toggle("active", tab.getAttribute("data-subtab") === id);
      });

      $$(".esfw-bpe-subcontent", card).forEach(function (panel) {
        panel.classList.toggle("active", panel.id === id);
      });

      try { window.localStorage.setItem(key, id); } catch (e) { /* storage unavailable */ }
    }

    tabs.forEach(function (tab) {
      tab.addEventListener("click", function () { open(tab.getAttribute("data-subtab")); });
    });

    try {
      var saved = window.localStorage.getItem(key);
      if (saved) { open(saved); }
    } catch (e) { /* storage unavailable */ }

    // Reset asks first.
    $$(".esfw-bpe-reset", card).forEach(function (button) {
      button.addEventListener("click", function (event) {
        if (!window.confirm(cfg.confirmReset || "Reset this tab to its default settings?")) {
          event.preventDefault();
        }
      });
    });
  }

  /* ---------- Table: live products (AJAX), inline edit tracking, checks ---------- */
  function initTable(card, module) {
    var table = document.getElementById("esfw-bpe-table");
    var tbody = document.getElementById("esfw-bpe-tbody");

    if (!table || !tbody) {
      return;
    }

    var manage = document.getElementById("bpe-manage");
    var history = document.getElementById("bpe-history");
    var saveAll = document.getElementById("esfw-bpe-save-all");
    var badge = document.getElementById("esfw-bpe-unsaved");
    var count = document.getElementById("esfw-bpe-unsaved-count");
    var warn = module && module.getAttribute("data-warn-unsaved") === "yes";

    // The table lives inside the settings <form>. Keep its events away from the
    // form's "settings changed" reminder, and stop Enter from submitting the form.
    [manage, history].forEach(function (pane) {
      if (!pane) { return; }

      ["input", "change"].forEach(function (type) {
        pane.addEventListener(type, function (event) { event.stopPropagation(); });
      });

      pane.addEventListener("keydown", function (event) {
        if (event.key === "Enter" && event.target.tagName === "INPUT") {
          event.preventDefault();
        }
      });
    });

    /* ----- Row helpers ----- */
    function rowOf(el) { return el.closest("tr.esfw-bpe-row"); }

    function valueOf(input) {
      return input.type === "checkbox" ? (input.checked ? "yes" : "no") : input.value;
    }

    // Mark a row as edited when any of its cells differs from the saved value.
    function updateRow(row) {
      var edited = $$("[data-original]", row).some(function (el) {
        var original = el.getAttribute("data-original");

        if (el.hasAttribute("data-value")) {
          return el.getAttribute("data-value") !== original;
        }

        return valueOf(el) !== original;
      });

      row.classList.toggle("is-edited", edited);
      validate(row);
      refreshCount();
    }

    function refreshCount() {
      var edited = $$("tr.esfw-bpe-row.is-edited", table).length;
      count.textContent = edited;
      badge.hidden = edited === 0;
      saveAll.disabled = edited === 0;
    }

    function cellValue(row, field) {
      var el = $('[data-field="' + field + '"]', row);
      return el ? el.value : "";
    }

    // Live row checks: duplicate SKU and sale price above regular price.
    // (The server checks again when saving.)
    function validate(row) {
      var message = "";
      var sku = cellValue(row, "sku").trim().toLowerCase();
      var regular = parseFloat(cellValue(row, "regular_price"));
      var sale = parseFloat(cellValue(row, "sale_price"));

      if (sku) {
        $$("tr.esfw-bpe-row", table).forEach(function (other) {
          if (other !== row && cellValue(other, "sku").trim().toLowerCase() === sku) {
            message = cfg.dupSku || "This SKU is already used by another product.";
          }
        });
      }

      if (!message && !isNaN(regular) && !isNaN(sale) && sale > regular) {
        message = cfg.salePrice || "Sale price cannot be higher than regular price.";
      }

      setError(row, message);
    }

    // Show (or clear) the red message under a row. Used by the live checks
    // above and by the errors the server sends back when saving.
    function setError(row, message) {
      var id = row.getAttribute("data-id");
      var next = row.nextElementSibling;
      var box = next && next.classList.contains("esfw-bpe-error-row") && next.getAttribute("data-error-for") === id ? next : null;

      row.classList.toggle("has-error", !!message);

      if (message) {
        if (!box) {
          box = document.createElement("tr");
          box.className = "esfw-bpe-error-row";
          box.setAttribute("data-error-for", id);
          box.innerHTML = '<td colspan="99"><span class="dashicons dashicons-warning"></span> <span class="esfw-bpe-error-text"></span></td>';
          row.parentNode.insertBefore(box, row.nextSibling);
        }

        $(".esfw-bpe-error-text", box).textContent = message;
      } else if (box) {
        box.parentNode.removeChild(box);
      }
    }

    // Typing in any cell. Events are delegated, so rows loaded later work too.
    table.addEventListener("input", function (event) {
      var row = rowOf(event.target);
      if (row && event.target.matches("[data-original]")) { updateRow(row); }
    });

    table.addEventListener("change", function (event) {
      var row = rowOf(event.target);
      if (row && event.target.matches("[data-original]")) { updateRow(row); }
    });

    // Variations expand: show or hide the variation rows of that product.
    table.addEventListener("click", function (event) {
      var button = event.target.closest(".esfw-bpe-expand");

      if (!button) { return; }

      var row = rowOf(button);
      var open = button.getAttribute("aria-expanded") !== "true";

      button.setAttribute("aria-expanded", open ? "true" : "false");
      $$('tr.esfw-bpe-variation[data-parent="' + row.getAttribute("data-id") + '"]', table).forEach(function (child) {
        child.hidden = !open;
      });
    });

    /* ----- Row selection ----- */
    var checkAll = document.getElementById("esfw-bpe-check-all");

    function selectedCount() {
      var selected = $$(".esfw-bpe-check:checked", table);

      $$("tr.esfw-bpe-row", table).forEach(function (row) {
        var box = $(".esfw-bpe-check", row);
        row.classList.toggle("is-selected", !!(box && box.checked));
      });

      var label = document.getElementById("esfw-bpe-selected-count");

      if (label) { label.textContent = selected.length; }
    }

    table.addEventListener("change", function (event) {
      if (event.target.classList.contains("esfw-bpe-check")) { selectedCount(); }
    });

    if (checkAll) {
      checkAll.addEventListener("change", function () {
        $$("tr.esfw-bpe-row:not([hidden]) .esfw-bpe-check", table).forEach(function (box) { box.checked = checkAll.checked; });
        selectedCount();
      });
    }

    /* ----- Loading products from the server ----- */
    var search = document.getElementById("esfw-bpe-search");
    var showing = document.getElementById("esfw-bpe-showing");
    var pageLabel = document.getElementById("esfw-bpe-page-label");
    var prev = document.getElementById("esfw-bpe-prev");
    var next = document.getElementById("esfw-bpe-next");

    // Everything the server needs to know to build the current page.
    // orderby and order stay empty until the user clicks a column: the server then uses the Settings default.
    var state = { page: 1, search: "", category: "", type: "", status: "", stock: "all", orderby: "", order: "" };
    bpeState = state;
    var lastLoad = 0;
    var requestId = 0;
    var searchTimer = null;
    var loading = false;

    // "Page %1$s of %2$s" style texts from PHP.
    function format(text, values) {
      return String(text).replace(/%(\d)\$s/g, function (match, index) {
        return values[Number(index) - 1];
      });
    }

    function hasEdits() {
      return $$("tr.esfw-bpe-row.is-edited", table).length > 0;
    }

    // Changing page or filter drops unsaved edits: ask first.
    function canLeave() {
      if (warn && hasEdits()) {
        return window.confirm(cfg.discardEdits || "You have unsaved changes. Discard them and continue?");
      }

      return true;
    }

    function showMessage(text) {
      var colspan = $$("thead th", table).length || 99;
      var row = document.createElement("tr");
      var cell = document.createElement("td");

      row.className = "esfw-bpe-empty";
      cell.colSpan = colspan;
      cell.textContent = text;
      row.appendChild(cell);
      tbody.innerHTML = "";
      tbody.appendChild(row);
    }

    // Summary cards and stock chips: every element with data-count="all|instock|low|out".
    function setCounts(counts) {
      $$("[data-count]", card).forEach(function (el) {
        var key = el.getAttribute("data-count");

        if (counts && counts[key] !== undefined) {
          el.textContent = counts[key];
        }
      });
    }

  // withCounts = false when only the page changes: the summary numbers do not change then.
    function load(withCounts) {
      // Only the newest request may draw (a slow older answer is ignored).
      var id = ++requestId;

      // Give feedback at once and block double clicks while the page is loading.
      loading = true;
      prev.disabled = true;
      next.disabled = true;
      pageLabel.textContent = cfg.loading || "Loading...";

      var body = new URLSearchParams({
        action: "esfw_bpe_list",
        nonce: cfg.ajaxNonce,
        counts: withCounts === false ? "0" : "1",
        page: state.page,
        search: state.search,
        category: state.category,
        type: state.type,
        status: state.status,
        stock: state.stock
      });

      if (state.orderby) {
        body.append("orderby", state.orderby);
        body.append("order", state.order);
      }

      table.classList.add("is-loading");

      return fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: body })
        .then(function (response) { return response.json(); })
        .then(function (json) {
          if (id !== requestId) { return; }

          if (!json.success) { throw new Error("rejected"); }

          var data = json.data;

          tbody.innerHTML = data.html;
          var filterCount = document.getElementById("esfw-bpe-filter-count");
          if (filterCount) { filterCount.textContent = data.total; }
          state.page = data.page;
          lastLoad = Date.now();
          setCounts(data.counts);
          showSort(data.orderby, data.order);

          showing.textContent = data.total
            ? format(cfg.showing || "Showing %1$s-%2$s of %3$s products", [data.from, data.to, data.total])
            : "";
          pageLabel.textContent = format(cfg.pageOf || "Page %1$s of %2$s", [data.page, data.pages]);
          prev.disabled = data.page <= 1;
          next.disabled = data.page >= data.pages;

          if (checkAll) { checkAll.checked = false; }

          refreshCount();
          selectedCount();
        })
        .catch(function () {
          if (id === requestId) {
            showMessage(cfg.loadError || "Could not load products. Please reload the page.");
            prev.disabled = state.page <= 1;
            next.disabled = false;
          }
        })
        .then(function () {
          if (id === requestId) {
            loading = false;
            table.classList.remove("is-loading");
          }
        });
    }

    // Arrow on the header of the column the list is sorted by.
    function showSort(orderby, order) {
      state.orderby = orderby;
      state.order = order;

      $$("th[data-sort]", table).forEach(function (th) {
        var active = th.getAttribute("data-sort") === orderby;

        th.classList.toggle("is-sorted", active);
        th.setAttribute("data-dir", active ? order : "");
        th.setAttribute("aria-sort", active ? (order === "asc" ? "ascending" : "descending") : "none");
      });
    }

    // Go to page 1 with a changed filter. Returns false when the user cancels.
    function applyState(changes) {
      if (!canLeave()) { return false; }

      Object.keys(changes).forEach(function (key) { state[key] = changes[key]; });
      state.page = 1;
      load();

      return true;
    }

    // Search: wait until the user stops typing.
    if (search) {
      search.addEventListener("input", function () {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
          var term = search.value.trim();

          if (term !== state.search && !applyState({ search: term })) {
            search.value = state.search;
          }
        }, 350);
      });
    }

    // Category, type and status dropdowns (data-filter="category|type|status").
    var filterValues = { category: "", type: "", status: "" };

    $$("[data-filter]", card).forEach(function (select) {
      select.addEventListener("change", function () {
        var key = select.getAttribute("data-filter");
        var change = {};

        change[key] = select.value;

        if (applyState(change)) {
          filterValues[key] = select.value;
        } else {
          select.value = filterValues[key];
        }
      });
    });

    // Stock chips.
    $$(".esfw-bpe-chip", card).forEach(function (chip) {
      chip.addEventListener("click", function () {
        var value = chip.getAttribute("data-stock");

        if (value === state.stock) { return; }

        if (applyState({ stock: value })) {
          $$(".esfw-bpe-chip", card).forEach(function (other) { other.classList.toggle("active", other === chip); });
        }
      });
    });

    // Click a column title to sort. Click again to reverse.
    function sortBy(th) {
      var name = th.getAttribute("data-sort");
      var order = state.orderby === name && state.order === "asc" ? "desc" : "asc";

      applyState({ orderby: name, order: order });
    }

    $$("th[data-sort]", table).forEach(function (th) {
      th.addEventListener("click", function () { sortBy(th); });
      th.addEventListener("keydown", function (event) {
        if (event.key === "Enter" || event.key === " ") {
          event.preventDefault();
          sortBy(th);
        }
      });
    });

    // Refresh button: pick up products added, changed or deleted elsewhere (for example on the Products page).
    var refresh = document.getElementById("esfw-bpe-refresh");

    if (refresh) {
      refresh.addEventListener("click", function () {
        if (canLeave()) { load(); }
      });
    }

    // Coming back to this browser tab: refresh by itself, but never when there are
    // unsaved edits, and not more often than every 20 seconds.
    document.addEventListener("visibilitychange", function () {
      var visible = document.visibilityState === "visible" && table.offsetParent !== null;

      if (visible && lastLoad && !hasEdits() && Date.now() - lastLoad > 20000) {
        load();
      }
    });

    // Pagination.
    prev.addEventListener("click", function () {
      if (loading) { return; }
      if (canLeave()) { state.page = Math.max(1, state.page - 1); load(false); }
    });

    next.addEventListener("click", function () {
      if (loading) { return; }
      if (canLeave()) { state.page = state.page + 1; load(false); }
    });

    /* ----- Save all ----- */
    var batchSize = parseInt(module && module.getAttribute("data-batch-size"), 10) || 20;

    // The changed fields of one edited row (only what differs from the saved value).
    function collectChanges(row) {
      var fields = {};
      var dims = [];
      var dimsChanged = false;

      $$("[data-original]", row).forEach(function (el) {
        if (el.disabled) { return; }

        var key = el.getAttribute("data-field");
        var original = el.getAttribute("data-original");
        var current = el.hasAttribute("data-value") ? el.getAttribute("data-value") : valueOf(el);

        // Length, width and height are three inputs but one field.
        if (key === "dimensions") {
          dims.push(current);
          dimsChanged = dimsChanged || current !== original;
          return;
        }

        if (current !== original) {
          fields[key] = current;
        }
      });

      if (dimsChanged) {
        fields.dimensions = dims;
      }

      return { id: Number(row.getAttribute("data-id")), fields: fields };
    }

    function postChanges(chunk, batchId) {
      var body = new URLSearchParams({ action: "esfw_bpe_save", nonce: cfg.ajaxNonce, changes: JSON.stringify(chunk) });

      if (batchId) {
        body.append("batch_id", batchId);
      }

      return fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: body })
        .then(function (response) { return response.json(); })
        .then(function (json) {
          if (!json.success) {
            throw new Error((json.data && json.data.message) || "save failed");
          }

          return json.data;
        });
    }

    // Short text for the description button: first words, no HTML tags.
    function excerptOf(html) {
      var holder = document.createElement("div");
      var words;

      holder.innerHTML = html;
      words = (holder.textContent || "").trim().split(/\s+/).filter(Boolean);

      return words.length ? words.slice(0, 4).join(" ") + (words.length > 4 ? "…" : "") : "—";
    }

    // Put the values the server stored into the row and mark the row as saved.
    function applyRow(row, data) {
      var dimIndex = 0;

      $$("[data-original]", row).forEach(function (el) {
        var key = el.getAttribute("data-field");
        var value = key === "dimensions" ? (data.dim || [])[dimIndex++] : data[key];

        if (value === undefined || value === null) { return; }

        value = String(value);

               if (el.hasAttribute("data-value")) {
          el.setAttribute("data-value", value);

          var excerpt = $(".esfw-bpe-excerpt", el);

          if (excerpt) {
            excerpt.textContent = el.classList.contains("esfw-bpe-terms-open")
              ? (data[key + "_names"] || "—")
              : excerptOf(value);
          }

          if (el.classList.contains("esfw-bpe-image-open")) {
            el.innerHTML = data.image_url ? '<img alt="">' : '<span class="dashicons dashicons-format-image"></span>';

            if (data.image_url) { $("img", el).src = data.image_url; }

            var clearButton = $(".esfw-bpe-image-clear", el.parentNode);

            if (clearButton) { clearButton.hidden = value === ""; }
          }
        } else if (el.type === "checkbox") {
          el.checked = value === "yes";
        } else {
          el.value = value;
        }

        el.setAttribute("data-original", value);
      });

      // Stock badge of this row.
      if (data.bucket) {
        var badgeEl = $(".esfw-bpe-badge", row);

        row.setAttribute("data-stock", data.bucket);

        if (badgeEl) {
          badgeEl.className = "esfw-bpe-badge is-" + data.bucket;
          badgeEl.textContent = data.bucket_label;
        }
      }

      updateRow(row);
    }

    // Send every edited row in batches ("Rows saved per batch"), one after the other.
    function runSave() {
      var items = $$("tr.esfw-bpe-row.is-edited", table).map(collectChanges).filter(function (item) {
        return Object.keys(item.fields).length > 0;
      });

      if (!items.length) {
        toast(cfg.nothingToSave || "Nothing to save.");
        return;
      }

      var chunks = [];
      var batchId = "";
      var saved = 0;
      var failed = 0;
      var chain = Promise.resolve();

      for (var i = 0; i < items.length; i += batchSize) {
        chunks.push(items.slice(i, i + batchSize));
      }

      saveAll.disabled = true;

      chunks.forEach(function (chunk) {
        chain = chain.then(function () {
          return postChanges(chunk, batchId).then(function (data) {
            batchId = data.batch_id; // every chunk joins the same History batch

            data.results.forEach(function (result) {
              var row = $('tr.esfw-bpe-row[data-id="' + result.id + '"]', table);

              if (!row) { return; }

              if (result.ok) {
                saved++;

                if (result.row) { applyRow(row, result.row); }
              } else {
                failed++;
                setError(row, result.errors.join(" "));
              }
            });

            setCounts(data.counts);
          });
        });
      });

      chain
        .then(function () {

           if (failed === 0) {
              var savedText = saved === 1
              ? "1 row saved."
              : format(cfg.saved || "%1$s rows saved.", [saved]);
            showDoneBox(savedText, [], false);
            load(); // reload the page so badges, counts and sorting are right
          } else {
            var failText = format(cfg.savedWithErrors || "%1$s rows saved, %2$s need attention.", [saved, failed]);
            showDoneBox(failText, [cfg.fixErrors || "Fix the highlighted rows, then press Save all changes again."], true);
          }

        })
        .catch(function () {
          toast(cfg.saveError || "Saving stopped because of an error. Reload the page to see what was saved.");
        })
        .then(function () {
          refreshCount();
        });
    }

    saveAll.addEventListener("click", function () {
      if ($$("tr.esfw-bpe-row.has-error", table).length) {
        toast(cfg.fixErrors || "Fix the highlighted rows before saving.");
        return;
      }

      runSave();
    });

    // Warn before leaving with unsaved edits.
    window.addEventListener("beforeunload", function (event) {
      if (warn && hasEdits()) {
        event.preventDefault();
        event.returnValue = "";
      }
    });

    // First load, only when the module is on. If it is switched on later
    // (toggle at the top), initToggle fires "esfw-bpe-enabled".
    var toggle = $(".esfw-bpe-toggle", card);

    if (toggle && toggle.checked) {
      load();
    }

    document.addEventListener("esfw-bpe-enabled", function () { load(); });
    // Bulk Edit asks for a fresh table after it has changed products.
    document.addEventListener("esfw-bpe-reload", function () { load(); });

    refreshCount();
  }

  /* ---------- Columns panel: show or hide columns, saved per user ---------- */
  function initColumns(card) {
    var button = document.getElementById("esfw-bpe-columns-btn");
    var pop = document.getElementById("esfw-bpe-columns-pop");

    // Popup markup missing, nothing to do.
    if (!button || !pop) {
      return;
    }

    // Show or hide one column (header cell and every row cell) right away.
    function apply(box) {
      $$('[data-col="' + box.getAttribute("data-col-toggle") + '"]', card).forEach(function (cell) {
        cell.classList.toggle("is-hidden", !box.checked);
      });
    }

    // Small helper: send one AJAX request with the security nonce.
    function post(extra) {
      var body = new URLSearchParams(Object.assign({ nonce: cfg.ajaxNonce }, extra));
      return fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: body });
    }

    var saveTimer = null;

    // Save the user's choice to the server (user meta).
    // Waits 400 ms, so ticking several boxes quickly sends only ONE request.
    function saveChoice() {
      clearTimeout(saveTimer);
      saveTimer = setTimeout(function () {
        var body = new URLSearchParams({ action: "esfw_bpe_save_columns", nonce: cfg.ajaxNonce });

        // Send every checkbox as columns[field] = yes / no.
        $$("[data-col-toggle]", pop).forEach(function (box) {
          body.append("columns[" + box.getAttribute("data-col-toggle") + "]", box.checked ? "yes" : "no");
        });

        fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: body });
      }, 400);
    }

    // Open or close the popup from the Columns button.
    button.addEventListener("click", function () {
      pop.hidden = !pop.hidden;
      button.setAttribute("aria-expanded", pop.hidden ? "false" : "true");
    });

    // Tick or untick a column: change the table at once, then save it.
    $$("[data-col-toggle]", pop).forEach(function (box) {
      box.addEventListener("change", function (event) {
        event.stopPropagation();
        apply(box);
        saveChoice();
      });
    });

    // Reset to default: go back to the admin's Settings > Fields & Columns > Show
    // values (data-default), then delete this user's saved choice on the server.
    document.getElementById("esfw-bpe-columns-reset").addEventListener("click", function () {
      $$("[data-col-toggle]", pop).forEach(function (box) {
        box.checked = box.getAttribute("data-default") === "yes";
        apply(box);
      });
      post({ action: "esfw_bpe_reset_columns" });
    });

    // Close button. The panel stays open while the user works, like the Bulk Edit panel.
    document.getElementById("esfw-bpe-columns-close").addEventListener("click", function () {
      pop.hidden = true;
      button.setAttribute("aria-expanded", "false");
    });
  }

    /* ---------- Bulk edit panel ---------- */
  function initBulk(card) {
    var button = document.getElementById("esfw-bpe-bulk-btn");
    var panel = document.getElementById("esfw-bpe-bulk-panel");

    if (!button || !panel) {
      return;
    }

    var table = document.getElementById("esfw-bpe-table");
    var module = $(".esfw-bpe", card);
    var needConfirm = !module || module.getAttribute("data-confirm-bulk") === "yes";
    var warn = module && module.getAttribute("data-warn-unsaved") === "yes";
    var batchSize = parseInt(module && module.getAttribute("data-batch-size"), 10) || 20;
    var config = { fields: [], ops: {} };

    try { config = JSON.parse(panel.getAttribute("data-bulk") || "{}"); } catch (e) { /* keep the empty config */ }

    var fieldsList = config.fields || [];
    var ops = config.ops || {};

    var action = document.getElementById("esfw-bpe-bulk-action");
    var fieldSelect = document.getElementById("esfw-bpe-bulk-field");
    var valueText = document.getElementById("esfw-bpe-bulk-value");
    var valueList = document.getElementById("esfw-bpe-bulk-value-list");
    var valueLabel = $('label[for="esfw-bpe-bulk-value"]', panel);
    var result = document.getElementById("esfw-bpe-bulk-result");
    var summary = document.getElementById("esfw-bpe-bulk-summary");
    var rows = document.getElementById("esfw-bpe-bulk-rows");
    var progress = document.getElementById("esfw-bpe-bulk-progress");
    var previewButton = document.getElementById("esfw-bpe-bulk-preview");
    var apply = document.getElementById("esfw-bpe-bulk-apply");

    var plan = null; // what the preview checked: the product ids and the action
    var busy = false;

    function format(text, values) {
      return String(text).replace(/%(\d)\$s/g, function (match, index) {
        return values[Number(index) - 1];
      });
    }

    function post(body) {
      return fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: body })
        .then(function (response) { return response.json(); })
        .then(function (json) {
          if (!json.success) {
            throw new Error((json.data && json.data.message) || "request failed");
          }

          return json.data;
        });
    }

    function currentField() {
      return fieldsList.filter(function (field) { return field.key === fieldSelect.value; })[0] || null;
    }

    // The value box is a list for "Set to a value" on list fields (status, brand...), else a text box.
    function showValueInput() {
      var field = currentField();
      var isList = action.value === "set" && field && field.kind === "list";

      valueText.hidden = !!isList;
      valueList.hidden = !isList;

      if (isList) {
        valueList.innerHTML = "";

        field.choices.forEach(function (choice) {
          var option = document.createElement("option");

          option.value = choice.value;
          option.textContent = choice.label;
          valueList.appendChild(option);
        });
      }
    }

    // Only the fields the chosen action can be used on.
    function buildFields() {
      var kinds = ops[action.value] || [];
      var previous = fieldSelect.value;

      fieldSelect.innerHTML = "";

      fieldsList.forEach(function (field) {
        if (kinds.indexOf(field.kind) === -1) { return; }

        var option = document.createElement("option");

        option.value = field.key;
        option.textContent = field.label;
        fieldSelect.appendChild(option);
      });

      if (previous && $('option[value="' + previous + '"]', fieldSelect)) {
        fieldSelect.value = previous;
      }

      showValueInput();
    }

    // Any change in the panel makes the old preview invalid.
    function invalidate() {
      if (busy) { return; }

      plan = null;
      result.hidden = true;
      apply.disabled = true;
      progress.textContent = "";
    }

    function showFields() {
      var current = action.value;

      $$("[data-for]", panel).forEach(function (field) {
        field.hidden = field.getAttribute("data-for").split(" ").indexOf(current) === -1;
      });

      var labelKey = "data-label-" + current;

      if (valueLabel && valueLabel.hasAttribute(labelKey)) {
        valueLabel.textContent = valueLabel.getAttribute(labelKey);
      }

      buildFields();
      invalidate();
    }

    function byId(id) {
      return document.getElementById(id);
    }

    // The action as name/value pairs (sent with the preview and with every batch).
    function requestPairs() {
      var op = action.value;
      var field = currentField();
      var pairs = [["op", op]];

      if (["set", "change", "percent", "replace", "affix"].indexOf(op) !== -1) {
        pairs.push(["field", fieldSelect.value]);
      }

      if (op === "set" || op === "change" || op === "percent") {
        pairs.push(["value", op === "set" && field && field.kind === "list" ? valueList.value : valueText.value]);
      }

      if (op === "replace") {
        pairs.push(["find", byId("esfw-bpe-bulk-find").value], ["with", byId("esfw-bpe-bulk-with").value]);
      }

      if (op === "affix") {
        pairs.push(["prefix", byId("esfw-bpe-bulk-prefix").value], ["suffix", byId("esfw-bpe-bulk-suffix").value]);
      }

      if (op === "copy") {
        pairs.push(["from", byId("esfw-bpe-bulk-from").value], ["to", byId("esfw-bpe-bulk-to").value]);
      }

      if (op === "code") {
        pairs.push(["mode", byId("esfw-bpe-bulk-code").value]);
      }

      return pairs;
    }

    function scope() {
      var chosen = $('input[name="esfw_bpe_scope_ui"]:checked', panel);

      return chosen ? chosen.value : "selected";
    }

    function selectedIds() {
      return $$(".esfw-bpe-check:checked", table).map(function (box) {
        return Number(box.closest("tr").getAttribute("data-id"));
      });
    }

    function addRow(name, fieldLabel, before, afterNode) {
      var tr = document.createElement("tr");

      [name, fieldLabel, before].forEach(function (text) {
        var td = document.createElement("td");

        td.textContent = text;
        tr.appendChild(td);
      });

      var last = document.createElement("td");

      last.appendChild(afterNode);
      tr.appendChild(last);
      rows.appendChild(tr);
    }

      button.addEventListener("click", function () {
      panel.hidden = !panel.hidden;
      button.setAttribute("aria-expanded", panel.hidden ? "false" : "true");
    });

    document.getElementById("esfw-bpe-bulk-cancel").addEventListener("click", function () {
      panel.hidden = true;
      button.setAttribute("aria-expanded", "false");
    });

    action.addEventListener("change", showFields);

    fieldSelect.addEventListener("change", showValueInput);

    // ----- Preview: the server checks the first products and saves nothing -----
    previewButton.addEventListener("click", function () {
      if (busy) { return; }

      var chosen = scope();
      var ids = chosen === "selected" ? selectedIds() : [];

      if (chosen === "selected" && !ids.length) {
        toast(cfg.selectRows || "Select at least one row first.");
        return;
      }

      var pairs = requestPairs();
      var body = new URLSearchParams({ action: "esfw_bpe_bulk_preview", nonce: cfg.ajaxNonce, scope: chosen, ids: JSON.stringify(ids) });

      pairs.forEach(function (pair) { body.append(pair[0], pair[1]); });

      if (chosen === "filter") {
        ["search", "category", "type", "status", "stock"].forEach(function (key) {
          body.append(key, (bpeState && bpeState[key]) || "");
        });
      }

      busy = true;
      previewButton.disabled = true;

      post(body)
        .then(function (data) {
          rows.innerHTML = "";

          data.sample.forEach(function (item) {
            var after = document.createElement("span");

            if (item.status === "skip") {
              after.className = "esfw-bpe-skip";
              after.textContent = (cfg.skipped || "Skipped") + ": " + item.note;
            } else if (item.status === "same") {
              after.className = "esfw-bpe-muted";
              after.textContent = cfg.noChange || "No change";
            } else {
              after.className = "esfw-bpe-after";
              after.textContent = item.after;
            }

            addRow(item.name, data.field_label, item.before, after);
          });

          summary.textContent = format(
            cfg.bulkSummary || "%1$s products will be checked. Showing the first %2$s.",
            [data.total, data.sample.length]
          );

          plan = { ids: data.ids, pairs: pairs };
          progress.textContent = "";
          result.hidden = false;
          apply.disabled = false;
        })
        .catch(function (error) {
          toast(error.message || cfg.checkError || "Could not check the products.");
        })
        .then(function () {
          busy = false;
          previewButton.disabled = false;
        });
    });

    
    

       // Small confirmation pop-up: Cancel / Yes, apply.
    function askConfirm(message, onYes) {
      var overlay = document.createElement("div");
      var box = document.createElement("div");
      var title = document.createElement("strong");
      var text = document.createElement("p");
      var actions = document.createElement("div");
      var noBtn = document.createElement("button");
      var yesBtn = document.createElement("button");

      overlay.className = "esfw-bpe-confirm-pop";
      box.className = "esfw-bpe-confirm-box";
      box.setAttribute("role", "dialog");
      box.setAttribute("aria-modal", "true");
      actions.className = "esfw-bpe-confirm-actions";

      title.textContent = cfg.confirmTitle ||"Confirm bulk edit";
      text.textContent = message;

      noBtn.type = "button";
      noBtn.className = "button";
      noBtn.textContent = cfg.cancel || "Cancel";

      yesBtn.type = "button";
      yesBtn.className = "button button-primary";
      yesBtn.textContent = cfg.confirmYes || "Yes, apply";

      function close() {
        document.removeEventListener("keydown", onKey);

        if (overlay.parentNode) { overlay.parentNode.removeChild(overlay); }
      }

      function onKey(event) {
        if (event.key === "Escape") { close(); }
      }

      noBtn.addEventListener("click", close);
      yesBtn.addEventListener("click", function () { close(); onYes(); });
      overlay.addEventListener("click", function (event) {
        if (event.target === overlay) { close(); }
      });
      document.addEventListener("keydown", onKey);

      actions.appendChild(noBtn);
      actions.appendChild(yesBtn);
      box.appendChild(title);
      box.appendChild(text);
      box.appendChild(actions);
      overlay.appendChild(box);
      document.body.appendChild(overlay);
      noBtn.focus();
    }

    // Apply: ask first when "Confirm bulk changes" is ON.
    apply.addEventListener("click", function () {
      if (!plan || busy) { return; }

      if (!needConfirm) {
        runApply();
        return;
      }

      askConfirm(
        format(cfg.confirmText || "Are you sure you want to update %1$s product(s)? You can undo this later from History.", [plan.ids.length]),
        runApply
      );
    });

    // ----- Apply: batches, one after the other, under one History batch -----
    function runApply() {
      if (!plan || busy) { return; }

      if (warn && table && table.querySelector("tr.esfw-bpe-row.is-edited")
        && !window.confirm(cfg.discardEdits || "You have unsaved changes. Discard them and continue?")) {
        return;
      }

      var ids = plan.ids.slice();
      var pairs = plan.pairs;
      var chunks = [];
      var totals = { changed: 0, same: 0, skipped: 0 };
      var messages = [];
      var batchId = "";
      var done = 0;
      var chain = Promise.resolve();

      for (var i = 0; i < ids.length; i += batchSize) {
        chunks.push(ids.slice(i, i + batchSize));
      }

      busy = true;
      apply.disabled = true;
      previewButton.disabled = true;

      chunks.forEach(function (chunk) {
        chain = chain.then(function () {
          var body = new URLSearchParams({ action: "esfw_bpe_bulk_apply", nonce: cfg.ajaxNonce, ids: JSON.stringify(chunk) });

          pairs.forEach(function (pair) { body.append(pair[0], pair[1]); });

          if (batchId) { body.append("batch_id", batchId); }

          return post(body).then(function (data) {
            batchId = data.batch_id;
            totals.changed += data.changed;
            totals.same += data.same;
            totals.skipped += data.skipped;
            messages = messages.concat(data.messages || []);
            done += chunk.length;
            progress.textContent = format(cfg.bulkProgress || "Done %1$s of %2$s...", [done, ids.length]);
          });
        });
      });

        chain
        .then(function () {
          var text = format(
            cfg.bulkDone || "Bulk edit finished: %1$s changed, %2$s unchanged, %3$s skipped.",
            [totals.changed, totals.same, totals.skipped]
          );

          // Clear the preview, close the panel and show a clear "done" box above the table.
          plan = null;
          rows.innerHTML = "";
          result.hidden = true;
          progress.textContent = "";
          panel.hidden = true;
          button.setAttribute("aria-expanded", "false");
          showDoneBox(text, messages, totals.skipped > 0 || messages.length > 0);

          document.dispatchEvent(new CustomEvent("esfw-bpe-reload"));
        })
        .catch(function (error) {
          toast(error.message || cfg.bulkSaveError || "Bulk edit stopped because of an error. Reload the page to see what was saved.");
        })
        .then(function () {
          busy = false;
          previewButton.disabled = false;
          apply.disabled = true;
        });
    }

    // Panel fields have no name attribute; keep their events away from the settings form.
    ["input", "change"].forEach(function (type) {
      panel.addEventListener(type, function (event) {
        event.stopPropagation();
        invalidate();
      });
    });

    showFields();
  }

    /* ---------- Description popup (WordPress editor: Visual + Text) ---------- */
  function initModal(card) {
    var modal = document.getElementById("esfw-bpe-modal");

    if (!modal) {
      return;
    }

    var EID = "esfw-bpe-modal-text";
    var text = document.getElementById(EID);
    var title = document.getElementById("esfw-bpe-modal-title");
    var current = null;
    var touched = false;

    function editor() {
      return window.tinymce ? window.tinymce.get(EID) : null;
    }

    // Text tab me typing ko bhi "changed" maano.
    if (text) {
      text.addEventListener("input", function () { touched = true; });
    }

    function setContent(value) {
      var ed = editor();

      touched = false;

      if (ed) {
        if (window.switchEditors) { window.switchEditors.go(EID, "tmce"); }
        ed.setContent(value);
        ed.setDirty(false);
        ed.focus();
      } else if (text) {
        text.value = value;
        text.focus();
      }
    }

    function getContent() {
      var ed = editor();

      if (ed && !ed.isHidden()) {
        return { value: ed.getContent(), changed: touched || ed.isDirty() };
      }

      return { value: text.value, changed: touched };
    }

    function plainExcerpt(html) {
      var holder = document.createElement("div");
      var words;

      holder.innerHTML = html;
      words = (holder.textContent || "").trim().split(/\s+/).filter(Boolean);

      return words.length ? words.slice(0, 4).join(" ") + (words.length > 4 ? "…" : "") : "—";
    }

    function close() {
      modal.hidden = true;
      current = null;
    }

    card.addEventListener("click", function (event) {
      var opener = event.target.closest(".esfw-bpe-popup-open");

      if (!opener || opener.disabled) {
        return;
      }

      var row = opener.closest("tr.esfw-bpe-row");
      var th = $('th[data-col="' + opener.getAttribute("data-field") + '"]', card);

      current = opener;
      title.textContent = (th ? th.textContent.trim() : "Edit") + (row ? " – " + (($(".esfw-bpe-col-name input, .esfw-bpe-varname", row) || {}).value || ($(".esfw-bpe-varname", row) || {}).textContent || "") : "");
      modal.hidden = false;
      setContent(opener.getAttribute("data-value"));
    });

    document.getElementById("esfw-bpe-modal-apply").addEventListener("click", function () {
      if (current) {
        var result = getContent();

        // Kuch badla hi nahi, to row ko "edited" mat banao.
        if (result.changed) {
          current.setAttribute("data-value", result.value);
          $(".esfw-bpe-excerpt", current).textContent = plainExcerpt(result.value);
          current.dispatchEvent(new Event("change", { bubbles: true }));
        }
      }

      close();
    });

    ["esfw-bpe-modal-cancel", "esfw-bpe-modal-close"].forEach(function (id) {
      document.getElementById(id).addEventListener("click", close);
    });

    $(".esfw-bpe-modal-overlay", modal).addEventListener("click", close);

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) { close(); }
    });
  }
  /* ---------- Categories popup (checkbox list) ---------- */
  function initTerms(card) {
    var modal = document.getElementById("esfw-bpe-terms-modal");

    if (!modal) {
      return;
    }

    var title = document.getElementById("esfw-bpe-terms-title");
    var search = document.getElementById("esfw-bpe-terms-search");
    var checks = $$(".esfw-bpe-terms-check", modal);
    var current = null;

    function close() {
      modal.hidden = true;
      current = null;
    }

    card.addEventListener("click", function (event) {
      var opener = event.target.closest(".esfw-bpe-terms-open");

      if (!opener || opener.disabled) {
        return;
      }

      var row = opener.closest("tr.esfw-bpe-row");
      var ids = opener.getAttribute("data-value").split(",").filter(Boolean);
      var nameInput = row ? $(".esfw-bpe-col-name input", row) : null;

      current = opener;
      title.textContent = (cfg.categories || "Categories") + (nameInput ? " – " + nameInput.value : "");
      search.value = "";

      checks.forEach(function (box) {
        box.checked = ids.indexOf(box.value) !== -1;
        box.closest("label").hidden = false;
      });

      modal.hidden = false;
      search.focus();
    });

    search.addEventListener("input", function () {
      var term = search.value.trim().toLowerCase();

      checks.forEach(function (box) {
        var label = box.closest("label");
        label.hidden = term !== "" && label.textContent.toLowerCase().indexOf(term) === -1;
      });
    });

    document.getElementById("esfw-bpe-terms-apply").addEventListener("click", function () {
      var picked = checks.filter(function (box) { return box.checked; });

      if (!picked.length) {
        toast(cfg.pickCategory || "Select at least one category.");
        return;
      }

      var ids = picked.map(function (box) { return box.value; }).sort(function (a, b) { return a - b; });
      var names = picked.map(function (box) { return $("span", box.closest("label")).textContent; }).sort(function (a, b) { return a.localeCompare(b); });
      var value = ids.join(",");

      if (current && value !== current.getAttribute("data-value")) {
        current.setAttribute("data-value", value);
        $(".esfw-bpe-excerpt", current).textContent = names.join(", ");
        current.dispatchEvent(new Event("change", { bubbles: true }));
      }

      close();
    });

    ["esfw-bpe-terms-cancel", "esfw-bpe-terms-close"].forEach(function (id) {
      document.getElementById(id).addEventListener("click", close);
    });

    $(".esfw-bpe-modal-overlay", modal).addEventListener("click", close);

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) { close(); }
    });
  }
    /* ---------- Image picker (WordPress Media Library) ---------- */
  function initImages(card) {
    function setImage(button, id, url) {
      button.setAttribute("data-value", id);
      button.innerHTML = url ? '<img alt="">' : '<span class="dashicons dashicons-format-image"></span>';

      if (url) { $("img", button).src = url; }

      var clear = $(".esfw-bpe-image-clear", button.parentNode);

      if (clear) { clear.hidden = id === ""; }

      button.dispatchEvent(new Event("change", { bubbles: true }));
    }

    card.addEventListener("click", function (event) {
      var clear = event.target.closest(".esfw-bpe-image-clear");
      var opener = event.target.closest(".esfw-bpe-image-open");

      if (clear && !clear.disabled) {
        setImage($(".esfw-bpe-image-open", clear.parentNode), "", "");
        return;
      }

      if (!opener || opener.disabled) {
        return;
      }

      if (!window.wp || !window.wp.media) {
        toast(cfg.noMedia || "The media library is not available on this page.");
        return;
      }

      var frame = window.wp.media({
        title: cfg.chooseImage || "Choose product image",
        button: { text: cfg.useImage || "Use this image" },
        library: { type: "image" },
        multiple: false
      });

      frame.on("select", function () {
        var attachment = frame.state().get("selection").first().toJSON();
        var url = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;

        setImage(opener, String(attachment.id), url);
      });

      frame.open();
    });
  }
    /* ---------- History tab (live data) ---------- */
  function initHistory(card) {
    var body = document.getElementById("esfw-bpe-history-body");

    if (!body) {
      return;
    }

    var pane = document.getElementById("bpe-history");
    var search = document.getElementById("esfw-bpe-h-search");
    var from = document.getElementById("esfw-bpe-h-from");
    var to = document.getElementById("esfw-bpe-h-to");
    var move = document.getElementById("esfw-bpe-h-move");
    var field = document.getElementById("esfw-bpe-h-field");
    var reason = document.getElementById("esfw-bpe-h-reason");
    var showing = document.getElementById("esfw-bpe-h-showing");
    var pageLabel = document.getElementById("esfw-bpe-h-page");
    var prev = document.getElementById("esfw-bpe-h-prev");
    var next = document.getElementById("esfw-bpe-h-next");
    var refresh = document.getElementById("esfw-bpe-h-refresh");

    var page = 1;
    var requestId = 0;
    var loading = false;
    var timer = null;

    function format(text, values) {
      return String(text).replace(/%(\d)\$s/g, function (match, index) {
        return values[Number(index) - 1];
      });
    }

    function load() {
      var id = ++requestId;

      loading = true;
      prev.disabled = true;
      next.disabled = true;
      pageLabel.textContent = cfg.loading || "Loading...";

      var params = new URLSearchParams({
        action: "esfw_bpe_history_list",
        nonce: cfg.ajaxNonce,
        page: page,
        search: search.value.trim(),
        from: from.value,
        to: to.value,
        movement: move.value,
        field: field.value,
        reason: reason.value
      });

      fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: params })
        .then(function (response) { return response.json(); })
        .then(function (json) {
          if (id !== requestId) { return; }

          if (!json.success) { throw new Error("rejected"); }

          var data = json.data;

          body.innerHTML = data.html;
          page = data.page;

          showing.textContent = data.total
            ? format(cfg.historyShowing || "Showing %1$s-%2$s of %3$s records", [data.from, data.to, data.total])
            : "";
          pageLabel.textContent = format(cfg.pageOf || "Page %1$s of %2$s", [data.page, data.pages]);
          prev.disabled = data.page <= 1;
          next.disabled = data.page >= data.pages;
        })
        .catch(function () {
          if (id !== requestId) { return; }

          body.innerHTML = '<tr class="esfw-bpe-empty"><td colspan="8"></td></tr>';
          $("td", body).textContent = cfg.historyError || "Could not load history. Please reload the page.";
          pageLabel.textContent = "";
          prev.disabled = page <= 1;
          next.disabled = false;
        })
        .then(function () {
          if (id === requestId) { loading = false; }
        });
    }

    function reload() {
      page = 1;
      load();
    }

    // Text search waits until the user stops typing; the other filters act at once.
    search.addEventListener("input", function () {
      clearTimeout(timer);
      timer = setTimeout(reload, 350);
    });

    [from, to, move, field, reason].forEach(function (el) {
      el.addEventListener("change", reload);
    });

    refresh.addEventListener("click", load);

    prev.addEventListener("click", function () {
      if (loading) { return; }
      page = Math.max(1, page - 1);
      load();
    });

    next.addEventListener("click", function () {
      if (loading) { return; }
      page = page + 1;
      load();
    });
    // Undo a whole batch. The server restores up to 100 changes per request, so repeat until nothing is left.
    function runUndo(batch, button) {
      var restored = 0;
      var skipped = 0;
      var undoBatch = "";

      button.disabled = true;

      function step() {
        var params = new URLSearchParams({ action: "esfw_bpe_undo", nonce: cfg.ajaxNonce, batch_id: batch });

        if (undoBatch) {
          params.append("undo_batch", undoBatch);
        }

        return fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body: params })
          .then(function (response) { return response.json(); })
          .then(function (json) {
            if (!json.success) {
              throw new Error((json.data && json.data.message) || "undo failed");
            }

            var data = json.data;

            undoBatch = data.undo_batch;
            restored += data.restored;
            skipped += data.skipped;

            // Stop when nothing is left (or nothing moved, so it can never loop forever).
            return data.remaining > 0 && data.restored + data.skipped > 0 ? step() : null;
          });
      }

      step()
        .then(function () {
          toast(format(cfg.undone || "Undo finished: %1$s changes restored, %2$s skipped.", [restored, skipped]));
        })
        .catch(function (error) {
          toast(error.message || cfg.undoError || "Undo stopped because of an error.");
        })
        .then(function () {
          load();
        });
    }

    body.addEventListener("click", function (event) {
      var button = event.target.closest(".esfw-bpe-undo");

      if (!button || button.disabled) {
        return;
      }

      if (window.confirm(cfg.confirmUndo || "Undo this whole batch? Every change in it is restored.")) {
        runUndo(button.getAttribute("data-batch"), button);
      }
    });
    // Load fresh data whenever the History tab becomes visible: a tab click, or the
    // plugin re-opening the last tab after a page reload (that happens after this code runs).
    if (pane) {
      var wasActive = false;

      var syncHistory = function () {
        var active = pane.classList.contains("active");

        if (active && !wasActive) {
          load();
        }

        wasActive = active;
      };

      new MutationObserver(syncHistory).observe(pane, { attributes: true, attributeFilter: ["class"] });
      syncHistory();
    }
  }

  /* ---------- Toast ---------- */
  var toastTimer = null;

  function initToast() {
    var el = document.getElementById("esfw-bpe-toast");

    // Keep it at body level so the card's overflow can never clip it.
    if (el && el.parentNode !== document.body) {
      document.body.appendChild(el);
    }
  }

   // Green "done" box above the table (used after Save all changes and after a bulk edit).
  var doneBoxTimer = 0;

  function showDoneBox(text, list, hasIssue) {
    var anchor = document.getElementById("esfw-bpe-bulk-panel") || document.getElementById("esfw-bpe-table");

    if (!anchor || !anchor.parentNode) { return; }

    var box = document.getElementById("esfw-bpe-bulk-done");

    if (!box) {
      box = document.createElement("div");
      box.id = "esfw-bpe-bulk-done";
      anchor.parentNode.insertBefore(box, anchor);
    }

    box.className = "esfw-bpe-bulk-done" + (hasIssue ? " has-issue" : "");
    box.innerHTML = "";

    var head = document.createElement("div");
    var icon = document.createElement("span");
    var label = document.createElement("strong");
    var close = document.createElement("button");

    head.className = "esfw-bpe-bulk-done-head";
    icon.className = "dashicons " + (hasIssue ? "dashicons-warning" : "dashicons-yes-alt");
    label.textContent = text;
    close.type = "button";
    close.className = "esfw-bpe-bulk-done-close";
    close.setAttribute("aria-label", "Dismiss");
    close.textContent = "\u00d7";
    close.addEventListener("click", function () { box.hidden = true; });

    head.appendChild(icon);
    head.appendChild(label);
    head.appendChild(close);
    box.appendChild(head);

    (list || []).slice(0, 10).forEach(function (message) {
      var line = document.createElement("div");

      line.className = "esfw-bpe-bulk-done-line";
      line.textContent = message;
      box.appendChild(line);
    });

    if (!hasIssue) {
      var hint = document.createElement("div");

      hint.className = "esfw-bpe-bulk-done-line";
      hint.textContent = cfg.undoHint || "You can undo this from the History tab.";
      box.appendChild(hint);
    }

    box.hidden = false;
    window.clearTimeout(doneBoxTimer);

    if (!hasIssue) {
      doneBoxTimer = window.setTimeout(function () { box.hidden = true; }, 12000);
    }
  }

  function toast(message) {
    var el = document.getElementById("esfw-bpe-toast");

    if (!el) { return; }

    el.textContent = message;
    el.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(function () { el.hidden = true; }, 3500);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();

/* ==========================================================================
 * Cost price warning: red when cost is higher than the sale or regular price.
 * Warning only, saving is still allowed.
 * ========================================================================== */
(function () {
  "use strict";

  function num(row, field) {
    var el = row.querySelector('[data-field="' + field + '"]');

    if (!el || el.value === "") { return null; }

    var n = parseFloat(el.value);

    return isNaN(n) ? null : n;
  }

  function check(row) {
    var costEl = row.querySelector('[data-field="cost_price"]');

    if (!costEl) { return; }

    var cell = costEl.closest("td");
    var cost = num(row, "cost_price");
    var regular = num(row, "regular_price");
    var sale = num(row, "sale_price");
    var cfg = window.esfwBpe || {};
    var msg = "";

    if (cost !== null) {
      if (sale !== null && cost > sale) {
        msg = cfg.costAboveSale || "Cost is above the sale price";
      } else if (regular !== null && cost > regular) {
        msg = cfg.costAboveRegular || "Cost is above the regular price";
      }
    }

    costEl.classList.toggle("esfw-bpe-cost-warn", "" !== msg);
    costEl.title = msg;

    if (cell) {
      cell.classList.toggle("esfw-bpe-cost-warn-cell", "" !== msg);

      if (msg) {
        cell.setAttribute("data-cost-warn", msg);
      } else {
        cell.removeAttribute("data-cost-warn");
      }
    }
  }

  function start() {
    var tbody = document.getElementById("esfw-bpe-tbody");

    if (!tbody) { return; }

    var pending = false;

    function scan() {
      var rows = tbody.querySelectorAll("tr");

      for (var i = 0; i < rows.length; i++) { check(rows[i]); }
    }

    function schedule() {
      if (pending) { return; }

      pending = true;
      window.requestAnimationFrame(function () {
        pending = false;
        scan();
      });
    }

    function onEdit(event) {
      var row = event.target.closest ? event.target.closest("tr") : null;

      if (row) { check(row); }
    }

    // Capture phase, so it still runs if the table stops the event from bubbling.
    tbody.addEventListener("input", onEdit, true);
    tbody.addEventListener("change", onEdit, true);

    // Rows loaded by AJAX, and values refreshed after a save (data-original changes).
    new MutationObserver(schedule).observe(tbody, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ["data-original"]
    });

    scan();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", start);
  } else {
    start();
  }
})();