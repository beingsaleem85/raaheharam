<?php
/**
 * Marvelous Travel Services — Dynamic Service Detail Template (Phase 2 UI)
 */
$isCluster = (!empty($pageData['type']) && $pageData['type'] === 'cluster');
$parentSlug = $pageData['parent'] ?? null;
$parentService = $parentSlug ? ContentRepository::getService($parentSlug) : null;

$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'Services', 'url' => '/services']
];

if ($parentService) {
    $breadcrumbs[] = ['title' => $parentService['title'], 'url' => '/services/' . $parentSlug];
}
$breadcrumbs[] = ['title' => $pageData['title'], 'url' => ''];

// Prepare related links
$relatedLinks = [];
if (!empty($pageData['related']) && is_array($pageData['related'])) {
    foreach ($pageData['related'] as $relSlug) {
        $relService = ContentRepository::getService($relSlug);
        if ($relService) {
            $relatedLinks[] = [
                'title' => $relService['title'],
                'url' => '/services/' . $relSlug
            ];
        }
    }
}

$faqsList = $pageData['faqs'] ?? [];

$serviceSlug = $slug ?? ($pageData['id'] ?? '');
$richBody = ContentRepository::getBody('services', $serviceSlug);
$toc = ContentRepository::getTableOfContents($richBody);

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content" class="section">
  <div class="container detail-container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>

    <article>
      <header class="detail-header">
        <?php if ($isCluster && $parentService): ?>
          <span class="badge-sky">
            Part of <?= htmlspecialchars($parentService['title'], ENT_QUOTES, 'UTF-8') ?>
          </span>
        <?php endif; ?>
        <h1 class="page-header-title"><?= htmlspecialchars($pageData['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($pageData['last_updated'])): ?>
          <p class="trust-note">
            Last updated: <time datetime="<?= htmlspecialchars($pageData['last_updated'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($pageData['last_updated'], ENT_QUOTES, 'UTF-8') ?></time>
          </p>
        <?php endif; ?>
      </header>

      <!-- Overview Box -->
      <div class="detail-summary-box">
        <h2 class="detail-summary-title">Service Summary</h2>
        <p class="detail-summary-lead">
          <?= htmlspecialchars($pageData['short_description'], ENT_QUOTES, 'UTF-8') ?>
        </p>
      </div>

      <!-- Table of Contents (if 3+ sections) -->
      <?php if (count($toc) >= 3): ?>
        <nav class="toc-box" aria-label="Table of Contents">
          <div class="toc-title">Table of Contents</div>
          <ul class="toc-list">
            <?php foreach ($toc as $item): ?>
              <li><a href="#<?= htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php endforeach; ?>
          </ul>
        </nav>
      <?php endif; ?>

      <!-- Detailed Rich Body Content -->
      <?php if (!empty($richBody)): ?>
        <div class="article-body-card service-rich-body">
          <?= $richBody ?>
        </div>
      <?php endif; ?>

      <!-- Key Package Features -->
      <?php if (!empty($pageData['features'])): ?>
        <section class="section-sm">
          <h2 class="section-title">Key Features &amp; Inclusions</h2>
          <div class="features-grid">
            <?php foreach ($pageData['features'] as $feat): ?>
              <div class="feature-item">
                <span class="feature-check">&#10003;</span>
                <span class="feature-text"><?= htmlspecialchars($feat, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <!-- Action Callout Box -->
      <div class="action-callout-box">
        <span class="badge-gold">&#9733; Dedicated Support</span>
        <h2 class="action-callout-title">Interested in this Package?</h2>
        <p class="action-callout-text">
          Get in touch with an MTS consultant for custom departures, family room arrangements, and exact price quotes.
        </p>
        <a href="/contact" class="btn btn-accent btn-lg">
          Inquire or Book Now &rarr;
        </a>
      </div>

      <!-- Related Links Block (Pillar <-> Cluster) -->
      <?php 
      $relatedHeading = $isCluster ? "More Options under {$parentService['title']}" : "Explore Specific Package Tiers & Durations";
      require TEMPLATES_ROOT . '/partials/related-links.php'; 
      ?>

      <!-- FAQs Block -->
      <?php require TEMPLATES_ROOT . '/partials/faq-block.php'; ?>
    </article>
  </div>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
