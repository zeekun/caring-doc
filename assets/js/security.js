/* ==========================================================================
   Caring Doc — public form security helpers
   - builds signed time-trap tokens for contact / booking forms
   - mounts Cloudflare Turnstile when configured by the server
   ========================================================================== */
(function () {
  "use strict";

  var configPromise = fetch("/api/public/config", { headers: { Accept: "application/json" } })
    .then(function (res) { return res.ok ? res.json() : {}; })
    .catch(function () { return {}; });

  var turnstileScriptPromise = null;

  function loadTurnstile() {
    if (window.turnstile) return Promise.resolve(window.turnstile);
    if (!turnstileScriptPromise) {
      turnstileScriptPromise = new Promise(function (resolve, reject) {
        var script = document.createElement("script");
        script.src = "https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit";
        script.async = true;
        script.defer = true;
        script.onload = function () {
          if (window.turnstile) resolve(window.turnstile);
          else reject(new Error("Turnstile did not initialise."));
        };
        script.onerror = function () { reject(new Error("Turnstile script failed to load.")); };
        document.head.appendChild(script);
      });
    }
    return turnstileScriptPromise;
  }

  function getFormToken(purpose) {
    return fetch("/api/forms/token", {
      method: "POST",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ purpose: purpose })
    }).then(function (res) {
      if (!res.ok) throw new Error("Could not prepare the form. Please refresh and try again.");
      return res.json();
    }).then(function (data) {
      return data.token;
    });
  }

  /**
   * Mount a Turnstile widget into `container` if the server has configured one.
   * Returns { configured, reset(), destroy() }.
   */
  function mountTurnstile(container, action, onToken) {
    return configPromise.then(function (cfg) {
      if (!container || !cfg || !cfg.turnstileSiteKey) {
        return { configured: false, reset: function () {}, destroy: function () {} };
      }
      return loadTurnstile().then(function (ts) {
        if (!ts || typeof ts.render !== "function") {
          return { configured: false, reset: function () {}, destroy: function () {} };
        }
        var widgetId = ts.render(container, {
          sitekey: cfg.turnstileSiteKey,
          action: action,
          theme: "light",
          callback: function (token) { if (onToken) onToken(token || ""); },
          "expired-callback": function () { if (onToken) onToken(""); },
          "error-callback": function () { if (onToken) onToken(""); }
        });
        return {
          configured: true,
          reset: function () {
            if (onToken) onToken("");
            try { ts.reset(widgetId); } catch (err) { /* ignore */ }
          },
          destroy: function () {
            try { ts.remove(widgetId); } catch (err) { /* ignore */ }
          }
        };
      }).catch(function () {
        // If the widget cannot load, let server-side spam protections take over.
        return { configured: false, reset: function () {}, destroy: function () {} };
      });
    });
  }

  window.CDSecurity = {
    config: configPromise,
    getFormToken: getFormToken,
    mountTurnstile: mountTurnstile
  };
})();
