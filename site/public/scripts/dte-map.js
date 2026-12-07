(function () {
  "use strict";

  var pathAlias = {
    "sw-las-vegas": "las-vegas",
    "southwest-las-vegas": "las-vegas",
  };
  var parts = location.pathname.replace(/\/+$/, "").split("/").filter(Boolean);
  var hub = parts[0] || "";
  if (pathAlias[hub]) {
    location.replace("/" + pathAlias[hub] + location.pathname.slice(hub.length + 1) + location.hash);
    return;
  }
  var offHub = {
    suncoast: "suncoast",
    "greater-cleveland": "greater-cleveland",
    henderson: "henderson",
    "north-boston": "north-boston",
    "western-chicago": "naperville",
  };
  var locMatch = String(location.search || "").match(/[?&]location=([a-z0-9-]+)/i);
  if (locMatch) {
    var target = offHub[String(locMatch[1] || "").toLowerCase()];
    if (target && hub && hub !== target) {
      location.replace("/" + target + location.pathname.slice(hub.length + 1) + location.hash);
      return;
    }
  }

  // Mapbox token in nine.js is URL-locked to dogtrainingelite.com (403 from Vercel).
  var OSM = "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png";
  var OSM_OPTS = {
    attribution:
      '&copy; <a target="_blank" rel="nofollow" href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
    maxZoom: 19,
  };

  function isTileLayer(layer) {
    if (!layer) return false;
    if (window.L && L.TileLayer && layer instanceof L.TileLayer) return true;
    var u = layer._url || "";
    return typeof u === "string" && (u.indexOf("mapbox.com") !== -1 || u.indexOf("tile.openstreetmap.org") !== -1 || u.indexOf("{z}") !== -1);
  }

  function swapTiles(map) {
    if (!map || !map.eachLayer || !window.L || !L.tileLayer) return;
    var hasOsm = false;
    var stale = [];
    map.eachLayer(function (layer) {
      if (!isTileLayer(layer)) return;
      if (layer._url && layer._url.indexOf("tile.openstreetmap.org") !== -1) hasOsm = true;
      else stale.push(layer);
    });
    stale.forEach(function (layer) {
      try {
        map.removeLayer(layer);
      } catch (e) {}
    });
    if (!hasOsm) {
      try {
        L.tileLayer(OSM, OSM_OPTS).addTo(map);
      } catch (e) {}
    }
  }

  function patchFactory() {
    if (!window.L || !L.tileLayer || L.tileLayer.__dtePatched) return !!window.L;
    var orig = L.tileLayer;
    L.tileLayer = function (url, opts) {
      if (typeof url === "string" && url.indexOf("mapbox.com") !== -1) {
        return orig(OSM, OSM_OPTS);
      }
      return orig(url, opts);
    };
    L.tileLayer.__dtePatched = true;
    return true;
  }

  function tick() {
    patchFactory();
    ["map_3_full", "map_2_full", "map_well_1"].forEach(function (name) {
      var map = window[name];
      if (!map) return;
      swapTiles(map);
      if (map.invalidateSize) map.invalidateSize();
    });
  }

  tick();
  var n = 0;
  var t = setInterval(function () {
    n += 1;
    tick();
    if (n > 120) clearInterval(t);
  }, 250);
})();
