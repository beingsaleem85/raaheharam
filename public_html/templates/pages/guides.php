<?php
/**
 * Marvelous Travel Services — Guides Listing Page (Phase 2 UI)
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'Guides', 'url' => '/guides']
];

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content" class="section">
  <div class="container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>

    <header class="page-header-left">
      <span class="badge-tagline">KNOWLEDGE &bull; PILLARS &bull; RULES &bull; TRUST</span>
      <h1 class="page-header-title"><?= htmlspecialchars($pageData['h1'] ?? 'Umrah Guides & Educational Resources', ENT_QUOTES, 'UTF-8') ?></h1>
      <p class="page-header-intro">
        Comprehensive, authentic guidance for Pakistani pilgrims. Learn about Saudi visa regulations, costs, step-by-step rituals, and how to verify legitimate travel agencies.
      </p>
    </header>

    <div class="grid-3">
      <?php foreach ($guides as $slug => $guide): 
        $isPillar = (!empty($guide['type']) && $guide['type'] === 'pillar');
      ?>
        <article class="card-package <?= $isPillar ? 'card-pillar-guide' : '' ?>">
          <div class="card-package-media card-package-media-wide">
            <span class="<?= $isPillar ? 'badge-gold' : 'badge-sky' ?> card-floating-badge">
              <?= $isPillar ? '&#9733; Pillar Guide' : 'In-Depth Article' ?>
            </span>
            <svg width="100%" height="100%" viewBox="0 0 360 180" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
              <defs>
                <linearGradient id="guide-grad-<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" x1="0%" y1="0%" x2="100%" y2="100%">
                  <stop offset="0%" stop-color="#E0F2FE"/>
                  <stop offset="100%" stop-color="#BAE6FD"/>
                </linearGradient>
                <pattern id="grid-pat-<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" width="20" height="20" patternUnits="userSpaceOnUse">
                  <path d="M 20 0 L 0 0 0 20" fill="none" stroke="#0284C7" stroke-width="0.5" stroke-opacity="0.15"/>
                </pattern>
              </defs>
              <rect width="360" height="180" fill="url(#guide-grad-<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>)"/>
              <rect width="360" height="180" fill="url(#grid-pat-<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>)"/>
              <g transform="translate(164, 72)" stroke="#0284C7" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 3h7a3 3 0 0 1 3 3v14a2 2 0 0 0-2-2H2z"/>
                <path d="M22 3h-7a3 3 0 0 0-3 3v14a2 2 0 0 1 2-2h8z"/>
              </g>
            </svg>
          </div>
          <div class="card-package-body">
            <h2 class="card-guide-title">
              <a href="/guides/<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" class="link-inherit">
                <?= htmlspecialchars($guide['title'], ENT_QUOTES, 'UTF-8') ?>
              </a>
            </h2>
            <p class="card-package-desc">
              <?= htmlspecialchars($guide['excerpt'], ENT_QUOTES, 'UTF-8') ?>
            </p>
            <div class="card-package-footer">
              <span class="trust-note">
                <?= !empty($guide['last_updated']) ? htmlspecialchars($guide['last_updated'], ENT_QUOTES, 'UTF-8') : 'Updated' ?>
              </span>
              <a href="/guides/<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" class="btn-arrow" aria-label="Read Guide">&rarr;</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
