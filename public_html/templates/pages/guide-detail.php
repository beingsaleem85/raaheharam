<?php
/**
 * Marvelous Travel Services — Dynamic Guide Detail Template (Phase 2 UI)
 */
$isCluster = (!empty($pageData['type']) && $pageData['type'] === 'cluster');
$parentSlug = $pageData['parent'] ?? null;
$parentGuide = $parentSlug ? ContentRepository::getGuide($parentSlug) : null;

$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'Guides', 'url' => '/guides']
];

if ($parentGuide) {
    $breadcrumbs[] = ['title' => $parentGuide['title'], 'url' => '/guides/' . $parentSlug];
}
$breadcrumbs[] = ['title' => $pageData['title'], 'url' => ''];

// Prepare related links
$relatedLinks = [];
if (!empty($pageData['related']) && is_array($pageData['related'])) {
    foreach ($pageData['related'] as $relSlug) {
        $relGuide = ContentRepository::getGuide($relSlug);
        if ($relGuide) {
            $relatedLinks[] = [
                'title' => $relGuide['title'],
                'url' => '/guides/' . $relSlug
            ];
        }
    }
}

$faqsList = $pageData['faqs'] ?? [];

$guideSlug = $slug ?? ($pageData['id'] ?? '');
$richBody = ContentRepository::getBody('guides', $guideSlug);
$toc = ContentRepository::getTableOfContents($richBody);

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content" class="section">
  <div class="container detail-container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>

    <article>
      <header class="detail-header">
        <?php if ($isCluster && $parentGuide): ?>
          <span class="badge-sky">
            Part of <?= htmlspecialchars($parentGuide['title'], ENT_QUOTES, 'UTF-8') ?>
          </span>
        <?php endif; ?>
        <h1 class="page-header-title">
          <?= htmlspecialchars($pageData['title'], ENT_QUOTES, 'UTF-8') ?>
        </h1>
        
        <div class="article-meta-row">
          <?php if (!empty($pageData['author'])): ?>
            <span>Written by: <strong><?= htmlspecialchars($pageData['author'], ENT_QUOTES, 'UTF-8') ?></strong></span>
          <?php endif; ?>
          <?php if (!empty($pageData['last_updated'])): ?>
            <span>Last Updated: <time datetime="<?= htmlspecialchars($pageData['last_updated'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($pageData['last_updated'], ENT_QUOTES, 'UTF-8') ?></time></span>
          <?php endif; ?>
        </div>
      </header>

      <!-- Key Takeaway Box -->
      <div class="key-takeaway-box">
        <div class="key-takeaway-label">Key Takeaway &bull; Summary</div>
        <p class="key-takeaway-text">
          <?= htmlspecialchars($pageData['excerpt'], ENT_QUOTES, 'UTF-8') ?>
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

      <!-- Main Rich Body Content -->
      <div class="article-body-card guide-rich-body">
        <?php if (!empty($richBody)): ?>
          <?= $richBody ?>
        <?php else: ?>
          <p class="section-subtitle"><?= htmlspecialchars($pageData['body'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
      </div>

      <!-- Related Guidance Block -->
      <?php 
      $relatedHeading = $isCluster ? "More in This Guide Series" : "Sub-Topics & Detailed Guides";
      require TEMPLATES_ROOT . '/partials/related-links.php'; 
      ?>

      <!-- FAQ Block -->
      <?php require TEMPLATES_ROOT . '/partials/faq-block.php'; ?>

      <!-- Commercial CTA Card -->
      <div class="commercial-cta-card">
        <span class="badge-gold">&#9733; Ready to Embark?</span>
        <h2 class="commercial-cta-title">Planning Your Umrah Journey?</h2>
        <p class="commercial-cta-text">
          Our team provides end-to-end assistance from visa facilitation and air ticketing to luxury and budget hotel bookings.
        </p>
        <a href="/contact" class="btn btn-accent btn-lg">
          Inquire for Packages &rarr;
        </a>
      </div>
    </article>
  </div>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
