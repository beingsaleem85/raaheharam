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

      <!-- Values & Team -->
      <section class="values-card">
        <h2 class="section-title">Values &amp; Dedication</h2>
        <p class="values-text">
          <?= htmlspecialchars($pageData['team'] ?? '', ENT_QUOTES, 'UTF-8') ?>
        </p>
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
