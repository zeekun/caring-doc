<?php require __DIR__ . '/partials/head.php'; ?>
<?php require __DIR__ . '/partials/header.php'; ?>

  <main id="main">
    <section class="page-hero">
      <div class="container page-hero__inner">
        <nav class="breadcrumb" aria-label="Breadcrumb">
          <a href="/">Home</a><?= icon('chevronRight') ?>
          <span aria-current="page">Health Journal</span>
        </nav>
        <p class="eyebrow hero-anim">Health journal</p>
        <h1 class="page-hero__title hero-anim" style="--d:.08s">Clear answers, for <em>every chapter</em>.</h1>
        <p class="page-hero__lead hero-anim" style="--d:.16s">Practical, plain-language guides written by our medical team on gynaecology, contraception, menopause, pregnancy options and telehealth — so you can make informed decisions and ask better questions.</p>
        <ul class="page-hero__meta hero-anim" style="--d:.22s">
          <li><?= icon('fileText') ?><?= (int)$totalCount ?> article<?= $totalCount === 1 ? '' : 's' ?></li>
          <li><?= icon('stethoscope') ?>Written by clinicians</li>
          <li><?= icon('heart') ?>General information, not medical advice</li>
        </ul>
      </div>
    </section>

    <section class="section">
      <div class="container">
        <div class="journal-filter reveal" aria-label="Filter articles by category">
          <a class="filter-pill<?= !$category ? ' is-active' : '' ?>" href="/journal"<?= !$category ? ' aria-current="true"' : '' ?>>All topics</a>
          <?php foreach ($categories as $c): ?>
          <a class="filter-pill<?= $category === $c ? ' is-active' : '' ?>" href="/journal?category=<?= rawurlencode($c) ?>"<?= $category === $c ? ' aria-current="true"' : '' ?>><?= e($c) ?></a>
          <?php endforeach; ?>
        </div>

        <?php if ($featured): ?>
        <article class="journal-featured reveal">
          <a class="journal-featured__media" href="/journal/<?= e($featured['slug']) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e($featured['cover_image'] ?: '/assets/img/hero-consultation.jpg') ?>" alt="" width="1200" height="800">
          </a>
          <div class="journal-featured__body">
            <div class="article-meta">
              <span class="category-pill"><?= e($featured['category']) ?></span>
              <span><?= e(format_article_date($featured['published_at'] ?: $featured['created_at'])) ?></span>
              <span><?= reading_time($featured['content_md']) ?> min read</span>
            </div>
            <h2 class="journal-featured__title"><a href="/journal/<?= e($featured['slug']) ?>"><?= e($featured['title']) ?></a></h2>
            <p><?= e($featured['excerpt']) ?></p>
            <span class="text-link" aria-hidden="true">Read article <?= arrow() ?></span>
          </div>
        </article>
        <?php endif; ?>

        <?php if ($rest): ?>
        <div class="journal-grid">
          <?php foreach ($rest as $i => $a): ?>
          <article class="article-card reveal" style="--delay:<?= number_format(0.05 * ($i % 3), 2) ?>s">
            <a class="article-card__media" href="/journal/<?= e($a['slug']) ?>" tabindex="-1" aria-hidden="true">
              <img src="<?= e($a['cover_image'] ?: '/assets/img/hero-consultation.jpg') ?>" alt="" width="800" height="520" loading="lazy">
            </a>
            <div class="article-card__body">
              <div class="article-meta">
                <span class="category-pill"><?= e($a['category']) ?></span>
                <span><?= e(format_article_date($a['published_at'] ?: $a['created_at'])) ?></span>
              </div>
              <h3 class="article-card__title"><a href="/journal/<?= e($a['slug']) ?>"><?= e($a['title']) ?></a></h3>
              <p><?= e($a['excerpt']) ?></p>
              <span class="text-link" aria-hidden="true">Read article <?= arrow() ?></span>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
        <?php elseif (!$featured): ?>
        <div class="journal-empty">
          <span class="faq-empty__icon"><?= icon('fileText') ?></span>
          <h2>No articles here just yet.</h2>
          <p>We're preparing new guides for this topic. In the meantime, explore all articles or ask our care team a question.</p>
          <div class="btn-row" style="justify-content:center">
            <a class="btn btn--primary" href="/journal">View all articles <?= arrow() ?></a>
            <a class="btn btn--outline" href="/contact.html?subject=general">Ask a question <?= arrow() ?></a>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </section>

    <?php
      $ctaEyebrow = 'Have a health question?';
      $ctaTitle = 'Reading is a good start. <em>Talking</em> is better.';
      $ctaText = 'Book a private appointment with a Caring Doc doctor, or send our care team a message and we will point you in the right direction.';
      $ctaPrimaryLabel = 'Book an appointment';
      $ctaPrimaryHref = '/booking.html';
      require __DIR__ . '/partials/cta.php';
    ?>
  </main>

<?php require __DIR__ . '/partials/footer.php'; ?>
