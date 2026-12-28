  <a class="skip-link" href="#main">Skip to main content</a>

  <aside class="topbar" aria-label="Clinic information">
    <div class="container topbar__inner">
      <div class="topbar__group topbar__group--left">
        <a class="topbar__item" href="/contact.html"><?= icon('mapPin') ?><span><?= e(cd_clinic_address_short($config['clinic'])) ?></span></a>
        <a class="topbar__item" href="/privacy.html#cookies"><?= icon('lock') ?><span>Private &amp; confidential care</span></a>
      </div>
      <div class="topbar__group topbar__group--right">
        <a class="topbar__item" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener"><?= icon('messageCircle') ?><span>WhatsApp our care team</span></a>
      </div>
    </div>
  </aside>

  <header class="site-header" id="site-header">
    <div class="container nav">
      <?= brand_html(false, '/') ?>
      <nav aria-label="Primary navigation">
        <ul class="nav__links">
          <?php foreach ($nav as $n): ?>
          <li><a href="<?= e($n['href']) ?>"<?= ($n['id'] === $active) ? ' class="is-active" aria-current="page"' : '' ?>><?= e($n['label']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <div class="nav__actions">
        <a class="nav__phone" href="<?= e($telHref) ?>"><?= icon('phone') ?><span><?= e($config['clinic']['phone']) ?></span></a>
        <a class="btn btn--primary btn--sm" href="/booking.html">Book a visit <?= arrow() ?></a>
        <button class="nav-toggle js-nav-open" type="button" aria-label="Open menu" aria-controls="mobile-nav" aria-expanded="false"><?= icon('menu') ?></button>
      </div>
    </div>
  </header>

  <div class="mobile-nav" id="mobile-nav" aria-hidden="true">
    <div class="mobile-nav__backdrop"></div>
    <div class="mobile-nav__panel" role="dialog" aria-modal="true" aria-label="Site menu">
      <div class="mobile-nav__head">
        <?= brand_html(false, '/') ?>
        <button class="mobile-nav__close js-nav-close" type="button" aria-label="Close menu"><?= icon('close') ?></button>
      </div>
      <nav aria-label="Mobile navigation">
        <ul class="mobile-nav__links">
          <?php foreach ($nav as $n): ?>
          <li><a href="<?= e($n['href']) ?>"<?= ($n['id'] === $active) ? ' class="is-active" aria-current="page"' : '' ?>><span><?= e($n['label']) ?></span><span class="nav-num"><?= e($n['num']) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <div class="mobile-nav__cta">
        <a class="btn btn--primary btn--block" href="/booking.html">Book an appointment <?= arrow() ?></a>
        <a class="btn btn--outline btn--block" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener"><?= wa_icon() ?><span>WhatsApp our care team</span></a>
      </div>
      <div class="mobile-nav__info">
        <strong>Visit us</strong>
        <?= e(cd_clinic_address_inline($config['clinic'])) ?><br>
        <?= e($config['clinic']['hours']) ?><br>
        <a href="<?= e($telHref) ?>"><?= e($config['clinic']['phone']) ?></a>
      </div>
    </div>
  </div>
