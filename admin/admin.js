/* ==========================================================================
   Caring Doc — Clinic Admin SPA (jQuery)
   ========================================================================== */
(function ($) {
  "use strict";

  /* ---------------------------------------------------------------------- */
  /* Icons                                                                  */
  /* ---------------------------------------------------------------------- */
  function svg(paths) {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + paths + "</svg>";
  }
  var ICONS = {
    x: svg('<path d="M6 6l12 12M18 6 6 18"/>'),
    plus: svg('<path d="M12 5v14M5 12h14"/>'),
    check: svg('<path d="m5 12 4.5 4.5L19 7"/>'),
    clock: svg('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>'),
    edit: svg('<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>'),
    trash: svg('<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5"/>'),
    eye: svg('<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>'),
    external: svg('<path d="M7 17 17 7"/><path d="M8 7h9v9"/>'),
    refresh: svg('<path d="M3 12a9 9 0 0 1 15-6.7L21 8M21 3v5h-5M21 12a9 9 0 0 1-15 6.7L3 16M3 21v-5h5"/>'),
    info: svg('<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>'),
    alert: svg('<path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>'),
    mail: svg('<rect x="2" y="4" width="20" height="16" rx="3"/><path d="m3 7 9 6 9-6"/>')
  };

  var WEEKDAYS = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
  var WEEKDAYS_SHORT = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
  var HOUR_DAYS = [
    { key: "monday", label: "Monday" }, { key: "tuesday", label: "Tuesday" }, { key: "wednesday", label: "Wednesday" },
    { key: "thursday", label: "Thursday" }, { key: "friday", label: "Friday" }, { key: "saturday", label: "Saturday" },
    { key: "sunday", label: "Sunday" }
  ];
  var CATEGORY_LABELS = { gynaecology: "Gynaecology", pregnancy: "Pregnancy & Options", sexual: "Sexual Health", aftercare: "Virtual & Aftercare" };
  var SERVICE_ICONS = ["calendarCheck", "leaf", "sparkles", "sprout", "messageCircle", "heartPulse", "plus", "testTube", "sunrise", "video", "heart", "stethoscope", "shieldCheck", "users", "clock", "fileText"];
  var LOCAL_IMAGES = ["/assets/img/hero-consultation.jpg", "/assets/img/consultation-close.jpg", "/assets/img/approach-doctor.jpg", "/assets/img/clinic-lounge.jpg", "/assets/img/clinic-lounge-2.jpg", "/assets/img/team-emma.jpg", "/assets/img/team-amara.jpg", "/assets/img/team-mei.jpg", "/assets/img/team-sofia.jpg"];
  var HOME_IMAGES = LOCAL_IMAGES.concat(["/assets/img/logo-mark.svg", "/assets/img/logo.png"]);
  var STATUS_LABELS = { confirmed: "Confirmed", cancelled: "Cancelled", completed: "Completed", no_show: "No-show" };
  var MESSAGE_STATUS_LABELS = { "new": "New", read: "Read", archived: "Archived" };

  var VIEW_META = {
    dashboard: { title: "Dashboard", kicker: "Overview" },
    appointments: { title: "Appointments", kicker: "Bookings" },
    settings: { title: "Clinic settings", kicker: "Contact, address & opening hours" },
    home: { title: "Home page", kicker: "Sections & layout" },
    availability: { title: "Doctors & availability", kicker: "Scheduling" },
    services: { title: "Services", kicker: "Catalog" },
    journal: { title: "Health journal", kicker: "Content" },
    stories: { title: "Patient stories", kicker: "Content" },
    messages: { title: "Messages", kicker: "Enquiries" },
    analytics: { title: "Analytics", kicker: "Consent-based insights" },
    notifications: { title: "Notifications", kicker: "Delivery queue" }
  };

  var state = {
    admin: null, csrfToken: "", view: "dashboard", viewToken: 0,
    modalOnClose: null,
    servicesAdmin: [], doctorsAdmin: [], articlesAdmin: [], testimonialsAdmin: [],
    homeData: null, homeSections: [], homeSaving: false,
    appointments: [],
    apptFilters: { status: "", q: "", from: "", to: "" },
    msgFilters: { status: "", q: "" },
    outboxStatus: "", analyticsDays: 30
  };

  /* ---------------------------------------------------------------------- */
  /* Utilities                                                              */
  /* ---------------------------------------------------------------------- */
  function esc(value) {
    return String(value == null ? "" : value)
      .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;").replace(/'/g, "&#39;");
  }
  function pad(n) { return n < 10 ? "0" + n : String(n); }
  function slugify(value) {
    return String(value || "").toLowerCase().trim()
      .replace(/['’]/g, "").replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "").slice(0, 80);
  }
  function fmtDateTime(iso) {
    if (!iso) return "—";
    var d = new Date(iso);
    if (isNaN(d.getTime())) return "—";
    return d.toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric" }) + ", " + d.toLocaleTimeString("en-GB", { hour: "2-digit", minute: "2-digit" });
  }
  function fmtDate(iso) {
    if (!iso) return "—";
    var d = new Date(iso);
    if (isNaN(d.getTime())) return "—";
    return d.toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric" });
  }
  function isoToLocalInput(iso) {
    if (!iso) return "";
    var d = new Date(iso);
    if (isNaN(d.getTime())) return "";
    return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate()) + "T" + pad(d.getHours()) + ":" + pad(d.getMinutes());
  }
  function loadingHtml(label) {
    return '<div class="a-loading"><span class="a-spinner" aria-hidden="true"></span><span>' + esc(label || "Loading…") + "</span></div>";
  }
  function showToast(message, type) {
    var $toast = $('<div class="a-toast"></div>').addClass("a-toast--" + (type || "success")).text(message);
    $("#admin-toast-root").append($toast);
    setTimeout(function () {
      $toast.addClass("is-leaving");
      setTimeout(function () { $toast.remove(); }, 280);
    }, type === "error" ? 6500 : 4200);
  }
  function setBusy($btn, busy, busyLabel) {
    if (!$btn || !$btn.length) return;
    if (busy) {
      if (!$btn.data("original-html")) $btn.data("original-html", $btn.html());
      $btn.prop("disabled", true).attr("aria-busy", "true").html('<span class="a-spinner" aria-hidden="true"></span><span>' + esc(busyLabel || "Saving…") + "</span>");
    } else {
      $btn.prop("disabled", false).removeAttr("aria-busy");
      if ($btn.data("original-html")) { $btn.html($btn.data("original-html")); $btn.removeData("original-html"); }
    }
  }
  function statusLabel(status) { return STATUS_LABELS[status] || status; }
  function pill(status, label) {
    return '<span class="a-pill a-pill--' + esc(status) + '">' + esc(label || statusLabel(status)) + "</span>";
  }
  function showFormError($form, err) {
    $form.find(".a-form-error").text(err && err.message ? err.message : "Something went wrong. Please try again.").addClass("is-visible");
    $form.find("[data-field-error]").removeClass("is-visible").text("");
    var fields = (err && err.fields) || {};
    Object.keys(fields).forEach(function (key) {
      var $target = $form.find('[data-field-error="' + key + '"]');
      if ($target.length) $target.text(fields[key]).addClass("is-visible");
    });
    var $modalBody = $form.closest(".a-modal__body");
    if ($modalBody.length) $modalBody.scrollTop(0);
  }
  $("body").on("input change", ".a-modal form, #settings-form", function () {
    $(this).find(".a-form-error").removeClass("is-visible");
  });

  /* ---------------------------------------------------------------------- */
  /* API + auth                                                             */
  /* ---------------------------------------------------------------------- */
  function api(path, opts) {
    var options = opts || {};
    var method = (options.method || "GET").toUpperCase();
    var headers = $.extend({ Accept: "application/json" }, options.headers || {});
    var body = options.body;
    if (body !== undefined && typeof body !== "string") {
      headers["Content-Type"] = "application/json";
      body = JSON.stringify(body);
    }
    if (method !== "GET" && method !== "HEAD") headers["X-CSRF-Token"] = state.csrfToken;
    return fetch("/api/admin" + path, { method: method, headers: headers, body: body, credentials: "same-origin" })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (res.status === 401) {
            showLogin("Your session expired. Please sign in again.");
            var authErr = new Error("Session expired");
            authErr.status = 401; authErr.handled = true;
            throw authErr;
          }
          if (!res.ok) {
            var err = new Error(data.error || "The request could not be completed.");
            err.status = res.status;
            err.fields = data.fields || {};
            err.code = data.code || "";
            throw err;
          }
          return data;
        });
      });
  }
  function handleApiError(err) {
    if (!err || err.handled) return;
    showToast(err.message || "Something went wrong. Please try again.", "error");
  }

  function boot() {
    fetch("/api/admin/session", { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(function (res) { return res.json().catch(function () { return {}; }); })
      .then(function (data) {
        if (data && data.authenticated) {
          state.admin = data.admin; state.csrfToken = data.csrfToken;
          enterApp();
        } else {
          showLogin();
        }
      })
      .catch(function () { showLogin("We couldn't reach the server. Please check your connection and refresh."); });
  }

  function showLogin(message) {
    closeModal(true);
    state.admin = null; state.csrfToken = "";
    $("#admin-app").prop("hidden", true);
    $("#admin-login").prop("hidden", false);
    $("#login-error").toggleClass("is-visible", Boolean(message)).text(message || "");
    $("#login-password").val("");
    setTimeout(function () { $("#login-email").trigger("focus"); }, 40);
  }

  function enterApp() {
    $("#admin-login").prop("hidden", true);
    $("#admin-app").prop("hidden", false);
    var name = (state.admin && state.admin.name) || "Administrator";
    $("#admin-user-name").text(name);
    $("#admin-user-email").text((state.admin && state.admin.email) || "");
    $("#admin-user-initial").text(name.charAt(0).toUpperCase());
    if (!location.hash || location.hash === "#/" || location.hash === "#") {
      history.replaceState(null, "", "#/dashboard");
    }
    renderRoute();
  }

  $("#login-form").on("submit", function (e) {
    e.preventDefault();
    var email = $.trim(String($("#login-email").val() || ""));
    var password = String($("#login-password").val() || "");
    var $err = $("#login-error").removeClass("is-visible").text("");
    if (!email || !password) {
      $err.text("Please enter your email address and password.").addClass("is-visible");
      return;
    }
    var $btn = $("#login-submit");
    setBusy($btn, true, "Signing in…");
    fetch("/api/admin/login", {
      method: "POST", credentials: "same-origin",
      headers: { "Content-Type": "application/json", Accept: "application/json" },
      body: JSON.stringify({ email: email, password: password })
    }).then(function (res) {
      return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
    }).then(function (result) {
      if (!result.ok) {
        $err.text(result.data.error || "Sign in failed. Please try again.").addClass("is-visible");
        setBusy($btn, false);
        return;
      }
      state.admin = result.data.admin; state.csrfToken = result.data.csrfToken;
      setBusy($btn, false);
      enterApp();
    }).catch(function () {
      $err.text("Could not reach the server. Please try again.").addClass("is-visible");
      setBusy($btn, false);
    });
  });

  $("#admin-logout").on("click", function () {
    api("/logout", { method: "POST" }).catch(function () {}).then(function () {
      history.replaceState(null, "", "#/login");
      showLogin();
    });
  });

  /* ---------------------------------------------------------------------- */
  /* Sidebar / routing                                                      */
  /* ---------------------------------------------------------------------- */
  function closeSidebar() {
    $("#admin-sidebar").removeClass("is-open");
    $("#admin-sidebar-backdrop").removeClass("is-open");
    $("#admin-menu-btn").attr("aria-expanded", "false");
  }
  $("#admin-menu-btn").on("click", function () {
    var open = !$("#admin-sidebar").hasClass("is-open");
    $("#admin-sidebar").toggleClass("is-open", open);
    $("#admin-sidebar-backdrop").toggleClass("is-open", open);
    $(this).attr("aria-expanded", open ? "true" : "false");
  });
  $("#admin-sidebar-backdrop").on("click", closeSidebar);

  function renderRoute() {
    if (!state.admin) return;
    var raw = String(location.hash || "#/dashboard").replace(/^#\/?/, "");
    var view = raw.split("?")[0].split("/")[0] || "dashboard";
    if (!VIEW_META[view]) view = "dashboard";
    state.view = view;
    state.viewToken += 1;
    closeSidebar();
    $("#admin-page-title").text(VIEW_META[view].title);
    $("#admin-page-kicker").text(VIEW_META[view].kicker);
    $("#admin-nav .a-nav__item").removeClass("is-active").filter('[data-view="' + view + '"]').addClass("is-active");
    $("#admin-main").html(loadingHtml("Loading " + VIEW_META[view].title.toLowerCase() + "…"));
    VIEW_RENDERERS[view]();
  }
  $(window).on("hashchange", function () {
    if (state.admin) renderRoute();
  });
  $(document).on("keydown", function (e) {
    if (e.key === "Escape") {
      if ($("#admin-modal-root").children().length) closeModal();
      else closeSidebar();
    }
  });
  function refreshView() { renderRoute(); }

  /* ---------------------------------------------------------------------- */
  /* Modal                                                                  */
  /* ---------------------------------------------------------------------- */
  function openModal(opts) {
    state.modalOnClose = opts.onClose || null;
    var size = opts.size ? " a-modal--" + opts.size : "";
    $("#admin-modal-root").html(
      '<div class="a-modal-backdrop" data-modal-close></div>' +
      '<div class="a-modal' + size + '" role="dialog" aria-modal="true" aria-labelledby="a-modal-title">' +
        '<div class="a-modal__head"><h2 id="a-modal-title">' + esc(opts.title) + '</h2><button type="button" class="a-icon-btn" data-modal-close aria-label="Close dialog">' + ICONS.x + "</button></div>" +
        '<div class="a-modal__body">' + opts.content + "</div>" +
      "</div>"
    );
    $("#admin-modal-root").find("[data-modal-close]").on("click", function () { closeModal(); });
    $("body").addClass("a-modal-open");
    if (opts.onOpen) opts.onOpen($("#admin-modal-root"));
    setTimeout(function () {
      var $target = $("#admin-modal-root").find('.a-modal__body input:not([type="hidden"]):not([type="checkbox"]):not([type="radio"]), .a-modal__body select, .a-modal__body textarea').filter(":visible").first();
      if ($target.length) $target.trigger("focus");
    }, 30);
  }
  function closeModal(silent) {
    var cb = state.modalOnClose;
    state.modalOnClose = null;
    $("#admin-modal-root").empty();
    $("body").removeClass("a-modal-open");
    if (cb && !silent) cb();
  }
  function confirmDialog(opts) {
    return new Promise(function (resolve) {
      var done = false;
      function finish(value) {
        if (done) return;
        done = true;
        closeModal(true);
        resolve(value);
      }
      openModal({
        title: opts.title || "Please confirm",
        content: '<p class="a-confirm-text">' + esc(opts.message) + '</p><div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-confirm-no>Cancel</button><button type="button" class="a-btn ' + (opts.danger ? "a-btn--danger" : "a-btn--primary") + '" data-confirm-yes>' + esc(opts.confirmLabel || "Confirm") + "</button></div>",
        onClose: function () { finish(false); },
        onOpen: function ($root) {
          $root.find("[data-confirm-yes]").on("click", function () { finish(true); });
          $root.find("[data-confirm-no]").on("click", function () { finish(false); });
        }
      });
    });
  }
  function fieldError(name) {
    return '<span class="a-field-error" data-field-error="' + name + '"></span>';
  }

  /* ====================================================================== */
  /* DASHBOARD                                                              */
  /* ====================================================================== */
  function renderDashboard() {
    var token = state.viewToken;
    api("/dashboard").then(function (d) {
      if (token !== state.viewToken) return;
      var m = d.metrics;
      var metrics = [
        { label: "Today's appointments", value: m.todayAppointments, hint: "Confirmed for " + d.today, accent: true },
        { label: "Upcoming confirmed", value: m.upcomingAppointments, hint: "From today onwards" },
        { label: "Unread messages", value: m.unreadMessages, hint: m.messagesLast7Days + " received in the last 7 days" },
        { label: "Published articles", value: m.publishedArticles, hint: m.draftArticles + " draft" + (m.draftArticles === 1 ? "" : "s") + " · " + m.verifiedStories + " verified stor" + (m.verifiedStories === 1 ? "y" : "ies") }
      ];
      var metricsHtml = metrics.map(function (x) {
        return '<div class="a-metric' + (x.accent ? " a-metric--accent" : "") + '"><span class="a-metric__label">' + esc(x.label) + '</span><span class="a-metric__value">' + esc(x.value) + '</span><span class="a-metric__hint">' + esc(x.hint) + "</span></div>";
      }).join("");

      var scheduleHtml = d.todaySchedule.length
        ? '<div class="a-table-wrap"><table class="a-table"><thead><tr><th>Time</th><th>Patient</th><th>Service</th><th>Status</th></tr></thead><tbody>' + d.todaySchedule.map(function (a) {
            return "<tr><td><span class=\"a-schedule-time\">" + esc(a.startTime) + '</span><span class="a-table__sub">to ' + esc(a.endTime) + "</span></td><td><strong>" + esc(a.patientName) + '</strong><span class="a-table__sub">' + esc(a.patientTypeLabel) + " · " + esc(a.contactLabel) + "</span></td><td>" + esc(a.service.title) + '<span class="a-table__sub">' + esc(a.doctor.name) + " · " + esc(a.modeLabel) + '</span></td><td><span class="a-pill a-pill--' + esc(a.status) + '">' + esc(statusLabel(a.status)) + "</span></td></tr>";
          }).join("") + "</tbody></table></div>"
        : '<div class="a-empty">No appointments booked for today yet. <a class="a-card__link" href="#/availability">Review availability</a></div>';

      var checklistHtml = d.checklist.map(function (c) {
        return '<li class="a-checklist__item' + (c.done ? " is-done" : "") + '"><span class="a-checklist__mark">' + (c.done ? ICONS.check : ICONS.clock) + "</span><span>" + esc(c.label) + "</span></li>";
      }).join("");

      var integ = d.integrations;
      var integrationsHtml = [
        '<div class="a-integration"><div><strong>Email delivery (SMTP)</strong><span>' + (integ.smtp.configured ? "Ready · " + esc(integ.smtp.transport) + " · clinic inbox " + esc(integ.smtp.inbox) : "Not configured — confirmations and alerts stay queued") + "</span></div>" + (integ.smtp.configured ? '<button type="button" class="a-btn a-btn--outline a-btn--xs js-test-email">Send test email</button>' : '<a class="a-btn a-btn--ghost a-btn--xs" href="#/notifications">View queue</a>') + "</div>",
        '<div class="a-integration"><div><strong>Practice webhook</strong><span>' + (integ.webhook.configured ? "Ready · " + esc(integ.webhook.url) : "Optional — not configured") + "</span></div>" + (integ.webhook.configured ? '<button type="button" class="a-btn a-btn--outline a-btn--xs js-test-webhook">Send test event</button>' : "") + "</div>",
        '<div class="a-integration"><div><strong>Cloudflare Turnstile</strong><span>' + (integ.turnstile.configured ? "Enabled on public forms" : "Not configured — honeypot, time-trap and rate limits still active") + "</span></div></div>",
        '<div class="a-integration"><div><strong>First-party analytics</strong><span>' + (integ.analytics.enabled ? "Enabled — collected only after consent" : "Disabled") + "</span></div></div>"
      ].join("");

      var recentAppts = d.recentAppointments.length
        ? d.recentAppointments.map(function (a) {
            return '<div class="a-list-row"><div class="a-list-row__main"><strong>' + esc(a.patientName) + ' <span class="mono">' + esc(a.reference) + "</span></strong><span>" + esc(a.service.title) + " · " + esc(a.doctor.name) + '</span><span>' + esc(a.dateLabel) + ", " + esc(a.timeLabel) + '</span></div><div class="a-list-row__side"><span class="a-pill a-pill--' + esc(a.status) + '">' + esc(statusLabel(a.status)) + "</span></div></div>";
          }).join("")
        : '<div class="a-empty">No bookings yet.</div>';
      var recentMessages = d.recentMessages.length
        ? d.recentMessages.map(function (msg) {
            return '<div class="a-list-row"><div class="a-list-row__main"><strong>' + esc(msg.name) + " · " + esc(msg.subjectLabel) + '</strong><span>' + esc(msg.message.slice(0, 110)) + (msg.message.length > 110 ? "…" : "") + '</span><span>' + esc(fmtDateTime(msg.createdAt)) + '</span></div><div class="a-list-row__side"><span class="a-pill a-pill--' + esc(msg.status) + '">' + esc(MESSAGE_STATUS_LABELS[msg.status] || msg.status) + "</span></div></div>";
          }).join("")
        : '<div class="a-empty">No messages yet.</div>';

      var html =
        '<div class="a-page-intro"><div><h2>Welcome back, ' + esc(String((state.admin.name || "there").split(/\s+/)[0])) + '.</h2><p>Everything you need to run the Caring Doc website — live appointments, clinic contact details, homepage sections, doctor availability, content and enquiries.</p></div><div class="a-page-intro__actions"><a class="a-btn a-btn--primary" href="#/appointments">View appointments</a><a class="a-btn a-btn--outline" href="#/home">Home page</a><a class="a-btn a-btn--outline" href="#/settings">Clinic settings</a><a class="a-btn a-btn--outline" href="#/journal">Write an article</a></div></div>' +
        '<div class="a-grid a-grid--4">' + metricsHtml + "</div>" +
        '<div class="a-grid a-grid--2">' +
          '<section class="a-card"><div class="a-card__head"><div><h3>Today\'s schedule</h3><p>' + esc(d.today) + ' · Dubai time</p></div><a class="a-card__link" href="#/appointments">All appointments</a></div>' + scheduleHtml + "</section>" +
          '<section class="a-card"><div class="a-card__head"><div><h3>Launch checklist</h3><p>Items to finish before going live</p></div></div><ul class="a-checklist">' + checklistHtml + "</ul>" + integrationsHtml + "</section>" +
        "</div>" +
        '<div class="a-grid a-grid--2">' +
          '<section class="a-card"><div class="a-card__head"><div><h3>Recent bookings</h3></div><a class="a-card__link" href="#/appointments">Manage</a></div><div class="a-list">' + recentAppts + "</div></section>" +
          '<section class="a-card"><div class="a-card__head"><div><h3>Recent messages</h3></div><a class="a-card__link" href="#/messages">Open inbox</a></div><div class="a-list">' + recentMessages + "</div></section>" +
        "</div>" +
        (d.outbox.failed > 0 || d.outbox.pending > 0 ? '<div class="a-note a-note--warn" style="margin-top:16px;margin-bottom:0">' + ICONS.info + "<div><strong>Delivery queue:</strong> " + d.outbox.pending + " pending, " + d.outbox.failed + " failed. " + (!integ.smtp.configured ? "Configure SMTP to send queued confirmations." : "Check the Notifications page to retry failed deliveries.") + "</div></div>" : "");
      $("#admin-main").html(html);
    }).catch(handleApiError);
  }

  /* ====================================================================== */
  /* APPOINTMENTS                                                           */
  /* ====================================================================== */
  function appointmentActionButtons(a) {
    var btns = '<button type="button" class="a-btn a-btn--outline a-btn--xs js-appt-view" data-id="' + a.id + '">Details</button>';
    if (a.status === "confirmed") {
      btns += '<button type="button" class="a-btn a-btn--outline a-btn--xs js-appt-action" data-action="complete" data-id="' + a.id + '">Complete</button>';
      btns += '<button type="button" class="a-btn a-btn--outline a-btn--xs js-appt-action" data-action="no_show" data-id="' + a.id + '">No-show</button>';
      btns += '<button type="button" class="a-btn a-btn--danger-soft a-btn--xs js-appt-action" data-action="cancel" data-id="' + a.id + '">Cancel</button>';
    }
    return btns;
  }

  function loadAppointments(token) {
    var f = state.apptFilters;
    var qs = $.param({ status: f.status, q: f.q, from: f.from, to: f.to });
    api("/appointments?" + qs).then(function (data) {
      if (token !== state.viewToken) return;
      state.appointments = data.appointments;
      var html;
      if (!data.appointments.length) {
        html = '<div class="a-empty">No appointments match these filters.</div>';
      } else {
        html = '<div class="a-table-wrap"><table class="a-table"><thead><tr><th>Reference</th><th>Appointment</th><th>Patient</th><th>Service &amp; doctor</th><th>Status</th><th>Actions</th></tr></thead><tbody>' + data.appointments.map(function (a) {
          return "<tr>" +
            '<td><strong class="mono">' + esc(a.reference) + '</strong><span class="a-table__sub">Booked ' + esc(fmtDateTime(a.createdAt)) + "</span><span class=\"a-table__sub\">" + esc(a.source === "demo" ? "Demo record" : "Website") + "</span></td>" +
            "<td><strong>" + esc(a.dateLabel) + '</strong><span class="a-table__sub">' + esc(a.timeLabel) + '</span><span class="a-table__sub">' + esc(a.modeLabel) + "</span></td>" +
            "<td><strong>" + esc(a.patientName) + '</strong><span class="a-table__sub">' + esc(a.email) + '</span><span class="a-table__sub">' + esc(a.phone) + "</span></td>" +
            "<td>" + esc(a.service.title) + '<span class="a-table__sub">' + esc(a.doctor.name) + " · " + esc(a.patientTypeLabel) + "</span></td>" +
            '<td><span class="a-pill a-pill--' + esc(a.status) + '">' + esc(statusLabel(a.status)) + "</span>" + (a.cancelledReason ? '<span class="a-table__sub">' + esc(a.cancelledReason) + "</span>" : "") + "</td>" +
            '<td><div class="a-table__actions">' + appointmentActionButtons(a) + "</div></td>" +
          "</tr>";
        }).join("") + "</tbody></table></div>";
      }
      $("#appt-results").html(html);
    }).catch(function (err) {
      if (token === state.viewToken) { $("#appt-results").html('<div class="a-empty">Could not load appointments.</div>'); handleApiError(err); }
    });
  }

  function renderAppointments() {
    var token = state.viewToken;
    var f = state.apptFilters;
    var html =
      '<div class="a-page-intro"><div><h2>Appointments</h2><p>Every booking made through the website is confirmed instantly. Cancel or mark attendance here; cancelling releases the time for other patients and emails the patient automatically.</p></div></div>' +
      '<form class="a-toolbar js-appt-filter" novalidate>' +
        '<div class="a-field a-field--narrow"><label for="appt-status">Status</label><select class="a-select" id="appt-status" name="status"><option value="">All statuses</option>' + ["confirmed", "cancelled", "completed", "no_show"].map(function (s) { return '<option value="' + s + '"' + (f.status === s ? " selected" : "") + ">" + statusLabel(s) + "</option>"; }).join("") + "</select></div>" +
        '<div class="a-field"><label for="appt-q">Search</label><input class="a-input" id="appt-q" name="q" type="search" placeholder="Name, reference, email or phone" value="' + esc(f.q) + '"></div>' +
        '<div class="a-field a-field--narrow"><label for="appt-from">From</label><input class="a-input" id="appt-from" name="from" type="date" value="' + esc(f.from) + '"></div>' +
        '<div class="a-field a-field--narrow"><label for="appt-to">To</label><input class="a-input" id="appt-to" name="to" type="date" value="' + esc(f.to) + '"></div>' +
        '<div class="a-toolbar__actions"><button type="submit" class="a-btn a-btn--primary a-btn--sm">Apply filters</button><button type="button" class="a-btn a-btn--ghost a-btn--sm js-appt-reset">Reset</button></div>' +
      "</form>" +
      '<div class="a-card" id="appt-results">' + loadingHtml("Loading appointments…") + "</div>";
    $("#admin-main").html(html);
    loadAppointments(token);
  }

  function openAppointmentDetails(a) {
    var html = '<dl class="a-detail-grid">' +
      '<div><dt>Reference</dt><dd class="mono">' + esc(a.reference) + "</dd></div>" +
      "<div><dt>Status</dt><dd>" + pill(a.status, statusLabel(a.status)) + "</dd></div>" +
      "<div><dt>Service</dt><dd>" + esc(a.service.title) + "</dd></div>" +
      "<div><dt>Doctor</dt><dd>" + esc(a.doctor.name) + "</dd></div>" +
      "<div><dt>Date &amp; time</dt><dd>" + esc(a.dateLabel) + "<br>" + esc(a.timeLabel) + " (Dubai)</dd></div>" +
      "<div><dt>Visit type</dt><dd>" + esc(a.modeLabel) + "</dd></div>" +
      "<div><dt>Patient</dt><dd>" + esc(a.patientName) + " · " + esc(a.patientTypeLabel) + "</dd></div>" +
      "<div><dt>Preferred contact</dt><dd>" + esc(a.contactLabel) + "</dd></div>" +
      "<div><dt>Email</dt><dd><a href=\"mailto:" + esc(a.email) + '">' + esc(a.email) + "</a></dd></div>" +
      "<div><dt>Phone</dt><dd>" + esc(a.phone) + "</dd></div>" +
      "<div><dt>Booked</dt><dd>" + esc(fmtDateTime(a.createdAt)) + " · " + esc(a.source === "demo" ? "Demo record" : "Website") + "</dd></div>" +
      (a.cancelledAt ? "<div><dt>Cancelled</dt><dd>" + esc(fmtDateTime(a.cancelledAt)) + "<br>" + esc(a.cancelledReason || "") + "</dd></div>" : "") +
      "</dl>" +
      '<div class="a-label" style="margin-bottom:6px">Patient notes</div><div class="a-detail-notes">' + esc(a.notes || "No notes provided.") + "</div>" +
      (a.status === "confirmed" ? '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--primary js-modal-appt" data-id="' + a.id + '" data-modal-close>Done</button></div>' : '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--primary" data-modal-close>Close</button></div>');
    openModal({ title: "Appointment " + a.reference, content: html, size: "lg" });
  }

  function openCancelAppointment(a) {
    var content = '<form id="cancel-form" novalidate>' +
      '<p class="a-confirm-text">Cancel <strong>' + esc(a.reference) + "</strong> for <strong>" + esc(a.patientName) + "</strong> on " + esc(a.dateLabel) + " at " + esc(a.timeLabel) + "? The time is released for other patients immediately and the patient receives a cancellation email.</p>" +
      '<div class="a-field"><label for="cancel-reason">Reason <span class="a-label-opt">Optional — included in the email to the patient</span></label><textarea class="a-textarea" id="cancel-reason" name="reason" maxlength="300" placeholder="e.g. Doctor unavailable — please rebook at your convenience"></textarea></div>' +
      '<div class="a-form-error"></div>' +
      '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-modal-close>Keep appointment</button><button type="submit" class="a-btn a-btn--danger">Cancel appointment</button></div>' +
      "</form>";
    openModal({
      title: "Cancel appointment",
      content: content,
      onOpen: function ($root) {
        $root.find("#cancel-form").on("submit", function (e) {
          e.preventDefault();
          var $form = $(this);
          var $btn = $form.find('button[type="submit"]');
          setBusy($btn, true, "Cancelling…");
          api("/appointments/" + a.id, { method: "PATCH", body: { status: "cancelled", reason: $.trim(String($form.find("#cancel-reason").val() || "")) } })
            .then(function () {
              closeModal(true);
              showToast("Appointment cancelled. The slot is available again and the patient has been notified.");
              refreshView();
            })
            .catch(function (err) { setBusy($btn, false); showFormError($form, err); });
        });
      }
    });
  }

  /* ====================================================================== */
  /* DOCTORS & AVAILABILITY                                                 */
  /* ====================================================================== */
  function scheduleSummary(schedule) {
    if (!schedule || !schedule.length) return '<p class="a-small a-muted">No weekly hours set — patients cannot book this doctor yet.</p>';
    var byDay = {};
    schedule.forEach(function (r) { if (!byDay[r.weekday]) byDay[r.weekday] = []; byDay[r.weekday].push(r.startTime + " – " + r.endTime); });
    return '<dl class="a-hours-mini">' + [1, 2, 3, 4, 5, 6, 0].map(function (d) {
      return "<dt>" + WEEKDAYS_SHORT[d] + "</dt><dd>" + (byDay[d] ? esc(byDay[d].join(", ")) : '<span class="a-muted" style="font-weight:500">Closed</span>') + "</dd>";
    }).join("") + "</dl>";
  }

  function renderAvailability() {
    var token = state.viewToken;
    Promise.all([api("/doctors"), api("/services")]).then(function (results) {
      if (token !== state.viewToken) return;
      state.doctorsAdmin = results[0].doctors;
      state.servicesAdmin = results[1].services;
      renderAvailabilityView(token);
    }).catch(handleApiError);
  }

  function renderAvailabilityView(token) {
    if (token !== state.viewToken) return;
    var doctors = state.doctorsAdmin;
    var cards = doctors.map(function (d) {
      var serviceChips = (d.services || []).filter(function (s) { return s.isActive || true; }).map(function (s) {
        var modes = [s.inClinic ? "In-clinic" : null, s.telehealth ? "Telehealth" : null].filter(Boolean).join(" · ") || "No visit type";
        return '<span class="a-chip' + (s.isActive ? "" : " a-chip--clay") + '">' + esc(s.title) + " · " + esc(modes) + (s.isActive ? "" : " (hidden service)") + "</span>";
      }).join("") || '<span class="a-small a-muted">No services assigned yet.</span>';
      var timeOff = (d.timeOff || []).length
        ? d.timeOff.map(function (t) {
            return '<div class="a-timeoff-row"><div><strong>' + esc(t.startDate === t.endDate ? t.startDate : t.startDate + " → " + t.endDate) + '</strong><br><span>' + esc(t.reason || "Time off") + '</span></div><button type="button" class="a-btn a-btn--danger-soft a-btn--xs js-timeoff-delete" data-id="' + t.id + '">Remove</button></div>';
          }).join("")
        : '<p class="a-small a-muted">No time off scheduled.</p>';
      return '<article class="a-card a-doctor-card">' +
        '<div class="a-doctor-card__head"><img src="' + esc(d.img || "/assets/img/team-emma.jpg") + '" alt="Portrait of ' + esc(d.name) + '"><div><h3>' + esc(d.name) + '</h3><p class="a-doctor-card__role">' + esc(d.role) + '</p><div class="a-doctor-card__badges"><span class="a-pill a-pill--' + (d.isActive ? "active" : "inactive") + '">' + (d.isActive ? "Active" : "Inactive") + "</span>" + (d.isSample ? '<span class="a-pill a-pill--sample">Sample — verify</span>' : "") + "</div></div></div>" +
        '<div class="a-doctor-card__meta"><span><strong>Credentials:</strong> ' + esc(d.credentials || "—") + "</span><span><strong>Languages:</strong> " + esc(d.languages || "—") + "</span><span><strong>Focus:</strong> " + esc(d.focus || "—") + "</span></div>" +
        (d.bio ? '<p class="a-small a-muted">' + esc(d.bio) + "</p>" : "") +
        '<div class="a-doctor-card__section"><h4>Services offered</h4><div class="a-chip-list">' + serviceChips + "</div></div>" +
        '<div class="a-doctor-card__section"><h4>Weekly hours (Dubai time)</h4>' + scheduleSummary(d.schedule) + "</div>" +
        '<div class="a-doctor-card__section"><h4>Time off</h4>' + timeOff + "</div>" +
        '<div class="a-doctor-card__actions"><button type="button" class="a-btn a-btn--primary a-btn--xs js-doctor-edit" data-id="' + d.id + '">Edit profile</button><button type="button" class="a-btn a-btn--outline a-btn--xs js-doctor-schedule" data-id="' + d.id + '">Weekly hours</button><button type="button" class="a-btn a-btn--outline a-btn--xs js-doctor-timeoff" data-id="' + d.id + '">Add time off</button></div>' +
      "</article>";
    }).join("");
    var html = '<div class="a-page-intro"><div><h2>Doctors &amp; availability</h2><p>Weekly hours, time off and services assigned here directly control the real appointment times shown on the booking page. All times are Dubai local time (GMT+4).</p></div><div class="a-page-intro__actions"><button type="button" class="a-btn a-btn--primary js-doctor-add">' + ICONS.plus + " Add doctor</button></div></div>" +
      (doctors.some(function (d) { return d.isSample; }) ? '<div class="a-note a-note--warn">' + ICONS.alert + "<div><strong>Sample profiles:</strong> the seeded doctor profiles and credentials are placeholders. Edit each profile, verify the real credentials and untick “Sample profile” before going live.</div></div>" : "") +
      '<div class="a-grid a-grid--2">' + (cards || '<div class="a-empty">No doctors yet. Add your first doctor to start taking bookings.</div>') + "</div>";
    $("#admin-main").html(html);
  }

  function findDoctor(id) {
    for (var i = 0; i < state.doctorsAdmin.length; i += 1) if (String(state.doctorsAdmin[i].id) === String(id)) return state.doctorsAdmin[i];
    return null;
  }

  function openDoctorModal(doctor) {
    var isNew = !doctor;
    doctor = doctor || { name: "", slug: "", role: "", focus: "", credentials: "", languages: "", bio: "", img: "", isActive: true, isSample: false, sortOrder: 0, services: [] };
    var assigned = {};
    (doctor.services || []).forEach(function (s) { assigned[s.serviceId] = s; });
    var serviceRows = state.servicesAdmin.map(function (s) {
      var a = assigned[s.id];
      return '<div class="a-service-assign js-svc-row" data-service-id="' + s.id + '">' +
        '<label class="a-check"><input type="checkbox" class="js-svc-on"' + (a ? " checked" : "") + "><span>" + esc(s.title) + (s.isActive ? "" : ' <span class="a-small a-muted">(hidden)</span>') + "</span></label>" +
        '<div class="a-service-assign__modes"><label><input type="checkbox" class="js-svc-in"' + (a && a.inClinic ? " checked" : "") + "> In-clinic</label><label><input type=\"checkbox\" class=\"js-svc-tele\"" + (a && a.telehealth ? " checked" : "") + "> Telehealth</label></div>" +
      "</div>";
    }).join("");
    var content = '<form id="doctor-form" novalidate>' +
      '<div class="a-form-error" role="alert"></div>' +
      '<div class="a-form-grid">' +
        '<div class="a-field"><label for="doc-name">Full name</label><input class="a-input" id="doc-name" name="name" value="' + esc(doctor.name) + '" required>' + fieldError("name") + "</div>" +
        '<div class="a-field"><label for="doc-slug">URL slug</label><input class="a-input" id="doc-slug" name="slug" value="' + esc(doctor.slug) + '" placeholder="dr-name" required>' + fieldError("slug") + "</div>" +
        '<div class="a-field a-field--full"><label for="doc-role">Role &amp; specialty</label><input class="a-input" id="doc-role" name="role" value="' + esc(doctor.role) + '" placeholder="Consultant · Gynaecology" required>' + fieldError("role") + "</div>" +
        '<div class="a-field"><label for="doc-credentials">Credentials</label><input class="a-input" id="doc-credentials" name="credentials" value="' + esc(doctor.credentials) + '" placeholder="MBBS, MRCOG">' + fieldError("credentials") + "</div>" +
        '<div class="a-field"><label for="doc-languages">Languages</label><input class="a-input" id="doc-languages" name="languages" value="' + esc(doctor.languages) + '" placeholder="English, Arabic">' + fieldError("languages") + "</div>" +
        '<div class="a-field"><label for="doc-focus">Short focus label</label><input class="a-input" id="doc-focus" name="focus" value="' + esc(doctor.focus) + '" placeholder="Gynaecology"></div>' +
        '<div class="a-field"><label for="doc-sort">Sort order</label><input class="a-input" id="doc-sort" name="sortOrder" type="number" min="0" max="9999" value="' + esc(doctor.sortOrder || 0) + '"></div>' +
        '<div class="a-field a-field--full"><label for="doc-img">Portrait image path</label><input class="a-input" id="doc-img" name="img" value="' + esc(doctor.img) + '" list="local-images-list" placeholder="/assets/img/team-emma.jpg"><span class="a-hint">Use one of the existing team portraits or upload a new file to /assets/img/ on the server.</span></div>' +
        '<div class="a-field a-field--full"><label for="doc-bio">Short biography</label><textarea class="a-textarea" id="doc-bio" name="bio" maxlength="1500">' + esc(doctor.bio) + "</textarea>" + fieldError("bio") + "</div>" +
        '<div class="a-field a-field--full"><div class="a-checkbox-row"><label class="a-check"><input type="checkbox" id="doc-active"' + (doctor.isActive ? " checked" : "") + "><span><strong>Active</strong> — visible on the website and bookable</span></label><label class=\"a-check\"><input type=\"checkbox\" id=\"doc-sample\"" + (doctor.isSample ? " checked" : "") + "><span><strong>Sample profile</strong> — still needs verification</span></label></div></div>" +
        '<div class="a-field a-field--full"><fieldset class="a-fieldset"><legend>Services &amp; visit types</legend><div id="doc-services">' + (serviceRows || '<p class="a-small a-muted">No services exist yet.</p>') + "</div>" + fieldError("services") + "</fieldset></div>" +
      "</div>" +
      '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-modal-close>Cancel</button><button type="submit" class="a-btn a-btn--primary">' + (isNew ? "Add doctor" : "Save profile") + "</button></div>" +
      "</form><datalist id=\"local-images-list\">" + LOCAL_IMAGES.map(function (p) { return '<option value="' + esc(p) + '"></option>'; }).join("") + "</datalist>";
    openModal({
      title: isNew ? "Add doctor" : "Edit " + doctor.name, content: content, size: "lg",
      onOpen: function ($root) {
        var slugTouched = !isNew;
        var $form = $root.find("#doctor-form");
        function syncRow($row) {
          var on = $row.find(".js-svc-on").is(":checked");
          $row.find(".js-svc-in, .js-svc-tele").prop("disabled", !on);
          if (on && !$row.find(".js-svc-in").is(":checked") && !$row.find(".js-svc-tele").is(":checked")) $row.find(".js-svc-in").prop("checked", true);
        }
        $form.find(".js-svc-row").each(function () { syncRow($(this)); });
        $form.on("change", ".js-svc-on", function () { syncRow($(this).closest(".js-svc-row")); });
        $form.find("#doc-slug").on("input", function () { slugTouched = true; });
        $form.find("#doc-name").on("input", function () { if (!slugTouched) $form.find("#doc-slug").val(slugify($(this).val().replace(/^dr\.?\s*/i, ""))); });
        $form.on("submit", function (e) {
          e.preventDefault();
          var services = [];
          var modeError = false;
          $form.find(".js-svc-row").each(function () {
            var $row = $(this);
            if (!$row.find(".js-svc-on").is(":checked")) return;
            var inClinic = $row.find(".js-svc-in").is(":checked");
            var telehealth = $row.find(".js-svc-tele").is(":checked");
            if (!inClinic && !telehealth) modeError = true;
            services.push({ serviceId: Number($row.data("service-id")), inClinic: inClinic, telehealth: telehealth });
          });
          if (modeError) {
            showFormError($form, { message: "Choose at least one visit type (In-clinic or Telehealth) for each assigned service." });
            return;
          }
          var payload = {
            name: $.trim(String($form.find("#doc-name").val())), slug: $.trim(String($form.find("#doc-slug").val())),
            role: $.trim(String($form.find("#doc-role").val())), focus: $.trim(String($form.find("#doc-focus").val())),
            credentials: $.trim(String($form.find("#doc-credentials").val())), languages: $.trim(String($form.find("#doc-languages").val())),
            bio: $.trim(String($form.find("#doc-bio").val())), img: $.trim(String($form.find("#doc-img").val())),
            sortOrder: Number($form.find("#doc-sort").val() || 0), isActive: $form.find("#doc-active").is(":checked"),
            isSample: $form.find("#doc-sample").is(":checked"), services: services
          };
          var $btn = $form.find('button[type="submit"]');
          setBusy($btn, true, "Saving…");
          api(isNew ? "/doctors" : "/doctors/" + doctor.id, { method: isNew ? "POST" : "PUT", body: payload })
            .then(function () { closeModal(true); showToast(isNew ? "Doctor added." : "Profile updated."); refreshView(); })
            .catch(function (err) { setBusy($btn, false); showFormError($form, err); });
        });
      }
    });
  }

  function openScheduleModal(doctor) {
    var map = {};
    (doctor.schedule || []).forEach(function (r) { map[r.weekday] = r; });
    var rows = WEEKDAYS.map(function (name, idx) {
      var r = map[idx];
      return '<div class="a-plan-row js-plan-row' + (r ? "" : " is-off") + '" data-weekday="' + idx + '">' +
        '<label class="a-check"><input type="checkbox" class="js-plan-on"' + (r ? " checked" : "") + "><span>" + name + "</span></label>" +
        '<span></span>' +
        '<input class="a-input js-plan-start" type="time" step="300" value="' + esc(r ? r.startTime : "09:00") + '" aria-label="' + name + ' start time">' +
        '<input class="a-input js-plan-end" type="time" step="300" value="' + esc(r ? r.endTime : "17:00") + '" aria-label="' + name + ' end time">' +
      "</div>";
    }).join("");
    var content = '<form id="schedule-form" novalidate><p class="a-confirm-text" style="margin-bottom:12px">Set the weekly in-person/telehealth availability for <strong>' + esc(doctor.name) + "</strong>. One continuous window per day. Time off and existing appointments are removed from availability automatically.</p>" +
      '<div class="a-form-error" role="alert"></div>' + rows + fieldError("rules") +
      '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-modal-close>Cancel</button><button type="submit" class="a-btn a-btn--primary">Save weekly hours</button></div></form>';
    openModal({
      title: "Weekly hours · " + doctor.name, content: content,
      onOpen: function ($root) {
        var $form = $root.find("#schedule-form");
        $form.on("change", ".js-plan-on", function () {
          var $row = $(this).closest(".js-plan-row");
          $row.toggleClass("is-off", !$(this).is(":checked"));
        });
        $form.on("submit", function (e) {
          e.preventDefault();
          var rules = [];
          $form.find(".js-plan-row").each(function () {
            var $row = $(this);
            if (!$row.find(".js-plan-on").is(":checked")) return;
            rules.push({ weekday: Number($row.data("weekday")), startTime: String($row.find(".js-plan-start").val()), endTime: String($row.find(".js-plan-end").val()) });
          });
          var $btn = $form.find('button[type="submit"]');
          setBusy($btn, true, "Saving…");
          api("/doctors/" + doctor.id + "/schedule", { method: "PUT", body: { rules: rules } })
            .then(function () { closeModal(true); showToast("Weekly hours updated. Live availability now reflects these hours."); refreshView(); })
            .catch(function (err) { setBusy($btn, false); showFormError($form, err); });
        });
      }
    });
  }

  function openTimeOffModal(doctor) {
    var content = '<form id="timeoff-form" novalidate><div class="a-form-error" role="alert"></div>' +
      '<p class="a-confirm-text" style="margin-bottom:12px">Block dates for <strong>' + esc(doctor.name) + "</strong>. Existing appointments are not cancelled automatically — review them in Appointments.</p>" +
      '<div class="a-form-grid">' +
        '<div class="a-field"><label for="to-start">Start date</label><input class="a-input" id="to-start" name="startDate" type="date" required>' + fieldError("startDate") + "</div>" +
        '<div class="a-field"><label for="to-end">End date</label><input class="a-input" id="to-end" name="endDate" type="date" required>' + fieldError("endDate") + "</div>" +
        '<div class="a-field a-field--full"><label for="to-reason">Reason <span class="a-label-opt">Internal only</span></label><input class="a-input" id="to-reason" name="reason" maxlength="200" placeholder="Annual leave, conference, etc.">' + fieldError("reason") + "</div>" +
      "</div>" +
      '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-modal-close>Cancel</button><button type="submit" class="a-btn a-btn--primary">Add time off</button></div></form>';
    openModal({
      title: "Time off · " + doctor.name, content: content,
      onOpen: function ($root) {
        var $form = $root.find("#timeoff-form");
        var today = new Date();
        var iso = today.getFullYear() + "-" + pad(today.getMonth() + 1) + "-" + pad(today.getDate());
        $form.find("#to-start, #to-end").val(iso);
        $form.find("#to-start").on("change", function () { if (!$form.find("#to-end").val() || $form.find("#to-end").val() < $(this).val()) $form.find("#to-end").val($(this).val()); });
        $form.on("submit", function (e) {
          e.preventDefault();
          var payload = { startDate: String($form.find("#to-start").val()), endDate: String($form.find("#to-end").val()), reason: $.trim(String($form.find("#to-reason").val())) };
          var $btn = $form.find('button[type="submit"]');
          setBusy($btn, true, "Adding…");
          api("/doctors/" + doctor.id + "/time-off", { method: "POST", body: payload })
            .then(function () { closeModal(true); showToast("Time off added. Those dates are no longer bookable for this doctor."); refreshView(); })
            .catch(function (err) { setBusy($btn, false); showFormError($form, err); });
        });
      }
    });
  }

  /* ====================================================================== */
  /* SERVICES                                                               */
  /* ====================================================================== */
  function renderServices() {
    var token = state.viewToken;
    api("/services").then(function (data) {
      if (token !== state.viewToken) return;
      state.servicesAdmin = data.services;
      var rows = data.services.map(function (s) {
        return "<tr>" +
          '<td><strong>' + esc(s.title) + '</strong><span class="a-table__sub mono">' + esc(s.slug) + "</span></td>" +
          "<td>" + esc(s.catLabel) + "</td>" +
          "<td>" + esc(s.durationMin) + " min</td>" +
          "<td>" + (s.featured ? '<span class="a-pill a-pill--sage a-pill--plain">Featured</span>' : '<span class="a-small a-muted">—</span>') + "</td>" +
          '<td><span class="a-pill a-pill--' + (s.isActive ? "active" : "inactive") + '">' + (s.isActive ? "Active" : "Hidden") + "</span></td>" +
          "<td>" + esc(s.sortOrder) + "</td>" +
          '<td><div class="a-table__actions"><a class="a-btn a-btn--outline a-btn--xs" href="/services/' + encodeURIComponent(s.slug) + '" target="_blank" rel="noopener">View</a><button type="button" class="a-btn a-btn--outline a-btn--xs js-service-edit" data-id="' + s.id + '">Edit</button><button type="button" class="a-btn a-btn--danger-soft a-btn--xs js-service-delete" data-id="' + s.id + '">Delete</button></div></td>' +
        "</tr>";
      }).join("");
      var html = '<div class="a-page-intro"><div><h2>Services</h2><p>All active services are bookable, with or without a doctor. If no doctor is assigned yet, patients book from clinic opening hours and the appointment is labelled “Clinic will assign a doctor” for your team. Deactivate a service to hide it from patients while keeping historic appointments.</p></div><div class="a-page-intro__actions"><button type="button" class="a-btn a-btn--primary js-service-add">' + ICONS.plus + " Add service</button></div></div>" +
        '<div class="a-card">' + (rows ? '<div class="a-table-wrap"><table class="a-table"><thead><tr><th>Service</th><th>Category</th><th>Length</th><th>Featured</th><th>Status</th><th>Order</th><th>Actions</th></tr></thead><tbody>' + rows + "</tbody></table></div>" : '<div class="a-empty">No services yet.</div>') + "</div>";
      $("#admin-main").html(html);
    }).catch(handleApiError);
  }

  function findService(id) {
    for (var i = 0; i < state.servicesAdmin.length; i += 1) if (String(state.servicesAdmin[i].id) === String(id)) return state.servicesAdmin[i];
    return null;
  }

  function openServiceModal(service) {
    var isNew = !service;
    var s = service || { title: "", slug: "", category: "gynaecology", catLabel: "Gynaecology", icon: "heart", tint: "sage", durationMin: 30, summary: "", description: "", includes: [], note: "", featured: false, isActive: true, sortOrder: 0, seoTitle: "", seoDescription: "" };
    var content = '<form id="service-form" novalidate><div class="a-form-error" role="alert"></div>' +
      '<div class="a-form-grid">' +
        '<div class="a-field"><label for="svc-title">Title</label><input class="a-input" id="svc-title" value="' + esc(s.title) + '" required>' + fieldError("title") + "</div>" +
        '<div class="a-field"><label for="svc-slug">URL slug</label><input class="a-input" id="svc-slug" value="' + esc(s.slug) + '" placeholder="well-woman-exams" required>' + fieldError("slug") + "</div>" +
        '<div class="a-field"><label for="svc-category">Category</label><select class="a-select" id="svc-category">' + Object.keys(CATEGORY_LABELS).map(function (k) { return '<option value="' + k + '"' + (s.category === k ? " selected" : "") + ">" + CATEGORY_LABELS[k] + "</option>"; }).join("") + "</select>" + fieldError("category") + "</div>" +
        '<div class="a-field"><label for="svc-catlabel">Category label on cards</label><input class="a-input" id="svc-catlabel" value="' + esc(s.catLabel) + '" required>' + fieldError("catLabel") + "</div>" +
        '<div class="a-field"><label for="svc-icon">Icon</label><select class="a-select" id="svc-icon">' + SERVICE_ICONS.map(function (i) { return '<option value="' + i + '"' + (s.icon === i ? " selected" : "") + ">" + i + "</option>"; }).join("") + "</select>" + fieldError("icon") + "</div>" +
        '<div class="a-field"><label for="svc-tint">Icon colour</label><select class="a-select" id="svc-tint">' + ["sage", "clay", "gold"].map(function (t) { return '<option value="' + t + '"' + (s.tint === t ? " selected" : "") + ">" + t + "</option>"; }).join("") + "</select>" + fieldError("tint") + "</div>" +
        '<div class="a-field"><label for="svc-duration">Appointment length (minutes)</label><input class="a-input" id="svc-duration" type="number" min="10" max="480" step="5" value="' + esc(s.durationMin) + '">' + fieldError("durationMin") + "</div>" +
        '<div class="a-field"><label for="svc-sort">Sort order</label><input class="a-input" id="svc-sort" type="number" min="0" max="9999" value="' + esc(s.sortOrder) + '">' + fieldError("sortOrder") + "</div>" +
        '<div class="a-field a-field--full"><label for="svc-summary">Short summary <span class="a-label-opt">Shown on cards and listings</span></label><textarea class="a-textarea" id="svc-summary" maxlength="400">' + esc(s.summary) + "</textarea>" + fieldError("summary") + "</div>" +
        '<div class="a-field a-field--full"><label for="svc-description">Full description <span class="a-label-opt">Detail page; separate paragraphs with a blank line</span></label><textarea class="a-textarea" id="svc-description" maxlength="6000" style="min-height:140px">' + esc(s.description) + "</textarea>" + fieldError("description") + "</div>" +
        '<div class="a-field"><label for="svc-includes">What\'s included <span class="a-label-opt">One item per line</span></label><textarea class="a-textarea" id="svc-includes">' + esc((s.includes || []).join("\n")) + "</textarea>" + fieldError("includes") + "</div>" +
        '<div class="a-field"><label for="svc-note">Important note <span class="a-label-opt">Optional; shown as a highlighted notice</span></label><textarea class="a-textarea" id="svc-note" maxlength="600">' + esc(s.note || "") + "</textarea>" + fieldError("note") + "</div>" +
        '<div class="a-field"><label for="svc-seotitle">SEO title <span class="a-label-opt">Optional</span></label><input class="a-input" id="svc-seotitle" maxlength="140" value="' + esc(s.seoTitle || "") + '">' + fieldError("seoTitle") + "</div>" +
        '<div class="a-field"><label for="svc-seodesc">SEO description <span class="a-label-opt">Optional</span></label><input class="a-input" id="svc-seodesc" maxlength="300" value="' + esc(s.seoDescription || "") + '">' + fieldError("seoDescription") + "</div>" +
        '<div class="a-field a-field--full"><div class="a-checkbox-row"><label class="a-check"><input type="checkbox" id="svc-featured"' + (s.featured ? " checked" : "") + "><span><strong>Featured</strong> — show on the home page</span></label><label class=\"a-check\"><input type=\"checkbox\" id=\"svc-active\"" + (s.isActive ? " checked" : "") + "><span><strong>Active</strong> — visible and bookable</span></label></div></div>" +
      "</div>" +
      '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-modal-close>Cancel</button><button type="submit" class="a-btn a-btn--primary">' + (isNew ? "Add service" : "Save service") + "</button></div></form>";
    openModal({
      title: isNew ? "Add service" : "Edit " + s.title, content: content, size: "lg",
      onOpen: function ($root) {
        var $form = $root.find("#service-form");
        var slugTouched = !isNew;
        var labelTouched = !isNew;
        $form.find("#svc-slug").on("input", function () { slugTouched = true; });
        $form.find("#svc-catlabel").on("input", function () { labelTouched = true; });
        $form.find("#svc-title").on("input", function () { if (!slugTouched) $form.find("#svc-slug").val(slugify($(this).val())); });
        $form.find("#svc-category").on("change", function () { if (!labelTouched) $form.find("#svc-catlabel").val(CATEGORY_LABELS[$(this).val()]); });
        $form.on("submit", function (e) {
          e.preventDefault();
          var payload = {
            title: $.trim(String($form.find("#svc-title").val())), slug: $.trim(String($form.find("#svc-slug").val())),
            category: $form.find("#svc-category").val(), catLabel: $.trim(String($form.find("#svc-catlabel").val())),
            icon: $form.find("#svc-icon").val(), tint: $form.find("#svc-tint").val(),
            durationMin: Number($form.find("#svc-duration").val()), sortOrder: Number($form.find("#svc-sort").val() || 0),
            summary: $.trim(String($form.find("#svc-summary").val())), description: $.trim(String($form.find("#svc-description").val())),
            includes: String($form.find("#svc-includes").val()).split(/\r?\n/).map(function (x) { return $.trim(x); }).filter(Boolean),
            note: $.trim(String($form.find("#svc-note").val())), seoTitle: $.trim(String($form.find("#svc-seotitle").val())),
            seoDescription: $.trim(String($form.find("#svc-seodesc").val())),
            featured: $form.find("#svc-featured").is(":checked"), isActive: $form.find("#svc-active").is(":checked")
          };
          var $btn = $form.find('button[type="submit"]');
          setBusy($btn, true, "Saving…");
          api(isNew ? "/services" : "/services/" + s.id, { method: isNew ? "POST" : "PUT", body: payload })
            .then(function () { closeModal(true); showToast(isNew ? "Service added." : "Service updated."); refreshView(); })
            .catch(function (err) { setBusy($btn, false); showFormError($form, err); });
        });
      }
    });
  }

  /* ====================================================================== */
  /* HEALTH JOURNAL                                                         */
  /* ====================================================================== */
  function renderJournal() {
    var token = state.viewToken;
    api("/articles").then(function (data) {
      if (token !== state.viewToken) return;
      state.articlesAdmin = data.articles;
      var rows = data.articles.map(function (a) {
        return "<tr>" +
          '<td><strong>' + esc(a.title) + '</strong><span class="a-table__sub mono">/journal/' + esc(a.slug) + "</span></td>" +
          "<td>" + esc(a.category) + "</td>" +
          '<td><span class="a-pill a-pill--' + esc(a.status) + '">' + (a.status === "published" ? "Published" : "Draft") + "</span></td>" +
          "<td>" + esc(a.publishedAt ? fmtDate(a.publishedAt) : "—") + "</td>" +
          "<td>" + esc(fmtDateTime(a.updatedAt)) + "</td>" +
          '<td><div class="a-table__actions">' + (a.status === "published" ? '<a class="a-btn a-btn--outline a-btn--xs" href="/journal/' + encodeURIComponent(a.slug) + '" target="_blank" rel="noopener">View</a>' : "") + '<button type="button" class="a-btn a-btn--outline a-btn--xs js-article-edit" data-id="' + a.id + '">Edit</button><button type="button" class="a-btn a-btn--danger-soft a-btn--xs js-article-delete" data-id="' + a.id + '">Delete</button></div></td>' +
        "</tr>";
      }).join("");
      var html = '<div class="a-page-intro"><div><h2>Health journal</h2><p>Write and publish articles in Markdown. Published articles receive server-rendered pages with SEO metadata, structured data and a place in the sitemap.</p></div><div class="a-page-intro__actions"><button type="button" class="a-btn a-btn--primary js-article-add">' + ICONS.plus + " New article</button></div></div>" +
        '<div class="a-card">' + (rows ? '<div class="a-table-wrap"><table class="a-table"><thead><tr><th>Article</th><th>Category</th><th>Status</th><th>Published</th><th>Updated</th><th>Actions</th></tr></thead><tbody>' + rows + "</tbody></table></div>" : '<div class="a-empty">No articles yet. Write your first guide for patients.</div>') + "</div>";
      $("#admin-main").html(html);
    }).catch(handleApiError);
  }

  function findArticle(id) {
    for (var i = 0; i < state.articlesAdmin.length; i += 1) if (String(state.articlesAdmin[i].id) === String(id)) return state.articlesAdmin[i];
    return null;
  }

  function openArticleModal(article) {
    var isNew = !article;
    var a = article || { title: "", slug: "", category: "", excerpt: "", coverImage: "/assets/img/hero-consultation.jpg", author: "Caring Doc Medical Team", contentMd: "## A clear heading\n\nWrite your article here. Use **bold** for emphasis, lists for key points and a quote block for important notes.\n\n> This article is general information, not medical advice.\n", status: "draft", publishedAt: null, seoTitle: "", seoDescription: "" };
    var content = '<form id="article-form" novalidate><div class="a-form-error" role="alert"></div>' +
      '<div class="a-form-grid">' +
        '<div class="a-field a-field--full"><label for="art-title">Title</label><input class="a-input" id="art-title" value="' + esc(a.title) + '" required>' + fieldError("title") + "</div>" +
        '<div class="a-field"><label for="art-slug">URL slug</label><input class="a-input" id="art-slug" value="' + esc(a.slug) + '" placeholder="your-article-title" required>' + fieldError("slug") + "</div>" +
        '<div class="a-field"><label for="art-category">Category</label><input class="a-input" id="art-category" list="art-cats" value="' + esc(a.category) + '" placeholder="Gynaecology" required>' + fieldError("category") + "</div>" +
        '<div class="a-field"><label for="art-author">Author</label><input class="a-input" id="art-author" value="' + esc(a.author) + '">' + fieldError("author") + "</div>" +
        '<div class="a-field"><label for="art-cover">Cover image path</label><input class="a-input" id="art-cover" list="local-images-list" value="' + esc(a.coverImage) + '">' + fieldError("coverImage") + "</div>" +
        '<div class="a-field"><label for="art-status">Status</label><select class="a-select" id="art-status"><option value="draft"' + (a.status === "draft" ? " selected" : "") + '>Draft (hidden)</option><option value="published"' + (a.status === "published" ? " selected" : "") + ">Published (live)</option></select>" + fieldError("status") + "</div>" +
        '<div class="a-field"><label for="art-published">Publish date &amp; time <span class="a-label-opt">Optional</span></label><input class="a-input" id="art-published" type="datetime-local" value="' + esc(isoToLocalInput(a.publishedAt)) + '">' + fieldError("publishedAt") + "</div>" +
        '<div class="a-field a-field--full"><label for="art-excerpt">Short excerpt <span class="a-label-opt">Shown on cards and in search results</span></label><textarea class="a-textarea" id="art-excerpt" maxlength="500">' + esc(a.excerpt) + "</textarea>" + fieldError("excerpt") + "</div>" +
        '<div class="a-field"><label for="art-seotitle">SEO title <span class="a-label-opt">Optional</span></label><input class="a-input" id="art-seotitle" maxlength="140" value="' + esc(a.seoTitle) + '">' + fieldError("seoTitle") + "</div>" +
        '<div class="a-field"><label for="art-seodesc">SEO description <span class="a-label-opt">Optional</span></label><input class="a-input" id="art-seodesc" maxlength="300" value="' + esc(a.seoDescription) + '">' + fieldError("seoDescription") + "</div>" +
        '<div class="a-field a-field--full"><div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap"><label for="art-content">Article content (Markdown)</label><button type="button" class="a-btn a-btn--outline a-btn--xs js-preview-article">Preview rendered article</button></div><textarea class="a-textarea a-textarea--code" id="art-content" required>' + esc(a.contentMd) + "</textarea>" + fieldError("contentMd") + '<div class="a-preview" id="art-preview" hidden></div></div>' +
      "</div>" +
      '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-modal-close>Cancel</button><button type="submit" class="a-btn a-btn--primary">' + (isNew ? "Create article" : "Save article") + "</button></div></form>" +
      '<datalist id="art-cats"><option value="Gynaecology"></option><option value="Contraception"></option><option value="Menopause"></option><option value="Pregnancy options"></option><option value="Fertility"></option><option value="Sexual health"></option><option value="Telehealth"></option></datalist>' +
      '<datalist id="local-images-list">' + LOCAL_IMAGES.map(function (p) { return '<option value="' + esc(p) + '"></option>'; }).join("") + "</datalist>";
    openModal({
      title: isNew ? "New article" : "Edit article", content: content, size: "xl",
      onOpen: function ($root) {
        var $form = $root.find("#article-form");
        var slugTouched = !isNew;
        $form.find("#art-slug").on("input", function () { slugTouched = true; });
        $form.find("#art-title").on("input", function () { if (!slugTouched) $form.find("#art-slug").val(slugify($(this).val())); });
        $form.find(".js-preview-article").on("click", function () {
          var $btn = $(this);
          setBusy($btn, true, "Rendering…");
          api("/preview", { method: "POST", body: { contentMd: String($form.find("#art-content").val()) } })
            .then(function (data) {
              setBusy($btn, false);
              var $preview = $form.find("#art-preview");
              $preview.html(data.html || '<p class="a-muted">Nothing to preview yet.</p>').prop("hidden", false);
              $preview[0].scrollIntoView({ behavior: "smooth", block: "nearest" });
            })
            .catch(function (err) { setBusy($btn, false); handleApiError(err); });
        });
        $form.on("submit", function (e) {
          e.preventDefault();
          var payload = {
            title: $.trim(String($form.find("#art-title").val())), slug: $.trim(String($form.find("#art-slug").val())),
            category: $.trim(String($form.find("#art-category").val())), excerpt: $.trim(String($form.find("#art-excerpt").val())),
            coverImage: $.trim(String($form.find("#art-cover").val())), author: $.trim(String($form.find("#art-author").val())) || "Caring Doc Medical Team",
            contentMd: String($form.find("#art-content").val()), status: $form.find("#art-status").val(),
            publishedAt: String($form.find("#art-published").val() || ""), seoTitle: $.trim(String($form.find("#art-seotitle").val())),
            seoDescription: $.trim(String($form.find("#art-seodesc").val()))
          };
          var $btn = $form.find('button[type="submit"]');
          setBusy($btn, true, "Saving…");
          api(isNew ? "/articles" : "/articles/" + a.id, { method: isNew ? "POST" : "PUT", body: payload })
            .then(function (result) {
              closeModal(true);
              showToast(result.article && result.article.status === "published" ? "Article published and added to the sitemap." : "Draft saved.");
              refreshView();
            })
            .catch(function (err) { setBusy($btn, false); showFormError($form, err); });
        });
      }
    });
  }

  /* ====================================================================== */
  /* PATIENT STORIES                                                        */
  /* ====================================================================== */
  function renderStories() {
    var token = state.viewToken;
    api("/testimonials").then(function (data) {
      if (token !== state.viewToken) return;
      state.testimonialsAdmin = data.testimonials;
      var items = data.testimonials.map(function (t) {
        return '<article class="a-message-card">' +
          '<div class="a-message-card__head"><div class="a-message-card__who"><strong>' + esc(t.patientLabel) + '</strong><span>' + esc(t.serviceLabel || "Caring Doc patient") + '</span></div><div class="a-chip-list">' + (t.isVerified ? '<span class="a-pill a-pill--verified">Published · verified</span>' : '<span class="a-pill a-pill--unverified">Hidden · unverified</span>') + "</div></div>" +
          '<div class="a-message-card__body">“' + esc(t.quote) + '”</div>' +
          '<div class="a-message-card__foot"><span class="a-small a-muted">' + (t.isVerified ? "Consent ref: " + esc(t.consentReference || "—") : "Not shown on the website until verified with a consent reference.") + ' · order ' + esc(t.sortOrder) + '</span><div class="a-table__actions"><button type="button" class="a-btn a-btn--outline a-btn--xs js-story-edit" data-id="' + t.id + '">Edit</button><button type="button" class="a-btn a-btn--danger-soft a-btn--xs js-story-delete" data-id="' + t.id + '">Delete</button></div></div>' +
        "</article>";
      }).join("");
      var html = '<div class="a-page-intro"><div><h2>Patient stories</h2><p>Only stories marked as verified with a written-consent reference appear on the public website. Unverified stories stay hidden and are never published automatically.</p></div><div class="a-page-intro__actions"><button type="button" class="a-btn a-btn--primary js-story-add">' + ICONS.plus + " Add story</button></div></div>" +
        (data.testimonials.some(function (t) { return !t.isVerified; }) ? '<div class="a-note a-note--warn">' + ICONS.alert + "<div><strong>Hidden seed stories:</strong> the initial sample stories are unverified and not shown on the site. Replace them with real, consented stories or delete them.</div></div>" : "") +
        '<div class="a-list">' + (items || '<div class="a-empty">No patient stories yet. Add a story after obtaining written consent.</div>') + "</div>";
      $("#admin-main").html(html);
    }).catch(handleApiError);
  }

  function findStory(id) {
    for (var i = 0; i < state.testimonialsAdmin.length; i += 1) if (String(state.testimonialsAdmin[i].id) === String(id)) return state.testimonialsAdmin[i];
    return null;
  }

  function openStoryModal(story) {
    var isNew = !story;
    var t = story || { initial: "", patientLabel: "", serviceLabel: "", quote: "", isVerified: false, consentReference: "", sortOrder: 0 };
    var content = '<form id="story-form" novalidate><div class="a-form-error" role="alert"></div>' +
      '<div class="a-form-grid">' +
        '<div class="a-field"><label for="story-initial">Initial(s) <span class="a-label-opt">e.g. R.M.</span></label><input class="a-input" id="story-initial" maxlength="2" value="' + esc(t.initial) + '" required>' + fieldError("initial") + "</div>" +
        '<div class="a-field"><label for="story-label">Patient label <span class="a-label-opt">e.g. R.M. · Dubai</span></label><input class="a-input" id="story-label" maxlength="80" value="' + esc(t.patientLabel) + '" required>' + fieldError("patientLabel") + "</div>" +
        '<div class="a-field"><label for="story-service">Service / context</label><input class="a-input" id="story-service" maxlength="100" value="' + esc(t.serviceLabel) + '" placeholder="Well-woman consultation">' + fieldError("serviceLabel") + "</div>" +
        '<div class="a-field"><label for="story-sort">Sort order</label><input class="a-input" id="story-sort" type="number" min="0" max="9999" value="' + esc(t.sortOrder) + '"></div>' +
        '<div class="a-field a-field--full"><label for="story-quote">Quote</label><textarea class="a-textarea" id="story-quote" maxlength="700" style="min-height:120px" required>' + esc(t.quote) + "</textarea>" + fieldError("quote") + "</div>" +
        '<div class="a-field a-field--full"><label for="story-consent">Written-consent reference <span class="a-label-opt">Required before a story can be verified</span></label><input class="a-input" id="story-consent" maxlength="200" value="' + esc(t.consentReference) + '" placeholder="e.g. Signed consent form dated 10 Dec 2026, filed in patient record"><span class="a-hint">Store the actual signed consent securely with the patient record. Do not enter clinical details here.</span>' + fieldError("consentReference") + "</div>" +
        '<div class="a-field a-field--full"><label class="a-check"><input type="checkbox" id="story-verified"' + (t.isVerified ? " checked" : "") + "><span><strong>Verified and publish on the website</strong> — written consent has been obtained and is on file</span></label>" + fieldError("isVerified") + "</div>" +
      "</div>" +
      '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-modal-close>Cancel</button><button type="submit" class="a-btn a-btn--primary">' + (isNew ? "Add story" : "Save story") + "</button></div></form>";
    openModal({
      title: isNew ? "Add patient story" : "Edit patient story", content: content, size: "lg",
      onOpen: function ($root) {
        var $form = $root.find("#story-form");
        $form.on("submit", function (e) {
          e.preventDefault();
          var payload = {
            initial: $.trim(String($form.find("#story-initial").val())), patientLabel: $.trim(String($form.find("#story-label").val())),
            serviceLabel: $.trim(String($form.find("#story-service").val())), quote: $.trim(String($form.find("#story-quote").val())),
            isVerified: $form.find("#story-verified").is(":checked"), consentReference: $.trim(String($form.find("#story-consent").val())),
            sortOrder: Number($form.find("#story-sort").val() || 0)
          };
          var $btn = $form.find('button[type="submit"]');
          setBusy($btn, true, "Saving…");
          api(isNew ? "/testimonials" : "/testimonials/" + t.id, { method: isNew ? "POST" : "PUT", body: payload })
            .then(function () { closeModal(true); showToast(payload.isVerified ? "Story verified and published." : "Story saved as unverified (hidden from the website)."); refreshView(); })
            .catch(function (err) { setBusy($btn, false); showFormError($form, err); });
        });
      }
    });
  }

  /* ====================================================================== */
  /* MESSAGES                                                               */
  /* ====================================================================== */
  function loadMessages(token) {
    var f = state.msgFilters;
    api("/messages?" + $.param({ status: f.status, q: f.q })).then(function (data) {
      if (token !== state.viewToken) return;
      var html;
      if (!data.messages.length) html = '<div class="a-empty">No messages match these filters.</div>';
      else {
        html = '<div class="a-list">' + data.messages.map(function (m) {
          var actions = "";
          if (m.status === "new") actions += '<button type="button" class="a-btn a-btn--outline a-btn--xs js-msg-status" data-id="' + m.id + '" data-status="read">Mark read</button>';
          if (m.status === "read") actions += '<button type="button" class="a-btn a-btn--outline a-btn--xs js-msg-status" data-id="' + m.id + '" data-status="new">Mark unread</button>';
          if (m.status !== "archived") actions += '<button type="button" class="a-btn a-btn--outline a-btn--xs js-msg-status" data-id="' + m.id + '" data-status="archived">Archive</button>';
          else actions += '<button type="button" class="a-btn a-btn--outline a-btn--xs js-msg-status" data-id="' + m.id + '" data-status="read">Restore</button>';
          actions += '<a class="a-btn a-btn--primary a-btn--xs" href="mailto:' + esc(m.email) + "?subject=" + encodeURIComponent("Re: " + m.subjectLabel + " [" + m.reference + "]") + '">Reply by email</a>';
          return '<article class="a-message-card' + (m.status === "new" ? " is-new" : "") + '">' +
            '<div class="a-message-card__head"><div class="a-message-card__who"><strong>' + esc(m.name) + '</strong><span>' + esc(m.email) + (m.phone ? " · " + esc(m.phone) : "") + '</span></div><div class="a-chip-list"><span class="a-pill a-pill--sage a-pill--plain">' + esc(m.subjectLabel) + '</span><span class="a-pill a-pill--' + esc(m.status) + '">' + esc(MESSAGE_STATUS_LABELS[m.status] || m.status) + "</span></div></div>" +
            '<div class="a-message-card__body">' + esc(m.message) + "</div>" +
            '<div class="a-message-card__foot"><span class="a-small a-muted">Ref ' + esc(m.reference) + " · Prefers " + esc(m.contactLabel) + " · " + esc(fmtDateTime(m.createdAt)) + '</span><div class="a-table__actions">' + actions + "</div></div>" +
          "</article>";
        }).join("") + "</div>";
      }
      $("#messages-results").html(html);
    }).catch(function (err) {
      if (token === state.viewToken) { $("#messages-results").html('<div class="a-empty">Could not load messages.</div>'); handleApiError(err); }
    });
  }

  function renderMessages() {
    var token = state.viewToken;
    var f = state.msgFilters;
    var html = '<div class="a-page-intro"><div><h2>Messages</h2><p>Private enquiries sent through the contact form. Mark them as read or archive them once handled. Do not include sensitive medical details in ordinary email replies.</p></div></div>' +
      '<form class="a-toolbar js-msg-filter" novalidate>' +
        '<div class="a-field a-field--narrow"><label for="msg-status">Status</label><select class="a-select" id="msg-status" name="status"><option value="">All messages</option>' + ["new", "read", "archived"].map(function (s) { return '<option value="' + s + '"' + (f.status === s ? " selected" : "") + ">" + MESSAGE_STATUS_LABELS[s] + "</option>"; }).join("") + "</select></div>" +
        '<div class="a-field"><label for="msg-q">Search</label><input class="a-input" id="msg-q" name="q" type="search" placeholder="Name, reference, email or message text" value="' + esc(f.q) + '"></div>' +
        '<div class="a-toolbar__actions"><button type="submit" class="a-btn a-btn--primary a-btn--sm">Apply filters</button><button type="button" class="a-btn a-btn--ghost a-btn--sm js-msg-reset">Reset</button></div>' +
      "</form>" +
      '<div id="messages-results">' + loadingHtml("Loading messages…") + "</div>";
    $("#admin-main").html(html);
    loadMessages(token);
  }

  /* ====================================================================== */
  /* ANALYTICS                                                              */
  /* ====================================================================== */
  function renderAnalytics() {
    var html = '<div class="a-page-intro"><div><h2>Analytics</h2><p>Privacy-friendly, first-party insights from visitors who chose “Allow analytics”. No cookies, no advertising trackers and no personal data are collected.</p></div>' +
      '<div class="a-page-intro__actions"><div class="a-field a-field--narrow" style="margin:0"><label class="a-visually-hidden" for="analytics-days" style="position:absolute;left:-9999px">Period</label><select class="a-select" id="analytics-days" aria-label="Analytics period">' + [7, 30, 90].map(function (d) { return '<option value="' + d + '"' + (state.analyticsDays === d ? " selected" : "") + ">Last " + d + " days</option>"; }).join("") + "</select></div></div></div>" +
      '<div id="analytics-results">' + loadingHtml("Loading analytics…") + "</div>";
    $("#admin-main").html(html);
    loadAnalytics(state.viewToken);
  }

  function loadAnalytics(token) {
    api("/analytics?days=" + state.analyticsDays).then(function (data) {
      if (token !== state.viewToken) return;
      var c = data.conversion;
      var pct = c.bookingStarts > 0 ? Math.min(100, Math.round((c.bookingsConfirmed / c.bookingStarts) * 100)) : 0;
      var max = 0;
      data.daily.forEach(function (d) { if (d.views > max) max = d.views; });
      var bars = data.daily.map(function (d) {
        var h = max > 0 && d.views > 0 ? Math.max(4, Math.round((d.views / max) * 100)) : 0;
        return '<div class="a-chart__col" title="' + esc(d.date + ": " + d.views + " page views, " + d.bookings + " bookings, " + d.contacts + " messages") + '"><div class="a-chart__bar' + (h === 0 ? " a-chart__bar--zero" : "") + '" style="height:' + (h === 0 ? 3 : h) + '%"></div></div>';
      }).join("");
      var totalViews = c.pageViews || 0;
      var topPages = data.topPages.length ? data.topPages.map(function (p) {
        var pctWidth = totalViews ? Math.max(2, Math.round((p.views / totalViews) * 100)) : 0;
        return '<div class="a-bar-row"><span class="a-bar-row__label" title="' + esc(p.path) + '">' + esc(p.path) + '</span><div class="a-bar-row__track"><div class="a-bar-row__fill" style="width:' + pctWidth + '%"></div></div><span class="a-bar-row__num">' + esc(p.views) + "</span></div>";
      }).join("") : '<div class="a-empty">No page views recorded yet for this period.</div>';
      var metrics = [
        { label: "Page views", value: c.pageViews, accent: true, hint: "Consented sessions only" },
        { label: "Unique sessions", value: data.uniqueSessions, hint: "Session-scoped, anonymous ID" },
        { label: "Booking starts", value: c.bookingStarts, hint: "Visitors who opened the booking flow" },
        { label: "Bookings confirmed", value: c.bookingsConfirmed, hint: pct + "% of booking starts" },
        { label: "Contact messages", value: c.contactSubmissions, hint: "Submitted via contact form" }
      ].map(function (m) {
        return '<div class="a-metric' + (m.accent ? " a-metric--accent" : "") + '"><span class="a-metric__label">' + esc(m.label) + '</span><span class="a-metric__value">' + esc(m.value == null ? 0 : m.value) + '</span><span class="a-metric__hint">' + esc(m.hint) + "</span></div>";
      }).join("");
      var html = '<div class="a-grid a-grid--3" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">' + metrics + "</div>" +
        '<div class="a-grid a-grid--2">' +
          '<section class="a-card"><div class="a-card__head"><div><h3>Daily page views</h3><p>Last ' + data.daily.length + ' days</p></div></div>' +
            (max > 0 ? '<div class="a-chart" role="img" aria-label="Bar chart of daily page views over the last ' + data.daily.length + ' days">' + bars + '</div><div class="a-chart__labels"><span>' + esc(data.daily[0].date.slice(5)) + '</span><span>' + esc(data.daily[data.daily.length - 1].date.slice(5)) + "</span></div>" : '<div class="a-empty">No analytics events yet. Once visitors opt in, page views and booking conversions will appear here.</div>') +
          "</section>" +
          '<section class="a-card"><div class="a-card__head"><div><h3>Top pages</h3><p>By page views in this period</p></div></div><div class="a-bars">' + topPages + "</div></section>" +
        "</div>" +
        '<div class="a-note" style="margin-top:16px;margin-bottom:0">' + ICONS.info + "<div><strong>How this works:</strong> analytics load only after a visitor selects “Allow analytics”. Events contain a page path, an anonymous session ID and a few non-personal labels (e.g. service slug). Global Privacy Control and Do Not Track are respected. Visitors can change their choice via “Cookie settings” in the footer.</div></div>";
      $("#analytics-results").html(html);
    }).catch(function (err) {
      if (token === state.viewToken) { $("#analytics-results").html('<div class="a-empty">Could not load analytics.</div>'); handleApiError(err); }
    });
  }

  /* ====================================================================== */
  /* NOTIFICATIONS (OUTBOX)                                                 */
  /* ====================================================================== */
  function renderNotifications() {
    var html = '<div class="a-page-intro"><div><h2>Notifications</h2><p>Every booking confirmation, clinic alert and practice-management webhook is queued here for delivery. Emails stay queued until SMTP is configured; failed deliveries can be retried.</p></div></div>' +
      '<form class="a-toolbar js-outbox-filter" novalidate>' +
        '<div class="a-field a-field--narrow"><label for="outbox-status">Status</label><select class="a-select" id="outbox-status" name="status">' + [["", "All notifications"], ["pending", "Pending"], ["sent", "Sent"], ["failed", "Failed"]].map(function (o) { return '<option value="' + o[0] + '"' + (state.outboxStatus === o[0] ? " selected" : "") + ">" + o[1] + "</option>"; }).join("") + "</select></div>" +
        '<div class="a-toolbar__actions" style="margin-left:auto"><button type="button" class="a-btn a-btn--primary a-btn--sm js-outbox-process">' + ICONS.refresh + " Process queue now</button></div>" +
      "</form>" +
      '<div id="outbox-results" class="a-card">' + loadingHtml("Loading delivery queue…") + "</div>";
    $("#admin-main").html(html);
    loadOutbox(state.viewToken);
  }

  function loadOutbox(token) {
    api("/outbox?" + $.param({ status: state.outboxStatus })).then(function (data) {
      if (token !== state.viewToken) return;
      if (!data.items.length) {
        $("#outbox-results").html('<div class="a-empty">No notifications in this view yet. They are created automatically when a patient books or sends a message.</div>');
        return;
      }
      var rows = data.items.map(function (o) {
        var action = o.status === "sent" ? '<span class="a-small a-muted">Delivered ' + esc(fmtDateTime(o.sentAt)) + "</span>" : '<button type="button" class="a-btn a-btn--outline a-btn--xs js-outbox-retry" data-id="' + o.id + '">Retry</button>';
        return "<tr>" +
          "<td><strong>#" + esc(o.id) + '</strong><span class="a-table__sub">' + esc(fmtDateTime(o.createdAt)) + "</span></td>" +
          '<td><span class="a-chip">' + esc(o.channel) + '</span><span class="a-table__sub">' + esc(o.type) + "</span></td>" +
          "<td><strong>" + esc(o.recipient) + "</strong>" + (o.subject ? '<span class="a-table__sub">' + esc(o.subject) + "</span>" : "") + "</td>" +
          '<td><span class="a-pill a-pill--' + esc(o.status) + '">' + esc(o.status === "sent" ? "Sent" : o.status === "failed" ? "Failed" : o.lastError && /SMTP/i.test(o.lastError) ? "Waiting for SMTP" : "Pending") + "</span>" + (o.lastError ? '<span class="a-table__sub">' + esc(o.lastError) + "</span>" : "") + '<span class="a-table__sub">Attempts: ' + esc(o.attempts) + "</span></td>" +
          "<td>" + action + "</td>" +
        "</tr>";
      }).join("");
      $("#outbox-results").html('<div class="a-table-wrap"><table class="a-table"><thead><tr><th>Queued</th><th>Channel &amp; type</th><th>Recipient &amp; subject</th><th>Status</th><th></th></tr></thead><tbody>' + rows + "</tbody></table></div>");
    }).catch(handleApiError);
  }

  /* ====================================================================== */
  /* Shared delegated events                                                */
  /* ====================================================================== */
  $("#admin-main").on("click", ".js-test-email", function () {
    var $btn = $(this);
    setBusy($btn, true, "Sending…");
    api("/integrations/test-email", { method: "POST" })
      .then(function (data) { setBusy($btn, false); showToast("Test email sent to " + data.to + "."); })
      .catch(function (err) { setBusy($btn, false); handleApiError(err); });
  });
  $("#admin-main").on("click", ".js-test-webhook", function () {
    var $btn = $(this);
    setBusy($btn, true, "Sending…");
    api("/integrations/test-webhook", { method: "POST" })
      .then(function (data) { setBusy($btn, false); showToast("Test webhook delivered (HTTP " + data.status + ")."); })
      .catch(function (err) { setBusy($btn, false); handleApiError(err); });
  });

  // Appointments
  $("#admin-main").on("submit", ".js-appt-filter", function (e) {
    e.preventDefault();
    var $f = $(this);
    state.apptFilters = { status: String($f.find("#appt-status").val() || ""), q: $.trim(String($f.find("#appt-q").val() || "")), from: String($f.find("#appt-from").val() || ""), to: String($f.find("#appt-to").val() || "") };
    $("#appt-results").html(loadingHtml("Loading appointments…"));
    loadAppointments(state.viewToken);
  });
  $("#admin-main").on("click", ".js-appt-reset", function () {
    state.apptFilters = { status: "", q: "", from: "", to: "" };
    renderAppointments();
  });
  $("#admin-main").on("click", ".js-appt-view", function () {
    var id = $(this).data("id");
    state.appointments.forEach(function (a) { if (String(a.id) === String(id)) openAppointmentDetails(a); });
  });
  $("#admin-main").on("click", ".js-appt-action", function () {
    var $btn = $(this);
    var id = $(this).data("id");
    var action = String($(this).data("action") || "");
    var appt = null;
    state.appointments.forEach(function (a) { if (String(a.id) === String(id)) appt = a; });
    if (!appt) return;
    if (action === "cancel") { openCancelAppointment(appt); return; }
    var isComplete = action === "complete";
    confirmDialog({
      title: isComplete ? "Mark appointment as completed?" : "Mark appointment as no-show?",
      message: isComplete
        ? "Mark " + appt.reference + " for " + appt.patientName + " as completed? This keeps a record of the visit and does not notify the patient."
        : "Mark " + appt.reference + " for " + appt.patientName + " as a no-show? This frees the time slot but does not cancel or email the patient automatically.",
      confirmLabel: isComplete ? "Mark completed" : "Mark no-show",
      danger: !isComplete
    }).then(function (yes) {
      if (!yes) return;
      api("/appointments/" + appt.id, { method: "PATCH", body: { status: action } })
        .then(function () { showToast(isComplete ? "Appointment marked as completed." : "Appointment marked as no-show."); $("#appt-results").html(loadingHtml("Refreshing…")); loadAppointments(state.viewToken); })
        .catch(handleApiError);
    });
  });

  // Doctors
  $("#admin-main").on("click", ".js-doctor-add", function () { openDoctorModal(null); });
  $("#admin-main").on("click", ".js-doctor-edit", function () { var d = findDoctor($(this).data("id")); if (d) openDoctorModal(d); });
  $("#admin-main").on("click", ".js-doctor-schedule", function () { var d = findDoctor($(this).data("id")); if (d) openScheduleModal(d); });
  $("#admin-main").on("click", ".js-doctor-timeoff", function () { var d = findDoctor($(this).data("id")); if (d) openTimeOffModal(d); });
  $("#admin-main").on("click", ".js-timeoff-delete", function () {
    var id = $(this).data("id");
    confirmDialog({ title: "Remove time off?", message: "Remove this time-off block? The doctor's normal weekly availability will apply again on those dates.", confirmLabel: "Remove block", danger: true }).then(function (yes) {
      if (!yes) return;
      api("/time-off/" + id, { method: "DELETE" }).then(function () { showToast("Time-off block removed."); refreshView(); }).catch(handleApiError);
    });
  });

  // Services
  $("#admin-main").on("click", ".js-service-add", function () { openServiceModal(null); });
  $("#admin-main").on("click", ".js-service-edit", function () { var s = findService($(this).data("id")); if (s) openServiceModal(s); });
  $("#admin-main").on("click", ".js-service-delete", function () {
    var s = findService($(this).data("id"));
    if (!s) return;
    confirmDialog({ title: "Delete “" + s.title + "”?", message: "This permanently removes the service and its doctor assignments if it has no appointments. If it has appointments, deactivate it instead by editing it.", confirmLabel: "Delete service", danger: true }).then(function (yes) {
      if (!yes) return;
      api("/services/" + s.id, { method: "DELETE" }).then(function () { showToast("Service deleted."); refreshView(); }).catch(handleApiError);
    });
  });

  // Journal
  $("#admin-main").on("click", ".js-article-add", function () { openArticleModal(null); });
  $("#admin-main").on("click", ".js-article-edit", function () { var a = findArticle($(this).data("id")); if (a) openArticleModal(a); });
  $("#admin-main").on("click", ".js-article-delete", function () {
    var a = findArticle($(this).data("id"));
    if (!a) return;
    confirmDialog({ title: "Delete article?", message: "Delete “" + a.title + "”? If it is published, its public page will stop working immediately.", confirmLabel: "Delete article", danger: true }).then(function (yes) {
      if (!yes) return;
      api("/articles/" + a.id, { method: "DELETE" }).then(function () { showToast("Article deleted."); refreshView(); }).catch(handleApiError);
    });
  });

  // Stories
  $("#admin-main").on("click", ".js-story-add", function () { openStoryModal(null); });
  $("#admin-main").on("click", ".js-story-edit", function () { var t = findStory($(this).data("id")); if (t) openStoryModal(t); });
  $("#admin-main").on("click", ".js-story-delete", function () {
    var t = findStory($(this).data("id"));
    if (!t) return;
    confirmDialog({ title: "Delete patient story?", message: "Delete the story from “" + t.patientLabel + "”? " + (t.isVerified ? "It is currently published on the website and will be removed immediately." : "It is currently hidden."), confirmLabel: "Delete story", danger: true }).then(function (yes) {
      if (!yes) return;
      api("/testimonials/" + t.id, { method: "DELETE" }).then(function () { showToast("Patient story deleted."); refreshView(); }).catch(handleApiError);
    });
  });

  // Messages
  $("#admin-main").on("submit", ".js-msg-filter", function (e) {
    e.preventDefault();
    var $f = $(this);
    state.msgFilters = { status: String($f.find("#msg-status").val() || ""), q: $.trim(String($f.find("#msg-q").val() || "")) };
    $("#messages-results").html(loadingHtml("Loading messages…"));
    loadMessages(state.viewToken);
  });
  $("#admin-main").on("click", ".js-msg-reset", function () { state.msgFilters = { status: "", q: "" }; renderMessages(); });
  $("#admin-main").on("click", ".js-msg-status", function () {
    var $btn = $(this);
    var id = $(this).data("id");
    var status = String($(this).data("status") || "");
    setBusy($btn, true, "Saving…");
    api("/messages/" + id, { method: "PATCH", body: { status: status } })
      .then(function () { setBusy($btn, false); showToast("Message marked as " + status + "."); loadMessages(state.viewToken); })
      .catch(function (err) { setBusy($btn, false); handleApiError(err); });
  });

  // Analytics
  $("#admin-main").on("change", "#analytics-days", function () {
    state.analyticsDays = Number($(this).val()) || 30;
    $("#analytics-results").html(loadingHtml("Loading analytics…"));
    loadAnalytics(state.viewToken);
  });

  // Notifications
  $("#admin-main").on("change", "#outbox-status", function () {
    state.outboxStatus = String($(this).val() || "");
    $("#outbox-results").html(loadingHtml("Loading delivery queue…"));
    loadOutbox(state.viewToken);
  });
  $("#admin-main").on("click", ".js-outbox-process", function () {
    var $btn = $(this);
    setBusy($btn, true, "Processing…");
    api("/outbox/process", { method: "POST" })
      .then(function (data) {
        setBusy($btn, false);
        var s = (data && data.summary) || {};
        showToast("Queue processed: " + (s.sent || 0) + " sent, " + (s.skipped || 0) + " waiting, " + (s.failed || 0) + " failed.", "info");
        loadOutbox(state.viewToken);
      })
      .catch(function (err) { setBusy($btn, false); handleApiError(err); });
  });
  $("#admin-main").on("click", ".js-outbox-retry", function () {
    var $btn = $(this);
    setBusy($btn, true, "Retrying…");
    api("/outbox/" + $btn.data("id") + "/retry", { method: "POST" })
      .then(function (data) {
        setBusy($btn, false);
        if (data.item && data.item.status === "sent") showToast("Notification delivered.");
        else showToast("Still queued: " + ((data.item && data.item.lastError) || "delivery could not be completed."), "info");
        loadOutbox(state.viewToken);
      })
      .catch(function (err) { setBusy($btn, false); handleApiError(err); });
  });

  /* ====================================================================== */
  /* CLINIC SETTINGS                                                        */
  /* ====================================================================== */
  function renderSettings() {
    var token = state.viewToken;
    api("/settings").then(function (data) {
      if (token !== state.viewToken) return;
      renderSettingsForm(data);
    }).catch(function (err) {
      if (token !== state.viewToken) return;
      $("#admin-main").html('<div class="a-empty">Could not load clinic settings.</div>');
      handleApiError(err);
    });
  }

  function renderSettingsForm(data) {
    var s = data.settings || {};
    var meta = data.meta || {};
    var hours = s.hours || {};
    var dayRows = HOUR_DAYS.map(function (day) {
      var h = hours[day.key] || {};
      var closed = !!h.closed;
      var openVal = h.open || "09:00";
      var closeVal = h.close || "17:00";
      return '<div class="a-hours-row' + (closed ? " is-off" : "") + '" data-day="' + day.key + '">' +
        '<span class="a-hours-day">' + esc(day.label) + '</span>' +
        '<label class="a-check a-hours-closed"><input type="checkbox" class="js-day-closed" data-day="' + day.key + '"' + (closed ? " checked" : "") + '><span>Closed</span></label>' +
        '<label class="a-hours-time"><span>Opens</span><input class="a-input js-day-open" type="time" data-day="' + day.key + '" value="' + esc(openVal) + '"' + (closed ? " disabled" : "") + ' aria-label="' + esc(day.label) + ' opening time"></label>' +
        '<label class="a-hours-time"><span>Closes</span><input class="a-input js-day-close" type="time" data-day="' + day.key + '" value="' + esc(closeVal) + '"' + (closed ? " disabled" : "") + ' aria-label="' + esc(day.label) + ' closing time"></label>' +
        fieldError("hours." + day.key) +
      '</div>';
    }).join("");
    var updatedText = meta.updatedAt
      ? "Last saved " + fmtDateTime(meta.updatedAt) + (meta.updatedBy ? " by " + meta.updatedBy : "") + "."
      : "Using the initial details from config.php. Save once to store your changes in the database.";
    var html =
      '<form id="settings-form" novalidate>' +
        '<div class="a-page-intro"><div><h2>Clinic details</h2><p>Change your contact details, address, opening hours and doctor visibility here. When you save, the public website updates immediately — no code editing needed.</p></div><div class="a-page-intro__actions"><a class="a-btn a-btn--outline" href="/" target="_blank" rel="noopener">Open website ↗</a></div></div>' +
        '<div class="a-form-error" role="alert"></div>' +

        '<section class="a-card">' +
          '<div class="a-card__head"><div><h3>Contact details</h3><p>These appear in the website header, footer, contact page, emails and emergency notices.</p></div></div>' +
          '<div class="a-form-grid">' +
            '<div class="a-field"><label for="settings-phone">Main phone number</label><input class="a-input" id="settings-phone" name="phone" type="tel" autocomplete="tel" value="' + esc(s.phone) + '" placeholder="+971 4 555 0142">' + fieldError("phone") + '<span class="a-hint">Shown in the header, footer, contact page and booking messages.</span></div>' +
            '<div class="a-field"><label for="settings-whatsapp">WhatsApp number <span class="a-label-opt">Optional</span></label><input class="a-input" id="settings-whatsapp" name="whatsapp" type="tel" value="' + esc(s.whatsapp) + '" placeholder="Leave blank to use the main phone">' + fieldError("whatsapp") + '<span class="a-hint">Digits with country code, e.g. +971 50 123 4567. Leave blank to use the main phone.</span></div>' +
            '<div class="a-field"><label for="settings-email">Public email address</label><input class="a-input" id="settings-email" name="email" type="email" autocomplete="email" value="' + esc(s.email) + '">' + fieldError("email") + '<span class="a-hint">Shown on the contact page, footer and legal pages.</span></div>' +
            '<div class="a-field"><label for="settings-inbox">Notification inbox</label><input class="a-input" id="settings-inbox" name="inboxEmail" type="email" value="' + esc(s.inboxEmail) + '">' + fieldError("inboxEmail") + '<span class="a-hint">Booking and contact-form notifications are sent to this address.</span></div>' +
            '<div class="a-field"><label for="settings-emergency">Emergency number</label><input class="a-input" id="settings-emergency" name="emergencyPhone" type="text" value="' + esc(s.emergencyPhone) + '" placeholder="998">' + fieldError("emergencyPhone") + '<span class="a-hint">Usually 998 in the UAE. Shown in emergency notices across the site.</span></div>' +
          '</div>' +
        '</section>' +

        '<section class="a-card">' +
          '<div class="a-card__head"><div><h3>Website display</h3><p>Choose whether individual doctors are shown to visitors.</p></div></div>' +
          '<div class="a-field">' +
            '<label class="a-check"><input type="checkbox" id="settings-show-doctors"' + (s.showDoctors !== false ? ' checked' : '') + '><span><strong>Show doctors on the website</strong></span></label>' +
            '<span class="a-hint">When on, your team section, doctor profiles and names on service pages, and doctor selection in booking are visible. When off, all of these are hidden across the public website, booking flow, public APIs and patient emails &mdash; patients simply choose a service and time, and the clinic assigns an available doctor behind the scenes. Admin tools, appointments and staff notifications keep the real assigned doctor.</span>' +
          '</div>' +
        '</section>' +

        '<section class="a-card">' +
          '<div class="a-card__head"><div><h3>Address &amp; directions</h3><p>Used in the top bar, footer, contact page, emails and search-engine listings.</p></div></div>' +
          '<div class="a-form-grid">' +
            '<div class="a-field a-field--full"><label for="settings-line1">Street address / building</label><input class="a-input" id="settings-line1" name="addressLine1" type="text" value="' + esc(s.addressLine1) + '" placeholder="e.g. Al Wasl Road or Building 12, Suite 4">' + fieldError("addressLine1") + '</div>' +
            '<div class="a-field"><label for="settings-area">Area / district <span class="a-label-opt">Optional</span></label><input class="a-input" id="settings-area" name="addressArea" type="text" value="' + esc(s.addressArea) + '" placeholder="e.g. Jumeirah">' + fieldError("addressArea") + '<span class="a-hint">Used in phrases like “in Jumeirah, Dubai” and map labels.</span></div>' +
            '<div class="a-field"><label for="settings-city">City</label><input class="a-input" id="settings-city" name="addressCity" type="text" value="' + esc(s.addressCity) + '" placeholder="e.g. Dubai">' + fieldError("addressCity") + '</div>' +
            '<div class="a-field"><label for="settings-country">Country</label><input class="a-input" id="settings-country" name="addressCountry" type="text" value="' + esc(s.addressCountry) + '" placeholder="e.g. United Arab Emirates">' + fieldError("addressCountry") + '</div>' +
            '<div class="a-field"><label for="settings-maps">Google Maps link <span class="a-label-opt">Optional</span></label><input class="a-input" id="settings-maps" name="mapsUrl" type="url" value="' + esc(s.mapsUrl) + '" placeholder="https://maps.app.goo.gl/...">' + fieldError("mapsUrl") + '<span class="a-hint">Paste a Google Maps share link. Leave blank and the “Get directions” buttons will search using your address automatically.</span></div>' +
          '</div>' +
        '</section>' +

        '<section class="a-card">' +
          '<div class="a-card__head"><div><h3>Opening hours</h3><p>Shown on the website footer, contact page, mobile menu and in search listings.</p></div></div>' +
          '<div class="a-note">' + ICONS.info + '<div>Tick <strong>Closed</strong> for days you are shut. These are the clinic’s public opening hours — bookable appointment times are controlled separately by each doctor’s schedule under <a class="a-card__link" href="#/availability">Doctors &amp; availability</a>.</div></div>' +
          '<div class="a-settings-hours">' + dayRows + '</div>' +
        '</section>' +

        '<div class="a-settings-save">' +
          '<button type="submit" class="a-btn a-btn--primary a-btn--lg js-settings-save">Save clinic details</button>' +
          '<span class="a-settings-meta" id="settings-meta">' + esc(updatedText) + '</span>' +
        '</div>' +
        '<div class="a-note" style="margin-top:14px;margin-bottom:0">' + ICONS.info + '<div><strong>Tip:</strong> save, then open the website in a new tab to see your new phone number, address and hours straight away. You can come back and edit them at any time.</div></div>' +
      '</form>';
    $("#admin-main").html(html);
  }

  $("#admin-main").on("change", ".js-day-closed", function () {
    var $checkbox = $(this);
    var closed = $checkbox.is(":checked");
    var $row = $checkbox.closest(".a-hours-row");
    $row.toggleClass("is-off", closed);
    $row.find(".js-day-open, .js-day-close").prop("disabled", closed);
  });

  $("#admin-main").on("submit", "#settings-form", function (e) {
    e.preventDefault();
    var $form = $(this);
    var value = function (selector) { return $.trim(String($form.find(selector).val() || "")); };
    var hours = {};
    $form.find(".a-hours-row").each(function () {
      var $row = $(this);
      var key = String($row.data("day") || "");
      var closed = $row.find(".js-day-closed").is(":checked");
      hours[key] = {
        closed: closed,
        open: closed ? "" : String($row.find(".js-day-open").val() || ""),
        close: closed ? "" : String($row.find(".js-day-close").val() || "")
      };
    });
    var payload = {
      phone: value("#settings-phone"),
      whatsapp: value("#settings-whatsapp"),
      email: value("#settings-email"),
      inboxEmail: value("#settings-inbox"),
      addressLine1: value("#settings-line1"),
      addressArea: value("#settings-area"),
      addressCity: value("#settings-city"),
      addressCountry: value("#settings-country"),
      mapsUrl: value("#settings-maps"),
      emergencyPhone: value("#settings-emergency"),
      showDoctors: $form.find("#settings-show-doctors").is(":checked"),
      hours: hours
    };
    var $btn = $form.find(".js-settings-save");
    setBusy($btn, true, "Saving…");
    api("/settings", { method: "PUT", body: payload }).then(function (data) {
      setBusy($btn, false);
      showToast((data && data.message) || "Clinic details saved. The public website has been updated.");
      renderSettingsForm(data || {});
    }).catch(function (err) {
      setBusy($btn, false);
      showFormError($form, err);
      var $first = $form.find(".a-field-error.is-visible").first();
      if ($first.length) $first[0].scrollIntoView({ block: "center" });
      else if ($form.find(".a-form-error").length) $form.find(".a-form-error")[0].scrollIntoView({ block: "center" });
    });
  });

  /* ====================================================================== */
  /* HOME PAGE LAYOUT                                                       */
  /* ====================================================================== */
  function homeClone(value) { return JSON.parse(JSON.stringify(value)); }

  function homeLibraryMap() {
    var map = {};
    var library = (state.homeData && state.homeData.library) || [];
    library.forEach(function (item) { map[item.type] = item; });
    return map;
  }

  function homeSectionLabel(section) {
    var meta = homeLibraryMap()[section.type] || { label: section.type };
    var title = section && section.fields ? (section.fields.title || "") : "";
    if (section.type === "custom" && title) return meta.label + " — " + title;
    return meta.label;
  }

  function homeSchemaFor(type) {
    var schema = (state.homeData && state.homeData.schema) || {};
    return schema[type] || [];
  }

  function homeDefaultFields(type) {
    var fields = {};
    homeSchemaFor(type).forEach(function (field) { fields[field.key] = String(field.default || ""); });
    return fields;
  }

  function homeImagePreviewUrl(value) {
    var v = String(value || "").trim();
    if (!v) return "";
    if (/^https?:\/\//i.test(v) || v.charAt(0) === "/") return v;
    return "/" + v;
  }

  function renderHome() {
    var token = state.viewToken;
    api("/home").then(function (data) {
      if (token !== state.viewToken) return;
      state.homeData = data;
      state.homeSections = homeClone(data.sections || []);
      renderHomeView(data);
    }).catch(function (err) {
      if (token !== state.viewToken) return;
      $("#admin-main").html('<div class="a-empty">Could not load the home page layout.</div>');
      handleApiError(err);
    });
  }

  function renderHomeView(data) {
    var library = (data && data.library) || [];
    var libMap = {};
    library.forEach(function (item) { libMap[item.type] = item; });
    var sections = state.homeSections || [];
    var doctorsVisible = !(data && data.doctorsVisible === false);
    var hiddenNote = doctorsVisible ? "" : '<div class="a-note a-note--warn">' + ICONS.alert + '<div><strong>Doctors are hidden on the public website.</strong> Because “Show doctors on the website” is off in <a class="a-card__link" href="#/settings">Clinic settings</a>, the Meet the team section is skipped on the public home page. Your layout is preserved and it will appear again if you turn doctors back on.</div></div>';

    var rows = sections.map(function (s, i) {
      var meta = libMap[s.type] || { label: s.type, description: "" };
      var isCustom = s.type === "custom";
      var isHiddenTeam = s.type === "team" && !doctorsVisible;
      var description = meta.description || "";
      if (isCustom) {
        var customFields = s.fields || {};
        var preview = (customFields.text || "").replace(/\s+/g, " ").trim();
        if (preview.length > 90) preview = preview.slice(0, 90) + "…";
        description = "“" + (customFields.title || "Custom section") + "”" + (preview ? " — " + preview : "");
      }
      if (isHiddenTeam) description = "Hidden while doctors are turned off in Clinic settings.";
      var upDisabled = i === 0 ? " disabled" : "";
      var downDisabled = i === sections.length - 1 ? " disabled" : "";
      return '<div class="a-home-row" data-index="' + i + '">' +
        '<span class="a-home-num" aria-hidden="true">' + esc(String(i + 1).padStart(2, "0")) + '</span>' +
        '<div class="a-home-info"><strong>' + esc(meta.label) + (isCustom ? ' <span class="a-home-tag a-home-tag--custom">Custom</span>' : '') + (isHiddenTeam ? ' <span class="a-home-tag a-home-tag--hidden">Hidden</span>' : '') + '</strong><p>' + esc(description) + '</p></div>' +
        '<div class="a-home-actions">' +
          '<button type="button" class="a-btn a-btn--outline a-btn--xs js-home-up" data-index="' + i + '"' + upDisabled + ' aria-label="Move ' + esc(meta.label) + ' up" title="Move up">↑ Up</button>' +
          '<button type="button" class="a-btn a-btn--outline a-btn--xs js-home-down" data-index="' + i + '"' + downDisabled + ' aria-label="Move ' + esc(meta.label) + ' down" title="Move down">↓ Down</button>' +
          '<button type="button" class="a-btn a-btn--outline a-btn--xs js-home-edit" data-index="' + i + '" aria-label="Edit text and pictures for ' + esc(meta.label) + '">Edit content</button>' +
          '<button type="button" class="a-btn a-btn--danger-soft a-btn--xs js-home-remove" data-index="' + i + '" aria-label="Remove ' + esc(meta.label) + ' from the home page">Remove</button>' +
        '</div>' +
      '</div>';
    }).join("");

    var libraryHtml = library.map(function (item) {
      var count = sections.filter(function (s) { return s.type === item.type; }).length;
      var teamDisabled = item.type === "team" && !doctorsVisible;
      var addLabel = teamDisabled ? "Doctors hidden" : (item.custom ? "Add text section" : (count ? "Add another" : "Add"));
      return '<div class="a-library-card">' +
        '<div><strong>' + esc(item.label) + '</strong><p>' + esc(item.description) + '</p></div>' +
        '<button type="button" class="a-btn a-btn--outline a-btn--sm js-home-add" data-type="' + esc(item.type) + '"' + (teamDisabled ? " disabled" : "") + '>' + esc(addLabel) + '</button>' +
      '</div>';
    }).join("");

    var meta = (data && data.meta) || {};
    var updatedText = meta.updatedAt
      ? "Last saved " + fmtDateTime(meta.updatedAt) + (meta.updatedBy ? " by " + meta.updatedBy : "") + "."
      : "Using the default home page layout. Reorder, add or remove a section to start customising it.";

    var html =
      '<div class="a-page-intro"><div><h2>Home page sections</h2><p>Reorder, remove or add sections, or click <strong>Edit content</strong> to change the headings, text, buttons and pictures inside each one. Changes save and go live immediately — no code editing needed.</p></div><div class="a-page-intro__actions"><a class="a-btn a-btn--outline" href="/" target="_blank" rel="noopener">Open website ↗</a><button type="button" class="a-btn a-btn--outline js-home-reset">Reset to default</button></div></div>' +
      hiddenNote +
      '<section class="a-card">' +
        '<div class="a-card__head"><div><h3>Sections on the home page</h3><p>Shown from top to bottom in this order.</p></div></div>' +
        (rows ? '<div class="a-home-list">' + rows + '</div>' : '<div class="a-home-empty">No sections are shown on the home page right now. Add one from the library below.</div>') +
      '</section>' +
      '<section class="a-card">' +
        '<div class="a-card__head"><div><h3>Add a section</h3><p>New sections are added at the bottom — use “↑ Up” to move them where you want.</p></div></div>' +
        '<div class="a-library-grid">' + libraryHtml + '</div>' +
      '</section>' +
      '<div class="a-note" style="margin-top:16px;margin-bottom:0">' + ICONS.info + '<div><strong>How content works:</strong> use <strong>Edit content</strong> on any section to change its own text, buttons and pictures. Items that belong to other admin areas still come from there — service cards from <a class="a-card__link" href="#/services">Services</a>, doctor cards from <a class="a-card__link" href="#/availability">Doctors &amp; availability</a>, published stories from <a class="a-card__link" href="#/stories">Patient stories</a>. Use <strong>Text &amp; button section</strong> for a brand-new block of your own.</div></div>' +
      '<p class="a-settings-meta" style="margin-top:14px">' + esc(updatedText) + '</p>';
    $("#admin-main").html(html);
  }

  function saveHomeSections(nextSections, successMessage) {
    if (state.homeSaving) return;
    var previous = homeClone(state.homeSections);
    var scrollY = window.scrollY;
    state.homeSaving = true;
    state.homeSections = homeClone(nextSections);
    api("/home", { method: "PUT", body: { sections: state.homeSections } })
      .then(function (data) {
        state.homeSaving = false;
        state.homeData = data;
        state.homeSections = homeClone(data.sections || []);
        renderHomeView(data);
        window.scrollTo(0, scrollY);
        showToast(successMessage || data.message || "Home page layout saved.");
      })
      .catch(function (err) {
        state.homeSaving = false;
        state.homeSections = previous;
        if (state.homeData) renderHomeView(state.homeData);
        window.scrollTo(0, scrollY);
        handleApiError(err);
      });
  }

function renderHomeField(field, value) {
    var key = field.key;
    var id = "home-f-" + key;
    var required = field.required ? ' <span class="a-label-opt">Required</span>' : '';
    var label = '<label for="' + id + '">' + esc(field.label) + required + '</label>';
    var hint = field.hint ? '<span class="a-hint">' + esc(field.hint) + '</span>' : '';
    var full = (field.full || field.type === "textarea" || field.type === "title" || field.type === "image") ? " a-field--full" : "";
    var val = value == null ? "" : String(value);
    var attrs = 'id="' + id + '" data-home-field="' + esc(key) + '"' + (field.max ? ' maxlength="' + Number(field.max) + '"' : '');
    if (field.type === "textarea") {
      return '<div class="a-field' + full + '">' + label + '<textarea class="a-textarea" ' + attrs + ' rows="4" style="min-height:100px">' + esc(val) + '</textarea>' + hint + fieldError(key) + '</div>';
    }
    if (field.type === "select") {
      var opts = (field.options || []).map(function (o) {
        return '<option value="' + esc(o.value) + '"' + (String(val) === String(o.value) ? ' selected' : '') + '>' + esc(o.label) + '</option>';
      }).join("");
      return '<div class="a-field' + full + '">' + label + '<select class="a-select" ' + attrs + '>' + opts + '</select>' + hint + fieldError(key) + '</div>';
    }
    if (field.type === "image") {
      var src = homeImagePreviewUrl(val);
      return '<div class="a-field' + full + '">' + label + '<div class="a-home-image-edit"><img class="a-home-image-preview' + (src ? '' : ' is-empty') + '" data-preview="' + esc(key) + '" src="' + esc(src) + '" alt="">' +
        '<div class="a-home-image-controls"><input class="a-input" type="text" ' + attrs + ' value="' + esc(val) + '" list="home-images-list" placeholder="assets/img/photo.jpg or https://...">' +
        '<div class="a-home-upload-row"><label class="a-btn a-btn--outline a-btn--xs a-home-upload-btn">Upload image<input type="file" class="js-home-upload" data-upload-for="' + esc(key) + '" accept="image/jpeg,image/png,image/webp,image/gif"></label><span class="a-home-upload-status" data-upload-status="' + esc(key) + '" role="status"></span></div>' +
        '</div></div>' + hint + '<span class="a-hint">Upload a JPG, PNG, WebP or GIF up to 5 MB, or type an existing path/URL. Existing site images are suggested as you type.</span>' + fieldError(key) + '</div>';
    }
    var ph = field.placeholder ? ' placeholder="' + esc(field.placeholder) + '"' : '';
    return '<div class="a-field' + full + '">' + label + '<input class="a-input" type="text" ' + attrs + ph + ' value="' + esc(val) + '">' + hint + fieldError(key) + '</div>';
  }

  function openHomeContentModal(section, index) {
    var isNew = index < 0 || !section;
    var type = section.type;
    var fieldsSchema = homeSchemaFor(type);
    if (!fieldsSchema.length) { showToast("Content fields are not available yet. Refresh and try again.", "error"); return; }
    var lib = homeLibraryMap()[type] || { label: type, note: "" };
    var values = section.fields || homeDefaultFields(type);
    var groupsHtml = "";
    var currentGroup = null;
    fieldsSchema.forEach(function (field) {
      if (field.group !== currentGroup) {
        if (currentGroup !== null) groupsHtml += '</div></fieldset>';
        currentGroup = field.group || "Content";
        groupsHtml += '<fieldset class="a-fieldset a-home-fieldset"><legend>' + esc(currentGroup) + '</legend><div class="a-form-grid">';
      }
      groupsHtml += renderHomeField(field, values[field.key]);
    });
    if (currentGroup !== null) groupsHtml += '</div></fieldset>';
    var datalist = '<datalist id="home-images-list">' + HOME_IMAGES.map(function (img) { return '<option value="' + esc(img) + '"></option>'; }).join("") + '</datalist>';
    var note = lib.note ? '<div class="a-note">' + ICONS.info + '<div>' + esc(lib.note) + '</div></div>' : '';
    var content = '<form id="home-content-form" novalidate><div class="a-form-error" role="alert"></div>' + note +
      '<div class="a-home-content-fields">' + groupsHtml + '</div>' + datalist +
      '<div class="a-modal__foot"><button type="button" class="a-btn a-btn--ghost" data-modal-close>Cancel</button><button type="submit" class="a-btn a-btn--primary">' + (isNew ? "Add section" : "Save content") + '</button></div></form>';
    openModal({
      title: isNew ? "Add " + lib.label : "Edit " + lib.label,
      content: content, size: "lg",
      onOpen: function ($root) {
        var $form = $root.find("#home-content-form");
        $form.on("input", 'input[data-home-field]', function () {
          var key = String($(this).attr("data-home-field") || "");
          var $preview = $form.find('[data-preview="' + key + '"]');
          if ($preview.length) {
            var src = homeImagePreviewUrl(String($(this).val() || ""));
            $preview.attr("src", src).toggleClass("is-empty", !src);
          }
        });
        $form.on("change", ".js-home-upload", function () {
          var inputEl = this;
          var file = inputEl.files && inputEl.files[0];
          if (!file) return;
          var $input = $(inputEl);
          var key = String($input.data("upload-for") || "");
          var $status = $form.find('[data-upload-status="' + key + '"]');
          var $path = $form.find('[data-home-field="' + key + '"]');
          var $preview = $form.find('[data-preview="' + key + '"]');
          $status.text("Uploading…");
          var fd = new FormData();
          fd.append("image", file);
          fetch("/api/admin/upload", {
            method: "POST", credentials: "same-origin",
            headers: { Accept: "application/json", "X-CSRF-Token": state.csrfToken },
            body: fd
          }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) { return { res: res, data: data }; });
          }).then(function (result) {
            if (result.res.status === 401) { showLogin("Your session expired. Please sign in again."); return; }
            if (!result.res.ok) throw new Error((result.data && result.data.error) || "The image could not be uploaded.");
            var url = String((result.data && result.data.url) || "");
            if (!url) throw new Error("The upload did not return an image path.");
            $path.val(url);
            var src = homeImagePreviewUrl(url);
            $preview.attr("src", src).toggleClass("is-empty", !src);
            $status.text("Uploaded ✓");
            showToast("Image uploaded. Save the section to publish it.");
          }).catch(function (err) {
            $status.text("");
            showToast((err && err.message) || "The image could not be uploaded.", "error");
          }).then(function () { try { $input.val(""); } catch (e) {} });
        });
        $form.on("submit", function (e) {
          e.preventDefault();
          var nextFields = {};
          fieldsSchema.forEach(function (field) {
            var el = $form.find('[data-home-field="' + field.key + '"]');
            nextFields[field.key] = $.trim(String(el.val() || ""));
          });
          for (var i = 0; i < fieldsSchema.length; i++) {
            var field = fieldsSchema[i];
            if (field.required && nextFields[field.key] === "") {
              var errFields = {};
              errFields[field.key] = field.label + " is required.";
              showFormError($form, { message: field.label + " is required.", fields: errFields });
              var $fieldInput = $form.find('[data-home-field="' + field.key + '"]');
              if ($fieldInput.length) $fieldInput.trigger("focus");
              return;
            }
          }
          var item = homeClone(section);
          item.type = type;
          if (!item.id) item.id = type + "-" + Math.random().toString(36).slice(2, 8);
          item.fields = nextFields;
          var next = homeClone(state.homeSections);
          if (isNew) next.push(item); else next[index] = item;
          var $btn = $form.find('button[type="submit"]');
          setBusy($btn, true, "Saving…");
          api("/home", { method: "PUT", body: { sections: next } }).then(function (data) {
            closeModal(true);
            state.homeData = data;
            state.homeSections = homeClone(data.sections || []);
            renderHomeView(data);
            showToast(isNew ? "Section added to the home page." : "Section content updated.");
          }).catch(function (err) {
            setBusy($btn, false);
            showFormError($form, err);
          });
        });
      }
    });
  }

  $("#admin-main").on("click", ".js-home-up", function () {
    var index = Number($(this).data("index"));
    if (!(index > 0) || state.homeSaving) return;
    var next = homeClone(state.homeSections);
    var swap = next[index - 1]; next[index - 1] = next[index]; next[index] = swap;
    saveHomeSections(next, "Section moved up.");
  });

  $("#admin-main").on("click", ".js-home-down", function () {
    var index = Number($(this).data("index"));
    if (!(index >= 0) || index >= state.homeSections.length - 1 || state.homeSaving) return;
    var next = homeClone(state.homeSections);
    var swap = next[index + 1]; next[index + 1] = next[index]; next[index] = swap;
    saveHomeSections(next, "Section moved down.");
  });

  $("#admin-main").on("click", ".js-home-remove", function () {
    var index = Number($(this).data("index"));
    var section = state.homeSections[index];
    if (!section || state.homeSaving) return;
    var name = homeSectionLabel(section);
    confirmDialog({
      title: "Remove section?",
      message: 'Remove "' + name + '" from the home page? You can add it back from the section library at any time.',
      confirmLabel: "Remove section", danger: true
    }).then(function (yes) {
      if (!yes) return;
      var next = homeClone(state.homeSections);
      next.splice(index, 1);
      saveHomeSections(next, "Section removed from the home page.");
    });
  });

  $("#admin-main").on("click", ".js-home-add", function () {
    if (state.homeSaving) return;
    var type = String($(this).data("type") || "");
    if (type === "custom") {
      openHomeContentModal({ id: "custom-" + Math.random().toString(36).slice(2, 8), type: "custom", fields: homeDefaultFields("custom") }, -1);
      return;
    }
    var library = (state.homeData && state.homeData.library) || [];
    if (!library.some(function (item) { return item.type === type; })) return;
    var next = homeClone(state.homeSections);
    next.push({ id: type + "-" + Math.random().toString(36).slice(2, 8), type: type, fields: homeDefaultFields(type) });
    saveHomeSections(next, "Section added to the bottom of the home page.");
  });

  $("#admin-main").on("click", ".js-home-edit", function () {
    var index = Number($(this).data("index"));
    var section = state.homeSections[index];
    if (section) openHomeContentModal(section, index);
  });

  $("#admin-main").on("click", ".js-home-reset", function () {
    if (state.homeSaving || !state.homeData) return;
    confirmDialog({
      title: "Reset home page?",
      message: "This restores the original nine sections in their default order and removes any custom text sections. You can then rearrange or add sections again.",
      confirmLabel: "Reset home page", danger: true
    }).then(function (yes) {
      if (!yes) return;
      saveHomeSections(homeClone(state.homeData.defaultSections || []), "Home page reset to the default layout.");
    });
  });

  /* ---------------------------------------------------------------------- */
  /* Renderers + boot                                                       */
  /* ---------------------------------------------------------------------- */
  var VIEW_RENDERERS = {
    dashboard: renderDashboard,
    appointments: renderAppointments,
    settings: renderSettings,
    home: renderHome,
    availability: renderAvailability,
    services: renderServices,
    journal: renderJournal,
    stories: renderStories,
    messages: renderMessages,
    analytics: renderAnalytics,
    notifications: renderNotifications
  };

  boot();
})(jQuery);
