<?php
$trustIcons = [
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>',
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M16 3v4M8 3v4M3 10h18"/><path d="m9 15.5 2 2 4-4"/></svg>',
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14.5v2.5"/></svg>',
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="2" y="6" width="13" height="12" rx="3"/><path d="m15 10 5-3v10l-5-3"/></svg>',
];
$trustItems = [];
for ($i = 1; $i <= 4; $i++) {
    $title = trim((string)($fields['item_' . $i . '_title'] ?? ''));
    $text = trim((string)($fields['item_' . $i . '_text'] ?? ''));
    if ($title !== '' || $text !== '') $trustItems[] = ['title' => $title, 'text' => $text, 'icon' => $trustIcons[$i - 1]];
}
?>
<section class="trust-bar" aria-label="Why patients trust <?= e($config['clinic']['name'] ?? 'Caring Doc') ?>">
      <div class="container trust-bar__grid">
        <?php foreach ($trustItems as $item): ?>
        <div class="trust-item">
          <span class="trust-item__icon"><?= $item['icon'] ?></span>
          <div><strong><?= e($item['title']) ?></strong><span><?= e($item['text']) ?></span></div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
