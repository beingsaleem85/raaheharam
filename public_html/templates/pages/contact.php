<?php
/**
 * Marvelous Travel Services — Contact Page Template (Phase 2 UI)
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'Contact Us', 'url' => '/contact']
];

$pageScript = '/assets/js/contact.js';

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content" class="section">
  <div class="container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>

    <header class="page-header-left">
      <span class="badge-tagline">GET IN TOUCH &bull; CONSULTATION</span>
      <h1 class="page-header-title">
        <?= htmlspecialchars($pageData['h1'] ?? 'Contact Us', ENT_QUOTES, 'UTF-8') ?>
      </h1>
      <p class="page-header-intro">
        <?= htmlspecialchars($pageData['intro'] ?? 'Have questions or need a personalized Umrah package quote? Reach out via the form below, direct phone call, or instant WhatsApp chat.', ENT_QUOTES, 'UTF-8') ?>
      </p>
    </header>

    <div class="contact-grid">
      <!-- Contact Channels & Address -->
      <div>
        <div class="contact-channels-box">
          <h2 class="contact-channels-title">Contact Channels</h2>
          
          <div>
            <?php if (!empty($settings['address'])): ?>
              <div class="contact-channel-item">
                <strong class="contact-channel-label">Office Location</strong>
                <span><?= htmlspecialchars($settings['address'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            <?php endif; ?>

            <?php if (!empty($settings['phone'])): ?>
              <div class="contact-channel-item">
                <strong class="contact-channel-label">Direct Phone</strong>
                <a href="tel:<?= htmlspecialchars($settings['phone'], ENT_QUOTES, 'UTF-8') ?>" class="section-link-more">
                  <?= htmlspecialchars($settings['phone'], ENT_QUOTES, 'UTF-8') ?>
                </a>
              </div>
            <?php endif; ?>

            <?php if (!empty($settings['email'])): ?>
              <div class="contact-channel-item">
                <strong class="contact-channel-label">Inquiry Email</strong>
                <a href="mailto:<?= htmlspecialchars($settings['email'], ENT_QUOTES, 'UTF-8') ?>">
                  <?= htmlspecialchars($settings['email'], ENT_QUOTES, 'UTF-8') ?>
                </a>
              </div>
            <?php endif; ?>

            <?php if (!empty($settings['working_hours'])): ?>
              <div class="contact-channel-item">
                <strong class="contact-channel-label">Operating Hours</strong>
                <span><?= htmlspecialchars($settings['working_hours'], ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Location Map Graphic Placeholder -->
        <div class="map-placeholder-box">
          <div class="h3">&#128506;</div>
          <strong>Office Map Placeholder</strong>
          <span class="trust-note">Interactive map integration ready</span>
        </div>
      </div>

      <!-- Contact Inquiry Form -->
      <section class="form-card">
        <h2 class="section-title">
          Send an Inquiry
        </h2>

        <!-- Response Containers with pure CSS variables and classes -->
        <div id="contact-success-msg" class="alert alert-success"></div>
        <div id="contact-error-msg" class="alert alert-error"></div>

        <form id="contact-form" method="POST" action="/api/v1/contact/submit">
          <?= CSRF::getField() ?>
          
          <!-- Honeypot -->
          <div class="honeypot-wrap">
            <label for="contact_hp">Leave this empty</label>
            <input type="text" id="contact_hp" name="website_hp" tabindex="-1" autocomplete="off">
          </div>

          <div class="form-group">
            <label for="c_full_name" class="form-label">Full Name <span class="field-required">*</span></label>
            <input type="text" id="c_full_name" name="full_name" required minlength="3" class="form-control" placeholder="Your full name">
          </div>

          <div class="form-group">
            <label for="c_phone" class="form-label">Phone Number <span class="field-required">*</span></label>
            <input type="tel" id="c_phone" name="phone" required class="form-control" placeholder="03XX-XXXXXXX">
          </div>

          <div class="form-group">
            <label for="c_email" class="form-label">Email Address <span class="field-required">*</span></label>
            <input type="email" id="c_email" name="email" required class="form-control" placeholder="info@example.com">
          </div>

          <div class="form-group">
            <label for="c_service" class="form-label">Service of Interest</label>
            <select id="c_service" name="service" class="form-control">
              <option value="umrah-packages">Umrah Packages (General)</option>
              <option value="economy-umrah-packages">Economy Umrah Packages</option>
              <option value="4-star-umrah-packages">4-Star Umrah Packages</option>
              <option value="5-star-vip-umrah-packages">5-Star VIP Umrah Packages</option>
              <option value="ramadan-umrah-packages">Ramadan Umrah Packages</option>
              <option value="family-umrah-packages">Family Umrah Packages</option>
              <option value="visa-assistance">Visa Assistance</option>
              <option value="air-ticketing">Air Ticketing</option>
              <option value="hotel-booking">Hotel Booking</option>
              <option value="tour-packages">Tour Packages</option>
            </select>
          </div>

          <div class="form-group">
            <label for="c_message" class="form-label">Message / Details <span class="field-required">*</span></label>
            <textarea id="c_message" name="message" required rows="4" class="form-control" placeholder="Tell us your expected travel dates, passenger count, or specific requirements..."></textarea>
          </div>

          <button type="submit" id="btn-submit-contact" class="btn btn-primary btn-block">
            Send Inquiry &rarr;
          </button>
        </form>
      </section>
    </div>
  </div>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
