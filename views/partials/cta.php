<section class="cta-section" aria-label="Book an appointment">
    <div class="container">
      <div class="cta-panel reveal">
        <div class="cta-panel__copy">
          <p class="eyebrow"><?= e($ctaEyebrow ?? 'Ready when you are') ?></p>
          <h2 class="cta-panel__title"><?= $ctaTitle ?? 'You don\'t have to figure it out <em>alone</em>.' ?></h2>
          <p><?= e($ctaText ?? 'Book a private appointment or send us a message. Our care team will help you find the right next step — without pressure.') ?></p>
          <div class="btn-row">
            <a class="btn btn--primary btn--lg" href="<?= e($ctaPrimaryHref ?? '/booking.html') ?>"><?= e($ctaPrimaryLabel ?? 'Book an appointment') ?> <?= arrow() ?></a>
            <a class="btn btn--outline btn--lg" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener"><?= wa_icon() ?><span>WhatsApp our care team</span></a>
          </div>
        </div>
        <div class="cta-panel__art" aria-hidden="true">
          <div class="cta-panel__disc"><img src="/assets/img/logo-mark.svg" alt="" width="96" height="96"></div>
          <span class="cta-panel__leaf"><?= icon('leaf') ?></span>
        </div>
      </div>
    </div>
  </section>
