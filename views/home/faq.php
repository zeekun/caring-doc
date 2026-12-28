<?php
$helpUrl = trim((string)($fields['help_link_url'] ?? ''));
if ($helpUrl === '') $helpUrl = build_whatsapp_url($config['clinic']);
$faqItems = [];
for ($i = 1; $i <= 5; $i++) {
    $q = trim((string)($fields['faq_' . $i . '_q'] ?? ''));
    $a = trim((string)($fields['faq_' . $i . '_a'] ?? ''));
    if ($q !== '') $faqItems[] = ['q' => $q, 'a' => $a];
}
?>
<section class="section">
      <div class="container faq-layout">
        <div class="faq-intro reveal">
          <?php if (trim((string)$fields['eyebrow']) !== ''): ?><p class="eyebrow"><?= e($fields['eyebrow']) ?></p><?php endif; ?>
          <h2 class="section-title"><?= cd_home_inline((string)$fields['title']) ?></h2>
          <?php if (trim((string)$fields['intro']) !== ''): ?><p><?= cd_home_rich((string)$fields['intro']) ?></p><?php endif; ?>
          <?php if (trim((string)$fields['help_title']) !== '' || trim((string)$fields['help_link_label']) !== ''): ?>
          <div class="faq-intro__help">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>
            <div><strong><?= e($fields['help_title']) ?></strong><a href="<?= e($helpUrl) ?>" target="_blank" rel="noopener"><?= e($fields['help_link_label']) ?></a></div>
          </div>
          <?php endif; ?>
          <?php if ($fields['button_label'] !== '' && $fields['button_url'] !== ''): ?>
          <div class="btn-row" style="margin-top:22px">
            <a class="btn btn--outline" href="<?= e($fields['button_url']) ?>"><?= e($fields['button_label']) ?> <svg class="icon-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></a>
          </div>
          <?php endif; ?>
        </div>
        <div class="faq-list js-faq reveal" style="--delay:.08s">
          <?php foreach ($faqItems as $i => $item): ?>
          <div class="faq-item<?= $i === 0 ? ' is-open' : '' ?>">
            <h3 style="margin:0"><button class="faq-item__q" type="button" id="home-faq-q-<?= $i ?>" aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>" aria-controls="home-faq-a-<?= $i ?>"><span><?= e($item['q']) ?></span><span class="faq-item__icon" aria-hidden="true"></span></button></h3>
            <div class="faq-item__a" id="home-faq-a-<?= $i ?>" role="region" aria-labelledby="home-faq-q-<?= $i ?>"<?= $i === 0 ? ' style="display:block"' : '' ?>>
              <div class="faq-item__inner"><?= cd_home_rich($item['a']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
