(function () {
  const cfg = window.dteReviews || { items: [] };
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

  let items = Array.isArray(cfg.items) ? cfg.items.slice() : [];
  let toastTimer = 0;
  const selected = new Set();

  const fields = {
    id: document.getElementById("dte-id"),
    author: document.getElementById("dte-author"),
    rating: document.getElementById("dte-rating"),
    date: document.getElementById("dte-date"),
    page: document.getElementById("dte-page"),
    body: document.getElementById("dte-body"),
  };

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
    body.append("action", "dte_reviews");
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

  function filtered() {
    const query = (search.value || "").trim().toLowerCase();
    if (!query) {
      return items;
    }
    return items.filter((item) => {
      return [item.author, item.rating, item.date, item.seen_on_page, item.body]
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
    const visible = filtered();
    button.disabled = selected.size === 0;
    button.textContent = selected.size ? "Delete selected (" + selected.size + ")" : "Delete selected";
    all.checked = visible.length > 0 && visible.every((item) => selected.has(item.id));
    all.indeterminate = !all.checked && visible.some((item) => selected.has(item.id));
  }

  function render() {
    const list = filtered();
    count.textContent = items.length === 1 ? "1 review" : items.length + " reviews";
    rows.innerHTML = "";
    empty.hidden = list.length !== 0;

    list.forEach((item) => {
      const tr = document.createElement("tr");
      tr.innerHTML =
        '<td><input type="checkbox" class="dte-check"></td>' +
        '<td class="dte-name"></td>' +
        '<td><span class="dte-num"></span></td>' +
        "<td></td>" +
        '<td class="dte-path"></td>' +
        '<td class="dte-excerpt"></td>' +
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

      tr.children[1].textContent = item.author;
      tr.children[2].firstChild.textContent = String(item.rating);
      tr.children[3].textContent = item.date;
      tr.children[4].textContent = item.seen_on_page;
      tr.children[5].textContent = excerpt(item.body);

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
    note.textContent = "Remove this review?";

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
        items = data.reviews;
        selected.delete(item.id);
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
    title.textContent = editing ? "Edit review" : "Add review";
    fields.id.value = editing ? String(item.id) : "";
    fields.author.value = editing ? item.author : "";
    fields.rating.value = editing ? String(item.rating) : "5";
    fields.date.value = editing ? item.date : "";
    fields.page.value = editing ? item.seen_on_page : "/";
    fields.body.value = editing ? item.body : "";
    setError("");
    modal.hidden = false;
    fields.author.focus();
  }

  function closeModal() {
    modal.hidden = true;
    form.reset();
    setError("");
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

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    setError("");
    saveButton.disabled = true;
    const item = {
      id: fields.id.value ? Number(fields.id.value) : 0,
      author: fields.author.value.trim(),
      rating: Number(fields.rating.value),
      date: fields.date.value.trim(),
      seen_on_page: fields.page.value.trim(),
      body: fields.body.value.trim(),
    };

    try {
      const data = await request("save", { item: JSON.stringify(item) });
      items = data.reviews;
      closeModal();
      render();
      showToast(data.message);
    } catch (err) {
      setError(err.message);
    } finally {
      saveButton.disabled = false;
    }
  });

  function downloadCsv() {
    const header = ["author", "rating", "date", "body", "seen_on_page"];
    const lines = [header.join(",")];
    items.forEach((item) => {
      lines.push(header.map((key) => csvCell(item[key])).join(","));
    });
    const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "reviews.csv";
    link.click();
    URL.revokeObjectURL(link.href);
  }

  function csvCell(value) {
    const text = String(value ?? "");
    if (/[",\r\n]/.test(text)) {
      return '"' + text.replace(/"/g, '""') + '"';
    }
    return text;
  }

  document.getElementById("dte-export").addEventListener("click", downloadCsv);
  document.getElementById("dte-browse").addEventListener("click", () => file.click());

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
    const needed = ["author", "rating", "date", "body", "seen_on_page"];
    if (needed.some((column) => !header.includes(column))) {
      showToast("The CSV must include author, rating, date, body, and seen_on_page.");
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
      showToast("The CSV has no review rows.");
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
    heading.textContent = "Adding reviews";
    labelEl.textContent = "of " + records.length;
    doneEl.textContent = "0";
    bar.style.width = "0%";
    meta.textContent = "0 added · 0 updated";

    let processed = 0;
    let added = 0;
    let updated = 0;
    const size = 8;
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
        labelEl.textContent = added === 1 ? "review added" : "reviews added";
        bar.style.width = Math.round((processed / records.length) * 100) + "%";
        meta.textContent = processed + " of " + records.length + " · " + updated + " updated";
        if (last && data.reviews) {
          items = data.reviews;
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
        if (data.reviews) {
          items = data.reviews;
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
    const parsed = [];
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
    askConfirm("Delete " + ids.length + (ids.length === 1 ? " review?" : " reviews?"), async () => {
      const data = await request("delete_selected", { ids: JSON.stringify(ids) });
      items = data.reviews;
      selected.clear();
      render();
      showToast(data.message);
    });
  });

  document.getElementById("dte-delete-all").addEventListener("click", () => {
    if (!items.length) {
      showToast("There are no reviews to delete.");
      return;
    }
    askConfirm("Delete all " + items.length + " reviews? This cannot be undone.", async () => {
      const data = await request("delete_all", {});
      items = data.reviews;
      selected.clear();
      render();
      showToast(data.message);
    });
  });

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
      if (name === "dragleave") {
        drop.classList.remove("is-over");
      }
    });
  });
  drop.addEventListener("drop", (event) => {
    const dropped = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files[0] : null;
    importFile(dropped);
  });

  render();
})();
