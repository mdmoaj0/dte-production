(function () {
  const cfg = window.dteRecords || { items: [], columns: [], fields: [], csv: [], search: [] };
  const app = document.getElementById("dte-app");
  if (!app) {
    return;
  }

  const rows = document.getElementById("dte-rows");
  const empty = document.getElementById("dte-empty");
  const count = document.getElementById("dte-count");
  const search = document.getElementById("dte-search");
  const modal = document.getElementById("dte-modal");
  const form = document.getElementById("dte-form");
  const title = document.getElementById("dte-modal-title");
  const error = document.getElementById("dte-form-error");
  const toast = document.getElementById("dte-toast");
  const drop = document.getElementById("dte-drop");
  const file = document.getElementById("dte-csv");
  const saveButton = document.getElementById("dte-save");
  const noun = cfg.noun || "row";
  const nouns = cfg.nouns || "rows";

  let items = Array.isArray(cfg.items) ? cfg.items.slice() : [];
  let toastTimer = 0;
  const selected = new Set();

  function showToast(message) {
    toast.textContent = message;
    toast.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
      toast.hidden = true;
    }, 3200);
  }

  function setError(message) {
    error.textContent = message || "";
    error.hidden = !message;
  }

  async function request(op, extra) {
    const body = new FormData();
    body.append("action", cfg.action);
    body.append("nonce", cfg.nonce);
    body.append("op", op);
    Object.keys(extra || {}).forEach((key) => {
      body.append(key, extra[key]);
    });
    const response = await fetch(cfg.ajaxUrl, { method: "POST", credentials: "same-origin", body });
    const data = await response.json();
    if (!response.ok || !data.success) {
      const message = data && data.data && data.data.message ? data.data.message : "Something went wrong.";
      throw new Error(message);
    }
    return data.data;
  }

  function filtered() {
    const query = (search.value || "").trim().toLowerCase();
    if (!query) {
      return items;
    }
    return items.filter((item) => {
      return (cfg.search || [])
        .map((key) => item[key])
        .join(" ")
        .toLowerCase()
        .includes(query);
    });
  }

  function excerpt(value) {
    const text = String(value || "").replace(/\s+/g, " ").trim();
    return text.length > 140 ? text.slice(0, 137) + "…" : text;
  }

  function syncBulk() {
    const button = document.getElementById("dte-delete-selected");
    const all = document.getElementById("dte-check-all");
    if (!button || !all) {
      return;
    }
    const visible = filtered();
    button.disabled = selected.size === 0;
    button.textContent = selected.size ? "Delete selected (" + selected.size + ")" : "Delete selected";
    all.checked = visible.length > 0 && visible.every((item) => selected.has(item.id));
    all.indeterminate = !all.checked && visible.some((item) => selected.has(item.id));
  }

  function render() {
    const list = filtered();
    count.textContent = items.length === 1 ? "1 " + noun : items.length + " " + nouns;
    rows.innerHTML = "";
    empty.hidden = list.length !== 0;

    list.forEach((item) => {
      const tr = document.createElement("tr");
      if (!cfg.hideDelete) {
        const check = document.createElement("td");
        check.innerHTML = '<input type="checkbox" class="dte-check">';
        tr.appendChild(check);
      }
      (cfg.columns || []).forEach((column) => {
        const td = document.createElement("td");
        if (column.image && item[column.key]) {
          const img = document.createElement("img");
          img.className = "dte-thumb";
          img.alt = "";
          img.src = item[column.key];
          td.appendChild(img);
        } else if (column.excerpt) {
          td.className = "dte-excerpt";
          td.textContent = excerpt(item[column.key]);
        } else {
          td.textContent = item[column.key] == null ? "" : String(item[column.key]);
        }
        tr.appendChild(td);
      });
      const actions = document.createElement("td");
      actions.innerHTML = '<div class="dte-row-actions"></div>';
      tr.appendChild(actions);

      const box = tr.querySelector(".dte-check");
      if (box) {
        box.checked = selected.has(item.id);
        box.addEventListener("change", () => {
          if (box.checked) {
            selected.add(item.id);
          } else {
            selected.delete(item.id);
          }
          syncBulk();
        });
      }

      const wrap = actions.querySelector(".dte-row-actions");
      const edit = document.createElement("button");
      edit.type = "button";
      edit.className = "dte-link";
      edit.textContent = "Edit";
      edit.addEventListener("click", () => openModal(item));
      wrap.appendChild(edit);
      if (!cfg.hideDelete) {
        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "dte-link dte-link-danger";
        remove.textContent = "Delete";
        remove.addEventListener("click", () => {
          askConfirm("Remove this " + noun + "?", async () => {
            const data = await request("delete", { id: String(item.id) });
            items = data.items;
            selected.delete(item.id);
            render();
            showToast(data.message);
          });
        });
        wrap.appendChild(remove);
      }
      rows.appendChild(tr);
    });
    syncBulk();
  }

  function fieldInput(key) {
    return document.getElementById("dte-field-" + key);
  }

  function showPreview(key, url) {
    const preview = document.getElementById("dte-preview-" + key);
    if (!preview) {
      return;
    }
    if (url) {
      preview.src = url;
      preview.hidden = false;
    } else {
      preview.removeAttribute("src");
      preview.hidden = true;
    }
  }

  function openModal(item) {
    const editing = Boolean(item);
    title.textContent = editing ? cfg.editLabel : cfg.addLabel;
    document.getElementById("dte-id").value = editing ? String(item.id) : "";
    (cfg.fields || []).forEach((field) => {
      const input = fieldInput(field.key);
      if (!input) {
        return;
      }
      input.value = editing && item[field.key] != null ? String(item[field.key]) : field.value || "";
      if (field.type === "image") {
        showPreview(field.key, input.value);
      }
    });
    setError("");
    modal.hidden = false;
  }

  function closeModal() {
    modal.hidden = true;
    form.reset();
    (cfg.fields || []).forEach((field) => {
      if (field.type === "image") {
        showPreview(field.key, "");
      }
    });
    setError("");
  }

  const addButton = document.getElementById("dte-add");
  if (addButton) {
    addButton.addEventListener("click", () => openModal(null));
  }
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
        const chosen = frame.state().get("selection").first().toJSON();
        input.value = chosen.url;
        showPreview(input.id.replace("dte-field-", ""), chosen.url);
      });
      frame.open();
    });
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    setError("");
    saveButton.disabled = true;
    const item = { id: document.getElementById("dte-id").value ? Number(document.getElementById("dte-id").value) : 0 };
    (cfg.fields || []).forEach((field) => {
      const input = fieldInput(field.key);
      item[field.key] = input ? input.value.trim() : "";
    });
    try {
      const data = await request("save", { item: JSON.stringify(item) });
      items = data.items;
      closeModal();
      render();
      showToast(data.message);
    } catch (err) {
      setError(err.message);
    } finally {
      saveButton.disabled = false;
    }
  });

  function csvCell(value) {
    const text = String(value ?? "");
    if (/[",\r\n]/.test(text)) {
      return '"' + text.replace(/"/g, '""') + '"';
    }
    return text;
  }

  function downloadCsv() {
    const header = cfg.csv || [];
    const lines = [header.join(",")];
    items.forEach((item) => {
      lines.push(header.map((key) => csvCell(item[key])).join(","));
    });
    const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = cfg.filename || "export.csv";
    link.click();
    URL.revokeObjectURL(link.href);
  }

  document.getElementById("dte-export").addEventListener("click", downloadCsv);
  document.getElementById("dte-browse").addEventListener("click", () => file.click());
  file.addEventListener("change", () => importFile(file.files[0]));
  ["dragenter", "dragover"].forEach((name) => {
    drop.addEventListener(name, (event) => {
      event.preventDefault();
      drop.classList.add("is-over");
    });
  });
  ["dragleave", "drop"].forEach((name) => {
    drop.addEventListener(name, (event) => {
      event.preventDefault();
      drop.classList.remove("is-over");
    });
  });
  drop.addEventListener("drop", (event) => {
    const dropped = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0];
    importFile(dropped);
  });

  function parseCsv(text) {
    const parsed = [];
    let row = [];
    let cell = "";
    let quoted = false;
    const source = String(text || "").replace(/^\uFEFF/, "");
    for (let i = 0; i < source.length; i++) {
      const char = source[i];
      if (quoted) {
        if (char === '"') {
          if (source[i + 1] === '"') {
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
        parsed.push(row);
        row = [];
        cell = "";
      } else if (char !== "\r") {
        cell += char;
      }
    }
    if (cell.length || row.length) {
      row.push(cell);
      parsed.push(row);
    }
    return parsed;
  }

  async function importFile(selectedFile) {
    if (!selectedFile) {
      return;
    }
    let text = "";
    try {
      text = await selectedFile.text();
    } catch (err) {
      showToast("The CSV could not be read.");
      return;
    }
    const table = parseCsv(text);
    if (table.length < 2) {
      showToast("The CSV is empty.");
      file.value = "";
      return;
    }
    const header = table[0].map((column) => column.replace(/^\uFEFF/, "").trim().toLowerCase());
    if (cfg.requiredColumn && !header.includes(cfg.requiredColumn)) {
      showToast("The CSV must include a " + cfg.requiredColumn + " column.");
      file.value = "";
      return;
    }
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
    if (!records.length) {
      showToast("The CSV has no rows.");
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
    progress.hidden = false;
    close.hidden = true;
    heading.textContent = "Adding " + nouns;
    labelEl.textContent = "of " + records.length;
    doneEl.textContent = "0";
    bar.style.width = "0%";
    meta.textContent = "0 added · 0 updated";

    let processed = 0;
    let added = 0;
    let updated = 0;
    try {
      for (let start = 0; start < records.length; start += 8) {
        const chunk = records.slice(start, start + 8);
        const last = start + chunk.length >= records.length;
        const data = await request("import_batch", {
          rows: JSON.stringify(chunk),
          finish: last ? "1" : "",
        });
        processed += chunk.length;
        added += data.added || 0;
        updated += data.updated || 0;
        doneEl.textContent = String(added);
        labelEl.textContent = added === 1 ? noun + " added" : nouns + " added";
        bar.style.width = Math.round((processed / records.length) * 100) + "%";
        meta.textContent = processed + " of " + records.length + " · " + updated + " updated";
        if (last && data.items) {
          items = data.items;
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
    } finally {
      file.value = "";
    }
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

  const checkAll = document.getElementById("dte-check-all");
  if (checkAll) {
    checkAll.addEventListener("change", (event) => {
      filtered().forEach((item) => {
        if (event.target.checked) {
          selected.add(item.id);
        } else {
          selected.delete(item.id);
        }
      });
      render();
    });
  }

  const deleteSelected = document.getElementById("dte-delete-selected");
  if (deleteSelected) {
    deleteSelected.addEventListener("click", () => {
      const ids = Array.from(selected);
      if (!ids.length) {
        return;
      }
      askConfirm("Delete " + ids.length + " " + (ids.length === 1 ? noun : nouns) + "?", async () => {
        const data = await request("delete_selected", { ids: JSON.stringify(ids) });
        items = data.items;
        selected.clear();
        render();
        showToast(data.message);
      });
    });
  }

  const deleteAll = document.getElementById("dte-delete-all");
  if (deleteAll) {
    deleteAll.addEventListener("click", () => {
      if (!items.length) {
        showToast("There are no " + nouns + " to delete.");
        return;
      }
      askConfirm("Delete all " + items.length + " " + nouns + "? This cannot be undone.", async () => {
        const data = await request("delete_all", {});
        items = data.items;
        selected.clear();
        render();
        showToast(data.message);
      });
    });
  }

  render();
})();
