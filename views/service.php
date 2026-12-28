<?php require __DIR__ . '/partials/head.php'; ?>
<?php require __DIR__ . '/partials/header.php'; ?>

  <main id="main">
    <section class="page-hero service-hero">
      <div class="container page-hero__inner">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="/">Home</a><?= icon('chevronRight') ?>
          <a href="/services.html">Services</a><?= icon('chevronRight') ?>
          <span aria-current="page"><?= e($service['title']) ?></span>
        </nav>
        <div class="page-hero__grid service-hero__grid">
          <div>
            <p class="eyebrow hero-anim"><?= e($service['catLabel']) ?></p>
            <h1 class="page-hero__title service-hero__title hero-anim" style="--d:.08s"><?= e($service['title']) ?></h1>
            <p class="page-hero__lead hero-anim" style="--d:.16s"><?= e($service['summary']) ?></p>
            <ul class="page-hero__meta hero-anim" style="--d:.22s">
              <li><?= icon('clock') ?><?= e($durationLabel) ?></li>
              <li><?= icon('video') ?><?= e($modesLabel) ?></li>
              <li><?= icon('stethoscope') ?><?= (!empty($config['clinic']['show_doctors']) && count($doctors)) ? count($doctors) . ' doctor' . (count($doctors) === 1 ? '' : 's') : 'Clinic team' ?></li>
            </ul>
            <div class="btn-row service-hero__actions hero-anim" style="--d:.28s">
              <a class="btn btn--primary btn--lg" href="/booking.html?service=<?= rawurlencode($service['slug']) ?>">Book this service <?= arrow() ?></a>
              <a class="btn btn--outline btn--lg" href="/contact.html?subject=appointments">Ask a question <?= arrow() ?></a>
            </div>
          </div>
          <aside class="page-hero__card service-hero__card hero-anim" style="--d:.2s" aria-label="Service summary">
            <span class="icon-chip icon-chip--<?= in_array($service['tint'], ['sage', 'clay', 'gold'], true) ? e($service['tint']) : 'sage' ?>"><?= icon($service['icon']) ?></span>
            <h2 class="page-hero__card-title">At a glance</h2>
            <dl class="quick-facts">
              <div><dt>Appointment length</dt><dd><?= e($durationLabel) ?></dd></div>
              <div><dt>Visit options</dt><dd><?= e($modeSummary) ?></dd></div>
              <div><dt>Category</dt><dd><?= e($service['catLabel']) ?></dd></div>
              <div><dt>Available with</dt><dd><?= (!empty($config['clinic']['show_doctors']) && $doctors) ? e(implode(', ', array_map(static fn($d) => $d['name'], $doctors))) : 'Our clinic team' ?></dd></div>
            </dl>
            <p class="service-hero__note"><?= icon('info') ?><span>Written estimate before treatment. Private, confidential billing.</span></p>
          </aside>
        </div>
      </div>
    </section>

    <section class="section">
      <div class="container detail-columns">
        <div class="detail-main reveal">
          <p class="eyebrow">About this service</p>
          <h2 class="section-title">What to expect at <em>your visit</em>.</h2>
          <div class="prose prose--lead">
            <?php foreach (preg_split('/\n{2,}/', (string)$service['description']) ?: [] as $paragraph): ?>
            <p><?= e($paragraph) ?></p>
            <?php endforeach; ?>
          </div>

          <div class="detail-list-card">
            <h3>What's included</h3>
            <ul class="check-list check-list--lg">
              <?php foreach ($service['includes'] as $item): ?>
              <li><?= tick() ?><span><?= e($item) ?></span></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <?php if (!empty($service['note'])): ?>
          <div class="notice service-notice">
            <span class="notice__icon"><?= icon('info') ?></span>
            <div><h3>Good to know</h3><p><?= e($service['note']) ?></p></div>
          </div>
          <?php endif; ?>

          <div class="detail-cta-row">
            <a class="btn btn--primary btn--lg" href="/booking.html?service=<?= rawurlencode($service['slug']) ?>">Choose a time and book <?= arrow() ?></a>
            <a class="text-link" href="/contact.html?subject=appointments">Still have a question? <?= arrow() ?></a>
          </div>
        </div>

        <aside class="detail-side reveal" style="--delay:.08s" aria-label="<?= !empty($config['clinic']['show_doctors']) ? 'Doctors who provide this service' : 'Care team' ?>">
          <div class="detail-side__card">
            <p class="eyebrow"><?= !empty($config['clinic']['show_doctors']) ? 'Your doctors' : 'Your care team' ?></p>
            <h2 class="detail-side__title"><?= !empty($config['clinic']['show_doctors']) ? 'Who provides this service' : 'Who will look after you' ?></h2>
            <?php if ($doctors): ?>
            <?php foreach ($doctors as $d): ?>
            <div class="detail-doctor">
              <img src="<?= e($d['img'] ?: '/assets/img/team-emma.jpg') ?>" alt="Portrait of <?= e($d['name']) ?>" width="88" height="88" loading="lazy">
              <div class="detail-doctor__body">
                <h3><?= e($d['name']) ?></h3>
                <p class="detail-doctor__role"><?= e($d['role']) ?></p>
                <?php if (!empty($d['credentialLine'])): ?><p class="detail-doctor__credentials"><?= e($d['credentialLine']) ?></p><?php endif; ?>
                <p class="detail-doctor__bio"><?= e($d['bio']) ?></p>
                <div class="detail-doctor__modes">
                  <?php if (!empty($d['inClinic'])): ?><span class="mode-chip"><?= icon('building') ?>In-clinic</span><?php endif; ?>
                  <?php if (!empty($d['telehealth'])): ?><span class="mode-chip"><?= icon('video') ?>Telehealth</span><?php endif; ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <p class="detail-doctor__bio"><?= empty($config['clinic']['show_doctors']) ? 'Our clinic team will look after you. Book any available time and we will match you with the right clinician.' : 'No specific doctor is listed for this service yet. You can still book any available time and our clinic team will assign a doctor for your appointment.' ?></p>
            <?php endif; ?>
            <?php if (!empty($config['clinic']['show_doctors'])): ?><a class="btn btn--outline btn--block btn--sm" href="/about.html#team">Meet our full team <?= arrow() ?></a><?php endif; ?>
          </div>
          <div class="detail-side__card detail-side__card--soft">
            <h3>Not sure if this is right for you?</h3>
            <p>Our care coordinators can help you choose the right service — privately and with no obligation.</p>
            <a class="btn btn--primary btn--block btn--sm" href="/contact.html?subject=general">Ask our care team <?= arrow() ?></a>
          </div>
        </aside>
      </div>
    </section>

    <section class="section section--sand">
      <div class="container">
        <div class="section-head reveal">
          <div class="section-head__copy">
            <p class="eyebrow">Related care</p>
            <h2 class="section-title">You might also be looking for…</h2>
            <p class="section-sub">Explore other doctor-led services at <?= e($config['clinic']['name'] ?? 'Caring Doc') ?>, all under one private roof<?= ($config['clinic']['location'] ?? '') !== '' ? ' in ' . e($config['clinic']['location']) : '' ?>.</p>
          </div>
          <div class="section-head__aside"><a class="btn btn--outline" href="/services.html">View all services <?= arrow() ?></a></div>
        </div>
        <div class="services-grid"><?= $relatedHtml ?></div>
      </div>
    </section>

    <?php
      $ctaEyebrow = 'Ready when you are';
      $ctaTitle = 'Take the next step, <em>at your pace</em>.';
      $ctaText = 'Choose a real available time that suits you. Your appointment is confirmed instantly and the details are emailed to you.';
      $ctaPrimaryLabel = 'Book this service';
      $ctaPrimaryHref = '/booking.html?service=' . rawurlencode($service['slug']);
      require __DIR__ . '/partials/cta.php';
    ?>
  </main>

<?php require __DIR__ . '/partials/footer.php'; ?>
