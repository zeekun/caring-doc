<section class="section" id="services">
      <div class="container">
        <div class="section-head reveal">
          <div class="section-head__copy">
            <?php if (trim((string)$fields['eyebrow']) !== ''): ?><p class="eyebrow"><?= e($fields['eyebrow']) ?></p><?php endif; ?>
            <h2 class="section-title"><?= cd_home_inline((string)$fields['title']) ?></h2>
            <?php if (trim((string)$fields['subtitle']) !== ''): ?><p class="section-sub"><?= cd_home_rich((string)$fields['subtitle']) ?></p><?php endif; ?>
          </div>
          <?php if ($fields['button_label'] !== '' && $fields['button_url'] !== ''): ?>
          <div class="section-head__aside">
            <a class="btn btn--outline" href="<?= e($fields['button_url']) ?>"><?= e($fields['button_label']) ?> <svg class="icon-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
          </div>
          <?php endif; ?>
        </div>
        <div class="services-grid">
          <!-- @featured-services:start -->
          <!-- @featured-services:end -->
        </div>
        <?php if (trim((string)$fields['foot_prompt']) !== '' || ($fields['foot_link_label'] !== '' && $fields['foot_link_url'] !== '')): ?>
        <div class="services-foot reveal">
          <span><?= e($fields['foot_prompt']) ?></span>
          <?php if ($fields['foot_link_label'] !== '' && $fields['foot_link_url'] !== ''): ?>
          <a class="text-link" href="<?= e($fields['foot_link_url']) ?>"><?= e($fields['foot_link_label']) ?> <svg class="icon-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>
