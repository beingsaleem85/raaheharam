<?php
/**
 * Marvelous Travel Services — Terms and Conditions Template
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'Terms and Conditions', 'url' => '/terms']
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
          <h1 class="page-header-title"><?= htmlspecialchars($pageData['h1'] ?? 'Terms and Conditions', ENT_QUOTES, 'UTF-8') ?></h1>
          <p class="trust-note">
            Operational standards, booking stipulations, and promotional rules for pilgrims across Pakistan.
          </p>
        </header>

        <div class="legal-body">
          <?php if (!empty($pageData['content'])): ?>
            <p class="section-subtitle">
              <?= htmlspecialchars($pageData['content'], ENT_QUOTES, 'UTF-8') ?>
            </p>
          <?php endif; ?>

          <h2>1. Booking &amp; Package Inclusions</h2>
          <p>All package itineraries, hotel accommodations in Makkah and Madinah, and scheduled airline flights are subject to seat availability, seasonal hotel pricing, and Saudi regulatory permissions at the date of issuance.</p>

          <h2>2. Promotional Lucky Draw Terms</h2>
          <p>The Umrah Package Lucky Draw is an optional promotional initiative featuring a nominal registration fee of Rs. 500. Registration fees are non-refundable and contribute towards draw administration. Draw winners receive the announced Umrah package following public verification.</p>

          <h2>3. Visa and Travel Documentation Compliance</h2>
          <p>Pilgrims are required to furnish passports having at least six months of remaining validity prior to the projected date of departure, alongside valid CNIC and approved health documentation required by Ministry of Hajj &amp; Umrah directives.</p>

          <h2>4. Amendments and Cancellations</h2>
          <p>Any revisions to confirmed flight dates or room types remain subject to airline fare differences and local Saudi hospitality cancellation penalties.</p>
        </div>
      </article>
    </div>
  </section>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
