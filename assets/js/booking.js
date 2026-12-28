/* ==========================================================================
   Caring Doc — live booking flow
   Step 1: choose service, visit type, doctor, patient type
   Step 2: pick a real available day + time, enter contact details
   Step 3: review, consent, confirm via POST /api/bookings
   ========================================================================== */
(function ($) {
  "use strict";

  var $form = $("#booking-form");
  if (!$form.length) return;

  var $card = $("#booking-card");
  var $success = $("#booking-success");
  var $submit = $form.find(".js-booking-submit");
  var submitLabel = $submit.html();
  var prefersReducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var WINDOW = $(window);

  var $service = $("#b-service");
  var $doctor = $("#b-doctor");
  var $visitType = $form.find('[name="visitType"]');
  var $patientType = $form.find('[name="patientType"]');
  var $dayStrip = $form.find(".js-day-strip");
  var $slotArea = $form.find(".js-slot-area");
  var $availabilityHint = $form.find(".js-availability-hint");
  var $slotStatus = $form.find(".js-slot-status");
  var $step1Status = $form.find(".js-step1-status");
  var $bookingStatus = $form.find(".js-booking-status");
  var $doctorHint = $("#b-doctor-hint");
  var $notes = $("#b-notes");
  var $contactMethod = $("#b-contact-method");

  var doctorsVisibilityMeta = document.querySelector('meta[name="clinic-doctors-visible"]');
  var doctorsHiddenByClinic = Boolean(doctorsVisibilityMeta && doctorsVisibilityMeta.getAttribute("content") === "0");

  var state = {
    step: 1,
    doctors: [],
    doctorsHidden: doctorsHiddenByClinic,
    clinicFallback: false,
    doctorsKey: "",
    doctorsRequestId: 0,
    availability: null,
    availabilityKey: "",
    availabilityRequestId: 0,
    availabilityLoading: false,
    selectedDate: null,
    selectedSlot: null,
    formToken: "",
    turnstileToken: "",
    turnstile: { configured: false, reset: function () {} },
    turnstileMounted: false,
    turnstileReady: null,
    submitting: false
  };

  var stepLabels = { 1: "Your care", 2: "Date & details", 3: "Review & confirm" };
  var emptyLabels = {
    service: "Not selected yet", doctor: "Not selected yet", visitType: "Not selected yet",
    patientType: "Not selected yet", date: "Not selected yet", time: "Not selected yet",
    contactMethod: "Not selected yet", name: "Not provided yet", email: "Not provided yet", phone: "Not provided yet"
  };
  var modeLabels = { in_clinic: "In-clinic", telehealth: "Telehealth" };
  var patientLabels = { new: "New patient", existing: "Existing patient" };

  /* ---------------------------------------------------------------------- */
  /* Small helpers                                                          */
  /* ---------------------------------------------------------------------- */
  function clinicPhone() {
    var meta = document.querySelector('meta[name="clinic-phone"]');
    return (meta && meta.getAttribute("content")) || "+971 4 555 0142";
  }
  function applyDoctorVisibility() {
    if (!state.doctorsHidden) return;
    $(".js-doctor-field, .js-success-with-doctor").hide();
    $('[data-summary="doctor"], [data-success="doctor"]').each(function () {
      var $row = $(this).closest(".review-row, .summary-item");
      if ($row.length) $row.hide();
    });
  }
  function trimValue(selector) {
    var $el = $form.find(selector);
    return $.trim(String($el.val() == null ? "" : $el.val()));
  }
  function formatTime12(hhmm) {
    var m = /^(\d{2}):(\d{2})$/.exec(String(hhmm || ""));
    if (!m) return hhmm || "";
    var h = Number(m[1]);
    var mins = m[2];
    var suffix = h >= 12 ? "PM" : "AM";
    var h12 = h % 12 === 0 ? 12 : h % 12;
    return h12 + ":" + mins + " " + suffix;
  }
  function formatDateLong(dateStr) {
    try {
      return new Date(dateStr + "T12:00:00Z").toLocaleDateString("en-GB", {
        timeZone: "UTC", weekday: "short", day: "numeric", month: "short", year: "numeric"
      });
    } catch (err) { return dateStr; }
  }
  function normalizePhone(value) {
    return String(value || "").replace(/\D/g, "").length >= 7 && /^[+()\-\s\d.]{7,30}$/.test(value);
  }
  function emailValid(value) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value); }
  function clearError(name) {
    $form.find('[name="' + name + '"]').removeAttr("aria-invalid");
    $form.find('[data-error-for="' + name + '"]').removeClass("is-visible").text("");
    $form.find('.choice-grid[data-choice-for="' + name + '"]').removeClass("has-error");
  }
  function setError(name, message) {
    clearError(name);
    $form.find('[name="' + name + '"]').attr("aria-invalid", "true");
    $form.find('.choice-grid[data-choice-for="' + name + '"]').addClass("has-error");
    $form.find('[data-error-for="' + name + '"]').text(message).addClass("is-visible");
    return false;
  }
  function clearStepErrors(step) {
    $form.find('.booking-step[data-step="' + step + '"]').find("[data-error-for]").each(function () {
      clearError($(this).attr("data-error-for"));
    });
  }
  function focusEl($el) {
    if (!$el || !$el.length) return;
    try { $el[0].focus({ preventScroll: true }); } catch (err) { $el.trigger("focus"); }
  }
  function setStatus($el, message) {
    $el.text(message || "").toggleClass("is-visible", Boolean(message));
  }
  function clearStatuses() {
    setStatus($step1Status, "");
    setStatus($slotStatus, "");
    setStatus($bookingStatus, "");
    $form.find(".js-slot-area .slot-state--error").remove();
  }
  function resetSubmit() {
    state.submitting = false;
    $submit.prop("disabled", false).removeAttr("aria-busy").html(submitLabel);
  }

  /* ---------------------------------------------------------------------- */
  /* Summary                                                                */
  /* ---------------------------------------------------------------------- */
  function getServiceValue() { return String($service.val() || ""); }
  function getVisitType() { return $visitType.filter(":checked").val() || "in_clinic"; }
  function getDoctorValue() { return String($doctor.val() || (state.clinicFallback ? "clinic" : "first")); }
  function getPatientType() { return $patientType.filter(":checked").val() || "new"; }
  function getSelectedDoctor() {
    var val = getDoctorValue();
    if (val === "first" || val === "clinic") return null;
    for (var i = 0; i < state.doctors.length; i += 1) {
      if (String(state.doctors[i].id) === val) return state.doctors[i];
    }
    return null;
  }
  function slotStillValid() {
    return Boolean(state.selectedSlot && state.availabilityKey && state.availabilityKey === currentKey());
  }
  function currentKey() {
    return [getServiceValue(), getVisitType(), getDoctorValue()].join("|");
  }

  function updateSummary() {
    var serviceTitle = getServiceValue() ? $.trim($service.find("option:selected").text()) : "";
    var doctorName = "";
    if (state.doctorsHidden) doctorName = "Clinic team";
    else if (slotStillValid()) doctorName = state.selectedSlot.doctorName;
    else if (getSelectedDoctor()) doctorName = getSelectedDoctor().name;
    else if (getServiceValue() && state.clinicFallback) doctorName = "Clinic will assign a doctor";
    else if (getServiceValue() && state.doctors.length) doctorName = "Any available doctor";

    var values = {
      service: serviceTitle,
      visitType: getServiceValue() ? (modeLabels[getVisitType()] || "") : "",
      doctor: doctorName,
      date: slotStillValid() ? formatDateLong(state.selectedDate) : "",
      time: slotStillValid() ? formatTime12(state.selectedSlot.start) + " – " + formatTime12(state.selectedSlot.end) : "",
      patientType: getServiceValue() ? (patientLabels[getPatientType()] || "") : "",
      contactMethod: getServiceValue() ? $.trim($contactMethod.find("option:selected").text()) : "",
      name: trimValue('[name="name"]'),
      email: trimValue('[name="email"]'),
      phone: trimValue('[name="phone"]')
    };

    Object.keys(values).forEach(function (key) {
      var has = Boolean(values[key]);
      var text = has ? values[key] : emptyLabels[key];
      $('[data-summary="' + key + '"]').each(function () {
        $(this).text(text).toggleClass("is-empty", !has);
      });
    });
  }

  /* ---------------------------------------------------------------------- */
  /* Security: signed form token + Turnstile                                */
  /* ---------------------------------------------------------------------- */
  function refreshFormToken() {
    if (!window.CDSecurity) return Promise.resolve("");
    return window.CDSecurity.getFormToken("booking").then(function (token) {
      state.formToken = token || "";
      $form.find('[name="formToken"]').val(state.formToken);
      return state.formToken;
    }).catch(function () {
      state.formToken = "";
      $form.find('[name="formToken"]').val("");
      return "";
    });
  }

  function prepareTurnstile(reset) {
    if (!window.CDSecurity || !CDSecurity.mountTurnstile) {
      state.turnstile = { configured: false, reset: function () {} };
      return Promise.resolve();
    }
    if (state.turnstileReady) {
      if (reset && state.turnstile.reset) {
        state.turnstile.reset();
        state.turnstileToken = "";
      }
      return state.turnstileReady;
    }
    state.turnstileReady = CDSecurity.mountTurnstile(document.getElementById("booking-turnstile"), "booking", function (token) {
      state.turnstileToken = token || "";
    }).then(function (widget) {
      state.turnstile = widget;
      state.turnstileMounted = true;
      return widget;
    });
    return state.turnstileReady;
  }

  /* ---------------------------------------------------------------------- */
  /* Doctors for the chosen service + visit type                            */
  /* ---------------------------------------------------------------------- */
  function setDoctorOptions(doctors, disabled, placeholder) {
    $doctor.empty();
    if (disabled) {
      $doctor.append($("<option>", { value: "", text: placeholder || "Choose a service first" }));
      $doctor.prop("disabled", true);
      return;
    }
    $doctor.prop("disabled", false);
    if (!doctors.length) {
      $doctor.append($("<option>", { value: "clinic", text: "Clinic will assign a doctor" }));
      return;
    }
    $doctor.append($("<option>", { value: "first", text: "Any available doctor (no preference)" }));
    doctors.forEach(function (d) {
      $doctor.append($("<option>", { value: String(d.id), text: d.name + (d.focus ? " — " + d.focus : "") }));
    });
  }

  function loadDoctorsForService(options) {
    var opts = options || {};
    var service = getServiceValue();
    var mode = getVisitType();
    var requestId = ++state.doctorsRequestId;

    if (!service) {
      state.doctors = [];
      state.clinicFallback = false;
      state.doctorsKey = "";
      setDoctorOptions([], true, "Choose a service first");
      $doctorHint.text(state.doctorsHidden ? "" : "Choose a service above to see which doctors are available.");
      updateSummary();
      return Promise.resolve();
    }

    $doctor.prop("disabled", true);
    setStatus($step1Status, "");
    var url = "/api/doctors?service=" + encodeURIComponent(service) + "&mode=" + encodeURIComponent(mode);

    if (state.doctorsHidden) {
      // Doctors are hidden publicly: never request or render doctor names; ask the API for mode availability only.
      return fetch(url, { headers: { Accept: "application/json" } })
        .then(function (res) { return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, data: data }; }); })
        .then(function (result) {
          if (requestId !== state.doctorsRequestId) return;
          var info = (result.ok && result.data) || {};
          var modes = info.availableModes || {};
          var targetMode = mode;
          var hasTeam = Boolean(modes[mode]);
          if (!hasTeam) {
            var otherMode = mode === "in_clinic" ? "telehealth" : "in_clinic";
            if (modes[otherMode]) {
              targetMode = otherMode;
              hasTeam = true;
              $visitType.filter('[value="' + otherMode + '"]').prop("checked", true);
            }
          }
          state.doctors = hasTeam ? [{ id: 0, name: "Clinic team" }] : [];
          state.clinicFallback = !hasTeam;
          state.doctorsKey = currentKey();
          state.availability = null;
          state.availabilityKey = "";
          state.selectedSlot = null;
          $doctor.prop("disabled", false).empty().append($("<option>", { value: hasTeam ? "first" : "clinic" }));
          $doctor.val(hasTeam ? "first" : "clinic");
          $doctorHint.text("");
          setStatus($step1Status, "");
          updateSummary();
        })
        .catch(function () {
          if (requestId !== state.doctorsRequestId) return;
          state.doctors = [];
          state.clinicFallback = false;
          $doctor.prop("disabled", true);
          $doctorHint.text("");
          setStatus($step1Status, "We couldn't load availability for this service. Please check your connection and try again.");
          updateSummary();
        });
    }

    return fetch(url, { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, data: data }; }); })
      .then(function (result) {
        if (requestId !== state.doctorsRequestId) return null;
        var doctors = (result.ok && result.data && result.data.doctors) || [];
        if (doctors.length) return { doctors: doctors, autoLabel: opts.autoLabel || "", clinicFallback: false };

        // If no doctor offers the selected visit type, check whether the other mode is available.
        var otherMode = mode === "in_clinic" ? "telehealth" : "in_clinic";
        return fetch("/api/doctors?service=" + encodeURIComponent(service) + "&mode=" + otherMode, { headers: { Accept: "application/json" } })
          .then(function (res) { return res.json().catch(function () { return {}; }); })
          .then(function (data) {
            if (requestId !== state.doctorsRequestId) return null;
            var other = (data && data.doctors) || [];
            if (other.length) {
              $visitType.filter('[value="' + otherMode + '"]').prop("checked", true);
              state.availability = null;
              state.availabilityKey = "";
              state.selectedSlot = null;
              return {
                doctors: other,
                clinicFallback: false,
                autoLabel: otherMode === "telehealth"
                  ? "This service is available by telehealth only, so we've selected Telehealth for you."
                  : "This service is available in-clinic only, so we've selected In-clinic for you."
              };
            }
            // No doctor is assigned for this service yet: keep it bookable via the clinic diary.
            return { doctors: [], autoLabel: "", clinicFallback: true };
          });
      })
      .then(function (result) {
        if (!result || requestId !== state.doctorsRequestId) return;
        state.doctors = result.doctors || [];
        state.clinicFallback = Boolean(result.clinicFallback);
        state.doctorsKey = currentKey();
        state.availability = null;
        state.availabilityKey = "";
        state.selectedSlot = null;
        if (!state.doctors.length && !state.clinicFallback) {
          setDoctorOptions([], true, "No doctors available");
          $doctorHint.text("No doctors are currently listed for this service.");
          setStatus($step1Status, "No doctors are currently available for this service. Please contact our care team on " + clinicPhone() + " and we'll help you find the right care.");
        } else if (state.clinicFallback) {
          setDoctorOptions([], false);
          $doctor.val("clinic");
          $doctorHint.text("No doctor is listed for this service yet — our clinic team will assign a doctor for your appointment.");
        } else {
          var previous = opts.previousDoctorId && state.doctors.some(function (d) { return String(d.id) === String(opts.previousDoctorId); }) ? String(opts.previousDoctorId) : "first";
          setDoctorOptions(state.doctors, false);
          $doctor.val(previous);
          $doctorHint.text(result.autoLabel || (previous === "first"
            ? "You don't need to choose a specific doctor — we'll assign any available doctor for your chosen service."
            : "You'll see " + getSelectedDoctor().name + " if they have a time that suits you."));
        }
        updateSummary();
      })
      .catch(function () {
        if (requestId !== state.doctorsRequestId) return;
        state.doctors = [];
        state.clinicFallback = false;
        setDoctorOptions([], true, "Could not load doctors");
        $doctorHint.text("We couldn't load doctors for this service.");
        setStatus($step1Status, "We couldn't load doctor availability. Please check your connection and try again.");
        updateSummary();
      });
  }

  /* ---------------------------------------------------------------------- */
  /* Availability: days + slots                                             */
  /* ---------------------------------------------------------------------- */
  function renderSlotLoading() {
    $slotArea.empty().append(
      $('<div class="slot-loading"></div>').append('<span class="spinner" aria-hidden="true"></span>').append($("<span></span>").text("Checking the diary…"))
    );
  }

  function renderDayStrip() {
    $dayStrip.empty();
    var data = state.availability;
    if (!data || !data.days) return;
    data.days.forEach(function (day) {
      var count = day.slots ? day.slots.length : 0;
      var $btn = $("<button>", {
        type: "button",
        class: "day-card" + (day.date === state.selectedDate ? " is-selected" : ""),
        "data-date": day.date,
        "aria-pressed": day.date === state.selectedDate ? "true" : "false",
        "aria-label": day.weekday + " " + day.dayNum + " " + day.month + (count ? ", " + count + (count === 1 ? " time available" : " times available") : ", fully booked")
      });
      if (!count) $btn.prop("disabled", true);
      $btn.append($('<span class="day-card__weekday"></span>').text(day.weekdayShort));
      $btn.append($('<span class="day-card__num"></span>').text(day.dayNum));
      $btn.append($('<span class="day-card__month"></span>').text(day.month));
      $btn.append($('<span class="day-card__count"></span>').text(count ? count + (count === 1 ? " time" : " times") : "Full"));
      $dayStrip.append($btn);
    });
  }

  function renderSlotsForDate() {
    $slotArea.empty();
    var data = state.availability;
    if (!data) return;
    var day = null;
    (data.days || []).forEach(function (d) { if (d.date === state.selectedDate) day = d; });
    if (!day) {
      $slotArea.append(
        $('<div class="slot-state"></div>')
          .append('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>')
          .append('<div><strong>No openings in the next 14 days.</strong>Try another doctor or visit type, or call our care team on ' + clinicPhone() + ' and we\'ll help you find a time.</div>')
      );
      return;
    }
    if (!day.slots.length) {
      $slotArea.append(
        $('<div class="slot-state"></div>')
          .append('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>')
          .append('<div><strong>No times left on this day.</strong>Please choose another day above, or call our care team and we\'ll help.</div>')
      );
      return;
    }
    var grid = $('<div class="slot-grid"></div>');
    day.slots.forEach(function (slot) {
      var selected = state.selectedSlot && state.selectedSlot.date === day.date && state.selectedSlot.start === slot.start && state.selectedSlot.doctorId === slot.doctorId;
      var clinicSlot = Number(slot.doctorId) === 0;
      var doctorText = state.doctorsHidden ? "Available" : (clinicSlot ? "Clinic will assign a doctor" : slot.doctorName);
      var label = formatTime12(slot.start) + " to " + formatTime12(slot.end) + (state.doctorsHidden ? "" : " with " + (clinicSlot ? "a doctor assigned by the clinic" : slot.doctorName));
      var $btn = $("<button>", {
        type: "button",
        class: "slot-btn" + (selected ? " is-selected" : ""),
        "data-start": slot.start,
        "data-doctor-id": String(slot.doctorId),
        "aria-pressed": selected ? "true" : "false",
        "aria-label": label
      });
      $btn.append($("<strong></strong>").text(formatTime12(slot.start)));
      $btn.append($("<span></span>").text(doctorText));
      grid.append($btn);
    });
    $slotArea.append(grid);
    $slotArea.append(
      $('<p class="field-hint" style="margin-top:12px"></p>').append('<span class="slot-legend"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/></svg></span>').append(document.createTextNode(" Times shown are in Dubai time (GMT+4). Each appointment lasts " + data.service.durationMin + " minutes."))
    );
  }

  function selectDefaultDate() {
    var days = (state.availability && state.availability.days) || [];
    var firstOpen = null;
    days.forEach(function (d) { if (!firstOpen && d.slots && d.slots.length) firstOpen = d.date; });
    state.selectedDate = firstOpen;
  }

  function loadAvailability(options) {
    var opts = options || {};
    var key = currentKey();
    if (!getServiceValue() || (!state.doctors.length && !state.clinicFallback)) return Promise.resolve();
    if (!opts.force && state.availability && state.availabilityKey === key) {
      if (!slotStillValid()) selectDefaultDate();
      renderDayStrip();
      renderSlotsForDate();
      return Promise.resolve();
    }

    var requestId = ++state.availabilityRequestId;
    state.availabilityLoading = true;
    state.availability = null;
    state.availabilityKey = "";
    state.selectedSlot = null;
    state.selectedDate = null;
    clearError("slot");
    renderDayStrip();
    renderSlotLoading();
    $availabilityHint.text("Loading available days…");
    if (!opts.keepStatus) setStatus($slotStatus, "");

    var url = "/api/availability?service=" + encodeURIComponent(getServiceValue())
      + "&mode=" + encodeURIComponent(getVisitType())
      + "&doctor=" + encodeURIComponent(getDoctorValue() || "first")
      + "&days=14";

    return fetch(url, { headers: { Accept: "application/json" } })
      .then(function (res) { return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, data: data }; }); })
      .then(function (result) {
        if (requestId !== state.availabilityRequestId) return;
        state.availabilityLoading = false;
        if (!result.ok) {
          var message = (result.data && result.data.error) || "We couldn't load availability right now.";
          renderAvailabilityError(message);
          return;
        }
        state.availability = result.data;
        state.availabilityKey = key;
        state.availabilityRequestId = requestId;
        selectDefaultDate();
        renderDayStrip();
        renderSlotsForDate();
        var days = result.data.days || [];
        var first = days[0];
        var last = days[days.length - 1];
        var openDays = days.filter(function (d) { return d.slots && d.slots.length; }).length;
        if (first && last) {
          $availabilityHint.text("Live availability from " + first.label + " to " + last.label + " · " + openDays + " day" + (openDays === 1 ? "" : "s") + " with openings");
        }
        updateSummary();
      })
      .catch(function () {
        if (requestId !== state.availabilityRequestId) return;
        state.availabilityLoading = false;
        renderAvailabilityError("We couldn't reach the booking system. Please check your connection and try again.");
      });
  }

  function renderAvailabilityError(message) {
    state.availability = null;
    state.availabilityKey = "";
    state.selectedSlot = null;
    state.selectedDate = null;
    $dayStrip.empty();
    $availabilityHint.text("Availability could not be loaded.");
    var $state = $('<div class="slot-state slot-state--error"></div>')
      .append('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10.3 3.6 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.6a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 16h.01"/></svg>')
      .append($('<div></div>').append($("<strong></strong>").text("We couldn't load times.")).append(document.createTextNode(" " + message + " ")).append('<button class="btn btn--outline btn--sm js-retry-availability" type="button">Try again</button>'));
    $slotArea.empty().append($state);
    updateSummary();
  }

  function renderNoDoctorsState() {
    $dayStrip.empty();
    $availabilityHint.text("No doctors are available for this selection.");
    $slotArea.empty().append(
      $('<div class="slot-state slot-state--error"></div>')
        .append('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>')
        .append($("<div></div>").append($("<strong></strong>").text("No doctors available.")).append(document.createTextNode(" Please go back and choose another service or visit type, or call our care team on " + clinicPhone() + ".")))
    );
  }

  /* ---------------------------------------------------------------------- */
  /* Step navigation                                                        */
  /* ---------------------------------------------------------------------- */
  function updateProgress() {
    $(".js-step-label").text("Step " + state.step + " of 3 · " + stepLabels[state.step]);
    $(".js-step-fraction").text(state.step + " / 3");
    $(".booking-step-dot").each(function () {
      var n = Number($(this).data("step-dot"));
      $(this).toggleClass("is-active", n === state.step).toggleClass("is-done", n < state.step);
    });
  }

  function scrollCardIntoView() {
    var target = Math.max(0, $card.offset().top - 104);
    if (WINDOW.scrollTop() > target + 4) {
      $("html, body").stop(true).animate({ scrollTop: target }, prefersReducedMotion ? 0 : 420);
    }
  }

  function focusStepHeading() {
    var heading = $form.find('.booking-step[data-step="' + state.step + '"] .booking-step__head h2').get(0);
    if (heading) {
      try { heading.focus({ preventScroll: true }); } catch (err) { heading.focus(); }
    }
  }

  function showStep(step) {
    state.step = Math.max(1, Math.min(3, step));
    $(".booking-step").removeClass("is-active").filter('[data-step="' + state.step + '"]').addClass("is-active");
    updateProgress();
    updateSummary();
    scrollCardIntoView();
    focusStepHeading();

    if (state.step === 2) {
      if (!state.doctors.length && !state.clinicFallback) {
        renderNoDoctorsState();
      } else {
        loadAvailability();
      }
    }
    if (state.step === 3) {
      // Reset the human-verification widget each time the review step is opened.
      state.turnstileToken = "";
      if (state.turnstileReady) {
        if (state.turnstile && state.turnstile.reset) state.turnstile.reset();
      } else {
        prepareTurnstile(false);
      }
    }
  }

  /* ---------------------------------------------------------------------- */
  /* Validation                                                             */
  /* ---------------------------------------------------------------------- */
  function validateStep1() {
    clearStepErrors(1);
    var ok = true;
    if (!getServiceValue()) {
      setError("service", "Please choose a service.");
      ok = false;
    }
    if (state.doctorsHidden) {
      if (getServiceValue() && $doctor.prop("disabled")) {
        setStatus($step1Status, "Please wait a moment while we check availability, or choose the service again.");
        ok = false;
      }
    } else if ((!state.doctors.length && !state.clinicFallback) || $doctor.prop("disabled") || !getDoctorValue()) {
      setError("doctorId", "Please choose an available doctor option.");
      if (!getServiceValue()) setError("service", "Please choose a service first.");
      ok = false;
    }
    if (ok) return true;
    var $first = $form.find('.booking-step[data-step="1"] [aria-invalid="true"]').first();
    focusEl($first.length ? $first : $service);
    return false;
  }

  function validateStep2() {
    clearStepErrors(2);
    setStatus($slotStatus, "");
    var ok = true;

    if (!slotStillValid()) {
      setError("slot", "Please choose an available day and time.");
      ok = false;
    }
    if (trimValue('[name="name"]').length < 2) {
      setError("name", "Please enter your full name.");
      ok = false;
    }
    if (!emailValid(trimValue('[name="email"]'))) {
      setError("email", "Please enter a valid email address.");
      ok = false;
    }
    if (!normalizePhone(trimValue('[name="phone"]'))) {
      setError("phone", "Please enter a valid mobile number.");
      ok = false;
    }
    if (!getServiceValue() || (!state.doctors.length && !state.clinicFallback)) {
      // The user came back to step 2 after changing care selections to something unavailable.
      showStep(1);
      setStatus($step1Status, "Please choose a service and doctor option before picking a time.");
      return false;
    }
    if (ok) return true;

    var $firstError = $form.find('.booking-step[data-step="2"] [data-error-for].is-visible').first();
    var errorName = $firstError.attr("data-error-for");
    if (errorName === "slot") {
      var $target = $(".slot-btn").first();
      focusEl($target.length ? $target : $feedbackDayOrSlot());
    } else {
      focusEl($form.find('[name="' + errorName + '"]').first());
    }
    return false;
  }

  function $feedbackDayOrSlot() {
    var $enabled = $form.find(".day-card:not(:disabled)").first();
    return $enabled.length ? $enabled : $slotArea;
  }

  function validateStep3() {
    clearStepErrors(3);
    setStatus($bookingStatus, "");
    var ok = true;
    if (!slotStillValid()) {
      setStatus($bookingStatus, "Your selected time is no longer held. Please go back and choose a time again.");
      showStep(2);
      return false;
    }
    if (!$form.find('[name="contactConsent"]').is(":checked")) {
      setError("contactConsent", "Please confirm that we may contact you about this appointment.");
      ok = false;
    }
    if (!$form.find('[name="emergencyAck"]').is(":checked")) {
      setError("emergencyAck", "Please confirm the details are correct and this is not for emergencies.");
      ok = false;
    }
    if (state.turnstile && state.turnstile.configured && !state.turnstileToken) {
      setStatus($bookingStatus, "Please complete the human verification above, then confirm your appointment.");
      ok = false;
    }
    if (ok) return true;
    var $first = $form.find('.booking-step[data-step="3"] [aria-invalid="true"]').first();
    if ($first.length) focusEl($first);
    else if ($bookingStatus.hasClass("is-visible")) focusEl($bookingStatus);
    return false;
  }

  /* ---------------------------------------------------------------------- */
  /* Submit                                                                 */
  /* ---------------------------------------------------------------------- */
  function showSubmitError(res, data, payload) {
    var status = data && data.error ? data.error : "We couldn't confirm your appointment. Please try again.";
    var fields = (data && data.fields) || {};
    var code = data && data.code;

    if (code === "SLOT_UNAVAILABLE" || res.status === 409) {
      state.availability = null;
      state.availabilityKey = "";
      state.selectedSlot = null;
      state.selectedDate = null;
      showStep(2);
      setStatus($slotStatus, status);
      loadAvailability({ force: true, keepStatus: true });
      return;
    }

    if (fields.service || fields.doctorId) {
      showStep(1);
      if (fields.service) setError("service", fields.service);
      if (fields.doctorId) setError("doctorId", fields.doctorId);
      setStatus($step1Status, status);
      return;
    }

    if (fields.date || fields.start) {
      state.availability = null;
      state.availabilityKey = "";
      state.selectedSlot = null;
      showStep(2);
      setError("slot", fields.date || fields.start || status);
      setStatus($slotStatus, status);
      loadAvailability({ force: true, keepStatus: true });
      return;
    }

    if (fields.name || fields.email || fields.phone || fields.contactMethod || fields.notes) {
      ["name", "email", "phone", "contactMethod", "notes"].forEach(function (key) {
        if (fields[key]) setError(key, fields[key]);
      });
      setStatus($bookingStatus, status);
      var $target = $form.find('[name="' + ["name", "email", "phone", "notes"].filter(function (k) { return fields[k]; })[0] + '"]').first();
      if ($target.length) focusEl($target);
      return;
    }

    if (fields.turnstileToken || (code && code.indexOf("TURNSTILE") === 0)) {
      if (state.turnstile && state.turnstile.reset) state.turnstile.reset();
      state.turnstileToken = "";
    }
    if (code === "FORM_TOKEN_EXPIRED" || code === "FORM_TOKEN_INVALID" || code === "FORM_TOO_FAST") {
      refreshFormToken();
      setStatus($bookingStatus, status + " Your form has been refreshed — please try confirming again.");
      return;
    }
    setStatus($bookingStatus, status);
    focusEl($bookingStatus);
  }

  function populateSuccess(data, payload) {
    var first = String(data.patientName || "").trim().split(/\s+/)[0] || "there";
    var emailNote = data.confirmationEmail === "sent"
      ? "A confirmation email with a calendar invitation has been sent to " + data.email + "."
      : "Your confirmation email is queued and will be sent to " + data.email + " shortly. Please keep your reference safe.";
    var values = {
      firstName: first,
      service: data.service.title,
      doctor: data.doctor.name,
      date: data.dateLabel,
      time: data.timeLabel,
      mode: data.modeLabel,
      name: data.patientName,
      email: data.email,
      phone: payload.phone,
      ref: data.reference,
      emailNote: emailNote
    };
    $success.find("[data-success]").each(function () {
      var key = $(this).attr("data-success");
      if (Object.prototype.hasOwnProperty.call(values, key)) $(this).text(values[key]);
    });
  }

  function submitBooking() {
    if (state.submitting) return;
    if (!validateStep3()) return;
    state.submitting = true;
    $submit.prop("disabled", true).attr("aria-busy", "true").html('<span class="spinner" aria-hidden="true"></span><span>Confirming…</span>');
    setStatus($bookingStatus, "");

    var payload = {
      service: getServiceValue(),
      doctorId: state.doctorsHidden ? 0 : Number(state.selectedSlot.doctorId),
      autoAssign: state.doctorsHidden,
      mode: getVisitType(),
      patientType: getPatientType(),
      date: state.selectedDate,
      start: state.selectedSlot.start,
      name: trimValue('[name="name"]'),
      email: trimValue('[name="email"]'),
      phone: trimValue('[name="phone"]'),
      contactMethod: $contactMethod.val(),
      notes: trimValue("#b-notes"),
      website: trimValue('[name="website"]'),
      formToken: state.formToken,
      turnstileToken: state.turnstileToken
    };

    var succeeded = false;
    (payload.formToken ? Promise.resolve() : refreshFormToken().then(function (token) { payload.formToken = token; }))
      .then(function () {
        return fetch("/api/bookings", {
          method: "POST",
          headers: { "Content-Type": "application/json", Accept: "application/json" },
          body: JSON.stringify(payload)
        }).then(function (res) {
          return res.json().catch(function () { return {}; }).then(function (data) { return { res: res, data: data }; });
        });
      })
      .then(function (result) {
        if (!result.res.ok) {
          showSubmitError(result.res, result.data, payload);
          return;
        }
        succeeded = true;
        populateSuccess(result.data, payload);
        if (window.CDConsent && window.CDConsent.track) {
          window.CDConsent.track("booking_confirmed", { service: result.data.service.slug, mode: result.data.mode });
        }
        $(".js-booking-progress, #booking-form").slideUp(300, function () {
          $success.addClass("is-visible");
          var target = Math.max(0, $card.offset().top - 104);
          $("html, body").stop(true).animate({ scrollTop: target }, prefersReducedMotion ? 0 : 380);
          var heading = $success.find("h2").get(0);
          if (heading) {
            try { heading.focus({ preventScroll: true }); } catch (err) { heading.focus(); }
          }
        });
      })
      .catch(function () {
        setStatus($bookingStatus, "We couldn't reach the server. Please check your connection and try again, or call us on " + clinicPhone() + ".");
        focusEl($bookingStatus);
      })
      .then(function () {
        if (!succeeded) resetSubmit();
      });
  }

  /* ---------------------------------------------------------------------- */
  /* Events                                                                 */
  /* ---------------------------------------------------------------------- */
  function onCareSelectionChanged(options) {
    var opts = options || {};
    state.availability = null;
    state.availabilityKey = "";
    state.selectedSlot = null;
    state.selectedDate = null;
    $dayStrip.empty();
    clearError("slot");
    clearError("doctorId");
    setStatus($slotStatus, "");
    renderSlotLoading();
    updateSummary();
    loadDoctorsForService(opts);
  }

  $service.on("change", function () {
    clearError("service");
    setStatus($step1Status, "");
    onCareSelectionChanged({ previousDoctorId: null });
  });

  $visitType.on("change", function () {
    clearError("visitType");
    onCareSelectionChanged({ previousDoctorId: getDoctorValue() });
  });

  $doctor.on("change", function () {
    clearError("doctorId");
    state.availability = null;
    state.availabilityKey = "";
    state.selectedSlot = null;
    state.selectedDate = null;
    $dayStrip.empty();
    setStatus($slotStatus, "");
    var selected = getSelectedDoctor();
    if (getServiceValue() && state.clinicFallback) {
      $doctorHint.text("No doctor is listed for this service yet — our clinic team will assign a doctor for your appointment.");
    } else if (getServiceValue() && state.doctors.length) {
      $doctorHint.text(selected
        ? "You'll see " + selected.name + " if they have a time that suits you."
        : "You don't need to choose a specific doctor — we'll assign any available doctor for your chosen service.");
    }
    updateSummary();
  });

  $patientType.on("change", function () { updateSummary(); });

  $form.on("input change", 'input[name="name"], input[name="email"], input[name="phone"], select[name="contactMethod"]', function () {
    updateSummary();
    if ($(this).attr("name")) clearError($(this).attr("name"));
  });

  // Day selection
  $dayStrip.on("click", ".day-card", function () {
    var date = String($(this).data("date") || "");
    if (!date) return;
    state.selectedDate = date;
    state.selectedSlot = null;
    clearError("slot");
    setStatus($slotStatus, "");
    renderDayStrip();
    renderSlotsForDate();
    updateSummary();
  });

  // Slot selection
  $slotArea.on("click", ".slot-btn", function () {
    var start = String($(this).data("start") || "");
    var doctorId = Number($(this).data("doctor-id"));
    var data = state.availability;
    if (!data || !state.selectedDate) return;
    var day = null;
    (data.days || []).forEach(function (d) { if (d.date === state.selectedDate) day = d; });
    if (!day) return;
    var slot = null;
    day.slots.forEach(function (s) { if (s.start === start && Number(s.doctorId) === doctorId) slot = s; });
    if (!slot) return;
    state.selectedSlot = { start: slot.start, end: slot.end, doctorId: slot.doctorId, doctorName: slot.doctorName, doctorSlug: slot.doctorSlug, date: day.date };
    clearError("slot");
    setStatus($slotStatus, "");
    renderSlotsForDate();
    updateSummary();
  });

  // Retry availability
  $slotArea.on("click", ".js-retry-availability", function () {
    loadAvailability({ force: true });
  });

  // Step buttons
  $form.on("click", ".js-next", function () {
    if (state.step === 1) {
      if (validateStep1()) showStep(2);
    } else if (state.step === 2) {
      if (validateStep2()) showStep(3);
    }
  });

  $form.on("click", ".js-prev", function () {
    if (state.step > 1) showStep(state.step - 1);
  });

  $form.on("submit", function (e) {
    e.preventDefault();
    if (state.step < 3) {
      if (state.step === 1 && validateStep1()) showStep(2);
      else if (state.step === 2 && validateStep2()) showStep(3);
      return;
    }
    submitBooking();
  });

  $success.on("click", ".js-booking-reset", function () {
    window.location.href = "/booking.html";
  });

  /* ---------------------------------------------------------------------- */
  /* Initialise                                                             */
  /* ---------------------------------------------------------------------- */
  (function prefillFromQuery() {
    try {
      var params = new URLSearchParams(window.location.search);
      var service = params.get("service");
      if (service && $service.find('option[value="' + service.replace(/"/g, "") + '"]').length) $service.val(service);
      if (params.get("type") === "telehealth") $visitType.filter('[value="telehealth"]').prop("checked", true);
      if (params.get("patient") === "existing") $patientType.filter('[value="existing"]').prop("checked", true);
      if (["whatsapp", "email", "phone"].includes(params.get("contact"))) $contactMethod.val(params.get("contact"));
    } catch (err) { /* ignore */ }
  })();

  function initialise() {
    applyDoctorVisibility();
    updateSummary();
    updateProgress();
    refreshFormToken();
    if (!getServiceValue()) {
      state.doctors = [];
      setDoctorOptions([], true, "Choose a service first");
      $doctorHint.text(state.doctorsHidden ? "" : "Choose a service above to see which doctors are available.");
      renderSlotLoading();
      updateSummary();
      return;
    }
    onCareSelectionChanged({ previousDoctorId: null });
  }

  initialise();
})(jQuery);
