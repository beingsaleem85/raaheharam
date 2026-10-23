<?php
/**
 * Marvelous Travel Services — FAQs Page Template (Phase 2 UI)
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'FAQs', 'url' => '/faqs']
];

$faqsList = $pageData['faq_list'] ?? [];

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content" class="section">
  <div class="container narrow-container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>

    <header class="article-header">
      <span class="badge-tagline">QUESTIONS &bull; ANSWERS &bull; CLARITY</span>
      <h1 class="page-header-title">
        <?= htmlspecialchars($pageData['h1'] ?? 'Frequently Asked Questions', ENT_QUOTES, 'UTF-8') ?>
      </h1>
      <p class="page-intro-text">
        <?= htmlspecialchars($pageData['intro'] ?? '', ENT_QUOTES, 'UTF-8') ?>
      </p>
    </header>

    <?php require TEMPLATES_ROOT . '/partials/faq-block.php'; ?>

    <div class="cta-banner-card">
      <h3 class="section-title">Still have specific questions?</h3>
      <p class="section-subtitle">
        Our team is available to assist you with customized itineraries and real-time guidance.
      </p>
      <div class="form-submit-wrap">
        <a href="/contact" class="btn btn-primary">
          Contact Us Directly &rarr;
        </a>
      </div>
    </div>
  </div>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
