(function () {
  "use strict";

  var cfg = window.DTE_ANALYTICS || {};
  var fired = {};
  var COOKIE_DAYS = 90;
  var ATTR_COOKIE = "dte_attr";
  var CID_COOKIE = "dte_cid";
  var clientIdCache = "";

  function query() {
    try {
      return new URLSearchParams(window.location.search);
    } catch (err) {
      return { get: function () { return ""; } };
    }
  }

  function writeCookie(name, value) {
    var parts = [
      name + "=" + encodeURIComponent(value),
      "Max-Age=" + COOKIE_DAYS * 24 * 60 * 60,
      "Path=/",
      "SameSite=Lax",
    ];
    if (location.protocol === "https:") parts.push("Secure");
    document.cookie = parts.join("; ");
  }

  function readCookie(name) {
    var prefix = name + "=";
    var bits = (document.cookie || "").split(";");
    for (var i = 0; i < bits.length; i++) {
      var row = bits[i].replace(/^\s+/, "");
      if (row.indexOf(prefix) === 0) {
        try {
          return decodeURIComponent(row.slice(prefix.length));
        } catch (err) {
          return row.slice(prefix.length);
        }
      }
    }
    return "";
  }

  function parseGaClientId() {
    var ga = readCookie("_ga");
    if (!ga) return "";
    var parts = ga.split(".");
    if (parts.length >= 4) return parts.slice(-2).join(".");
    return "";
  }

  function gaClientId() {
    var fromGa = parseGaClientId();
    if (fromGa) {
      clientIdCache = fromGa;
      writeCookie(CID_COOKIE, fromGa);
      return fromGa;
    }
    if (clientIdCache) return clientIdCache;
    var stored = readCookie(CID_COOKIE);
    if (stored) {
      clientIdCache = stored;
      return stored;
    }
    var generated =
      String(Math.floor(Math.random() * 2147483647)) +
      "." +
      String(Math.floor(Date.now() / 1000));
    clientIdCache = generated;
    writeCookie(CID_COOKIE, generated);
    return generated;
  }

  function refreshGaClientId() {
    var fromGa = parseGaClientId();
    if (fromGa) {
      clientIdCache = fromGa;
      writeCookie(CID_COOKIE, fromGa);
      return;
    }
    var measurement = cfg.corporate_measurement_id;
    if (!measurement || typeof window.gtag !== "function") return;
    try {
      window.gtag("get", measurement, "client_id", function (id) {
        if (!id) return;
        clientIdCache = String(id);
        writeCookie(CID_COOKIE, clientIdCache);
      });
    } catch (err) {}
  }

  function currentTouch() {
    var q = query();
    var medium = q.get("utm_medium") || "";
    var source = q.get("utm_source") || "";
    var campaign = q.get("utm_campaign") || "";
    var gclid = q.get("gclid") || "";
    var landing = window.location.href;
    try {
      landing = sessionStorage.getItem("dte_landing_page") || landing;
    } catch (err) {}
    return {
      landing_page: landing,
      campaign: campaign,
      medium: medium,
      source: source,
      channel: campaign || gclid ? "Paid" : source || (document.referrer ? "Referral" : "Direct"),
    };
  }

  function firstTouch() {
    var stored = null;
    var raw = readCookie(ATTR_COOKIE);
    if (raw) {
      try {
        stored = JSON.parse(raw);
      } catch (err) {
        stored = null;
      }
    }
    if (stored && stored.landing_page) {
      writeCookie(ATTR_COOKIE, JSON.stringify(stored));
      return stored;
    }
    var touch = currentTouch();
    writeCookie(ATTR_COOKIE, JSON.stringify(touch));
    try {
      sessionStorage.setItem("dte_landing_page", touch.landing_page);
    } catch (err) {}
    return touch;
  }

  function params(extra) {
    var touch = firstTouch();
    var base = {
      franchise_location: cfg.franchise_location || "",
      franchise_slug: cfg.franchise_slug || "",
      ga4_property_id: cfg.ga4_property_id || "",
      zip: (extra && extra.zip) || cfg.zip || "",
      landing_page: touch.landing_page || window.location.href,
      channel: touch.channel || "",
      campaign: touch.campaign || "",
      medium: touch.medium || "",
      ga_client_id: gaClientId(),
    };
    if (extra) {
      Object.keys(extra).forEach(function (key) {
        if (extra[key] != null && extra[key] !== "") base[key] = extra[key];
      });
    }
    return base;
  }

  function sendTo() {
    var ids = [];
    var corp = String(cfg.corporate_measurement_id || "");
    var loc = String(cfg.ga4_measurement_id || "");
    if (corp) ids.push(corp);
    if (loc && loc !== corp) ids.push(loc);
    return ids;
  }

  function isLiveHost() {
    var host = String(window.location.hostname || "").toLowerCase();
    return host === "dogtrainingelite.com" || host === "www.dogtrainingelite.com";
  }

  function allowSend() {
    if (cfg.send === false) return false;
    if (cfg.send === true || cfg.debug) return true;
    return isLiveHost();
  }

  function pushEvent(name, extra) {
    if (!name) return;
    var payload = params(extra);
    var dl = { event: name };
    Object.keys(payload).forEach(function (key) {
      dl[key] = payload[key];
    });
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push(dl);
    if (!allowSend()) return;
    if (typeof window.gtag === "function") {
      var gtagPayload = {};
      Object.keys(payload).forEach(function (key) {
        gtagPayload[key] = payload[key];
      });
      var targets = sendTo();
      if (targets.length) gtagPayload.send_to = targets;
      window.gtag("event", name, gtagPayload);
    }
  }

  function once(key, name, extra) {
    if (fired[key]) return;
    fired[key] = true;
    pushEvent(name, extra);
  }

  window.DTE = window.DTE || {};
  window.DTE.analyticsEvent = pushEvent;

  function eventName(value) {
    return String(value || "")
      .replace(/["']/g, "")
      .trim();
  }

  function fromVendasta(name) {
    if (name === "inbx_web_chat_start_chat") {
      once("chat_started", "chat_started", { vendor_event: name });
      return;
    }
    if (name === "inbx_web_chat_lead_captured") {
      once("chat_lead", "inbx_web_chat_lead_captured", { vendor_event: name });
    }
  }

  window.addEventListener("inbx_web_chat_start_chat", function () {
    fromVendasta("inbx_web_chat_start_chat");
  });
  window.addEventListener("inbx_web_chat_lead_captured", function () {
    fromVendasta("inbx_web_chat_lead_captured");
  });
  document.addEventListener("inbx_web_chat_start_chat", function () {
    fromVendasta("inbx_web_chat_start_chat");
  });
  document.addEventListener("inbx_web_chat_lead_captured", function () {
    fromVendasta("inbx_web_chat_lead_captured");
  });

  window.addEventListener("message", function (event) {
    var data = event && event.data;
    if (data == null) return;
    if (typeof data === "string") {
      try {
        data = JSON.parse(data);
      } catch (err) {
        fromVendasta(eventName(data));
        return;
      }
    }
    if (!data || typeof data !== "object") return;
    var name = eventName(data.event || data.type || data.name || data.eventName);
    fromVendasta(name);
    if (name !== "dte_vendasta_form_success" || event.origin !== location.origin) return;

    // Only accept the mounted attribution frame's own confirmation.
    var frames = document.querySelectorAll("iframe");
    for (var i = 0; i < frames.length; i++) {
      if (frames[i].contentWindow !== event.source) continue;
      var doc = frames[i].contentDocument;
      if (!doc || doc.location.pathname !== "/dte-vendasta-form-frame/") return;
      var host = doc.querySelector(".crm-form-host");
      if (host && host.shadowRoot) trackFormSuccess(host.shadowRoot, name);
      return;
    }
  });

  window.dataLayer = window.dataLayer || [];
  var originalPush = window.dataLayer.push;
  window.dataLayer.push = function () {
    for (var i = 0; i < arguments.length; i++) {
      var item = arguments[i];
      if (item && typeof item === "object" && !item.length && item.event) {
        fromVendasta(eventName(item.event));
      }
    }
    return originalPush.apply(window.dataLayer, arguments);
  };

  document.addEventListener(
    "click",
    function (event) {
      var t = event.target;
      if (!t || !t.closest) return;

      var phone = t.closest('a[href^="tel:"], a[href^="TEL:"]');
      if (phone) {
        var href = phone.getAttribute("href") || "";
        pushEvent("phone_click", {
          link_url: href,
          phone_number: href.replace(/^tel:/i, ""),
        });
        return;
      }

      var book = t.closest(
        '[data-bs-target="#scheduler"], [href="#scheduler"], [data-dte-event="booking_started"]'
      );
      if (book) {
        once("booking", "booking_started");
      }
    },
    true
  );

  document.addEventListener("show.bs.modal", function (event) {
    var modal = event.target;
    if (modal && modal.id === "scheduler") {
      once("booking", "booking_started");
    }
  });

  function bindLocationSelect(select) {
    if (!select || select.getAttribute("data-dte-analytics") === "1") return;
    select.setAttribute("data-dte-analytics", "1");
    select.addEventListener("change", function () {
      var option = select.options[select.selectedIndex];
      var label = option ? option.text : select.value;
      if (!select.value || select.value === "0") return;
      pushEvent("location_selected", { selected_location: label });
    });
  }

  var watchedFormRoots = new WeakSet();
  var reportedSuccesses = new WeakSet();

  function trackFormSuccess(root, vendorEvent) {
    // Each accepted submission creates a new confirmation, including resubmits.
    var success = root.querySelector(".success-page");
    if (!success || reportedSuccesses.has(success)) return;
    reportedSuccesses.add(success);
    pushEvent("assessment_form_submit", { vendor_event: vendorEvent });
  }

  function watchVendastaForm() {
    // Observing the outer wrapper cannot see mutations in Vendasta's shadow DOM.
    var hosts = document.querySelectorAll('.crm-form-host[data-form-id^="FormConfigID-"]');
    Array.prototype.forEach.call(hosts, function (host) {
      var root = host.shadowRoot;
      if (!root || watchedFormRoots.has(root)) return;
      watchedFormRoots.add(root);
      function check() {
        trackFormSuccess(root, "vendasta_success_state");
      }
      new MutationObserver(check).observe(root, { childList: true, subtree: true });
      check();
    });
  }

  function boot() {
    firstTouch();
    refreshGaClientId();
    Array.prototype.forEach.call(
      document.querySelectorAll('[name="fran_selected_location_id"], select[data-widget-type="group"]'),
      bindLocationSelect
    );
    watchVendastaForm();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", boot);
  } else {
    boot();
  }
  window.addEventListener("load", boot);

  if (!window.__dteAnalyticsObserve) {
    window.__dteAnalyticsObserve = true;
    var bootTimer;
    var treeObs = new MutationObserver(function () {
      clearTimeout(bootTimer);
      bootTimer = setTimeout(boot, 50);
    });
    treeObs.observe(document.documentElement, { childList: true, subtree: true });
  }
})();
