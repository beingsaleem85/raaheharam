<?php
/**
 * Marvelous Travel Services — Global Header Partial (Phase 2 UI)
 */
$siteName = $settings['site_name'] ?? 'Marvelous Travel Services';
$headerLogo = $settings['logo_header'] ?? '/assets/img/logo.svg';
$assetsVersion = $settings['assets_version'] ?? ($settings['logo_version'] ?? '1.0.0');
$navMenu = $settings['navigation_menu'] ?? [];
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<header class="site-header" role="banner">
  <div class="container header-container">
    <div class="brand-container">
      <a href="/" aria-label="<?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>">
        <img 
          src="<?= htmlspecialchars($headerLogo, ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars($assetsVersion, ENT_QUOTES, 'UTF-8') ?>" 
          alt="<?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>" 
          class="site-logo"
          width="176"
          height="44"
        >
      </a>
    </div>

    <!-- Desktop Navigation -->
    <nav class="nav-desktop-wrapper" role="navigation" aria-label="Main Navigation">
      <ul class="nav-desktop">
        <?php foreach ($navMenu as $item): 
          if (!empty($item['highlight'])) continue; // Displayed as prominent CTA
          $isActive = ($currentUri === $item['url']);
        ?>
          <li>
            <a 
              href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
              <?= $isActive ? 'aria-current="page"' : '' ?>
            >
              <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>

    <!-- Header Action Button (Lucky Draw) -->
    <div class="header-cta-group">
      <a href="/umrah-package-lucky-draw" class="btn btn-primary btn-sm">
        Lucky Draw (Rs. 500) &rarr;
      </a>
    </div>

    <!-- Mobile Menu Toggle Button -->
    <button class="mobile-menu-btn" aria-label="Toggle navigation menu" aria-expanded="false">
      &#9776;
    </button>
  </div>

  <!-- Mobile Collapsible Menu -->
  <div class="nav-mobile" aria-label="Mobile Navigation">
    <ul>
      <?php foreach ($navMenu as $item): 
        $isActive = ($currentUri === $item['url']);
      ?>
        <li>
          <a 
            href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
            <?= $isActive ? 'aria-current="page"' : '' ?>
          >
            <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</header>
