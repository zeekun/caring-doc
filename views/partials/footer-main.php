<?php
$clinic = $config['clinic'];
$addressHtml = implode('<br>', array_map('e', cd_clinic_address_lines($clinic)));
$location = cd_clinic_location($clinic);
?>
  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-brand">
          <?= brand_html(true, '/') ?>
          <p>Private, doctor-led women's health care<?= $location !== '' ? ' in ' . e($location) : '' ?>. Confidential appointments, thoughtful answers and support that stays with you.</p>
          <div class="footer-badges">
            <span class="footer-badge"><?= icon('shieldCheck') ?> Licensed UAE physicians</span>
            <span class="footer-badge"><?= icon('lock') ?> Strictly confidential</span>
          </div>
        </div>
        <div class="footer-links-col">
          <h2 class="footer-title">Services</h2>
          <div class="footer-links">
            <?= $footerServices ?>
          </div>
        </div>
        <div class="footer-links-col">
          <h2 class="footer-title">Clinic</h2>
          <div class="footer-links">
            <a href="/about.html">About Caring Doc</a>
            <?php if (!empty($config['clinic']['show_doctors'])): ?><a href="/about.html#team">Our doctors</a><?php endif; ?>
            <a href="/journal">Health journal</a>
            <a href="/faq.html">FAQs</a>
            <a href="/contact.html">Contact &amp; visit</a>
            <a href="/booking.html">Book an appointment</a>
          </div>
        </div>
        <div class="footer-contact-col">
          <h2 class="footer-title">Get in touch</h2>
          <div class="footer-contact">
            <div class="footer-contact__item"><?= icon('mapPin') ?><span><?= $addressHtml ?></span></div>
            <div class="footer-contact__item"><?= icon('phone') ?><a href="<?= e($telHref) ?>"><?= e($clinic['phone']) ?></a></div>
            <div class="footer-contact__item"><?= icon('mail') ?><a href="mailto:<?= e($clinic['email']) ?>"><?= e($clinic['email']) ?></a></div>
          </div>
          <div class="footer-hours-wrap" style="margin-top:22px">
            <h2 class="footer-title">Clinic hours</h2>
            <?= cd_clinic_hours_dl($clinic['hours_detail'], false, 'footer-hours') ?>
            <p class="footer-emergency"><strong>Medical emergency?</strong> Call <?= e($clinic['emergency_phone']) ?> for an ambulance or go to your nearest emergency department. Existing patients can reach our aftercare line 24/7.</p>
          </div>
        </div>
      </div>
      <div class="footer-bottom">
        <p>© <span class="js-year"><?= (int)date('Y') ?></span> <?= e($config['clinic']['name'] ?? 'Caring Doc') ?>. All rights reserved.</p>
        <div class="footer-bottom__links">
          <a href="/privacy.html">Privacy Policy</a>
          <a href="/terms.html">Terms of Use</a>
          <button class="footer-link-btn js-cookie-settings" type="button">Cookie settings</button>
          <span>Made with care in <?= e(($clinic['city'] ?? '') !== '' ? $clinic['city'] : 'Dubai') ?></span>
        </div>
      </div>
    </div>
  </footer>
