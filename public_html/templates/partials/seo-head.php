<?php
/**
 * Marvelous Travel Services — SEO Head Partial
 * 
 * Emits optimized title, meta description, canonical, robots, OG tags,
 * and handles length limits and fallbacks.
 */

$seo = $pageData['seo'] ?? [];
$siteName = $settings['site_name'] ?? 'Marvelous Travel Services';
$baseUrl = rtrim(Config::get('site.base_url', 'http://localhost'), '/');

// Title fallback & limit (<= 60 chars)
$rawTitle = !empty($seo['seo_title']) ? $seo['seo_title'] : (($pageData['title'] ?? 'Welcome') . ' | ' . $siteName);
$rawTitle = html_entity_decode($rawTitle, ENT_QUOTES, 'UTF-8');
$pageTitle = mb_strimwidth($rawTitle, 0, 60, '');

// Description fallback & limit (<= 155 chars)
$rawDesc = !empty($seo['meta_description']) ? $seo['meta_description'] : ($pageData['intro'] ?? $settings['tagline'] ?? 'Umrah packages and travel services from Pakistan.');
$rawDesc = html_entity_decode($rawDesc, ENT_QUOTES, 'UTF-8');
$metaDescription = mb_strimwidth($rawDesc, 0, 155, '');

// Canonical URL
$canonicalPath = $seo['canonical_url'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$canonicalUrl = $baseUrl . '/' . ltrim($canonicalPath, '/');
if ($canonicalPath === '/') {
    $canonicalUrl = $baseUrl . '/';
}

// Robots directive
$robots = $seo['robots'] ?? 'index, follow';

// Open Graph & Twitter assets
$ogTitle = !empty($seo['og_title']) ? $seo['og_title'] : $pageTitle;
$ogTitle = html_entity_decode($ogTitle, ENT_QUOTES, 'UTF-8');
$ogDesc = !empty($seo['og_description']) ? $seo['og_description'] : $metaDescription;
$ogDesc = html_entity_decode($ogDesc, ENT_QUOTES, 'UTF-8');
$ogImage = !empty($seo['og_image']) ? $seo['og_image'] : ($settings['default_og_image'] ?? '/assets/img/hero-placeholder.svg');
if (!str_starts_with($ogImage, 'http')) {
    $ogImage = $baseUrl . $ogImage;
}
$schemaType = $seo['schema_type'] ?? 'WebPage';

// Favicon and Apple Touch Icon from settings
$favicon = $settings['favicon'] ?? '/assets/img/favicon.svg';
$appleTouchIcon = $settings['apple_touch_icon'] ?? '/assets/img/favicon.svg';
$assetsVersion = $settings['assets_version'] ?? ($settings['logo_version'] ?? '1.0.0');
?>
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="<?= htmlspecialchars($metaDescription, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="robots" content="<?= htmlspecialchars($robots, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="<?= htmlspecialchars($schemaType === 'Article' ? 'article' : 'website', ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:site_name" content="<?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:title" content="<?= htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Twitter Cards -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= htmlspecialchars($ogTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($ogDesc, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="twitter:image" content="<?= htmlspecialchars($ogImage, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Icons from Settings -->
  <link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars($favicon, ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars($assetsVersion, ENT_QUOTES, 'UTF-8') ?>">
  <link rel="apple-touch-icon" href="<?= htmlspecialchars($appleTouchIcon, ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars($assetsVersion, ENT_QUOTES, 'UTF-8') ?>">

  <!-- Structured Data JSON-LD Placeholder (Full schemas injected in Phase 3) -->
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "<?= htmlspecialchars($schemaType, ENT_QUOTES, 'UTF-8') ?>",
    "name": "<?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>",
    "url": "<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>"
  }
  </script>

<?php if (!empty($settings['gsc_verification'])): ?>
  <!-- Google Search Console -->
  <meta name="google-site-verification" content="<?= htmlspecialchars($settings['gsc_verification'], ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>

<?php if (!empty($settings['ga4_id'])): ?>
  <!-- Google Analytics 4 (Placeholder Hook) -->
  <!-- GA4 Tag: <?= htmlspecialchars($settings['ga4_id'], ENT_QUOTES, 'UTF-8') ?> -->
<?php endif; ?>
