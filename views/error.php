<?php require __DIR__ . '/partials/head.php'; ?>
<?php require __DIR__ . '/partials/header.php'; ?>

  <main id="main">
    <section class="not-found">
      <div class="container">
        <div class="not-found__code"><?= (int)$status ?></div>
        <h1><?= e($heading) ?></h1>
        <p><?= e($message) ?></p>
        <div class="btn-row" style="justify-content:center">
          <a class="btn btn--primary" href="/">Back to home <?= arrow() ?></a>
          <a class="btn btn--outline" href="/services.html">Explore our services <?= arrow() ?></a>
        </div>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/partials/footer.php'; ?>
