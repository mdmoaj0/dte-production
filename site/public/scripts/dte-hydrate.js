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

  function trimUrl(value) {
    if (!value || typeof value !== "string") return value;
    return value.trim().replace(/\s+/g, "%20");
  }

  var supabaseMedia =
    "https://qdftzheevrglffyvcmnz.supabase.co/storage/v1/object/public/media";

  function oakFilesToSupabase(url) {
    if (!url || typeof url !== "string") return "";
    if (url.indexOf(supabaseMedia) === 0) return "";
    var match = url.match(/(\/oak\/files\/[^?\s"'>,]+)/i);
    if (!match) return "";
    return supabaseMedia + match[1];
  }

  function rewriteOakFilesUrl(url) {
    if (!url || typeof url !== "string") return url;
    return url.replace(
      /(?:https?:\/\/[^,\s"']+)?\/wp-content\/themes\/[^/,\s"']+\/site\/media(\/oak\/files\/[^?\s"'>,]+)/gi,
      supabaseMedia + "$1",
    );
  }

  function fixMediaAttrs(root) {
    var scope = root || document;

    // Prefer JPEG/PNG fallbacks when mirrored webp objects are missing.
    scope.querySelectorAll('picture source[type="image/webp"]').forEach(function (source) {
      source.remove();
    });

    var nodes = scope.querySelectorAll(
      "img, source, video, audio, link[rel='stylesheet'], script[src]",
    );
    nodes.forEach(function (el) {
      ["src", "srcset", "nitro-lazy-src", "nitro-lazy-srcset", "data-src", "href"].forEach(
        function (attr) {
          if (!el.hasAttribute(attr)) return;
          var raw = el.getAttribute(attr);
          if (!raw) return;
          var cleaned = raw
            .split(",")
            .map(function (part) {
              var bits = part.trim().split(/\s+/);
              if (!bits.length) return part;
              bits[0] = rewriteOakFilesUrl(bits[0].trim());
              return bits.join(" ");
            })
            .join(", ");
          cleaned = rewriteOakFilesUrl(cleaned);
          if (cleaned !== raw) el.setAttribute(attr, cleaned);
        },
      );

      // Promote nitro lazy attrs when final src is empty / broken placeholder
      if (el.tagName === "IMG") {
        var lazy = el.getAttribute("nitro-lazy-src") || el.getAttribute("data-src");
        if (lazy) {
          lazy = rewriteOakFilesUrl(lazy.trim());
          var current = el.getAttribute("src") || "";
          if (!current || current.indexOf("data:") === 0 || current !== lazy) {
            // If current src 404s in practice, browser onerror swaps below.
            if (!current || current.indexOf("data:") === 0) el.setAttribute("src", lazy);
          }
        }
        var srcNow = el.getAttribute("src") || "";
        var supabaseSrc = oakFilesToSupabase(srcNow);
        if (supabaseSrc && supabaseSrc !== srcNow) {
          el.setAttribute("src", supabaseSrc);
        }
        el.classList.add("lazyloaded");
        el.classList.remove("lazyload", "lazyloading");
        if (!el.__dteErrBound) {
          el.__dteErrBound = true;
          el.addEventListener("error", function () {
            var failed = el.getAttribute("src") || "";
            var fromOak = oakFilesToSupabase(failed);
            if (fromOak && fromOak !== failed) {
              el.setAttribute("src", fromOak);
              return;
            }
            var fallback = rewriteOakFilesUrl((el.getAttribute("nitro-lazy-src") || "").trim());
            if (fallback && el.getAttribute("src") !== fallback) {
              el.setAttribute("src", fallback);
            }
          });
        }
      }
      if (el.tagName === "SOURCE") {
        var lazySet = el.getAttribute("nitro-lazy-srcset") || el.getAttribute("data-srcset");
        if (lazySet) el.setAttribute("srcset", lazySet.trim());
      }
    });
  }

  function revealSpinners(root) {
    (root || document).querySelectorAll(".loading-spinner").forEach(function (spinner) {
      var parent = spinner.parentElement;
      if (!parent) return;
      var ul = parent.querySelector("ul");
      if (!ul) return;
      var hasContent =
        ul.querySelector(".review-box, li, .item, img, .partner, a") ||
        (ul.textContent || "").replace(/\s+/g, "").length > 20;
      // Skip unresolved template loops
      if ((ul.innerHTML || "").indexOf("{loop:") !== -1) return;
      if (!hasContent) return;
      spinner.style.display = "none";
      if (ul.style.display === "none" || getComputedStyle(ul).display === "none") {
        ul.style.display = "flex";
      }
      ul.style.visibility = "visible";
      ul.removeAttribute("hidden");
    });

    // Reviews slider specific fallback
    document.querySelectorAll(".cl-reviews-slider-2 ul").forEach(function (ul) {
      if (!ul.querySelector(".review-box")) return;
      ul.style.display = ul.style.display === "none" ? "flex" : ul.style.display || "flex";
      var spinner = ul.parentElement && ul.parentElement.querySelector(".loading-spinner");
      if (spinner) spinner.style.display = "none";
    });
  }

  function init() {
    fixMediaAttrs(document);
    revealSpinners(document);

    // Observe late Nitro mutations
    var obs = new MutationObserver(function (mutations) {
      mutations.forEach(function (m) {
        m.addedNodes.forEach(function (node) {
          if (node.nodeType !== 1) return;
          fixMediaAttrs(node);
          revealSpinners(node);
        });
      });
    });
    obs.observe(document.documentElement, { childList: true, subtree: true });

    // Retry a few times for delayed widgets
    var tries = 0;
    var timer = setInterval(function () {
      revealSpinners(document);
      fixMediaAttrs(document);
      tries += 1;
      if (tries >= 10) clearInterval(timer);
    }, 500);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
