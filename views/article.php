<?php require __DIR__ . '/partials/head.php'; ?>
<?php require __DIR__ . '/partials/header.php'; ?>

  <main id="main">
    <article class="article">
      <header class="page-hero article-hero">
        <div class="container page-hero__inner">
          <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="/">Home</a><?= icon('chevronRight') ?>
            <a href="/journal">Health Journal</a><?= icon('chevronRight') ?>
            <span aria-current="page"><?= e($article['title']) ?></span>
          </nav>
          <div class="article-meta article-meta--hero">
            <span class="category-pill"><?= e($article['category']) ?></span>
            <span><?= icon('calendar') ?> <?= e(format_article_date($article['published_at'] ?: $article['created_at'])) ?></span>
            <span><?= icon('clock') ?> <?= reading_time($article['content_md']) ?> min read</span>
          </div>
          <h1 class="page-hero__title article-hero__title"><?= e($article['title']) ?></h1>
          <p class="page-hero__lead"><?= e($article['excerpt']) ?></p>
          <p class="article-hero__byline">Written by <strong><?= e($article['author']) ?></strong> · Caring Doc</p>
        </div>
      </header>

      <div class="container article-container">
        <figure class="article-cover reveal">
          <img src="<?= e($article['cover_image'] ?: '/assets/img/hero-consultation.jpg') ?>" alt="" width="1200" height="700">
        </figure>

        <div class="article-layout">
          <div class="prose prose--article reveal">
            <?= $article['content_html'] ?>
          </div>

          <aside class="article-aside reveal" style="--delay:.08s">
            <div class="article-aside__card">
              <h2>Need to talk it through?</h2>
              <p>Our doctors offer private in-clinic and telehealth appointments<?= ($config['clinic']['location'] ?? '') !== '' ? ' in ' . e($config['clinic']['location']) : '' ?> — with real availability online.</p>
              <a class="btn btn--primary btn--block btn--sm" href="/booking.html">Book an appointment <?= arrow() ?></a>
              <a class="btn btn--outline btn--block btn--sm" href="/contact.html?subject=general">Ask a question <?= arrow() ?></a>
            </div>
            <div class="article-aside__note">
              <?= icon('info') ?>
              <p>This article is general information, not medical advice. If you have symptoms that worry you, please speak with a licensed doctor.</p>
            </div>
            <a class="text-link" href="/journal"><?= icon('arrowLeft') ?> Back to Health Journal</a>
          </aside>
        </div>
      </div>
    </article>

    <?php if ($related): ?>
    <section class="section section--sand">
      <div class="container">
        <div class="section-head reveal">
          <div class="section-head__copy">
            <p class="eyebrow">Keep reading</p>
            <h2 class="section-title">More from the <em>Health Journal</em>.</h2>
          </div>
          <div class="section-head__aside"><a class="btn btn--outline" href="/journal">View all articles <?= arrow() ?></a></div>
        </div>
        <div class="journal-grid">
          <?php foreach ($related as $i => $a): ?>
          <article class="article-card reveal" style="--delay:<?= number_format(0.05 * $i, 2) ?>s">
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
      </div>
    </section>
    <?php endif; ?>

    <?php require __DIR__ . '/partials/cta.php'; ?>
  </main>

<?php require __DIR__ . '/partials/footer.php'; ?>
