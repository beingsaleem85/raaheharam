<?php
/**
 * Marvelous Travel Services — About Page Template (Phase 2 UI)
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'About Us', 'url' => '/about']
];

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content" class="section">
  <div class="container narrow-container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>

    <article>
      <header class="article-header">
        <span class="badge-tagline">WHO WE ARE &bull; OUR PURPOSE</span>
        <h1 class="page-header-title"><?= htmlspecialchars($pageData['h1'] ?? 'About Us', ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="page-intro-text">
          <?= htmlspecialchars($pageData['intro'] ?? '', ENT_QUOTES, 'UTF-8') ?>
        </p>
      </header>

      <!-- Mission & Vision Cards -->
      <div class="about-grid">
        <div class="mission-card">
          <h2 class="scheme-card-title">Our Mission</h2>
          <p class="scheme-card-text">
            <?= htmlspecialchars($pageData['mission'] ?? '', ENT_QUOTES, 'UTF-8') ?>
          </p>
        </div>

        <div class="vision-card">
          <h2 class="scheme-card-title">Our Vision</h2>
          <p class="scheme-card-text">
            <?= htmlspecialchars($pageData['vision'] ?? '', ENT_QUOTES, 'UTF-8') ?>
          </p>
        </div>
      </div>

      <!-- Values & Dedication -->
      <section class="values-card">
        <h2 class="section-title">Values &amp; Pilgrimage Ethics</h2>
        <p class="values-text">
          <?= htmlspecialchars($pageData['team'] ?? '', ENT_QUOTES, 'UTF-8') ?>
        </p>

        <div style="margin-top: 1.5rem;">
          <h3 style="color: var(--color-primary); font-size: 1.25rem; margin-bottom: 0.75rem;">Our Core Operating Standards</h3>
          <ul style="padding-left: 1.25rem; line-height: 1.8; color: var(--color-text);">
            <li><strong>Complete Cost Transparency:</strong> Every quote itemizes government visa fees, mandatory medical insurance, confirmed hotel rates, and airport ground transport with zero hidden surcharges.</li>
            <li><strong>Specified Hotel Accommodations:</strong> We provide precise hotel names and walking distances in meters before booking, ensuring families are never misled by vague promises.</li>
            <li><strong>Family &amp; Senior Pilgrims First:</strong> Special accommodations for wheelchair assistance, connecting rooms, and high-speed rail integration between Makkah and Madinah.</li>
            <li><strong>Strict Regulatory Compliance:</strong> Operating exclusively through corporate banking channels, active taxpayer accounts, and official Saudi Ministry of Hajj &amp; Umrah accredited portals.</li>
          </ul>
        </div>
      </section>

      <!-- Callout -->
      <div class="commercial-cta-card">
        <h3 class="commercial-cta-title">Speak with an Umrah Specialist</h3>
        <p class="commercial-cta-text">
          Ready to plan your pilgrimage with personalized guidance and transparent pricing?
        </p>
        <a href="/contact" class="btn btn-accent btn-lg">
          Contact Our Consultants &rarr;
        </a>
      </div>
    </article>
  </div>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
