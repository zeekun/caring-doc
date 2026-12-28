/* ==========================================================================
   Caring Doc — privacy-first consent + first-party analytics
   - No analytics run before opt-in.
   - Consent is stored in localStorage (not a tracking cookie).
   - Analytics are first-party, session-scoped and contain no personal details.
   - Global Privacy Control / Do Not Track signals are respected.
   ========================================================================== */
(function () {
  "use strict";

  var STORAGE_KEY = "cd_consent_v1";
  var SESSION_KEY = "cd_analytics_sid";
  var banner = null;
  var analyticsEnabled = false;
  var config = { analyticsEnabled: true };
  var queue = [];
  var flushTimer = null;

  function readConsent() {
    try {
      var raw = window.localStorage.getItem(STORAGE_KEY);
      if (!raw) return null;
      var parsed = JSON.parse(raw);
      return typeof parsed.analytics === "boolean" ? parsed : null;
    } catch (err) {
      return null;
    }
  }

  function writeConsent(analytics) {
    try {
      window.localStorage.setItem(STORAGE_KEY, JSON.stringify({ analytics: !!analytics, ts: Date.now(), version: 1 }));
    } catch (err) {
      /* Storage might be unavailable in private modes; consent still applies to this page view. */
    }
  }

  function hasPrivacySignal() {
    return navigator.globalPrivacyControl === true || navigator.doNotTrack === "1" || window.doNotTrack === "1";
  }

  function newSessionId() {
    try {
      var existing = window.sessionStorage.getItem(SESSION_KEY);
      if (existing) return existing;
      var bytes = new Uint8Array(12);
      if (window.crypto && window.crypto.getRandomValues) window.crypto.getRandomValues(bytes);
      else for (var i = 0; i < bytes.length; i += 1) bytes[i] = Math.floor(Math.random() * 256);
      var id = Array.prototype.map.call(bytes, function (b) { return ("0" + b.toString(16)).slice(-2); }).join("");
      window.sessionStorage.setItem(SESSION_KEY, id);
      return id;
    } catch (err) {
      return "anon";
    }
  }

  function cleanPath(path) {
    return String(path || window.location.pathname || "/").split(/[?#]/)[0].slice(0, 240);
  }

  function flush() {
    if (!analyticsEnabled || !config.analyticsEnabled || !queue.length) return;
    var events = queue.splice(0, 12);
    var payload = JSON.stringify({ events: events });
    try {
      if (navigator.sendBeacon) {
        var blob = new Blob([payload], { type: "application/json" });
        if (navigator.sendBeacon("/api/analytics/events", blob)) return;
      }
    } catch (err) {
      /* fall through to fetch */
    }
    try {
      fetch("/api/analytics/events", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: payload,
        keepalive: true,
        credentials: "omit"
      }).catch(function () {});
    } catch (err) {
      /* ignore */
    }
  }

  function queueEvent(event, meta) {
    if (!analyticsEnabled || !config.analyticsEnabled) return;
    var cleanMeta = {};
    if (meta && typeof meta === "object") {
      ["service", "mode", "category", "slug", "step", "source"].forEach(function (key) {
        var value = meta[key];
        if (typeof value === "string") cleanMeta[key] = value.slice(0, 100);
        else if (typeof value === "number" || typeof value === "boolean") cleanMeta[key] = value;
      });
    }
    queue.push({
      event: event,
      path: cleanPath(window.location.pathname),
      referrer: cleanPath(document.referrer || ""),
      sessionId: newSessionId(),
      meta: cleanMeta
    });
    if (event === "booking_confirmed" || event === "contact_submitted") {
      flush();
    } else if (queue.length >= 10) {
      flush();
    } else if (!flushTimer) {
      flushTimer = window.setTimeout(function () { flushTimer = null; flush(); }, 1800);
    }
  }

  function startAnalytics() {
    analyticsEnabled = true;
    var firstKey = "cd_pv_" + cleanPath(window.location.pathname);
    try {
      if (!window.sessionStorage.getItem(firstKey)) {
        window.sessionStorage.setItem(firstKey, "1");
        queueEvent("page_view", {});
      }
    } catch (err) {
      queueEvent("page_view", {});
    }
    if (window.location.pathname.indexOf("/journal/") === 0) {
      queueEvent("journal_read", { slug: window.location.pathname.split("/").pop() });
    }
    window.addEventListener("pagehide", flush);
    document.addEventListener("visibilitychange", function () {
      if (document.visibilityState === "hidden") flush();
    });
  }

  function stopAnalytics() {
    analyticsEnabled = false;
    queue = [];
    if (flushTimer) { window.clearTimeout(flushTimer); flushTimer = null; }
  }

  function ensureBanner() {
    if (banner) return banner;
    banner = document.createElement("div");
    banner.className = "consent-banner";
    banner.id = "consent-banner";
    banner.setAttribute("role", "region");
    banner.setAttribute("aria-label", "Cookie and analytics consent");
    banner.innerHTML =
      '<div class="consent-banner__inner">' +
        '<span class="consent-banner__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg></span>' +
        '<div class="consent-banner__copy">' +
          '<h2>Your privacy, your choice</h2>' +
          '<p class="js-consent-text">We use essential storage to run this website. With your permission, we would also like to use privacy-friendly, first-party analytics to understand which pages and forms are useful. No advertising trackers, ever. Read our <a href="/privacy.html#cookies">Cookie policy</a>.</p>' +
          '<div class="consent-banner__actions">' +
            '<button class="btn btn--ghost-light" type="button" data-consent="essential">Essential only</button>' +
            '<button class="btn btn--light" type="button" data-consent="all">Allow analytics</button>' +
          '</div>' +
        '</div>' +
      '</div>';
    document.body.appendChild(banner);
    banner.addEventListener("click", function (e) {
      var btn = e.target.closest("[data-consent]");
      if (!btn) return;
      var choice = btn.getAttribute("data-consent") === "all";
      if (hasPrivacySignal()) choice = false;
      writeConsent(choice);
      hideBanner();
      if (choice) startAnalytics();
      else stopAnalytics();
    });
    return banner;
  }

  function showBanner() {
    var el = ensureBanner();
    var allowBtn = el.querySelector('[data-consent="all"]');
    var allow = !hasPrivacySignal();
    if (allowBtn) allowBtn.hidden = !allow;
    if (!allow) {
      var text = el.querySelector(".js-consent-text");
      if (text) {
        text.textContent = "We use essential storage to run this website. Because a privacy signal (Global Privacy Control or Do Not Track) is enabled in your browser, optional first-party analytics stay off. Read our Cookie policy.";
        var link = document.createElement("a");
        link.href = "/privacy.html#cookies";
        link.textContent = " Cookie policy";
        text.appendChild(link);
        text.appendChild(document.createTextNode("."));
      }
    }
    requestAnimationFrame(function () { el.classList.add("is-visible"); });
  }

  function hideBanner() {
    if (banner) banner.classList.remove("is-visible");
  }

  function init() {
    var saved = readConsent();
    var signal = hasPrivacySignal();

    // Optional analytics are skipped entirely when disabled by the server.
    fetch("/api/public/config", { headers: { Accept: "application/json" } })
      .then(function (res) { return res.ok ? res.json() : {}; })
      .catch(function () { return {}; })
      .then(function (cfg) {
        if (cfg && typeof cfg.analyticsEnabled === "boolean") config.analyticsEnabled = cfg.analyticsEnabled;
        if (signal) {
          // Never enable optional analytics under GPC/DNT, regardless of previous storage.
          if (saved && saved.analytics) {
            saved = { analytics: false, ts: Date.now(), version: 1 };
            writeConsent(false);
          }
        }
        if (saved) {
          if (saved.analytics && config.analyticsEnabled) startAnalytics();
        } else {
          showBanner();
        }
      });
  }

  document.addEventListener("click", function (e) {
    var trigger = e.target.closest(".js-cookie-settings");
    if (!trigger) return;
    e.preventDefault();
    showBanner();
  });

  window.CDConsent = {
    _initialised: true,
    track: queueEvent,
    open: showBanner,
    allowed: function () { return analyticsEnabled && config.analyticsEnabled; }
  };

  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init);
  else init();
})();
