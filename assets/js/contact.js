/* ==========================================================================
   Caring Doc — contact form (validated POST to /api/contact)
   ========================================================================== */
(function ($) {
  "use strict";

  var $form = $("#contact-form");
  if (!$form.length) return;

  var $submit = $form.find(".js-contact-submit");
  var $status = $form.find(".js-contact-status");
  var $success = $("#contact-success");
  var $card = $("#contact-card");
  var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var prefersReducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var attempted = false;
  var submitting = false;
  var turnstileToken = "";
  var turnstile = { reset: function () {} };
  var submitLabel = $submit.html();

  function clinicPhone() {
    var meta = document.querySelector('meta[name="clinic-phone"]');
    return (meta && meta.getAttribute("content")) || "+971 4 555 0142";
  }

  /* ---------- Prefill subject from ?subject=billing ---------- */
  try {
    var params = new URLSearchParams(window.location.search);
    var subject = params.get("subject");
    if (subject && $form.find('[name="subject"] option[value="' + subject + '"]').length) {
      $form.find('[name="subject"]').val(subject);
    }
  } catch (err) { /* ignore */ }

  /* ---------- Security setup: signed token + Turnstile ---------- */
  function refreshFormToken() {
    if (!window.CDSecurity) return $.Deferred().resolve("").promise();
    return window.CDSecurity.getFormToken("contact").then(function (token) {
      $form.find('[name="formToken"]').val(token || "");
      return token || "";
    }).catch(function () {
      $form.find('[name="formToken"]').val("");
      return "";
    });
  }
  refreshFormToken();

  if (window.CDSecurity && CDSecurity.mountTurnstile) {
    CDSecurity.mountTurnstile(document.getElementById("contact-turnstile"), "contact", function (token) {
      turnstileToken = token || "";
    }).then(function (widget) {
      turnstile = widget;
      // If Turnstile is configured but the signed token request failed at load, retry once.
      if (widget.configured && !$form.find('[name="formToken"]').val()) refreshFormToken();
    });
  }

  /* ---------- Errors ---------- */
  function fieldEl(name) { return $form.find('[name="' + name + '"]'); }
  function setError(name, message) {
    var $error = $form.find('.field-error[data-error-for="' + name + '"]');
    if (!fieldEl(name).length) return false;
    fieldEl(name).attr("aria-invalid", "true");
    if ($error.length) $error.text(message).addClass("is-visible");
    return false;
  }
  function clearError(name) {
    fieldEl(name).removeAttr("aria-invalid");
    $form.find('.field-error[data-error-for="' + name + '"]').removeClass("is-visible").text("");
  }
  function showStatus(message) {
    $status.text(message).addClass("is-visible");
    try { $status[0].focus({ preventScroll: true }); } catch (err) { $status.trigger("focus"); }
  }
  function hideStatus() {
    $status.removeClass("is-visible").text("");
  }

  function validateField(name) {
    var raw = fieldEl(name).val();
    var value = $.trim(String(raw == null ? "" : raw));
    switch (name) {
      case "name":
        if (value.length < 2) return setError(name, "Please enter your full name.");
        break;
      case "email":
        if (!emailPattern.test(value)) return setError(name, "Please enter a valid email address.");
        break;
      case "phone": {
        var digits = value.replace(/\D/g, "");
        if (value && (digits.length < 7 || !/^[+()\-\s\d.]{7,30}$/.test(value))) return setError(name, "Please enter a valid phone number, or leave it blank.");
        break;
      }
      case "subject":
        if (!value) return setError(name, "Please choose a subject.");
        break;
      case "message":
        if (value.length < 10) return setError(name, "Please add a little more detail (at least 10 characters).");
        if (value.length > 3000) return setError(name, "Please keep your message under 3000 characters.");
        break;
      case "consent":
        if (!fieldEl("consent").is(":checked")) return setError(name, "Please confirm that we may contact you about your message.");
        break;
    }
    clearError(name);
    return true;
  }

  var fields = ["name", "email", "phone", "subject", "message", "consent"];
  $form.on("input change", "input, select, textarea", function () {
    if (!attempted) return;
    validateField($(this).attr("name"));
  });

  function restoreSubmit() {
    submitting = false;
    $submit.prop("disabled", false).removeAttr("aria-busy").html(submitLabel);
  }

  function applyServerErrors(data) {
    var fieldsMap = (data && data.fields) || {};
    var firstInvalid = null;
    Object.keys(fieldsMap).forEach(function (key) {
      if (key === "_form" || key === "turnstileToken" || key === "formToken") return;
      if (fieldEl(key).length) {
        setError(key, fieldsMap[key]);
        if (!firstInvalid) firstInvalid = fieldEl(key).first();
      }
    });
    if (firstInvalid) {
      try { firstInvalid[0].focus({ preventScroll: true }); } catch (err) { firstInvalid.trigger("focus"); }
    }
    if (data && data.error) showStatus(data.error);
  }

  function showSuccess(data, preferredMethod) {
    var name = $.trim(String(fieldEl("name").val()));
    $success.find(".js-success-name").text(name.split(/\s+/)[0] || "");
    $success.find(".js-success-method").text(String(preferredMethod || "email").toLowerCase());
    $success.find(".js-success-ref").text(data.reference || "");
    $form.slideUp(320, function () {
      $form.attr("hidden", true);
      $success.addClass("is-visible");
      if ($card.length) {
        $("html, body").stop(true).animate({ scrollTop: Math.max(0, $card.offset().top - 110) }, prefersReducedMotion ? 0 : 420);
      }
      $success.find("h3").attr("tabindex", "-1").trigger("focus");
    });
    if (window.CDConsent && window.CDConsent.track) window.CDConsent.track("contact_submitted", { source: "contact" });
  }

  /* ---------- Submit ---------- */
  $form.on("submit", function (e) {
    e.preventDefault();
    if (submitting) return;
    attempted = true;
    hideStatus();

    var firstInvalid = null;
    fields.forEach(function (name) {
      if (!validateField(name) && !firstInvalid) firstInvalid = fieldEl(name).first();
    });
    if (firstInvalid) {
      try { firstInvalid[0].focus({ preventScroll: true }); } catch (err) { firstInvalid.trigger("focus"); }
      return;
    }

    submitting = true;
    $submit.prop("disabled", true).attr("aria-busy", "true").html('<span class="spinner" aria-hidden="true"></span><span>Sending…</span>');

    var preferredLabel = $form.find('[name="contactMethod"] option:selected').text();
    var payload = {
      name: $.trim(String(fieldEl("name").val())),
      email: $.trim(String(fieldEl("email").val())),
      phone: $.trim(String(fieldEl("phone").val() || "")),
      contactMethod: fieldEl("contactMethod").val(),
      subject: fieldEl("subject").val(),
      message: $.trim(String(fieldEl("message").val())),
      consent: fieldEl("consent").is(":checked"),
      website: String(fieldEl("website").val() || ""),
      formToken: String(fieldEl("formToken").val() || ""),
      turnstileToken: turnstileToken
    };

    function send() {
      return fetch("/api/contact", {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify(payload)
      }).then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) { return { res: res, data: data }; });
      });
    }

    var succeeded = false;
    (payload.formToken ? $.Deferred().resolve().promise() : refreshFormToken().then(function (token) { payload.formToken = token; }))
      .then(send)
      .then(function (result) {
        var res = result.res;
        var data = result.data || {};
        if (res.ok) {
          succeeded = true;
          showSuccess(data, preferredLabel);
          return;
        }
        applyServerErrors(data);
        if (data.code === "FORM_TOKEN_EXPIRED" || data.code === "FORM_TOKEN_INVALID" || data.code === "FORM_TOO_FAST") {
          refreshFormToken();
        }
        if (data.code && data.code.indexOf("TURNSTILE") === 0 && turnstile && turnstile.reset) {
          turnstile.reset();
          turnstileToken = "";
        }
        if (res.status === 429) {
          showStatus(data.error || "Too many messages have been sent. Please wait a little while or call our care team.");
        }
      })
      .catch(function () {
        showStatus("We couldn't reach the server. Please check your connection and try again, or call us on " + clinicPhone() + ".");
      })
      .then(function () {
        // After a successful submission the form is replaced by the success panel.
        if (!succeeded) restoreSubmit();
      });
  });
})(jQuery);
