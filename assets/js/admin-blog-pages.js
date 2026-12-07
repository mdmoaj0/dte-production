(function () {
  const cfg = window.dteBlogPages || {};
  const app = document.getElementById("dte-app");
  if (!app || !cfg.ajaxUrl) {
    return;
  }

  const rows = document.getElementById("dte-rows");
  const loader = document.getElementById("dte-loader");
  const tableWrap = document.getElementById("dte-table-wrap");
  const empty = document.getElementById("dte-empty");
  const count = document.getElementById("dte-count");
  const search = document.getElementById("dte-search");
  const place = document.getElementById("dte-place");
  const pager = document.getElementById("dte-pager");
  const modal = document.getElementById("dte-modal");
  const form = document.getElementById("dte-form");
  const error = document.getElementById("dte-form-error");
  const toast = document.getElementById("dte-toast");
  const saveButton = document.getElementById("dte-save");
  const grant = document.getElementById("dte-grant");
  const listWrap = document.getElementById("dte-list-wrap");
  const listMode = document.getElementById("dte-list-mode");
  const seoTitle = document.getElementById("dte-seo-title");
  const metaDescription = document.getElementById("dte-meta-description");
  const metaKeywords = document.getElementById("dte-meta-keywords");
  const ogTitle = document.getElementById("dte-og-title");
  const ogDescription = document.getElementById("dte-og-description");
  const canonical = document.getElementById("dte-canonical");
  const pageLabel = document.getElementById("dte-page-label");
  const pageUrl = document.getElementById("dte-page-url");
  const idField = document.getElementById("dte-id");

  let items = [];
  let page = 1;
  let pages = 1;
  let total = 0;
  let toastTimer = 0;
  let searchTimer = 0;
  let loadToken = 0;
  let listModes = cfg.listModes || {};

  function esc(value) {
    return String(value ?? "").replace(/[&<>"']/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
    });
  }

  async function request(op, extra) {
    const body = new FormData();
    body.append("action", "dte_blog_pages");
    body.append("nonce", cfg.nonce);
    body.append("op", op);
    Object.keys(extra || {}).forEach(function (key) {
      body.append(key, extra[key]);
    });
    const response = await fetch(cfg.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      body: body,
    });
    const data = await response.json();
    if (!response.ok || !data.success) {
      const message = data && data.data && data.data.message ? data.data.message : "Something went wrong.";
      throw new Error(message);
    }
    return data.data;
  }

  function syncTools() {
    const specific = place.value !== "" && place.value !== "national";
    if (grant) {
      grant.hidden = !specific;
    }
    if (listWrap) {
      listWrap.hidden = !specific;
    }
    if (specific && listMode) {
      listMode.value = listModes[place.value] === "assigned" ? "assigned" : "mirror";
    }
  }

  function render() {
    count.textContent = total.toLocaleString() + (total === 1 ? " post" : " posts");
    rows.innerHTML = items
      .map(function (item) {
        return (
          "<tr data-id=\"" + item.id + "\">" +
          "<td>" + esc(item.location) + "</td>" +
          "<td>" + esc(item.title) + "</td>" +
          "<td><a href=\"" + esc(item.url) + "\" target=\"_blank\" rel=\"noopener noreferrer\">" + esc(item.path) + "</a></td>" +
          "<td>" + esc(item.canonical || item.path) + "</td>" +
          "<td><button type=\"button\" class=\"dte-btn dte-btn-ghost\" data-edit=\"" + item.id + "\">Edit</button></td>" +
          "</tr>"
        );
      })
      .join("");
    empty.hidden = items.length !== 0;
    pager.hidden = pages < 2;
    pager.innerHTML =
      "<button type=\"button\" class=\"dte-btn dte-btn-ghost\" data-page=\"" + (page - 1) + "\"" + (page <= 1 ? " disabled" : "") + ">Previous</button>" +
      "<span>Page " + page + " of " + pages + "</span>" +
      "<button type=\"button\" class=\"dte-btn dte-btn-ghost\" data-page=\"" + (page + 1) + "\"" + (page >= pages ? " disabled" : "") + ">Next</button>";
    syncTools();
  }

  function setLoading(on) {
    loader.hidden = !on;
    tableWrap.setAttribute("aria-busy", on ? "true" : "false");
    place.disabled = on;
  }

  async function load(nextPage) {
    const token = ++loadToken;
    page = nextPage || 1;
    setLoading(true);
    empty.hidden = true;
    syncTools();
    try {
      const data = await request("list", {
        place: place.value,
        q: search.value.trim(),
        page: String(page),
      });
      if (token !== loadToken) {
        return;
      }
      items = data.items || [];
      total = data.total || 0;
      pages = data.pages || 1;
      page = data.page || 1;
      render();
    } finally {
      if (token === loadToken) {
        setLoading(false);
      }
    }
  }

  function showToast(message) {
    toast.textContent = message;
    toast.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(function () {
      toast.hidden = true;
    }, 3200);
  }

  function closeModal() {
    modal.hidden = true;
    error.hidden = true;
    error.textContent = "";
  }

  function openModal(item) {
    idField.value = String(item.id);
    pageLabel.textContent = item.location + " — " + item.title;
    pageUrl.href = item.url;
    pageUrl.textContent = item.url;
    seoTitle.value = item.seo_title || "";
    metaDescription.value = item.meta_description || "";
    metaKeywords.value = item.meta_keywords || "";
    ogTitle.value = item.og_title || "";
    ogDescription.value = item.og_description || "";
    canonical.value = item.canonical || item.url;
    error.hidden = true;
    modal.hidden = false;
  }

  rows.addEventListener("click", function (event) {
    const button = event.target.closest("[data-edit]");
    if (!button) {
      return;
    }
    const id = Number(button.getAttribute("data-edit"));
    const item = items.find(function (row) {
      return row.id === id;
    });
    if (!item) {
      return;
    }
    if (item.ready) {
      openModal(item);
      return;
    }
    button.disabled = true;
    setLoading(true);
    request("live", { id: String(item.id) })
      .then(function (data) {
        items = items.map(function (row) {
          return row.id === data.item.id ? data.item : row;
        });
        render();
        openModal(data.item);
      })
      .catch(function (err) {
        showToast(err.message);
      })
      .finally(function () {
        button.disabled = false;
        setLoading(false);
      });
  });

  pager.addEventListener("click", function (event) {
    const button = event.target.closest("[data-page]");
    if (!button || button.disabled) {
      return;
    }
    load(Number(button.getAttribute("data-page"))).catch(function (err) {
      showToast(err.message);
    });
  });

  place.addEventListener("change", function () {
    load(1).catch(function (err) {
      showToast(err.message);
    });
  });

  search.addEventListener("input", function () {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(function () {
      load(1).catch(function (err) {
        showToast(err.message);
      });
    }, 250);
  });

  if (grant) {
    grant.addEventListener("click", function () {
      grant.disabled = true;
      setLoading(true);
      request("grant", { location: place.value })
        .then(function (data) {
          showToast(data.message);
          return load(1);
        })
        .catch(function (err) {
          showToast(err.message);
          setLoading(false);
        })
        .finally(function () {
          grant.disabled = false;
        });
    });
  }

  if (listMode) {
    listMode.addEventListener("change", function () {
      request("list_mode", { location: place.value, mode: listMode.value })
        .then(function (data) {
          listModes = data.listModes || listModes;
          showToast(data.message);
        })
        .catch(function (err) {
          showToast(err.message);
        });
    });
  }

  document.getElementById("dte-close").addEventListener("click", closeModal);
  document.getElementById("dte-cancel").addEventListener("click", closeModal);
  modal.addEventListener("click", function (event) {
    if (event.target === modal) {
      closeModal();
    }
  });

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    error.hidden = true;
    saveButton.disabled = true;
    request("save", {
      id: idField.value,
      seo_title: seoTitle.value.trim(),
      meta_description: metaDescription.value.trim(),
      meta_keywords: metaKeywords.value.trim(),
      og_title: ogTitle.value.trim(),
      og_description: ogDescription.value.trim(),
      canonical: canonical.value.trim(),
    })
      .then(function (data) {
        items = items.map(function (item) {
          return item.id === data.item.id ? data.item : item;
        });
        render();
        closeModal();
        showToast(data.message);
      })
      .catch(function (err) {
        error.textContent = err.message;
        error.hidden = false;
      })
      .finally(function () {
        saveButton.disabled = false;
      });
  });

  load(1).catch(function (err) {
    showToast(err.message);
  });
}());
