<?php
/**
 * Marvelous Travel Services — Privacy Policy Template
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'Privacy Policy', 'url' => '/privacy-policy']
];

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content">
  <div class="container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>
  </div>

  <section class="section">
    <div class="container narrow-container">
      <article class="legal-card">
        <header class="legal-header">
          <h1 class="page-header-title"><?= htmlspecialchars($pageData['h1'] ?? 'Privacy Policy', ENT_QUOTES, 'UTF-8') ?></h1>
          <p class="trust-note">
            Commitment to pilgrim data confidentiality and transparent communication across Pakistan.
          </p>
        </header>

        <div class="legal-body">
          <?php if (!empty($pageData['content'])): ?>
            <p class="section-subtitle">
              <?= htmlspecialchars($pageData['content'], ENT_QUOTES, 'UTF-8') ?>
            </p>
          <?php endif; ?>

          <h2>1. Information Collection</h2>
          <p>We collect personal information such as applicant name, contact phone number, email address, CNIC or passport details, and residential city solely to arrange Umrah travel packages, process visa endorsements, and verify promotional entries.</p>

          <h2>2. Payment &amp; Transaction Slips</h2>
          <p>Uploaded banking receipts and transaction screenshots are used exclusively to corroborate package deposits or promotional draw participation fees with designated bank branches. Financial slips are held securely and are never shared with unauthorized external entities.</p>

          <h2>3. Communications &amp; Travel Advisories</h2>
          <p>Your verified phone number and email address receive essential travel updates, Saudi regulatory notices, hotel booking vouchers, and promotional result notifications.</p>

          <h2>4. Data Retention and Security</h2>
          <p>We maintain strict administrative and electronic protocols to safeguard all sensitive pilgrim records against unauthorized alteration or disclosure.</p>
        </div>
      </article>
    </div>
  </section>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
