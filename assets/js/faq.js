/* ==========================================================================
   Caring Doc — FAQ page search & category filter
   ========================================================================== */
(function ($) {
  "use strict";

  var $filterBar = $(".js-faq-filter");
  var $entries = $(".js-faq-entry");
  if (!$filterBar.length || !$entries.length) return;

  var $search = $(".js-faq-search");
  var $count = $(".js-faq-count");
  var $empty = $(".js-faq-empty");
  var activeFilter = "all";
  var total = $entries.length;
  var debounceTimer = null;

  function normalize(value) {
    var text = String(value || "").toLowerCase();
    if (text.normalize) {
      text = text.normalize("NFD").replace(/[\u0300-\u036f]/g, "");
    }
    return text;
  }

  function applyFilters() {
    var query = normalize($.trim(String($search.val() || "")));
    var shown = 0;

    $entries.each(function () {
      var $entry = $(this);
      var categoryOk = activeFilter === "all" || $entry.data("category") === activeFilter;
      var haystack = normalize(String($entry.attr("data-search") || "") + " " + $entry.find(".faq-item__q").text());
      var queryOk = !query || haystack.indexOf(query) !== -1;
      var match = categoryOk && queryOk;

      $entry.stop(true, true);
      if (match) {
        shown += 1;
        $entry.removeAttr("aria-hidden").fadeIn(200);
      } else {
        $entry.attr("aria-hidden", "true").fadeOut(140);
      }
    });

    $count.text(shown);
    $empty.toggleClass("is-visible", shown === 0);
  }

  function resetControls() {
    $search.val("");
    activeFilter = "all";
    $filterBar.find(".filter-pill").removeClass("is-active").attr("aria-pressed", "false").first().addClass("is-active").attr("aria-pressed", "true");
  }

  $filterBar.on("click", ".filter-pill", function () {
    var $pill = $(this);
    activeFilter = String($pill.data("filter") || "all");
    $filterBar.find(".filter-pill").removeClass("is-active").attr("aria-pressed", "false");
    $pill.addClass("is-active").attr("aria-pressed", "true");
    applyFilters();
  });

  $search.on("input", function () {
    window.clearTimeout(debounceTimer);
    debounceTimer = window.setTimeout(applyFilters, 140);
  });

  $search.on("keydown", function (e) {
    if (e.key === "Enter") {
      e.preventDefault();
      window.clearTimeout(debounceTimer);
      applyFilters();
    }
  });

  $(".js-faq-clear").on("click", function () {
    resetControls();
    $entries.stop(true, true);
    $entries.removeAttr("aria-hidden").show();
    $count.text(total);
    $empty.removeClass("is-visible");
    $search.trigger("focus");
  });

  // Deep links such as faq.html#abortion-available open and scroll to that question.
  function openFromHash() {
    var id = (window.location.hash || "").replace(/^#/, "");
    if (!id) return;
    var $target = $entries.filter(function () {
      return $(this).attr("id") === id;
    });
    if (!$target.length) return;

    resetControls();
    $entries.stop(true, true).removeAttr("aria-hidden").show();
    $count.text(total);
    $empty.removeClass("is-visible");

    var $button = $target.find(".faq-item__q");
    if (!$target.hasClass("is-open")) {
      $button.trigger("click");
    }
    window.setTimeout(function () {
      $target[0].scrollIntoView({ behavior: "smooth", block: "start" });
    }, 320);
  }

  window.addEventListener("hashchange", openFromHash);
  openFromHash();
})(jQuery);
