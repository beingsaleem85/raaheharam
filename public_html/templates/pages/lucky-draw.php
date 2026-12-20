<?php
/**
 * Marvelous Travel Services — Lucky Draw Page Template (Phase 2 UI)
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'Lucky Draw', 'url' => '/umrah-package-lucky-draw']
];

$pageScript = '/assets/js/lucky-draw.js';
$labels = $pageData['labels'] ?? [];

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content" class="section section-bg-sky">
  <div class="container lucky-draw-wrapper">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>

    <!-- Page Header -->
    <header class="page-header">
      <span class="badge-gold">
        Entry Fee: Rs. 500
      </span>
      <h1 class="page-header-title"><?= htmlspecialchars($pageData['h1'] ?? 'Umrah Package Lucky Draw', ENT_QUOTES, 'UTF-8') ?></h1>
      <p class="page-header-subtitle">
        <?= htmlspecialchars($pageData['description'] ?? 'Scheme details yahan add ki jayen gi.', ENT_QUOTES, 'UTF-8') ?>
      </p>
    </header>

    <!-- Scheme Details Card -->
    <section class="scheme-card">
      <h2 class="scheme-card-title">
        Scheme Details
      </h2>
      <p class="scheme-card-text">
        <?= htmlspecialchars($pageData['scheme_details'] ?? 'Scheme details yahan add ki jayen gi.', ENT_QUOTES, 'UTF-8') ?>
      </p>
      <div class="scheme-card-note">
        Note: Official terms and schedule will be announced here.
      </div>
    </section>

    <!-- Participant Registration Form -->
    <section class="form-card">
      <h2 class="section-title">
        Participant Registration Form
      </h2>

      <!-- Success & Error Message Containers (CSS classes with CSS variables) -->
      <div id="lucky-draw-success" class="alert alert-success">
        <?= htmlspecialchars($pageData['thank_you_message'] ?? 'Thank you! Your entry has been received.', ENT_QUOTES, 'UTF-8') ?>
      </div>
      <div id="lucky-draw-error" class="alert alert-error"></div>

      <form id="lucky-draw-form" method="POST" action="/api/v1/lucky-draw/submit" enctype="multipart/form-data">
        <?= CSRF::getField() ?>

        <!-- Honeypot Field -->
        <div class="honeypot-wrap">
          <label for="ld_hp">Anti-spam verification (leave blank)</label>
          <input type="text" id="ld_hp" name="website_hp" tabindex="-1" autocomplete="off">
        </div>

        <!-- Field 1: Full Name -->
        <div class="form-group">
          <label for="full_name" class="form-label">
            <?= htmlspecialchars($labels['full_name'] ?? 'Full Name', ENT_QUOTES, 'UTF-8') ?> <span class="field-required">*</span>
          </label>
          <input 
            type="text" 
            id="full_name" 
            name="full_name" 
            class="form-control"
            required 
            minlength="3" 
            maxlength="120"
            pattern="^[a-zA-Z\s\.]+$"
            title="Minimum 3 characters, letters, spaces and dots only"
            placeholder="Full legal name"
          >
          <div class="field-error"></div>
        </div>

        <!-- Field 2: Phone Number -->
        <div class="form-group">
          <label for="phone" class="form-label">
            <?= htmlspecialchars($labels['phone'] ?? 'Phone Number', ENT_QUOTES, 'UTF-8') ?> <span class="field-required">*</span>
          </label>
          <input 
            type="tel" 
            id="phone" 
            name="phone" 
            class="form-control"
            required 
            pattern="^(03[0-9]{9}|\+923[0-9]{9})$"
            title="Format: 03XXXXXXXXX or +923XXXXXXXXX"
            placeholder="03XX-XXXXXXX"
          >
          <div class="field-error"></div>
        </div>

        <!-- Field 3: Email Address -->
        <div class="form-group">
          <label for="email" class="form-label">
            <?= htmlspecialchars($labels['email'] ?? 'Email Address', ENT_QUOTES, 'UTF-8') ?> <span class="field-required">*</span>
          </label>
          <input 
            type="email" 
            id="email" 
            name="email" 
            class="form-control"
            required 
            placeholder="info@example.com"
          >
          <div class="field-error"></div>
        </div>

        <!-- Field 4: CNIC / Passport Number -->
        <div class="form-group">
          <label for="cnic_or_passport" class="form-label">
            <?= htmlspecialchars($labels['cnic_or_passport'] ?? 'CNIC / Passport Number', ENT_QUOTES, 'UTF-8') ?> <span class="field-required">*</span>
          </label>
          <input 
            type="text" 
            id="cnic_or_passport" 
            name="cnic_or_passport" 
            class="form-control"
            required 
            pattern="^([0-9]{5}-?[0-9]{7}-?[0-9]|[A-Za-z0-9]{6,9})$"
            title="13-digit CNIC (with/without dashes) or Passport Number"
            placeholder="XXXXX-XXXXXXX-X or Passport No."
          >
          <div class="field-error"></div>
        </div>

        <!-- Field 5: Mailing Address -->
        <div class="form-group">
          <label for="mailing_address" class="form-label">
            <?= htmlspecialchars($labels['mailing_address'] ?? 'Mailing Address', ENT_QUOTES, 'UTF-8') ?> <span class="field-required">*</span>
          </label>
          <textarea 
            id="mailing_address" 
            name="mailing_address" 
            class="form-control"
            required 
            rows="3" 
            minlength="10"
            placeholder="Full postal address for physical delivery of entry certificate and package documents"
          ></textarea>
          <div class="field-error"></div>
        </div>

        <!-- Field 6: Payment Screenshot (Mandatory file, max 1MB) -->
        <div class="form-group">
          <label for="payment_screenshot" class="form-label">
            <?= htmlspecialchars($labels['payment_screenshot'] ?? 'Payment Screenshot', ENT_QUOTES, 'UTF-8') ?> <span class="field-required">*</span>
          </label>
          
          <p class="section-subtitle">
            <?= htmlspecialchars($pageData['payment_instruction'] ?? 'Please deposit/transfer entry fee in below account and attach the deposit/transfer slip.', ENT_QUOTES, 'UTF-8') ?>
          </p>

          <input 
            type="file" 
            id="payment_screenshot" 
            name="payment_screenshot" 
            required 
            accept="image/png, image/jpeg, image/jpg, application/pdf"
            class="form-control"
          >
          <small class="trust-note">Supported formats: PNG, JPG, JPEG, PDF. Maximum size: 1 MB.</small>
          <div class="field-error"></div>

          <!-- Account Details Block -->
          <div class="bank-details-card">
            <div class="section-header">
              <h3 class="card-package-title">
                Designated Bank Account for Entry Fee
              </h3>
              <span class="badge-gold">
                <?= htmlspecialchars($pageData['entry_fee_text'] ?? 'Entry Fee: Rs. 500', ENT_QUOTES, 'UTF-8') ?>
              </span>
            </div>

            <div class="hero-actions">
              <!-- Bank Information Rows -->
              <div class="bank-info-col">
                <div><strong>Bank Name:</strong> <span id="bank-name-val"><?= htmlspecialchars($pageData['bank_name'] ?? 'Meezan Bank Limited', ENT_QUOTES, 'UTF-8') ?></span></div>
                <div><strong>Account Title:</strong> <span id="account-title-val"><?= htmlspecialchars($pageData['account_title'] ?? ($settings['site_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></div>
                <div>
                  <strong>Account Number:</strong> <span id="account-num-val"><?= htmlspecialchars($pageData['account_number'] ?? '01020304050607', ENT_QUOTES, 'UTF-8') ?></span>
                  <button type="button" class="btn-copy" data-target="account-num-val">Copy</button>
                </div>
                <div>
                  <strong>IBAN:</strong> <span id="iban-val"><?= htmlspecialchars($pageData['iban'] ?? 'PK00MEZN0001020304050607', ENT_QUOTES, 'UTF-8') ?></span>
                  <button type="button" class="btn-copy" data-target="iban-val">Copy</button>
                </div>
              </div>

              <!-- Payment QR Asset -->
              <div class="bank-qr-col">
                <img 
                  src="<?= htmlspecialchars($pageData['qr_image'] ?? '/assets/img/account-qr-placeholder.svg', ENT_QUOTES, 'UTF-8') ?>" 
                  alt="Payment Slip QR Code" 
                  class="bank-qr-img"
                  width="110"
                  height="110"
                >
                <div class="trust-note">Scan &amp; Transfer</div>
              </div>
            </div>
          </div>
        </div>

        <?php if (Turnstile::enabled()): ?>
        <!-- Optional bot check (config security.captcha_enabled) -->
        <div class="form-field">
          <div class="cf-turnstile" data-sitekey="<?= htmlspecialchars(Turnstile::siteKey(), ENT_QUOTES, 'UTF-8') ?>"></div>
          <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        </div>
        <?php endif; ?>

        <!-- Submit Button -->
        <div class="form-submit-wrap">
          <button 
            type="submit" 
            id="btn-submit-lucky-draw"
            class="btn btn-primary btn-block"
          >
            Submit Entry (Rs. 500) &rarr;
          </button>
          <p class="form-disclaimer">
            By submitting, you agree to our <a href="/terms">Terms</a> and <a href="/privacy-policy">Privacy Policy</a>.
          </p>
        </div>
      </form>
    </section>
  </div>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
