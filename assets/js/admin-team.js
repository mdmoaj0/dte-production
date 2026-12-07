(function () {
  const cfg = window.dteTeam || { items: [] };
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
    name: document.getElementById("dte-name"),
    title: document.getElementById("dte-title"),
    photo: document.getElementById("dte-photo"),
    bio: document.getElementById("dte-bio"),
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
    body.append("action", "dte_team");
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
      return [item.name, item.title, item.bio].join(" ").toLowerCase().includes(query);
    });
  }

  function excerpt(value) {
    const text = String(value || "").replace(/\s+/g, " ").trim();
    return text.length > 120 ? text.slice(0, 117) + "…" : text;
  }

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
    count.textContent = items.length === 1 ? "1 trainer" : items.length + " trainers";
    rows.innerHTML = "";
    empty.hidden = list.length !== 0;

    list.forEach((item) => {
      const tr = document.createElement("tr");
      tr.innerHTML =
        '<td><input type="checkbox" class="dte-check"></td>' +
        "<td></td>" +
        '<td class="dte-name"></td>' +
        "<td></td>" +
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

      if (item.photo) {
        const img = document.createElement("img");
        img.className = "dte-thumb";
        img.alt = "";
        img.src = item.photo;
        tr.children[1].appendChild(img);
      }
      tr.children[2].textContent = item.name;
      tr.children[3].textContent = item.title;
      tr.children[4].textContent = excerpt(item.bio);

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
    note.textContent = "Remove this trainer?";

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
        items = data.team;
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
    title.textContent = editing ? "Edit trainer" : "Add trainer";
    fields.id.value = editing ? String(item.id) : "";
    fields.name.value = editing ? item.name : "";
    fields.title.value = editing ? item.title : "";
    fields.bio.value = editing ? item.bio : "";
    setImage(fields.photo, editing ? item.photo : "");
    setError("");
    modal.hidden = false;
    fields.name.focus();
  }

  function closeModal() {
    modal.hidden = true;
    form.reset();
    setImage(fields.photo, "");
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
        setImage(input, chosen.url);
      });
      frame.open();
    });
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    setError("");
    saveButton.disabled = true;
    const item = {
      id: fields.id.value ? Number(fields.id.value) : 0,
      name: fields.name.value.trim(),
      title: fields.title.value.trim(),
      photo: fields.photo.value.trim(),
      bio: fields.bio.value.trim(),
    };
    try {
      const data = await request("save", { item: JSON.stringify(item) });
      items = data.team;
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
    const header = ["name", "title", "photo", "bio"];
    const lines = [header.join(",")];
    items.forEach((item) => {
      lines.push(header.map((key) => csvCell(item[key])).join(","));
    });
    const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "team.csv";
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
    if (!header.includes("name")) {
      showToast("The CSV must include a name column.");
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
      showToast("The CSV has no trainer rows.");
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
    heading.textContent = "Adding trainers";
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
        labelEl.textContent = added === 1 ? "trainer added" : "trainers added";
        bar.style.width = Math.round((processed / records.length) * 100) + "%";
        meta.textContent = processed + " of " + records.length + " · " + updated + " updated";
        if (last && data.team) {
          items = data.team;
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
    askConfirm("Delete " + ids.length + (ids.length === 1 ? " trainer?" : " trainers?"), async () => {
      const data = await request("delete_selected", { ids: JSON.stringify(ids) });
      items = data.team;
      selected.clear();
      render();
      showToast(data.message);
    });
  });

  document.getElementById("dte-delete-all").addEventListener("click", () => {
    if (!items.length) {
      showToast("There are no trainers to delete.");
      return;
    }
    askConfirm("Delete all " + items.length + " trainers? This cannot be undone.", async () => {
      const data = await request("delete_all", {});
      items = data.team;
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
