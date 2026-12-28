<section class="section section--white">
      <div class="container split">
        <div class="split__media reveal">
          <div class="split__frame">
            <img src="<?= e(cd_home_image_url((string)$fields['image'])) ?>" alt="<?= e($fields['image_alt']) ?>" loading="lazy" width="1600" height="2400">
          </div>
          <?php if ($fields['badge_title'] !== '' || $fields['badge_text'] !== ''): ?>
          <div class="split__badge">
            <span class="split__badge-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21.2l7.8-7.7 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg></span>
            <div><strong><?= e($fields['badge_title']) ?></strong><span><?= e($fields['badge_text']) ?></span></div>
          </div>
          <?php endif; ?>
        </div>
        <div class="split__content reveal" style="--delay:.1s">
          <?php if (trim((string)$fields['eyebrow']) !== ''): ?><p class="eyebrow"><?= e($fields['eyebrow']) ?></p><?php endif; ?>
          <h2 class="section-title"><?= cd_home_inline((string)$fields['title']) ?></h2>
          <?php if (trim((string)$fields['paragraph']) !== ''): ?><p><?= cd_home_rich((string)$fields['paragraph']) ?></p><?php endif; ?>
          <div class="feature-list">
            <?php for ($i = 1; $i <= 4; $i++): ?>
            <?php $fTitle = trim((string)($fields['feature_' . $i . '_title'] ?? '')); $fText = trim((string)($fields['feature_' . $i . '_text'] ?? '')); if ($fTitle === '' && $fText === '') continue; ?>
            <div class="feature-item">
              <span class="feature-item__check"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m5 12 4.5 4.5L19 7"/></svg></span>
              <div><h3><?= e($fTitle) ?></h3><p><?= e($fText) ?></p></div>
            </div>
            <?php endfor; ?>
          </div>
          <?php if (!empty($config['clinic']['show_doctors'])): ?>
          <?php $hasSignature = trim((string)$fields['signature_name']) !== '' || trim((string)$fields['signature_avatar']) !== '' || ($fields['signature_link_label'] !== '' && $fields['signature_link_url'] !== ''); ?>
          <?php if ($hasSignature): ?>
          <div class="signature">
            <?php if (trim((string)$fields['signature_name']) !== '' || trim((string)$fields['signature_avatar']) !== ''): ?>
            <div class="signature__person">
              <?php if (trim((string)$fields['signature_avatar']) !== ''): ?><span class="signature__avatar"><img src="<?= e(cd_home_image_url((string)$fields['signature_avatar'])) ?>" alt="" loading="lazy" width="92" height="92"></span><?php endif; ?>
              <div><div class="signature__name"><?= e($fields['signature_name']) ?></div><div class="signature__role"><?= e($fields['signature_role']) ?></div></div>
            </div>
            <?php endif; ?>
            <?php if ($fields['signature_link_label'] !== '' && $fields['signature_link_url'] !== ''): ?>
            <a class="text-link" href="<?= e($fields['signature_link_url']) ?>"><?= e($fields['signature_link_label']) ?> <svg class="icon-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
            <?php endif; ?>
          </div>
          <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>
