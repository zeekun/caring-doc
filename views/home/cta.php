<section class="cta-section" aria-label="Book an appointment">
    <div class="container">
      <div class="cta-panel reveal">
        <div class="cta-panel__copy">
          <?php if (trim((string)$fields['eyebrow']) !== ''): ?><p class="eyebrow"><?= e($fields['eyebrow']) ?></p><?php endif; ?>
          <h2 class="cta-panel__title"><?= cd_home_inline((string)$fields['title']) ?></h2>
          <?php if (trim((string)$fields['text']) !== ''): ?><p><?= cd_home_rich((string)$fields['text']) ?></p><?php endif; ?>
          <div class="btn-row">
            <?php if ($fields['primary_label'] !== '' && $fields['primary_url'] !== ''): ?>
            <a class="btn btn--primary btn--lg" href="<?= e($fields['primary_url']) ?>"><?= e($fields['primary_label']) ?> <svg class="icon-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
            <?php endif; ?>
            <?php if (trim((string)$fields['whatsapp_label']) !== ''): ?>
            <a class="btn btn--outline btn--lg" href="<?= e(build_whatsapp_url($config['clinic'])) ?>" target="_blank" rel="noopener"><?= wa_icon() ?><span><?= e($fields['whatsapp_label']) ?></span></a>
            <?php endif; ?>
          </div>
        </div>
        <div class="cta-panel__art" aria-hidden="true">
          <?php if (trim((string)$fields['art_image']) !== ''): ?>
          <div class="cta-panel__disc"><img src="<?= e(cd_home_image_url((string)$fields['art_image'])) ?>" alt="" width="96" height="96"></div>
          <?php endif; ?>
          <span class="cta-panel__leaf"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 12-5 16-9 16Z"/><path d="M4 20c2-4 6-7 10-9"/></svg></span>
        </div>
      </div>
    </div>
  </section>
