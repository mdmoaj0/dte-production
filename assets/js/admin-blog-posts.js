(function () {
  const cfg = window.dteBlogPosts || { locations: [], listModes: {} };
  const app = document.getElementById("dte-app");
  if (!app) {
    return;
  }

  const rows = document.getElementById("dte-rows");
  const empty = document.getElementById("dte-empty");
  const count = document.getElementById("dte-count");
  const search = document.getElementById("dte-search");
  const kind = document.getElementById("dte-kind");
  const placeWrap = document.getElementById("dte-place-wrap");
  const place = document.getElementById("dte-place");
  const grant = document.getElementById("dte-grant");
  const listWrap = document.getElementById("dte-list-wrap");
  const listMode = document.getElementById("dte-list-mode");
  const loader = document.getElementById("dte-loader");
  const pager = document.getElementById("dte-pager");
  const toast = document.getElementById("dte-toast");
  const openPosts = document.getElementById("dte-open-posts");

  let listModes = cfg.listModes || {};
  let toastTimer = 0;
  let searchTimer = 0;
  let loadToken = 0;
  let page = 1;

  function locationName(slug) {
    const found = (cfg.locations || []).find((item) => item.slug === slug);
    if (!found) {
      return slug;
    }
    return found.state ? found.label + ", " + found.state : found.label;
  }

  function fillPlaces() {
    (cfg.locations || []).forEach((item) => {
      const option = document.createElement("option");
      option.value = item.slug;
      option.textContent = locationName(item.slug);
      place.appendChild(option);
    });
  }

  function showToast(message) {
    toast.textContent = message;
    toast.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
      toast.hidden = true;
    }, 3600);
  }

  function setLoading(on) {
    loader.hidden = !on;
    kind.disabled = on;
    place.disabled = on;
    search.disabled = on;
  }

  function postsHref() {
    const params = new URLSearchParams();
    params.set("dte_blog_kind", kind.value || "published");
    if (kind.value === "location" && place.value) {
      params.set("dte_place", place.value);
    }
    return (cfg.postsUrl || "edit.php") + "?" + params.toString();
  }

  function syncTools() {
    const locationList = kind.value === "location";
    placeWrap.hidden = !locationList;
    const specific = locationList && place.value !== "";
    grant.hidden = !specific;
    listWrap.hidden = !specific;
    if (specific) {
      listMode.value = listModes[place.value] === "assigned" ? "assigned" : "mirror";
    }
    if (openPosts) {
      openPosts.href = postsHref();
    }
  }

  async function request(op, extra) {
    const body = new FormData();
    body.append("action", "dte_blog_posts");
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

  function renderPager(data) {
    pager.innerHTML = "";
    if (!data || data.pages < 2) {
      pager.hidden = true;
      return;
    }
    pager.hidden = false;
    const prev = document.createElement("button");
    prev.type = "button";
    prev.className = "dte-btn dte-btn-ghost";
    prev.textContent = "Previous";
    prev.disabled = data.page < 2;
    prev.addEventListener("click", () => load(data.page - 1));
    const label = document.createElement("span");
    label.textContent = "Page " + data.page + " of " + data.pages;
    const next = document.createElement("button");
    next.type = "button";
    next.className = "dte-btn dte-btn-ghost";
    next.textContent = "Next";
    next.disabled = data.page >= data.pages;
    next.addEventListener("click", () => load(data.page + 1));
    pager.append(prev, label, next);
  }

  function render(data) {
    const list = data && Array.isArray(data.items) ? data.items : [];
    const total = data && data.total ? data.total : 0;
    if (data && data.needs_location) {
      count.textContent = "Choose a location";
    } else {
      count.textContent = total === 1 ? "1 post" : total + " posts";
    }
    rows.innerHTML = "";
    empty.hidden = list.length !== 0;
    if (data && data.needs_location) {
      empty.hidden = false;
      empty.textContent = "Choose a location to see its blogs.";
    } else if (!list.length) {
      empty.textContent = "No posts in this list.";
    }
    renderPager(data);

    list.forEach((item) => {
      const tr = document.createElement("tr");
      tr.innerHTML = '<td class="dte-name"></td><td></td><td></td><td><div class="dte-row-actions"></div></td>';
      tr.children[0].textContent = item.title || "Untitled";
      tr.children[1].textContent = item.shown || "";
      tr.children[2].textContent = item.address || "";
      const actions = tr.querySelector(".dte-row-actions");
      const edit = document.createElement("a");
      edit.className = "dte-btn dte-btn-ghost";
      edit.textContent = "Edit";
      edit.href = item.edit || "#";
      const view = document.createElement("a");
      view.className = "dte-btn dte-btn-ghost";
      view.textContent = "View";
      view.target = "_blank";
      view.rel = "noopener";
      view.href = (cfg.home || "") + (item.address || "/blog");
      actions.append(edit, view);
      rows.appendChild(tr);
    });
  }

  async function load(nextPage) {
    page = nextPage || 1;
    syncTools();
    if (kind.value === "location" && !place.value) {
      render({ items: [], total: 0, page: 1, pages: 0, needs_location: true });
      return;
    }
    const token = ++loadToken;
    setLoading(true);
    try {
      const data = await request("list", {
        kind: kind.value,
        location: place.value,
        search: search.value.trim(),
        page: String(page),
      });
      if (token !== loadToken) {
        return;
      }
      render(data);
    } catch (err) {
      if (token === loadToken) {
        showToast(err.message);
      }
    } finally {
      if (token === loadToken) {
        setLoading(false);
      }
    }
  }

  fillPlaces();
  kind.addEventListener("change", () => load(1));
  place.addEventListener("change", () => load(1));
  search.addEventListener("input", () => {
    window.clearTimeout(searchTimer);
    searchTimer = window.setTimeout(() => load(1), 300);
  });

  document.getElementById("dte-import").addEventListener("click", async (event) => {
    const button = event.currentTarget;
    button.disabled = true;
    setLoading(true);
    try {
      const data = await request("import");
      showToast(data.message);
      await load(1);
    } catch (err) {
      showToast(err.message);
      setLoading(false);
    }
    button.disabled = false;
  });

  grant.addEventListener("click", async () => {
    grant.disabled = true;
    setLoading(true);
    try {
      const data = await request("grant", { location: place.value });
      showToast(data.message);
      await load(1);
    } catch (err) {
      showToast(err.message);
      setLoading(false);
    }
    grant.disabled = false;
  });

  listMode.addEventListener("change", async () => {
    try {
      const data = await request("list_mode", { location: place.value, mode: listMode.value });
      listModes = data.listModes || listModes;
      showToast(data.message);
    } catch (err) {
      showToast(err.message);
    }
  });

  load(1);
})();
