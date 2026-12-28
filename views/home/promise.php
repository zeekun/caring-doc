<?php
$promiseIcons = [
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2.5"/></svg>',
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 2H4a2 2 0 0 0-2 2v5a6 6 0 0 0 12 0V4a2 2 0 0 0-2-2h-1"/><path d="M8 15v1a6 6 0 0 0 12 0v-4"/><circle cx="20" cy="10" r="2"/></svg>',
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21.2l7.8-7.7 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/></svg>',
];
$delays = ['', ' style="--delay:.08s"', ' style="--delay:.16s"'];
$promiseCards = [];
for ($i = 1; $i <= 3; $i++) {
    $title = trim((string)($fields['card_' . $i . '_title'] ?? ''));
    $text = trim((string)($fields['card_' . $i . '_text'] ?? ''));
    if ($title !== '' || $text !== '') $promiseCards[] = ['title' => $title, 'text' => $text, 'icon' => $promiseIcons[$i - 1], 'delay' => $delays[$i - 1]];
}
$stats = [];
for ($i = 1; $i <= 4; $i++) {
    $value = trim((string)($fields['stat_' . $i . '_value'] ?? ''));
    $label = trim((string)($fields['stat_' . $i . '_label'] ?? ''));
    if ($value !== '' || $label !== '') $stats[] = ['value' => $value, 'suffix' => trim((string)($fields['stat_' . $i . '_suffix'] ?? '')), 'label' => $label];
}
?>
<section class="section section--dark promise">
      <div class="container">
        <div class="promise__head reveal">
          <?php if (trim((string)$fields['eyebrow']) !== ''): ?><p class="eyebrow"><?= e($fields['eyebrow']) ?></p><?php endif; ?>
          <h2 class="section-title"><?= cd_home_inline((string)$fields['title']) ?></h2>
          <?php if (trim((string)$fields['subtitle']) !== ''): ?><p class="section-sub"><?= cd_home_rich((string)$fields['subtitle']) ?></p><?php endif; ?>
        </div>
        <?php if ($promiseCards): ?>
        <div class="promise-grid">
          <?php foreach ($promiseCards as $card): ?>
          <article class="promise-card reveal"<?= $card['delay'] ?>>
            <span class="promise-card__icon"><?= $card['icon'] ?></span>
            <h3><?= e($card['title']) ?></h3>
            <p><?= cd_home_rich($card['text']) ?></p>
          </article>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if ($stats): ?>
        <div class="stats-row reveal">
          <?php foreach ($stats as $stat): ?>
          <div class="stat"><span class="stat__num"><?= e($stat['value']) ?><?= $stat['suffix'] !== '' ? '<em>' . e($stat['suffix']) . '</em>' : '' ?></span><span class="stat__label"><?= e($stat['label']) ?></span></div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </section>
