/* ==========================================================================
   Caring Doc — site interactions
   Requires jQuery 3.7.1 (bundled in assets/vendor)
   ========================================================================== */
(function ($) {
  "use strict";

  var $window = $(window);
  var $document = $(document);
  var prefersReducedMotion =
    window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Signal to CSS that JS is available (enables scroll-reveal styles).
  document.documentElement.classList.add("js");

  /* ----------------------------------------------------------------------
     Sticky header state
     ---------------------------------------------------------------------- */
  function updateHeader() {
    $(".site-header").toggleClass("is-scrolled", $window.scrollTop() > 12);
  }
  $window.on("scroll.cdHeader", updateHeader);
  updateHeader();

  /* ----------------------------------------------------------------------
     Footer year
     ---------------------------------------------------------------------- */
  $(".js-year").text(new Date().getFullYear());

  /* ----------------------------------------------------------------------
     Mobile navigation
     ---------------------------------------------------------------------- */
  (function mobileNav() {
    var $nav = $("#mobile-nav");
    if (!$nav.length) return;

    var $toggle = $(".js-nav-open");
    var $close = $(".js-nav-close");
    var $panel = $nav.find(".mobile-nav__panel");
    var lastFocused = null;

    function openNav() {
      lastFocused = document.activeElement;
      $nav.addClass("is-open").attr("aria-hidden", "false");
      $("body").addClass("nav-open");
      $toggle.attr("aria-expanded", "true");
      $close.trigger("focus");
    }

    function closeNav(returnFocus) {
      if (!$nav.hasClass("is-open")) return;
      $nav.removeClass("is-open").attr("aria-hidden", "true");
      $("body").removeClass("nav-open");
      $toggle.attr("aria-expanded", "false");
      if (returnFocus !== false && lastFocused && typeof lastFocused.focus === "function") {
        lastFocused.focus();
      }
    }

    $toggle.on("click", function () {
      if ($nav.hasClass("is-open")) {
        closeNav();
      } else {
        openNav();
      }
    });
    $close.on("click", function () {
      closeNav();
    });
    $nav.find(".mobile-nav__backdrop").on("click", function () {
      closeNav();
    });
    $nav.find("a").on("click", function () {
      closeNav(false);
    });
    $document.on("keydown.cdNav", function (e) {
      if (!$nav.hasClass("is-open")) return;
      if (e.key === "Escape") {
        closeNav();
        return;
      }
      if (e.key === "Tab") {
        var $focusable = $panel
          .find('a[href], button:not([disabled]), input, select, textarea, [tabindex]:not([tabindex="-1"])')
          .filter(":visible");
        if (!$focusable.length) return;
        var first = $focusable[0];
        var last = $focusable[$focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });
    $window.on("resize.cdNav", function () {
      if (window.innerWidth > 900 && $nav.hasClass("is-open")) closeNav(false);
    });
  })();

  /* ----------------------------------------------------------------------
     Scroll reveal
     ---------------------------------------------------------------------- */
  (function revealOnScroll() {
    var $items = $(".reveal");
    if (!$items.length) return;
    if (prefersReducedMotion) {
      $items.addClass("is-visible");
      return;
    }

    var ticking = false;
    function reveal() {
      var fold = $window.scrollTop() + $window.height() * 0.93;
      $items.not(".is-visible").each(function () {
        var $el = $(this);
        if ($el.offset().top < fold) $el.addClass("is-visible");
      });
      ticking = false;
    }
    function requestReveal() {
      if (ticking) return;
      ticking = true;
      window.requestAnimationFrame(reveal);
    }
    $window.on("scroll.cdReveal resize.cdReveal load.cdReveal", requestReveal);
    reveal();
  })();

  /* ----------------------------------------------------------------------
     FAQ accordion
     ---------------------------------------------------------------------- */
  (function faqAccordion() {
    var $lists = $(".js-faq");
    if (!$lists.length) return;

    $lists.each(function () {
      var $list = $(this);
      $list.find(".faq-item").each(function () {
        var $item = $(this);
        var $btn = $item.find(".faq-item__q");
        var $panel = $item.find(".faq-item__a");
        if ($item.hasClass("is-open")) {
          $btn.attr("aria-expanded", "true");
          $panel.show();
        } else {
          $btn.attr("aria-expanded", "false");
          $panel.hide();
        }
      });
    });

    $(".js-faq").on("click", ".faq-item__q", function () {
      var $btn = $(this);
      var $item = $btn.closest(".faq-item");
      var $panel = $item.find(".faq-item__a");
      var $list = $item.closest(".js-faq");
      var isOpen = $item.hasClass("is-open");

      // Close siblings in the same list.
      $list
        .find(".faq-item.is-open")
        .not($item)
        .removeClass("is-open")
        .find(".faq-item__q")
        .attr("aria-expanded", "false")
        .end()
        .find(".faq-item__a")
        .stop(true, true)
        .slideUp(260);

      if (isOpen) {
        $item.removeClass("is-open");
        $btn.attr("aria-expanded", "false");
        $panel.stop(true, true).slideUp(260);
      } else {
        $item.addClass("is-open");
        $btn.attr("aria-expanded", "true");
        $panel.stop(true, true).slideDown(300);
      }
    });
  })();

  /* ----------------------------------------------------------------------
     Stories slider
     ---------------------------------------------------------------------- */
  (function storiesSlider() {
    var $slider = $(".js-stories");
    if (!$slider.length) return;

    var $slides = $slider.find(".story");
    var $dots = $slider.find(".slider-dot");
    var total = $slides.length;
    if (!total) return;

    var current = Math.max(0, $slides.index($slides.filter(".is-active")));
    var timer = null;
    var interval = 8000;
    var paused = false;
    var userPaused = false;
    var $pauseBtn = $slider.find(".js-story-pause");

    function render(index) {
      current = (index + total) % total;
      $slides.removeClass("is-active").attr("aria-hidden", "true").eq(current).addClass("is-active").attr("aria-hidden", "false");
      $dots.removeClass("is-active").removeAttr("aria-current").eq(current).addClass("is-active").attr("aria-current", "true");
    }

    function next() {
      render(current + 1);
    }
    function prev() {
      render(current - 1);
    }
    function stopAuto() {
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
    }
    function startAuto() {
      stopAuto();
      if (prefersReducedMotion || paused || userPaused || total < 2 || document.hidden) return;
      timer = window.setInterval(next, interval);
    }

    render(current);
    startAuto();

    $slider.find(".js-story-next").on("click", function () {
      next();
      startAuto();
    });
    $slider.find(".js-story-prev").on("click", function () {
      prev();
      startAuto();
    });
    $dots.on("click", function () {
      render($(this).index());
      startAuto();
    });
    $pauseBtn.on("click", function () {
      userPaused = !userPaused;
      $pauseBtn
        .toggleClass("is-paused", userPaused)
        .attr("aria-pressed", userPaused ? "true" : "false")
        .attr("aria-label", userPaused ? "Resume automatic story rotation" : "Pause automatic story rotation");
      if (userPaused) stopAuto();
      else startAuto();
    });
    $slider.on("mouseenter focusin", function () {
      paused = true;
      stopAuto();
    });
    $slider.on("mouseleave focusout", function () {
      paused = false;
      startAuto();
    });
    $document.on("visibilitychange", function () {
      if (document.hidden) stopAuto();
      else startAuto();
    });

    // Touch swipe.
    var touchStartX = null;
    $slider.on("touchstart", ".stories__slider", function (e) {
      touchStartX = e.originalEvent.touches[0].clientX;
    });
    $slider.on("touchend", ".stories__slider", function (e) {
      if (touchStartX === null) return;
      var delta = e.originalEvent.changedTouches[0].clientX - touchStartX;
      if (Math.abs(delta) > 45) {
        if (delta < 0) next();
        else prev();
        startAuto();
      }
      touchStartX = null;
    });
  })();

  /* ----------------------------------------------------------------------
     Services category filter (services.html)
     ---------------------------------------------------------------------- */
  (function serviceFilter() {
    var $bar = $(".js-service-filter");
    if (!$bar.length) return;

    var $cards = $(".js-service-card");
    var $count = $(".js-service-count");
    var $empty = $(".js-service-empty");
    var $live = $(".js-service-live");
    var total = $cards.length;

    function applyFilter(filter) {
      var shown = 0;
      $cards.each(function () {
        var $card = $(this);
        var match = filter === "all" || $card.data("category") === filter;
        if (match) shown++;
        $card.stop(true, true);
        if (match) {
          $card.removeAttr("aria-hidden").fadeIn(260);
        } else {
          $card.attr("aria-hidden", "true").fadeOut(160);
        }
      });
      $count.text(shown);
      $live.text(shown + " of " + total + " services shown.");
      if ($empty.length) $empty.toggleClass("is-visible", shown === 0);
    }

    $bar.on("click", ".filter-pill", function () {
      var $pill = $(this);
      var filter = $pill.data("filter");
      $bar.find(".filter-pill").removeClass("is-active").attr("aria-pressed", "false");
      $pill.addClass("is-active").attr("aria-pressed", "true");
      applyFilter(filter);
    });

    $count.text(total);
  })();

  /* ----------------------------------------------------------------------
     Small convenience: current year on any [data-year]
     ---------------------------------------------------------------------- */
  $("[data-year]").text(new Date().getFullYear());
})(jQuery);
