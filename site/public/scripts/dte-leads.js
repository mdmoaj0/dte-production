(function () {
  "use strict";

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
    var parts = location.pathname.replace(/\/+$/, "").split("/").filter(Boolean);
    var hub = parts[0] || "";
    if (target && hub && hub !== target) {
      location.replace("/" + target + location.pathname.slice(hub.length + 1) + location.hash);
      return;
    }
  }

  function fieldValue(root, names) {
    for (var i = 0; i < names.length; i++) {
      var el =
        root.querySelector('[name="' + names[i] + '"]') ||
        root.querySelector("#" + names[i]) ||
        document.querySelector('[name="' + names[i] + '"]');
      if (el && el.value) return String(el.value).trim();
    }
    return "";
  }

  function locationSlugFromPath() {
    var parts = window.location.pathname.replace(/^\/+|\/+$/g, "").split("/");
    if (!parts[0]) return "";
    var reserved = {
      training: 1,
      about: 1,
      pricing: 1,
      locations: 1,
      contact: 1,
      blog: 1,
      classes: 1,
      franchise: 1,
      facilitytraining: 1,
      "get-started": 1,
      "behavior-solutions": 1,
      "professional-dog-trainers": 1,
      "privacy-policy": 1,
      accessibility: 1,
      sitemap: 1,
      ajax: 1,
      admin: 1,
      api: 1,
      oak: 1,
    };
    if (reserved[parts[0]]) return "";
    // Shared Cleveland hub serves NEO — tag leads as northeast-ohio (master list #31).
    if (parts[0] === "cleveland") return "northeast-ohio";
    return parts[0];
  }

  function collect(form) {
    var root = form || document;
    return {
      name: fieldValue(root, [
        "name",
        "full_name",
        "fullname",
        "first_name",
        "contact_name",
        "your-name",
      ]),
      email: fieldValue(root, ["email", "Email", "email_address", "your-email"]),
      phone: fieldValue(root, ["phone", "Phone", "tel", "telephone", "mobile", "your-phone"]),
      zip: fieldValue(root, ["zip", "zipcode", "zip_code", "postal", "postal_code"]),
      message: fieldValue(root, ["message", "comments", "notes", "description"]),
      location_slug: locationSlugFromPath(),
      page_path: window.location.pathname,
      source: "website",
      raw_payload: {},
    };
  }

  function serializeForm(form) {
    var data = {};
    if (!form || !form.elements) return data;
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.disabled) return;
      if ((el.type === "checkbox" || el.type === "radio") && !el.checked) return;
      data[el.name] = el.value;
    });
    return data;
  }

  function setSubmitBusy(form, busy) {
    if (!form) return;
    if (busy) {
      form.setAttribute("data-dte-submitting", "1");
    } else {
      form.removeAttribute("data-dte-submitting");
    }
    Array.prototype.forEach.call(
      form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])'),
      function (btn) {
        btn.disabled = !!busy;
        if (busy) btn.setAttribute("aria-busy", "true");
        else btn.removeAttribute("aria-busy");
      }
    );
  }

  function beginSubmit(form) {
    if (!form) return false;
    if (form.getAttribute("data-dte-submitting") === "1") return false;
    if (form.getAttribute("data-dte-submitted") === "1") return false;
    setSubmitBusy(form, true);
    return true;
  }

  function endSubmit(form, success) {
    if (!form) return;
    if (success) {
      form.setAttribute("data-dte-submitted", "1");
      setSubmitBusy(form, true);
      return;
    }
    setSubmitBusy(form, false);
  }

  function showThanks(form) {
    if (form && form.parentNode) {
      var existing = form.parentNode.querySelector("[data-dte-thanks]");
      if (existing) {
        form.style.display = "none";
        return;
      }
    }
    var box = document.createElement("div");
    box.setAttribute("role", "status");
    box.setAttribute("data-dte-thanks", "1");
    box.style.cssText =
      "margin:1rem 0;padding:1rem 1.25rem;background:#e8f5e9;border:1px solid #a5d6a7;color:#1b5e20;font-family:system-ui,sans-serif;";
    box.textContent = "Thanks — we received your request and will be in touch shortly.";
    if (form && form.parentNode) {
      form.style.display = "none";
      form.parentNode.insertBefore(box, form);
    } else {
      document.body.prepend(box);
    }
  }

  function showFormError(form, message) {
    var existing = form && form.querySelector("[data-dte-error]");
    if (!existing && form) {
      existing = document.createElement("div");
      existing.setAttribute("data-dte-error", "1");
      existing.setAttribute("role", "alert");
      existing.style.cssText =
        "margin:0 0 1rem;padding:0.75rem 1rem;background:#fdecea;border:1px solid #f5c2c0;color:#7f1d1d;font-family:system-ui,sans-serif;";
      form.insertBefore(existing, form.firstChild);
    }
    if (existing) existing.textContent = message;
    else alert(message);
  }

  function isAssessmentForm(form) {
    if (!form || !window.DTE_ASSESSMENT_API) return false;
    return !!(
      form.querySelector('[name="first_name"]') &&
      form.querySelector('[name="last_name"]') &&
      form.querySelector('[name="zipcode"]') &&
      form.querySelector('[name="message"]')
    );
  }

  // Zip locator only (hero / footer "Enter Zipcode"). Do not POST these to WP leads.
  function isZipFinderForm(form) {
    if (!form || form.tagName !== "FORM") return false;
    if (form.classList.contains("jump_to_location")) return true;
    if (form.classList.contains("wi-form-location-select")) return true;
    if (form.querySelector('[name="jump_location"], .zip-location')) return true;
    if (isAssessmentForm(form)) return false;
    var zip = form.querySelector(
      '[name="zipcode"], [name="zip"], [name="zip_code"], input[placeholder*="Zip" i], input[placeholder*="zipcode" i]',
    );
    if (!zip) return false;
    var leadField = form.querySelector(
      '[name="email"], [name="Email"], [name="first_name"], [name="last_name"], [name="phone"], [name="Phone"], [name="message"]',
    );
    return !leadField;
  }

  function assessmentPayload(form) {
    var data = serializeForm(form);
    if (data["text_opt_in[]"] != null && data.text_opt_in == null) {
      data.text_opt_in = data["text_opt_in[]"];
      delete data["text_opt_in[]"];
    }
    if (!data.url) data.url = window.location.pathname;
    return data;
  }

  function submitAssessment(form) {
    if (!beginSubmit(form)) return Promise.resolve(null);
    var headers = { "Content-Type": "application/json" };
    if (window.DTE_REST_NONCE) headers["X-WP-Nonce"] = window.DTE_REST_NONCE;
    return fetch(window.DTE_ASSESSMENT_API, {
      method: "POST",
      credentials: "same-origin",
      headers: headers,
      body: JSON.stringify(assessmentPayload(form)),
    })
      .then(function (res) {
        return res.json().then(function (json) {
          if (!res.ok || !json.ok) {
            var detail = json && json.fields
              ? Object.keys(json.fields).map(function (key) { return json.fields[key]; }).join(" ")
              : "";
            var message = detail || (json && json.error) || "Sorry — we could not submit that form. Please call the location or try again.";
            throw new Error(message);
          }
          endSubmit(form, true);
          showThanks(form);
          if (window.DTE && typeof window.DTE.analyticsEvent === "function") {
            window.DTE.analyticsEvent("assessment_form_submit", {
              zip: (form.querySelector('[name="zipcode"]') || {}).value || "",
              form_source: "assessment",
            });
          }
          return json;
        });
      })
      .catch(function (err) {
        endSubmit(form, false);
        console.error("DTE assessment form error", err);
        showFormError(form, err.message || "Sorry — we could not submit that form. Please call the location or try again.");
      });
  }

  function leadEndpoint() {
    return (
      window.DTE_ASSESSMENT_API ||
      "/wp-json/dte/v1/form-submissions"
    );
  }

  function leadToAssessment(payload) {
    var raw = payload && payload.raw_payload ? payload.raw_payload : {};
    var name = String(payload.name || raw.name || raw.full_name || "").trim();
    var parts = name.split(/\s+/).filter(Boolean);
    var first = String(raw.first_name || parts[0] || "Guest").trim();
    var last = String(
      raw.last_name || (parts.length > 1 ? parts.slice(1).join(" ") : first)
    ).trim();
    var zip = String(payload.zip || raw.zipcode || raw.zip || "")
      .replace(/\D/g, "")
      .slice(0, 5);
    var message = String(payload.message || raw.message || "").trim();
    if (!message) {
      message = "Lead from " + (payload.page_path || window.location.pathname || "/");
    }

    var data = {
      first_name: first,
      last_name: last,
      email: String(payload.email || raw.email || "").trim(),
      phone: String(payload.phone || raw.phone || "").trim(),
      zipcode: zip,
      message: message,
      url: String(payload.page_path || raw.url || window.location.pathname || "/"),
    };

    if (raw.fran_selected_location_id != null && raw.fran_selected_location_id !== "") {
      data.fran_selected_location_id = raw.fran_selected_location_id;
    }
    if (raw.form_id) data.form_id = raw.form_id;
    if (raw.text_opt_in != null) data.text_opt_in = raw.text_opt_in;
    else if (raw["text_opt_in[]"] != null) data.text_opt_in = raw["text_opt_in[]"];

    return data;
  }

  function submitLead(payload, form) {
    if (!beginSubmit(form)) return Promise.resolve(null);
    var headers = { "Content-Type": "application/json" };
    if (window.DTE_REST_NONCE) headers["X-WP-Nonce"] = window.DTE_REST_NONCE;
    return fetch(leadEndpoint(), {
      method: "POST",
      credentials: "same-origin",
      headers: headers,
      body: JSON.stringify(leadToAssessment(payload)),
    })
      .then(function (res) {
        return res.json().then(function (json) {
          if (!res.ok || !json.ok) {
            var detail = json && json.fields
              ? Object.keys(json.fields).map(function (key) { return json.fields[key]; }).join(" ")
              : "";
            throw new Error(detail || (json && json.error) || "Lead failed");
          }
          endSubmit(form, true);
          showThanks(form);
          if (window.DTE && typeof window.DTE.analyticsEvent === "function") {
            window.DTE.analyticsEvent("assessment_form_submit", {
              zip: payload.zip || "",
              form_source: "lead",
            });
          }
          return json;
        });
      })
      .catch(function (err) {
        endSubmit(form, false);
        console.error("DTE lead capture error", err);
        showFormError(form, err.message || "Sorry — we could not submit that form. Please call the location or try again.");
      });
  }

  function onSubmit(event) {
    var form = event.target;
    if (!form || form.tagName !== "FORM") return;
    if (isZipFinderForm(form)) return;

    var action = (form.getAttribute("action") || "").toLowerCase();
    var isOak =
      action.indexOf("/ajax/contact") !== -1 ||
      form.classList.contains("oak_contact_form") ||
      form.querySelector('[data-ajax-action*="contact"]') ||
      form.closest(".fr-scheduler, .oak_contact_form_wrapper, [data-ajax-action]");

    if (!isOak && action && action.indexOf("/api/leads") === -1) return;

    event.preventDefault();
    event.stopPropagation();
    if (typeof event.stopImmediatePropagation === "function") {
      event.stopImmediatePropagation();
    }

    if (isAssessmentForm(form)) {
      submitAssessment(form);
      return;
    }

    var payload = collect(form);
    payload.raw_payload = serializeForm(form);
    if (!payload.name && payload.raw_payload.name) payload.name = payload.raw_payload.name;
    if (!payload.email && payload.raw_payload.email) payload.email = payload.raw_payload.email;
    if (!payload.phone && payload.raw_payload.phone) payload.phone = payload.raw_payload.phone;
    if (!payload.zip && (payload.raw_payload.zip || payload.raw_payload.zipcode)) {
      payload.zip = payload.raw_payload.zip || payload.raw_payload.zipcode;
    }

    submitLead(payload, form);
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, function (ch) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch];
    });
  }

  function zipCandidates(loc) {
    var list = String(loc.zipcodes || "").split(",");
    var areas = loc.zipcode_areas || [];
    for (var i = 0; i < areas.length; i++) {
      if (areas[i] && areas[i].zipcodes) list = list.concat(String(areas[i].zipcodes).split(","));
    }
    return list;
  }

  function findLocationByZip(zip) {
    var locations = window.locations_js;
    if (!locations || !locations.length) return null;
    for (var i = 0; i < locations.length; i++) {
      var zips = zipCandidates(locations[i]);
      for (var j = 0; j < zips.length; j++) {
        if (String(zips[j]).trim() === zip) return locations[i];
      }
    }
    return null;
  }

  function showFormLocation(form) {
    var input = form.querySelector('[name="zipcode"]');
    if (!input) return;
    var zip = String(input.value || "").replace(/\D/g, "");
    if (zip.length !== 5) return;

    var loc = findLocationByZip(zip);
    var select = form.querySelector('[name="fran_selected_location_id"]');
    var wrapper = form.querySelector(".fran_location_select_wrapper");
    Array.prototype.forEach.call(form.querySelectorAll(".zip_backup_location"), function (el) {
      el.style.display = "block";
    });
    var spinner = form.querySelector(".zip_finding_location");
    if (spinner && spinner.parentNode) spinner.parentNode.removeChild(spinner);

    if (loc && select) {
      select.value = String(loc.id);
      if (typeof select.dispatchEvent === "function") {
        select.dispatchEvent(new Event("change", { bubbles: true }));
      }
      if (wrapper) {
        wrapper.innerHTML =
          '<div class="selected_location"><h5 class="mb-0">' +
          escapeHtml(loc.fran_dba || loc.name || "Your location") +
          "</h5></div>";
      }
      return;
    }

    if (select) {
      var group = select.closest(".form-group");
      if (group) group.style.display = "block";
    }
  }

  function bindLocationFields() {
    Array.prototype.forEach.call(document.querySelectorAll("form.oak_contact_form"), function (form) {
      var input = form.querySelector('[name="zipcode"]');
      if (!input || input.getAttribute("data-dte-zip") === "1") return;
      input.setAttribute("data-dte-zip", "1");
      input.addEventListener("input", function () {
        showFormLocation(form);
      });
      input.addEventListener("change", function () {
        showFormLocation(form);
      });
    });
  }

  function bootFormHelpers() {
    // Zip → location for Book Online uses /ajax/franchise/* (proxied to Ninthroot).
    bindLocationFields();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", bootFormHelpers);
  } else {
    bootFormHelpers();
  }
  window.addEventListener("load", bootFormHelpers);

  document.addEventListener("submit", onSubmit, true);

  // Scheduler / ajax forms often use custom handlers — also hook common buttons.
  document.addEventListener(
    "click",
    function (event) {
      var t = event.target;
      if (!t || !t.closest) return;
      var btn = t.closest(
        'button[type="submit"], input[type="submit"], .fr-scheduler button, [data-ajax-action] button',
      );
      if (!btn) return;
      var form = btn.closest("form") || document.querySelector(".fr-scheduler form, .oak_contact_form");
      if (!form) return;
      if (isZipFinderForm(form)) return;
      // Let submit listener handle real form submits; for button-only flows, capture on click.
      if (btn.type === "submit" && form.tagName === "FORM") return;
      if (isAssessmentForm(form)) {
        event.preventDefault();
        submitAssessment(form);
        return;
      }
      var payload = collect(form);
      payload.raw_payload = serializeForm(form);
      if (!payload.email && !payload.phone && !payload.zip) return;
      event.preventDefault();
      submitLead(payload, form);
    },
    true,
  );
})();
