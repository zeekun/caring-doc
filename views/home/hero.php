<section class="hero">
      <div class="container hero__grid">
        <div class="hero__copy">
          <?php if (trim((string)$fields['badge']) !== ''): ?>
          <span class="hero__badge hero-anim" style="--d:.05s"><span class="hero__badge-dot"></span><?= e($fields['badge']) ?></span>
          <?php endif; ?>
          <h1 class="hero__title hero-anim" style="--d:.12s"><?= cd_home_inline((string)$fields['title']) ?></h1>
          <p class="hero__lead hero-anim" style="--d:.2s"><?= cd_home_rich((string)$fields['lead']) ?></p>
          <div class="hero__actions hero-anim" style="--d:.28s">
            <?php if ($fields['primary_label'] !== '' && $fields['primary_url'] !== ''): ?>
            <a class="btn btn--primary btn--lg" href="<?= e($fields['primary_url']) ?>"><?= e($fields['primary_label']) ?> <svg class="icon-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
            <?php endif; ?>
            <?php if ($fields['secondary_label'] !== '' && $fields['secondary_url'] !== ''): ?>
            <a class="btn btn--outline btn--lg" href="<?= e($fields['secondary_url']) ?>"><?= e($fields['secondary_label']) ?> <svg class="icon-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
            <?php endif; ?>
          </div>
          <?php $proofs = array_values(array_filter([trim((string)$fields['proof_1']), trim((string)$fields['proof_2']), trim((string)$fields['proof_3'])], static fn($p) => $p !== '')); ?>
          <?php if ($proofs): ?>
          <ul class="hero__proof hero-anim" style="--d:.36s">
            <?php foreach ($proofs as $proof): ?>
            <li><span class="proof-tick"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4.5 4.5L19 7"/></svg></span><?= e($proof) ?></li>
            <?php endforeach; ?>
          </ul>
          <?php endif; ?>
        </div>
        <div class="hero__visual">
          <div class="hero__frame">
            <img src="<?= e(cd_home_image_url((string)$fields['image'])) ?>" alt="<?= e($fields['image_alt']) ?>" width="1600" height="1067" fetchpriority="high">
          </div>
          <?php if ($fields['float_1_title'] !== '' || $fields['float_1_text'] !== ''): ?>
          <div class="float-card float-card--privacy">
            <span class="float-card__icon float-card__icon--sage"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2.5"/></svg></span>
            <div><strong><?= e($fields['float_1_title']) ?></strong><span><?= e($fields['float_1_text']) ?></span></div>
          </div>
          <?php endif; ?>
          <?php if ($fields['float_2_title'] !== '' || $fields['float_2_text'] !== ''): ?>
          <div class="float-card float-card--availability">
            <span class="float-card__icon float-card__icon--clay"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M16 3v4M8 3v4M3 10h18"/><path d="m9 15.5 2 2 4-4"/></svg></span>
            <div><strong><?= e($fields['float_2_title']) ?></strong><span><?= e($fields['float_2_text']) ?></span></div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </section>
