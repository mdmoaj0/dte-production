(function () {
  const cfg = window.dteLocations || { items: [] };
  const app = document.getElementById("dte-app");
  if (!app) {
    return;
  }

  const rows = document.getElementById("dte-rows");
  const empty = document.getElementById("dte-empty");
  const count = document.getElementById("dte-count");
  const search = document.getElementById("dte-search");
  const filter = document.getElementById("dte-filter");
  const modal = document.getElementById("dte-modal");
  const form = document.getElementById("dte-form");
  const title = document.getElementById("dte-modal-title");
  const error = document.getElementById("dte-form-error");
  const toast = document.getElementById("dte-toast");
  const drop = document.getElementById("dte-drop");
  const file = document.getElementById("dte-csv");
  const trackingFile = document.getElementById("dte-tracking-csv");
  const phonesFile = document.getElementById("dte-phones-csv");
  const saveButton = document.getElementById("dte-save");

  let items = Array.isArray(cfg.items) ? cfg.items.slice() : [];
  let toastTimer = 0;
  const selected = new Set();

  const fields = {
    id: document.getElementById("dte-id"),
    num: document.getElementById("dte-num"),
    name: document.getElementById("dte-name"),
    city: document.getElementById("dte-city"),
    state: document.getElementById("dte-state"),
    tagline: document.getElementById("dte-tagline"),
    phone: document.getElementById("dte-phone"),
    address: document.getElementById("dte-address"),
    path: document.getElementById("dte-path"),
    url: document.getElementById("dte-url"),
    publishStatus: document.getElementById("dte-publish-status"),
    redirectUrl: document.getElementById("dte-redirect-url"),
    areas: document.getElementById("dte-areas"),
    about: document.getElementById("dte-about"),
    webchatEnabled: document.getElementById("dte-webchat-enabled"),
    webchat: document.getElementById("dte-webchat"),
    leadFormEnabled: document.getElementById("dte-lead-form-enabled"),
    leadForm: document.getElementById("dte-lead-form"),
    trackingEnabled: document.getElementById("dte-tracking-enabled"),
    tracking: document.getElementById("dte-tracking"),
    hero: document.getElementById("dte-hero"),
    photo: document.getElementById("dte-photo"),
  };
  const redirectWrap = document.getElementById("dte-redirect-wrap");

  function syncRedirectVisibility() {
    if (!fields.publishStatus || !redirectWrap) {
      return;
    }
    const isDraft = fields.publishStatus.value === "draft";
    redirectWrap.hidden = !isDraft;
    if (isDraft && fields.redirectUrl && !String(fields.redirectUrl.value || "").trim()) {
      fields.redirectUrl.value = "/";
    }
  }

  function showToast(message, ms) {
    toast.textContent = message || "";
    toast.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
      toast.hidden = true;
    }, ms || 3200);
  }

  function setError(message) {
    error.textContent = message || "";
    error.hidden = !message;
  }

  async function request(op, extra) {
    const body = new FormData();
    body.append("action", "dte_locations");
    body.append("nonce", cfg.nonce);
    body.append("op", op);
    Object.keys(extra || {}).forEach((key) => {
      body.append(key, extra[key]);
    });

    const response = await fetch(cfg.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      body,
    });
    const data = await response.json();
    if (!response.ok || !data.success) {
      const message = data && data.data && data.data.message ? data.data.message : "Something went wrong.";
      throw new Error(message);
    }
    return data.data;
  }

  function widgetOn(item, key) {
    return item[key] === undefined || item[key] === null || Number(item[key]) !== 0;
  }

  function filtered() {
    const query = (search.value || "").trim().toLowerCase();
    const mode = filter ? filter.value : "";
    return items.filter((item) => {
      if (query) {
        const haystack = [item.location_num, item.name, item.city, item.state, item.address, item.path, item.url]
          .join(" ")
          .toLowerCase();
        if (!haystack.includes(query)) {
          return false;
        }
      }
      if (mode === "chat-on") return widgetOn(item, "webchat_enabled");
      if (mode === "chat-off") return !widgetOn(item, "webchat_enabled");
      if (mode === "form-on") return widgetOn(item, "lead_form_enabled");
      if (mode === "form-off") return !widgetOn(item, "lead_form_enabled");
      if (mode === "tracking-on") return widgetOn(item, "tracking_enabled");
      if (mode === "tracking-off") return !widgetOn(item, "tracking_enabled");
      if (mode === "published") return (item.publish_status || "published") !== "draft";
      if (mode === "draft") return (item.publish_status || "published") === "draft";
      return true;
    });
  }

  function syncBulk() {
    const button = document.getElementById("dte-delete-selected");
    const apply = document.getElementById("dte-bulk-apply");
    const action = document.getElementById("dte-bulk-action");
    const all = document.getElementById("dte-check-all");
    const visible = filtered();
    button.disabled = selected.size === 0;
    button.textContent = selected.size ? "Delete selected (" + selected.size + ")" : "Delete selected";
    if (apply) {
      apply.disabled = selected.size === 0 || !action || !action.value;
    }
    all.checked = visible.length > 0 && visible.every((item) => selected.has(item.id));
    all.indeterminate = !all.checked && visible.some((item) => selected.has(item.id));
  }

  function render() {
    const list = filtered();
    count.textContent = items.length === 1 ? "1 location" : items.length + " locations";
    rows.innerHTML = "";
    empty.hidden = list.length !== 0;

    list.forEach((item) => {
      const tr = document.createElement("tr");
      tr.innerHTML =
        '<td><input type="checkbox" class="dte-check"></td>' +
        '<td><span class="dte-num"></span></td>' +
        '<td class="dte-name"></td>' +
        "<td></td>" +
        '<td class="dte-path"></td>' +
        "<td></td>" +
        '<td><div class="dte-row-actions"></div></td>';

      const box = tr.querySelector(".dte-check");
      box.checked = selected.has(item.id);
      box.addEventListener("change", () => {
        if (box.checked) {
          selected.add(item.id);
        } else {
          selected.delete(item.id);
        }
        syncBulk();
      });

      tr.children[1].firstChild.textContent = String(item.location_num);
      tr.children[2].textContent = item.name;
      if (item.city) {
        const place = document.createElement("div");
        place.className = "dte-place";
        place.textContent = item.state ? item.city + ", " + item.state : item.city;
        tr.children[2].appendChild(place);
      }
      if ((item.webchat_snippet && item.webchat_snippet.trim()) || (item.lead_form_snippet && item.lead_form_snippet.trim()) || (item.tracking_scripts && item.tracking_scripts.trim())) {
        const badges = document.createElement("div");
        badges.className = "dte-widget-badges";
        const chatOn = widgetOn(item, "webchat_enabled");
        const formOn = widgetOn(item, "lead_form_enabled");
        const trackingOn = widgetOn(item, "tracking_enabled");
        if (item.webchat_snippet && item.webchat_snippet.trim()) {
          const chat = document.createElement("span");
          chat.className = chatOn ? "dte-widget-badge" : "dte-widget-badge dte-widget-badge-off";
          chat.textContent = chatOn ? "Chat" : "Chat off";
          badges.appendChild(chat);
        }
        if (item.lead_form_snippet && item.lead_form_snippet.trim()) {
          const formBadge = document.createElement("span");
          formBadge.className = formOn ? "dte-widget-badge" : "dte-widget-badge dte-widget-badge-off";
          formBadge.textContent = formOn ? "Form" : "Form off";
          badges.appendChild(formBadge);
        }
        if (item.tracking_scripts && item.tracking_scripts.trim()) {
          const tracking = document.createElement("span");
          tracking.className = trackingOn ? "dte-widget-badge" : "dte-widget-badge dte-widget-badge-off";
          tracking.textContent = trackingOn ? "Tracking" : "Tracking off";
          badges.appendChild(tracking);
        }
        tr.children[2].appendChild(badges);
      }
      if ((item.publish_status || "published") === "draft") {
        let badges = tr.children[2].querySelector(".dte-widget-badges");
        if (!badges) {
          badges = document.createElement("div");
          badges.className = "dte-widget-badges";
          tr.children[2].appendChild(badges);
        }
        const draft = document.createElement("span");
        draft.className = "dte-widget-badge dte-widget-badge-off";
        draft.textContent = "Draft → " + (item.redirect_url || "/");
        badges.appendChild(draft);
      }
      tr.children[3].textContent = item.address;
      tr.children[4].textContent = item.path;

      const link = document.createElement("a");
      link.className = "dte-url";
      link.href = item.url;
      link.target = "_blank";
      link.rel = "noopener noreferrer";
      link.textContent = item.url;
      tr.children[5].appendChild(link);

      const actions = tr.querySelector(".dte-row-actions");
      const edit = document.createElement("button");
      edit.type = "button";
      edit.className = "dte-link";
      edit.textContent = "Edit";
      edit.addEventListener("click", () => openModal(item));

      const remove = document.createElement("button");
      remove.type = "button";
      remove.className = "dte-link dte-link-danger";
      remove.textContent = "Delete";
      remove.addEventListener("click", () => confirmDelete(actions, item));

      actions.appendChild(edit);
      actions.appendChild(remove);
      rows.appendChild(tr);
    });
    syncBulk();
  }

  function confirmDelete(actions, item) {
    actions.innerHTML = "";
    const note = document.createElement("div");
    note.className = "dte-confirm";
    note.textContent = "Remove this location?";

    const cancel = document.createElement("button");
    cancel.type = "button";
    cancel.className = "dte-link";
    cancel.textContent = "Cancel";
    cancel.addEventListener("click", render);

    const yes = document.createElement("button");
    yes.type = "button";
    yes.className = "dte-link dte-link-danger";
    yes.textContent = "Delete";
    yes.addEventListener("click", async () => {
      yes.disabled = true;
      try {
        const data = await request("delete", { id: String(item.id) });
        items = data.locations;
        render();
        showToast(data.message);
      } catch (err) {
        showToast(err.message);
        render();
      }
    });

    note.appendChild(cancel);
    note.appendChild(yes);
    actions.appendChild(note);
  }

  function openModal(item) {
    const editing = Boolean(item);
    title.textContent = editing ? "Edit location" : "Add location";
    fields.id.value = editing ? String(item.id) : "";
    fields.num.value = editing ? String(item.location_num) : "";
    fields.name.value = editing ? item.name : "";
    fields.city.value = editing ? item.city || "" : "";
    fields.state.value = editing ? item.state || "" : "";
    fields.tagline.value = editing ? item.tagline || "" : "";
    fields.phone.value = editing ? item.phone || "" : "";
    fields.address.value = editing ? item.address : "";
    fields.path.value = editing ? item.path : "";
    fields.url.value = editing ? item.url : "";
    if (fields.publishStatus) {
      fields.publishStatus.value = editing && item.publish_status === "draft" ? "draft" : "published";
    }
    if (fields.redirectUrl) {
      fields.redirectUrl.value = editing && item.redirect_url ? item.redirect_url : "/";
    }
    syncRedirectVisibility();
    fields.areas.value = editing ? item.areas || "" : "";
    fields.about.value = editing ? item.about || "" : "";
    fields.webchat.value = editing ? item.webchat_snippet || "" : "";
    fields.leadForm.value = editing ? item.lead_form_snippet || "" : "";
    fields.tracking.value = editing ? item.tracking_scripts || "" : "";
    if (fields.webchatEnabled) {
      fields.webchatEnabled.checked = editing
        ? item.webchat_enabled === undefined || item.webchat_enabled === null || Number(item.webchat_enabled) !== 0
        : true;
    }
    if (fields.leadFormEnabled) {
      fields.leadFormEnabled.checked = editing
        ? item.lead_form_enabled === undefined || item.lead_form_enabled === null || Number(item.lead_form_enabled) !== 0
        : true;
    }
    if (fields.trackingEnabled) {
      fields.trackingEnabled.checked = editing ? widgetOn(item, "tracking_enabled") : true;
    }
    paintTrackingLines();
    setImage(fields.hero, editing ? item.hero_image || "" : "");
    setImage(fields.photo, editing ? item.photo || "" : "");
    setError("");
    modal.hidden = false;
    fields.num.focus();
  }

  function closeModal() {
    modal.hidden = true;
    form.reset();
    setImage(fields.hero, "");
    setImage(fields.photo, "");
    setError("");
    paintTrackingLines();
  }

  document.getElementById("dte-add").addEventListener("click", () => openModal(null));
  document.getElementById("dte-close").addEventListener("click", closeModal);
  document.getElementById("dte-cancel").addEventListener("click", closeModal);
  modal.addEventListener("click", (event) => {
    if (event.target === modal) {
      closeModal();
    }
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !modal.hidden) {
      closeModal();
    }
  });

  search.addEventListener("input", render);
  if (filter) {
    filter.addEventListener("change", render);
  }
  const bulkAction = document.getElementById("dte-bulk-action");
  if (bulkAction) {
    bulkAction.addEventListener("change", syncBulk);
  }
  const bulkApply = document.getElementById("dte-bulk-apply");
  if (bulkApply) {
    bulkApply.addEventListener("click", async () => {
      const choice = bulkAction ? bulkAction.value : "";
      const ids = Array.from(selected);
      if (!choice || !ids.length) {
        return;
      }
      const parts = choice.split(":");
      bulkApply.disabled = true;
      try {
        const payload = {
          ids: JSON.stringify(ids),
          field: parts[0],
          enabled: parts[1] === "1" ? "1" : "0",
        };
        if (parts[0] === "publish_status") {
          payload.value = parts[1] === "draft" ? "draft" : "published";
        }
        const data = await request("bulk_widgets", payload);
        items = data.locations;
        render();
        showToast(data.message);
      } catch (err) {
        showToast(err.message);
      } finally {
        syncBulk();
      }
    });
  }

  function studioKey(value) {
    return String(value || "")
      .toLowerCase()
      .replace(/&amp;|&ndash;|&mdash;|&#\d+;|\u00a0|\ufeff/g, " ")
      .replace(/dog training elite/g, " ")
      .replace(/\bof\b/g, " ")
      .replace(/[^a-z0-9]+/g, " ")
      .replace(/\s+/g, " ")
      .trim();
  }

  const nameSelect = document.getElementById("dte-name-select");
  if (nameSelect) {
    nameSelect.addEventListener("click", () => {
      const lines = (document.getElementById("dte-name-list").value || "")
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);
      const missed = [];
      let hits = 0;
      lines.forEach((line) => {
        const key = studioKey(line);
        if (!key) {
          return;
        }
        const exact = items.filter((item) => studioKey(item.name) === key);
        const matched = exact.length
          ? exact
          : items.filter((item) => {
              const name = studioKey(item.name);
              return name.includes(key) || key.includes(name);
            });
        if (!matched.length) {
          missed.push(line);
          return;
        }
        matched.forEach((item) => selected.add(item.id));
        hits += matched.length;
      });
      render();
      const note = missed.length
        ? "Selected " + hits + ". Not in the list: " + missed.join(", ")
        : "Selected " + hits + " locations.";
      showToast(note, 12000);
    });
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    setError("");
    saveButton.disabled = true;
    const item = {
      id: fields.id.value ? Number(fields.id.value) : 0,
      location_num: Number(fields.num.value),
      name: fields.name.value.trim(),
      city: fields.city.value.trim(),
      state: fields.state.value.trim(),
      tagline: fields.tagline.value.trim(),
      phone: fields.phone.value.trim(),
      address: fields.address.value.trim(),
      path: fields.path.value.trim(),
      url: fields.url.value.trim(),
      publish_status: fields.publishStatus && fields.publishStatus.value === "draft" ? "draft" : "published",
      redirect_url: fields.redirectUrl ? fields.redirectUrl.value.trim() || "/" : "/",
      areas: fields.areas.value.trim(),
      about: fields.about.value.trim(),
      webchat_snippet: fields.webchat.value.trim(),
      lead_form_snippet: fields.leadForm.value.trim(),
      webchat_enabled: !fields.webchatEnabled || fields.webchatEnabled.checked ? 1 : 0,
      lead_form_enabled: !fields.leadFormEnabled || fields.leadFormEnabled.checked ? 1 : 0,
      tracking_enabled: !fields.trackingEnabled || fields.trackingEnabled.checked ? 1 : 0,
      tracking_scripts: fields.tracking.value.trim(),
      hero_image: fields.hero.value.trim(),
      photo: fields.photo.value.trim(),
    };

    try {
      const data = await request("save", { item: JSON.stringify(item) });
      items = data.locations;
      closeModal();
      render();
      showToast(data.message);
    } catch (err) {
      setError(err.message);
    } finally {
      saveButton.disabled = false;
    }
  });

  if (fields.publishStatus) {
    fields.publishStatus.addEventListener("change", syncRedirectVisibility);
  }

  function downloadCsv() {
    const header = ["location_num", "name", "city", "state", "tagline", "phone", "address", "areas", "about", "hero_image", "photo", "path", "url", "publish_status", "redirect_url", "webchat_snippet", "lead_form_snippet", "webchat_enabled", "lead_form_enabled", "tracking_enabled", "tracking_scripts"];
    const lines = [header.join(",")];
    items.forEach((item) => {
      lines.push(header.map((key) => csvCell(item[key], key)).join(","));
    });
    const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "locations.csv";
    link.click();
    URL.revokeObjectURL(link.href);
  }

  function csvCell(value, key) {
    let text = String(value ?? "");
    if (key !== "tracking_scripts") {
      text = text.replace(/\r\n|\r|\n/g, "|");
    }
    if (/[",\n\r]/.test(text)) {
      return '"' + text.replace(/"/g, '""') + '"';
    }
    return text;
  }

  document.getElementById("dte-export").addEventListener("click", downloadCsv);
  document.getElementById("dte-browse").addEventListener("click", () => file.click());
  const importTracking = document.getElementById("dte-import-tracking");
  if (importTracking && trackingFile) {
    importTracking.addEventListener("click", () => trackingFile.click());
  }
  const importPhones = document.getElementById("dte-import-phones");
  if (importPhones && phonesFile) {
    importPhones.addEventListener("click", () => phonesFile.click());
  }

  function csvRecords(table, header) {
    const records = [];
    table.slice(1).forEach((row) => {
      if (!row.some((cell) => String(cell).trim() !== "")) {
        return;
      }
      const item = {};
      header.forEach((column, index) => {
        if (column) {
          item[column] = row[index] == null ? "" : String(row[index]);
        }
      });
      records.push(item);
    });
    return records;
  }

  function isFullLocationCsv(header) {
    return ["location_num", "name", "address", "path", "url"].every((column) => header.includes(column));
  }

  function isTrackingCsv(header) {
    if (isFullLocationCsv(header)) {
      return false;
    }
    const hasScript = header.includes("tracking_scripts") || header.includes("measurement_id");
    const hasMatch = header.includes("slug") || header.includes("url") || header.includes("path");
    return hasScript && hasMatch;
  }

  function isPhoneCsv(header) {
    if (isFullLocationCsv(header) || isTrackingCsv(header)) {
      return false;
    }
    const hasPhone = ["phone", "target_number", "call_routing_number", "target_call_routing_number"].some((column) =>
      header.includes(column)
    );
    const hasMatch = ["name", "location", "dte_location", "slug", "url", "path"].some((column) => header.includes(column));
    return hasPhone && hasMatch;
  }

  function fillList(node, items, miss) {
    node.innerHTML = "";
    if (!items.length) {
      const li = document.createElement("li");
      li.textContent = miss ? "None — every row matched." : "None.";
      node.appendChild(li);
      return;
    }
    items.forEach((item) => {
      const li = document.createElement("li");
      if (miss) {
        li.className = "dte-miss";
        li.innerHTML = "<strong></strong><span></span>";
        li.querySelector("strong").textContent = item.name || "Untitled row";
        li.querySelector("span").textContent = item.reason || "Needs a manual paste.";
      } else {
        li.textContent = item.name || item.slug || item.url || "Updated";
      }
      node.appendChild(li);
    });
  }

  async function importMappedRows(records, op, title) {
    const progress = document.getElementById("dte-progress");
    const doneEl = document.getElementById("dte-progress-done");
    const labelEl = document.getElementById("dte-progress-label");
    const bar = document.getElementById("dte-progress-bar");
    const meta = document.getElementById("dte-progress-meta");
    const close = document.getElementById("dte-progress-close");
    const heading = document.getElementById("dte-progress-title");
    const report = document.getElementById("dte-progress-report");
    const updatedList = document.getElementById("dte-progress-updated");
    const manualList = document.getElementById("dte-progress-manual");
    const dialog = progress ? progress.querySelector(".dte-progress-dialog") : null;

    progress.hidden = false;
    close.hidden = true;
    if (report) {
      report.hidden = true;
    }
    if (dialog) {
      dialog.classList.add("has-report");
    }
    heading.textContent = title;
    labelEl.textContent = "of " + records.length;
    doneEl.textContent = "0";
    bar.style.width = "0%";
    meta.textContent = "Matching by URL, slug, or name";

    let processed = 0;
    const updated = [];
    const unmatched = [];
    const size = 8;
    try {
      for (let start = 0; start < records.length; start += size) {
        const chunk = records.slice(start, start + size);
        const last = start + chunk.length >= records.length;
        const data = await request(op, {
          rows: JSON.stringify(chunk),
          finish: last ? "1" : "",
        });
        processed += chunk.length;
        (data.updated || []).forEach((item) => updated.push(item));
        (data.unmatched || []).forEach((item) => unmatched.push(item));
        doneEl.textContent = String(updated.length);
        labelEl.textContent = updated.length === 1 ? "location updated" : "locations updated";
        bar.style.width = Math.round((processed / records.length) * 100) + "%";
        meta.textContent = processed + " of " + records.length + " · " + unmatched.length + " need a manual paste";
        if (last && data.locations) {
          items = data.locations;
        }
      }
      heading.textContent = unmatched.length ? title + " finished" : title + " complete";
      meta.textContent = updated.length + " updated · " + unmatched.length + " need a manual paste";
      if (report && updatedList && manualList) {
        fillList(updatedList, updated, false);
        fillList(manualList, unmatched, true);
        report.hidden = false;
      }
      close.hidden = false;
      render();
    } catch (err) {
      heading.textContent = title + " stopped";
      labelEl.textContent = err.message;
      meta.textContent = updated.length + " updated before the error";
      if (report && updatedList && manualList) {
        fillList(updatedList, updated, false);
        fillList(manualList, unmatched, true);
        report.hidden = false;
      }
      close.hidden = false;
      render();
    } finally {
      file.value = "";
      if (trackingFile) {
        trackingFile.value = "";
      }
      if (phonesFile) {
        phonesFile.value = "";
      }
    }
  }

  async function importTrackingRows(records) {
    await importMappedRows(records, "import_tracking_batch", "Updating tracking");
  }

  async function importPhoneRows(records) {
    await importMappedRows(records, "import_phone_batch", "Updating phones");
  }

  async function importFile(selected, mode) {
    if (!selected) {
      return;
    }
    let text = "";
    try {
      text = await selected.text();
    } catch (err) {
      showToast("The CSV could not be read.");
      return;
    }
    const table = parseCsv(text);
    if (table.length < 2) {
      showToast("The CSV is empty.");
      file.value = "";
      if (trackingFile) {
        trackingFile.value = "";
      }
      return;
    }
    const header = table[0].map((column) => column.replace(/^\uFEFF/, "").trim().toLowerCase());
    if (mode === "tracking" || isTrackingCsv(header)) {
      const records = csvRecords(table, header);
      if (!records.length) {
        showToast("The CSV has no tracking rows.");
        file.value = "";
        if (trackingFile) {
          trackingFile.value = "";
        }
        return;
      }
      await importTrackingRows(records);
      return;
    }
    if (mode === "phones" || isPhoneCsv(header)) {
      const records = csvRecords(table, header);
      if (!records.length) {
        showToast("The CSV has no phone rows.");
        file.value = "";
        if (phonesFile) {
          phonesFile.value = "";
        }
        return;
      }
      await importPhoneRows(records);
      return;
    }
    const needed = ["location_num", "name", "address", "path", "url"];
    if (needed.some((column) => !header.includes(column))) {
      showToast("Use a location CSV, a tracking CSV, or a phones CSV (name or slug plus phone).");
      file.value = "";
      return;
    }
    const records = csvRecords(table, header);
    if (!records.length) {
      showToast("The CSV has no location rows.");
      file.value = "";
      return;
    }

    const progress = document.getElementById("dte-progress");
    const doneEl = document.getElementById("dte-progress-done");
    const labelEl = document.getElementById("dte-progress-label");
    const bar = document.getElementById("dte-progress-bar");
    const meta = document.getElementById("dte-progress-meta");
    const close = document.getElementById("dte-progress-close");
    const heading = document.getElementById("dte-progress-title");
    const report = document.getElementById("dte-progress-report");
    const dialog = progress ? progress.querySelector(".dte-progress-dialog") : null;
    if (report) {
      report.hidden = true;
    }
    if (dialog) {
      dialog.classList.remove("has-report");
    }
    progress.hidden = false;
    close.hidden = true;
    heading.textContent = "Adding locations";
    labelEl.textContent = "of " + records.length;
    doneEl.textContent = "0";
    bar.style.width = "0%";
    meta.textContent = "0 added · 0 updated";

    let processed = 0;
    let added = 0;
    let updated = 0;
    const size = 6;
    try {
      for (let start = 0; start < records.length; start += size) {
        const chunk = records.slice(start, start + size);
        const last = start + chunk.length >= records.length;
        const data = await request("import_batch", {
          rows: JSON.stringify(chunk),
          finish: last ? "1" : "",
        });
        processed += chunk.length;
        added += data.added || 0;
        updated += data.updated || 0;
        doneEl.textContent = String(added);
        labelEl.textContent = added === 1 ? "location added" : "locations added";
        bar.style.width = Math.round((processed / records.length) * 100) + "%";
        meta.textContent = processed + " of " + records.length + " · " + updated + " updated";
        if (last && data.locations) {
          items = data.locations;
        }
      }
      heading.textContent = "Import complete";
      close.hidden = false;
      render();
    } catch (err) {
      heading.textContent = "Import stopped";
      labelEl.textContent = err.message;
      meta.textContent = added + " added · " + updated + " updated before the error";
      close.hidden = false;
      try {
        const data = await request("import_batch", { rows: "[]", finish: "1" });
        if (data.locations) {
          items = data.locations;
          render();
        }
      } catch (refreshError) {
        render();
      }
    } finally {
      file.value = "";
    }
  }

  function parseCsv(text) {
    const rows = [];
    let row = [];
    let cell = "";
    let quoted = false;
    for (let i = 0; i < text.length; i += 1) {
      const char = text[i];
      if (quoted) {
        if (char === '"') {
          if (text[i + 1] === '"') {
            cell += '"';
            i += 1;
          } else {
            quoted = false;
          }
        } else {
          cell += char;
        }
      } else if (char === '"') {
        quoted = true;
      } else if (char === ",") {
        row.push(cell);
        cell = "";
      } else if (char === "\n") {
        row.push(cell);
        rows.push(row);
        row = [];
        cell = "";
      } else if (char !== "\r") {
        cell += char;
      }
    }
    if (cell.length || row.length) {
      row.push(cell);
      rows.push(row);
    }
    return rows;
  }

  document.getElementById("dte-progress-close").addEventListener("click", () => {
    document.getElementById("dte-progress").hidden = true;
  });

  function askConfirm(message, onYes) {
    const dialog = document.getElementById("dte-confirm");
    document.getElementById("dte-confirm-copy").textContent = message;
    dialog.hidden = false;
    const yes = document.getElementById("dte-confirm-yes");
    const cancel = document.getElementById("dte-confirm-cancel");
    function close() {
      dialog.hidden = true;
      yes.removeEventListener("click", accept);
      cancel.removeEventListener("click", close);
    }
    async function accept() {
      yes.disabled = true;
      try {
        await onYes();
        close();
      } catch (err) {
        showToast(err.message);
      } finally {
        yes.disabled = false;
      }
    }
    yes.addEventListener("click", accept);
    cancel.addEventListener("click", close);
  }

  document.getElementById("dte-check-all").addEventListener("change", (event) => {
    filtered().forEach((item) => {
      if (event.target.checked) {
        selected.add(item.id);
      } else {
        selected.delete(item.id);
      }
    });
    render();
  });

  document.getElementById("dte-delete-selected").addEventListener("click", () => {
    const ids = Array.from(selected);
    if (!ids.length) {
      return;
    }
    askConfirm("Delete " + ids.length + (ids.length === 1 ? " location?" : " locations?"), async () => {
      const data = await request("delete_selected", { ids: JSON.stringify(ids) });
      items = data.locations;
      selected.clear();
      render();
      showToast(data.message);
    });
  });

  document.getElementById("dte-delete-all").addEventListener("click", () => {
    if (!items.length) {
      showToast("There are no locations to delete.");
      return;
    }
    askConfirm("Delete all " + items.length + " locations? This cannot be undone.", async () => {
      const data = await request("delete_all", {});
      items = data.locations;
      selected.clear();
      render();
      showToast(data.message);
    });
  });

  file.addEventListener("change", () => importFile(file.files[0], ""));
  if (trackingFile) {
    trackingFile.addEventListener("change", () => importFile(trackingFile.files[0], "tracking"));
  }
  if (phonesFile) {
    phonesFile.addEventListener("change", () => importFile(phonesFile.files[0], "phones"));
  }

  ["dragenter", "dragover"].forEach((name) => {
    drop.addEventListener(name, (event) => {
      event.preventDefault();
      drop.classList.add("is-over");
    });
  });
  ["dragleave", "drop"].forEach((name) => {
    drop.addEventListener(name, (event) => {
      event.preventDefault();
      if (name === "dragleave") {
        drop.classList.remove("is-over");
      }
    });
  });
  drop.addEventListener("drop", (event) => {
    const selected = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files[0] : null;
    importFile(selected);
  });

  const trackingEditor = document.getElementById("dte-tracking-editor");
  const trackingGutter = trackingEditor ? trackingEditor.querySelector(".dte-code-gutter") : null;

  function paintTrackingLines() {
    if (!fields.tracking || !trackingGutter) {
      return;
    }
    const count = Math.max(1, fields.tracking.value.split("\n").length);
    const lines = [];
    for (let i = 1; i <= count; i += 1) {
      lines.push(String(i));
    }
    trackingGutter.textContent = lines.join("\n");
    trackingGutter.scrollTop = fields.tracking.scrollTop;
  }

  if (fields.tracking && trackingGutter) {
    fields.tracking.addEventListener("input", paintTrackingLines);
    fields.tracking.addEventListener("scroll", () => {
      trackingGutter.scrollTop = fields.tracking.scrollTop;
    });
    fields.tracking.addEventListener("keydown", (event) => {
      if (event.key !== "Tab") {
        return;
      }
      event.preventDefault();
      const start = fields.tracking.selectionStart;
      const end = fields.tracking.selectionEnd;
      const value = fields.tracking.value;
      fields.tracking.value = value.slice(0, start) + "\t" + value.slice(end);
      fields.tracking.selectionStart = start + 1;
      fields.tracking.selectionEnd = start + 1;
      paintTrackingLines();
    });
    paintTrackingLines();
  }

  render();

  function setImage(input, url) {
    input.value = url || "";
    const button = document.querySelector('.dte-image-btn[data-input="' + input.id + '"]');
    if (!button) {
      return;
    }
    let img = button.querySelector("img");
    if (!img) {
      img = document.createElement("img");
      img.alt = "";
      button.prepend(img);
    }
    if (url) {
      img.src = url;
      img.hidden = false;
      button.classList.add("has-image");
    } else {
      img.removeAttribute("src");
      img.hidden = true;
      button.classList.remove("has-image");
    }
  }

  document.querySelectorAll(".dte-image-btn").forEach((button) => {
    button.addEventListener("click", () => {
      const input = document.getElementById(button.getAttribute("data-input"));
      if (!input || !window.wp || !wp.media) {
        return;
      }
      const frame = wp.media({
        title: "Choose image",
        button: { text: "Use image" },
        multiple: false,
        library: { type: "image" },
      });
      frame.on("select", () => {
        const file = frame.state().get("selection").first().toJSON();
        setImage(input, file.url);
      });
      frame.open();
    });
  });
})();
