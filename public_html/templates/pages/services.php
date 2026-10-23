<?php
/**
 * Marvelous Travel Services — Services Listing Page (Phase 2 UI)
 */
$breadcrumbs = [
    ['title' => 'Home', 'url' => '/'],
    ['title' => 'Services', 'url' => '/services']
];

require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content" class="section">
  <div class="container">
    <?php require TEMPLATES_ROOT . '/partials/breadcrumbs.php'; ?>

    <header class="page-header-left">
      <span class="badge-tagline">PACKAGES &bull; VISAS &bull; HOTELS &bull; FLIGHTS</span>
      <h1 class="page-header-title"><?= htmlspecialchars($pageData['h1'] ?? 'Umrah & Travel Services Across Pakistan', ENT_QUOTES, 'UTF-8') ?></h1>
      <p class="page-header-intro">
        <?= htmlspecialchars($pageData['intro'] ?? 'Explore our full suite of Umrah packages, visa facilitation, flight ticketing, hotel reservations, and tour itineraries.', ENT_QUOTES, 'UTF-8') ?>
      </p>
    </header>

    <!-- Main Pillar Feature (Umrah Packages) -->
    <?php if (!empty($services['umrah-packages'])): 
      $pillar = $services['umrah-packages'];
    ?>
    <section class="pillar-hero-box">
      <div class="pillar-hero-content">
        <span class="badge-gold">&#9733; Core Pilgrimage Offering</span>
        <h2 class="pillar-hero-title"><?= htmlspecialchars($pillar['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="pillar-hero-desc">
          <?= htmlspecialchars($pillar['short_description'], ENT_QUOTES, 'UTF-8') ?>
        </p>
        <a href="/services/umrah-packages" class="btn btn-accent btn-lg">
          Explore All Umrah Package Tiers &rarr;
        </a>
      </div>
      <div>
        <div class="pillar-hero-icon">
          &#9770;
        </div>
      </div>
    </section>
    <?php endif; ?>

    <!-- All Offerings Grid -->
    <section>
      <div class="section-header">
        <div>
          <h2 class="section-title">All Service Categories</h2>
          <p class="section-subtitle">Select an offering below for detailed specifications and booking guidance.</p>
        </div>
      </div>

      <div class="grid-3">
        <?php foreach ($services as $slug => $service): 
          if ($slug === 'umrah-packages') continue; // Featured above
          $isCluster = (!empty($service['type']) && $service['type'] === 'cluster');
        ?>
          <article class="card-package">
            <div class="card-package-media">
              <span class="<?= $isCluster ? 'badge-gold' : 'badge-sky' ?> card-floating-badge">
                <?= $isCluster ? '&#9733; Package Tier' : 'Direct Service' ?>
              </span>
              <svg width="100%" height="100%" viewBox="0 0 360 200" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="360" height="200" fill="#E0F2FE"/>
                <text x="50%" y="50%" font-family="system-ui" font-size="13" fill="#0284C7" text-anchor="middle" dy=".3em"><?= htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8') ?></text>
              </svg>
            </div>
            <div class="card-package-body">
              <h3 class="card-package-title">
                <a href="/services/<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" class="link-inherit">
                  <?= htmlspecialchars($service['title'], ENT_QUOTES, 'UTF-8') ?>
                </a>
              </h3>
              <p class="card-package-desc">
                <?= htmlspecialchars($service['short_description'], ENT_QUOTES, 'UTF-8') ?>
              </p>
              <div class="card-package-footer">
                <span class="badge-sky">View Itinerary &amp; Details</span>
                <a href="/services/<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>" class="btn-arrow" aria-label="Details">&rarr;</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  </div>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
