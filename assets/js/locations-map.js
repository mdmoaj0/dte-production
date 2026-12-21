(function () {
  var pin = (window.DTE_THEME_URI || "/wp-content/themes/dogtrainingelite") + "/oak/files/misc/map-pin.svg";

  function places() {
    var list = window.locations_js;
    if (!Array.isArray(list)) {
      return [];
    }
    return list.filter(function (place) {
      var lat = parseFloat(place.map_latitude);
      var lng = parseFloat(place.map_longitude);
      return isFinite(lat) && isFinite(lng) && !(Math.abs(lat) < 0.01 && Math.abs(lng) < 0.01);
    });
  }

  function text(value) {
    return String(value || "")
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function canonSlug(slug) {
    var aliases = {
      "sw-las-vegas": "las-vegas",
      "southwest-las-vegas": "las-vegas",
    };
    slug = String(slug || "").toLowerCase();
    return aliases[slug] || slug;
  }

  function studioHref(place) {
    var slug = canonSlug(String(place.alias || "").replace(/[^a-z0-9\-]/gi, ""));
    var hub = canonSlug(String(place.territory_home_alias || "").replace(/[^a-z0-9\-]/gi, ""));
    if (!slug) {
      return "/locations";
    }
    if (hub && hub !== slug) {
      return "/" + hub + "?location=" + encodeURIComponent(slug);
    }
    return "/" + slug;
  }

  function zipRow(zip) {
    var dir = window.DTE_ZIP_DIR || [];
    var i;
    var list;
    for (i = 0; i < dir.length; i++) {
      list = String(dir[i].zips || "").split(",");
      for (var j = 0; j < list.length; j++) {
        if (String(list[j]).trim() === zip) {
          return dir[i];
        }
      }
    }
    return null;
  }

  function pinForZipRow(row) {
    if (!row) {
      return null;
    }
    var alias = String(row.alias || "");
    var hub = String(row.hub || "");
    var match = null;
    places().forEach(function (place) {
      if (place.alias === alias || (hub && place.alias === hub) || place.territory_home_alias === hub) {
        if (!match || place.alias === alias) {
          match = place;
        }
      }
    });
    return match;
  }

  function originFromPin(place, zip) {
    if (!place) {
      return null;
    }
    var lat = parseFloat(place.map_latitude);
    var lng = parseFloat(place.map_longitude);
    if (!isFinite(lat) || !isFinite(lng)) {
      return null;
    }
    return { lat: lat, lng: lng, label: zip, source: "zip" };
  }

  function studioLabel(place) {
    return String(place.fran_dba || "Location")
      .replace(/^Dog Training Elite\s+/i, "")
      .trim() || String(place.fran_dba || "Location");
  }

  function milesBetween(a, b) {
    var radius = 3958.8;
    var dLat = ((b.lat - a.lat) * Math.PI) / 180;
    var dLng = ((b.lng - a.lng) * Math.PI) / 180;
    var lat1 = (a.lat * Math.PI) / 180;
    var lat2 = (b.lat * Math.PI) / 180;
    var h =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return 2 * radius * Math.asin(Math.min(1, Math.sqrt(h)));
  }

  function formatMiles(miles) {
    if (miles < 10) {
      return (Math.round(miles * 10) / 10).toFixed(1) + " mi";
    }
    return Math.round(miles) + " mi";
  }

  function calmMotion() {
    return window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  }

  function frame(map, points) {
    var size = map.getSize();
    if (!size || size.x < 50 || size.y < 50) {
      return false;
    }
    if (points.length === 1) {
      map.setView(points[0], 12, { animate: false });
    } else if (points.length) {
      map.fitBounds(points, { padding: [48, 48], maxZoom: 12, animate: false });
    } else {
      map.setView([39.8, -98.5], 4, { animate: false });
    }
    return true;
  }

  function draw() {
    var el = document.getElementById("map_full_3");
    if (!el || !window.L || el.getAttribute("data-dte-map") === "1") {
      return;
    }
    el.setAttribute("data-dte-map", "1");
    el.removeAttribute("data-init-map");

    var mapWrap = el.closest(".map");
    var boxes = el.closest(".location-boxes-map");
    if (mapWrap && boxes && mapWrap.parentElement !== boxes) {
      boxes.appendChild(mapWrap);
    }
    [el, mapWrap, boxes].forEach(function (node) {
      if (!node) return;
      node.style.height = "550px";
      node.style.minHeight = "550px";
      node.style.width = "100%";
    });

    var map = L.map(el, {
      scrollWheelZoom: false,
      zoomControl: true,
      fadeAnimation: false,
      zoomAnimation: false,
      markerZoomAnimation: false,
    });
    // Do not assign window.map_3_full — dte-map.js would replace these tiles.
    map.setView([39.8, -98.5], 4, { animate: false });
    var esri = L.tileLayer(
      "https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}",
      {
        maxZoom: 19,
        attribution: "Tiles &copy; Esri",
        updateWhenIdle: true,
        keepBuffer: 2,
      }
    );
    var carto = L.tileLayer("https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png", {
      maxZoom: 19,
      subdomains: "abcd",
      attribution:
        '&copy; <a target="_blank" rel="nofollow" href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a target="_blank" rel="nofollow" href="https://carto.com/">CARTO</a>',
      updateWhenIdle: true,
    });
    var activeTiles = esri;
    var tileErrors = 0;
    function ensureTiles() {
      try {
        map.invalidateSize({ animate: false, pan: false });
      } catch (e) {}
      if (!map.hasLayer(activeTiles)) {
        try {
          activeTiles.addTo(map);
        } catch (e) {}
      }
      try {
        if (activeTiles.redraw) activeTiles.redraw();
      } catch (e) {}
    }
    esri.on("tileerror", function () {
      tileErrors += 1;
      if (tileErrors < 8 || map.hasLayer(carto)) {
        return;
      }
      try {
        map.removeLayer(esri);
      } catch (e) {}
      activeTiles = carto;
      carto.addTo(map);
    });
    esri.addTo(map);
    map._dteEnsureTiles = ensureTiles;

    var icon = L.icon({
      iconUrl: pin,
      iconSize: [36, 36],
      iconAnchor: [18, 36],
      popupAnchor: [0, -30],
    });
    var markers = {};
    var points = [];
    places().forEach(function (place) {
      var lat = parseFloat(place.map_latitude);
      var lng = parseFloat(place.map_longitude);
      var marker = L.marker([lat, lng], { icon: icon }).addTo(map);
      marker._dtePlace = place;
      markers[String(place.id)] = marker;
      points.push([lat, lng]);
    });

    var locked = false;
    var framed = "";
    function settle() {
      if (el.clientWidth < 50 || el.clientHeight < 50) {
        return;
      }
      map.invalidateSize({ animate: false, pan: false });
      if (locked) {
        return;
      }
      var key = el.clientWidth + "x" + el.clientHeight;
      if (key === framed) {
        return;
      }
      framed = key;
      frame(map, points);
    }
    settle();
    if (window.ResizeObserver) {
      new ResizeObserver(settle).observe(el);
    }
    var tries = 0;
    var timer = setInterval(function () {
      tries += 1;
      settle();
      if (tries > 40 && el.clientWidth >= 50 && el.clientHeight >= 50) {
        clearInterval(timer);
      }
    }, 250);
    window.addEventListener("load", function () {
      map.invalidateSize({ animate: false, pan: false });
      if (!locked) {
        frame(map, points);
      }
    });

    wireNearest(map, markers, {
      lock: function () {
        locked = true;
      },
      unlock: function () {
        locked = false;
      },
    });
  }

  function wireNearest(map, markers, view) {
    var button = document.querySelector(".wi-map-full-3 .near-me button");
    if (!button || button.getAttribute("data-dte-near") === "1") {
      return;
    }
    button.setAttribute("data-dte-near", "1");

    var search = button.closest(".search");
    var note = document.createElement("p");
    note.className = "dte-near-note";
    note.setAttribute("role", "status");
    note.hidden = true;
    if (search) {
      search.appendChild(note);
    }

    var you = null;
    var halo = null;
    var radar = null;
    var card = null;
    var beam = null;
    var busy = false;
    var activeOrigin = null;
    var activeRanked = null;

    function setNote(message) {
      note.hidden = !message;
      note.textContent = message || "";
    }

    function setBusy(on) {
      busy = on;
      button.classList.toggle("is-locating", on);
      button.disabled = on;
      if (on) {
        button.setAttribute("aria-busy", "true");
      } else {
        button.removeAttribute("aria-busy");
      }
    }

    function rank(origin) {
      return places()
        .map(function (place) {
          return {
            place: place,
            miles: milesBetween(origin, {
              lat: parseFloat(place.map_latitude),
              lng: parseFloat(place.map_longitude),
            }),
          };
        })
        .sort(function (a, b) {
          return a.miles - b.miles;
        });
    }

    function markPin(marker) {
      Object.keys(markers).forEach(function (id) {
        var iconEl = markers[id] && markers[id]._icon;
        if (iconEl) {
          iconEl.classList.remove("dte-pin-hot");
        }
        if (markers[id] && markers[id].closePopup) {
          markers[id].closePopup();
        }
      });
      if (marker && marker._icon) {
        marker._icon.classList.add("dte-pin-hot");
      }
    }

    function clearEffects() {
      if (card) {
        try {
          map.closePopup(card);
        } catch (e) {}
        card = null;
      }
      [you, halo, radar, beam].forEach(function (layer) {
        if (!layer) return;
        try {
          map.removeLayer(layer);
        } catch (e) {}
      });
      you = null;
      halo = null;
      radar = null;
      beam = null;
    }

    function showYou(origin, approximate) {
      var meters = approximate ? 28000 : Math.max(origin.accuracy || 400, 250);
      try {
        halo = L.circle([origin.lat, origin.lng], {
          radius: Math.min(meters, 80000),
          color: "#0762ab",
          weight: 1,
          opacity: 0.4,
          fillColor: "#0762ab",
          fillOpacity: approximate ? 0.05 : 0.1,
          interactive: false,
        }).addTo(map);
      } catch (e) {}
      try {
        you = L.marker([origin.lat, origin.lng], {
          interactive: false,
          keyboard: false,
          zIndexOffset: 700,
          icon: L.divIcon({
            className: "dte-you leaflet-div-icon",
            html:
              '<span class="dte-you-ring"></span><span class="dte-you-ring dte-you-ring-2"></span><span class="dte-you-dot"></span>',
            iconSize: [18, 18],
            iconAnchor: [9, 9],
          }),
        }).addTo(map);
      } catch (e) {}
    }

    function showBeam(origin, item) {
      try {
        beam = L.polyline(
          [
            [origin.lat, origin.lng],
            [parseFloat(item.place.map_latitude), parseFloat(item.place.map_longitude)],
          ],
          {
            color: "#0762ab",
            weight: 3,
            opacity: 0.85,
            dashArray: "10 10",
            interactive: false,
            className: "dte-beam",
          }
        ).addTo(map);
      } catch (e) {}
    }

    function cardHtml(item, ranked) {
      var also = ranked
        .slice(1, 3)
        .map(function (row, index) {
          return (
            '<button type="button" data-also="' +
            index +
            '"><strong>' +
            text(studioLabel(row.place)) +
            "</strong><span>" +
            text(formatMiles(row.miles)) +
            " away</span></button>"
          );
        })
        .join("");
      var metaBits = [];
      if (item.place.fran_service_area) {
        metaBits.push(text(item.place.fran_service_area));
      }
      if (item.place.fran_facility_address) {
        metaBits.push(text(item.place.fran_facility_address));
      }
      var kicker =
        activeOrigin && activeOrigin.source === "pin" && item.miles < 0.05
          ? "Location"
          : "Nearest location";
      return (
        '<div class="dte-hit-card">' +
        '<div class="dte-hit-top"><p class="dte-hit-kicker">' +
        kicker +
        "</p>" +
        '<span class="dte-hit-miles">' +
        text(formatMiles(item.miles)) +
        "</span></div>" +
        '<h3 class="dte-hit-name">' +
        text(studioLabel(item.place)) +
        "</h3>" +
        (metaBits.length
          ? '<p class="dte-hit-meta">' + metaBits.join("<br>") + "</p>"
          : "") +
        '<div class="dte-hit-actions"><a class="dte-hit-go" href="' +
        text(studioHref(item.place)) +
        '">View location</a></div>' +
        (also ? '<div class="dte-hit-also">' + also + "</div>" : "") +
        "</div>"
      );
    }

    function bindAlsoButtons(root) {
      if (!root) return;
      root.querySelectorAll("[data-also]").forEach(function (chip) {
        chip.addEventListener("click", function (event) {
          event.preventDefault();
          event.stopPropagation();
          var index = parseInt(chip.getAttribute("data-also"), 10);
          if (!activeRanked || !activeOrigin || !activeRanked[index + 1]) {
            return;
          }
          focus(activeOrigin, activeRanked[index + 1], activeRanked);
        });
      });
    }

    function placeRadar(item) {
      try {
        radar = L.marker(
          [parseFloat(item.place.map_latitude), parseFloat(item.place.map_longitude)],
          {
            interactive: false,
            keyboard: false,
            zIndexOffset: 900,
            icon: L.divIcon({
              className: "dte-radar leaflet-div-icon",
              html:
                '<span class="dte-radar-sweep"></span>' +
                '<span class="dte-radar-ring dte-radar-ring-a"></span>' +
                '<span class="dte-radar-ring dte-radar-ring-b"></span>' +
                '<span class="dte-radar-ring dte-radar-ring-c"></span>' +
                '<span class="dte-radar-core"></span>',
              iconSize: [120, 120],
              iconAnchor: [60, 60],
            }),
          }
        ).addTo(map);
      } catch (e) {}
    }

    function placeCard(item, ranked) {
      var html = cardHtml(item, ranked);
      var opts = {
        className: "dte-hit-popup",
        closeButton: false,
        autoClose: false,
        closeOnClick: false,
        maxWidth: 280,
        offset: [0, -28],
      };
      var marker = markers[String(item.place.id)];
      try {
        if (marker && marker.bindPopup) {
          marker.unbindPopup();
          marker.bindPopup(html, opts).openPopup();
          card = marker.getPopup ? marker.getPopup() : null;
        } else {
          card = L.popup(opts)
            .setLatLng([
              parseFloat(item.place.map_latitude),
              parseFloat(item.place.map_longitude),
            ])
            .setContent(html)
            .addTo(map);
        }
      } catch (e) {
        card = null;
      }
      setTimeout(function () {
        var root = null;
        if (card && card.getElement) {
          root = card.getElement();
        } else if (marker && marker.getPopup) {
          var popup = marker.getPopup();
          root = popup && popup.getElement ? popup.getElement() : null;
        }
        bindAlsoButtons(root);
      }, 0);
    }

    function focus(origin, item, ranked) {
      view.lock();
      clearEffects();

      var studioLat = parseFloat(item.place.map_latitude);
      var studioLng = parseFloat(item.place.map_longitude);
      var nearby = item.miles <= 250;

      // One camera move only — rapid setView + fitBounds can leave the tile
      // pane blank (gray Leaflet background) on some WP Engine/browsers.
      try {
        if (nearby && isFinite(origin.lat) && isFinite(origin.lng)) {
          map.fitBounds(
            L.latLngBounds([
              [origin.lat, origin.lng],
              [studioLat, studioLng],
            ]),
            {
              padding: [70, 70],
              maxZoom: 11,
              animate: false,
            }
          );
        } else {
          map.setView([studioLat, studioLng], nearby ? 11 : 10, { animate: false });
        }
      } catch (e) {
        try {
          map.setView([studioLat, studioLng], 10, { animate: false });
        } catch (err) {}
      }

      if (typeof map._dteEnsureTiles === "function") {
        map._dteEnsureTiles();
        setTimeout(map._dteEnsureTiles, 120);
        setTimeout(map._dteEnsureTiles, 400);
      } else {
        try {
          map.invalidateSize({ animate: false, pan: false });
        } catch (e) {}
      }

      try {
        markPin(markers[String(item.place.id)]);
      } catch (e) {}
      placeRadar(item);
      placeCard(item, ranked || [item]);

      if (nearby) {
        showYou(origin, origin.source !== "precise" && origin.source !== "zip");
        showBeam(origin, item);
      }
    }

    function reveal(origin, source, reason) {
      origin.source = source;
      activeOrigin = origin;
      activeRanked = rank(origin);
      if (!activeRanked.length) {
        setNote("No locations with map pins are available yet.");
        return;
      }

      var top = activeRanked[0];
      try {
        focus(origin, top, activeRanked);
      } catch (e) {
        try {
          map.setView(
            [parseFloat(top.place.map_latitude), parseFloat(top.place.map_longitude)],
            10,
            { animate: false }
          );
        } catch (err) {}
      }

      var where = origin.label ? " (" + origin.label + ")" : "";
      if (top.miles > 250) {
        setNote(
          "You're outside our current service area" +
            where +
            ". Showing the closest location (" +
            formatMiles(top.miles) +
            " away)."
        );
      } else if (source === "zip") {
        setNote(
          "Closest location to " +
            (origin.label || "that zip") +
            ": " +
            studioLabel(top.place) +
            " (" +
            formatMiles(top.miles) +
            ")."
        );
      } else if (source === "precise") {
        setNote("Using your precise location.");
      } else if (reason === "denied") {
        setNote("Location access was declined, so this is your approximate area" + where + ".");
      } else {
        setNote("Using your approximate area" + where + ".");
      }

      try {
        button.textContent = "";
        var icon = document.createElement("i");
        icon.className = "fa-regular fa-location-crosshairs";
        button.appendChild(icon);
        button.appendChild(document.createTextNode("Update location"));
      } catch (e) {}
    }

    function askPrecise() {
      return new Promise(function (resolve, reject) {
        if (!navigator.geolocation) {
          reject({ code: 0, reason: "unsupported" });
          return;
        }
        navigator.geolocation.getCurrentPosition(
          function (position) {
            resolve({
              lat: position.coords.latitude,
              lng: position.coords.longitude,
              accuracy: position.coords.accuracy,
              source: "precise",
            });
          },
          function (error) {
            var reason = "unavailable";
            if (error && error.code === 1) {
              reason = "denied";
            } else if (error && error.code === 3) {
              reason = "timeout";
            }
            reject({ code: error ? error.code : 2, reason: reason });
          },
          { enableHighAccuracy: false, timeout: 8000, maximumAge: 600000 }
        );
      });
    }

    function askIp() {
      var cfg = window.dteNear || {};
      if (cfg.approx && isFinite(parseFloat(cfg.approx.lat)) && isFinite(parseFloat(cfg.approx.lng))) {
        return Promise.resolve({
          lat: parseFloat(cfg.approx.lat),
          lng: parseFloat(cfg.approx.lng),
          label: String(cfg.approx.label || ""),
          source: "ip",
        });
      }
      if (!cfg.ajax) {
        return Promise.reject(new Error("ip"));
      }
      var body = new URLSearchParams();
      body.set("action", "dte_near_location");
      return fetch(cfg.ajax, {
        method: "POST",
        credentials: "same-origin",
        headers: { Accept: "application/json" },
        body: body,
      })
        .then(function (response) {
          if (!response.ok) {
            throw new Error("ip");
          }
          return response.json();
        })
        .then(function (payload) {
          if (!payload || !payload.success || !payload.data) {
            throw new Error("ip");
          }
          var lat = parseFloat(payload.data.lat);
          var lng = parseFloat(payload.data.lng);
          if (!isFinite(lat) || !isFinite(lng)) {
            throw new Error("ip");
          }
          return {
            lat: lat,
            lng: lng,
            label: String(payload.data.label || ""),
            source: "ip",
          };
        });
    }

    function onNearClick(event) {
      event.preventDefault();
      event.stopPropagation();
      if (typeof event.stopImmediatePropagation === "function") {
        event.stopImmediatePropagation();
      }
      if (busy) {
        return;
      }
      setBusy(true);
      clearEffects();
      view.unlock();
      setNote("Requesting your location…");

      askPrecise()
        .then(function (origin) {
          reveal(origin, "precise", "");
        })
        .catch(function (error) {
          var reason = error && error.reason ? error.reason : "unavailable";
          setNote(
            reason === "denied"
              ? "Location access was declined. Checking your approximate area…"
              : "Precise location is unavailable. Checking your approximate area…"
          );
          return askIp()
            .then(function (origin) {
              reveal(origin, "ip", reason);
            })
            .catch(function () {
              clearEffects();
              view.unlock();
              setNote("We could not place you. Search by zip code, or allow location and try again.");
            });
        })
        .then(function () {
          setBusy(false);
        });
    }

    button.addEventListener("click", onNearClick, true);

    function zipAjaxUrl() {
      var raw = (window.dteNear && window.dteNear.ajax) || "/wp-admin/admin-ajax.php";
      try {
        var parsed = new URL(raw, window.location.origin);
        if (parsed.origin !== window.location.origin) {
          return parsed.pathname + parsed.search;
        }
        return parsed.pathname + parsed.search || "/wp-admin/admin-ajax.php";
      } catch (e) {
        return "/wp-admin/admin-ajax.php";
      }
    }

    function askZip(zip) {
      var local = originFromPin(pinForZipRow(zipRow(zip)), zip);
      if (local) {
        return Promise.resolve(local);
      }
      var ajax = zipAjaxUrl();
      if (!ajax) {
        return Promise.reject(new Error("We could not find that zip code."));
      }
      var body = new URLSearchParams();
      body.set("action", "dte_zip_location");
      body.set("zip", zip);
      return fetch(ajax, {
        method: "POST",
        credentials: "same-origin",
        headers: { Accept: "application/json" },
        body: body,
      })
        .then(function (response) {
          return response.json().then(function (payload) {
            if (!response.ok || !payload || !payload.success || !payload.data) {
              var message =
                payload && payload.data && payload.data.message
                  ? payload.data.message
                  : "We could not find that zip code.";
              throw new Error(message);
            }
            var lat = parseFloat(payload.data.lat);
            var lng = parseFloat(payload.data.lng);
            if (!isFinite(lat) || !isFinite(lng)) {
              throw new Error("We could not find that zip code.");
            }
            return {
              lat: lat,
              lng: lng,
              label: String(payload.data.label || zip),
              source: "zip",
            };
          });
        })
        .catch(function (error) {
          if (local) {
            return local;
          }
          var msg = error && error.message ? String(error.message) : "";
          if (/failed to fetch|networkerror|ajax/i.test(msg)) {
            throw new Error("We could not find that zip code.");
          }
          throw error;
        });
    }

    function onZipSearch(event) {
      if (event) {
        event.preventDefault();
        event.stopPropagation();
        if (typeof event.stopImmediatePropagation === "function") {
          event.stopImmediatePropagation();
        }
      }
      if (busy) {
        return;
      }

      var input =
        document.getElementById("cm-zip-address") ||
        document.querySelector(".wi-map-full-3 input.search-input");
      var zip = input ? String(input.value || "").replace(/\D/g, "").slice(0, 5) : "";
      if (zip.length !== 5) {
        setNote("Enter a valid 5-digit zip code.");
        if (input) input.focus();
        return;
      }

      setBusy(true);
      clearEffects();
      view.unlock();
      setNote("Finding locations near " + zip + "…");

      askZip(zip)
        .then(function (origin) {
          reveal(origin, "zip", "");
        })
        .catch(function (error) {
          clearEffects();
          view.unlock();
          setNote((error && error.message) || "We could not find that zip code.");
        })
        .then(function () {
          setBusy(false);
        });
    }

    var zipForm = document.getElementById("center-map-form");
    if (zipForm && zipForm.getAttribute("data-dte-zip") !== "1") {
      zipForm.setAttribute("data-dte-zip", "1");
      zipForm.addEventListener("submit", onZipSearch, true);
    }

    var zipInput =
      document.getElementById("cm-zip-address") ||
      document.querySelector(".wi-map-full-3 input.search-input");
    if (zipInput && zipInput.getAttribute("data-dte-zip") !== "1") {
      zipInput.setAttribute("data-dte-zip", "1");
      zipInput.addEventListener("keydown", function (event) {
        if (event.key === "Enter") {
          onZipSearch(event);
        }
      });
    }

    var zipBtn = document.querySelector("#center-map-form .search-btn, .wi-map-full-3 .search-btn");
    if (zipBtn && zipBtn.getAttribute("data-dte-zip") !== "1") {
      zipBtn.setAttribute("data-dte-zip", "1");
      zipBtn.addEventListener("click", onZipSearch, true);
    }

    Object.keys(markers).forEach(function (id) {
      var marker = markers[id];
      if (!marker || marker._dtePinBound) {
        return;
      }
      marker._dtePinBound = true;
      marker.on("click", function (event) {
        if (event && event.originalEvent) {
          L.DomEvent.stop(event.originalEvent);
        }
        var place = marker._dtePlace;
        if (!place) {
          return;
        }
        var origin = activeOrigin;
        if (!origin) {
          origin = {
            lat: parseFloat(place.map_latitude),
            lng: parseFloat(place.map_longitude),
            source: "pin",
            label: studioLabel(place),
          };
        }
        var ranked = rank(origin);
        var item = null;
        var i;
        for (i = 0; i < ranked.length; i++) {
          if (String(ranked[i].place.id) === String(place.id)) {
            item = ranked[i];
            break;
          }
        }
        if (!item) {
          item = {
            place: place,
            miles: milesBetween(origin, {
              lat: parseFloat(place.map_latitude),
              lng: parseFloat(place.map_longitude),
            }),
          };
          ranked.unshift(item);
        } else {
          ranked = [item].concat(
            ranked.filter(function (row) {
              return String(row.place.id) !== String(place.id);
            })
          );
        }
        activeOrigin = origin;
        activeRanked = ranked;
        focus(origin, item, ranked);
      });
    });
  }

  function start() {
    if (window.L && document.getElementById("map_full_3")) {
      draw();
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", start);
  } else {
    start();
  }
  window.addEventListener("load", start);
})();
