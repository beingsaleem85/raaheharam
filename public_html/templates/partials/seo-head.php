<?php
/**
 * Marvelous Travel Services — Complete SEO Head Partial
 * Emits optimized title, meta description, canonical, robots, OG tags,
 * and standards-compliant Schema.org JSON-LD structured data.
 */

$seo = $pageData['seo'] ?? [];
$siteName = $settings['site_name'] ?? 'Marvelous Travel Services';
$baseUrl = rtrim(Config::get('site.base_url', 'http://localhost:8000'), '/');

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

// Build JSON-LD Graph
$jsonLdGraph = [];

// 1. Organization Schema (Site-wide)
$orgLogo = $settings['logo_header'] ?? '/assets/img/logo.svg';
if (!str_starts_with($orgLogo, 'http')) {
    $orgLogo = $baseUrl . $orgLogo;
}

$orgSchema = [
    '@type' => 'Organization',
    '@id' => "{$baseUrl}/#organization",
    'name' => $siteName,
    'url' => $baseUrl,
    'logo' => $orgLogo,
    'description' => $settings['tagline'] ?? 'Trusted Umrah & Travel Services Across Pakistan',
];

// Only output address if an authentic, non-placeholder address is configured
$rawAddress = trim($settings['address'] ?? '');
if (!empty($rawAddress) && !str_contains($rawAddress, '[') && !str_contains($rawAddress, 'Office Address')) {
    $orgSchema['address'] = [
        '@type' => 'PostalAddress',
        'streetAddress' => $rawAddress,
        'addressCountry' => 'PK'
    ];
}

// Only output phone if authentic, non-placeholder phone is configured
$rawPhone = trim($settings['phone'] ?? '');
if (!empty($rawPhone) && !str_contains($rawPhone, 'XX') && !str_contains($rawPhone, '03000000000')) {
    $orgSchema['telephone'] = $rawPhone;
}

// Only output email if authentic, non-placeholder email is configured
$rawEmail = trim($settings['email'] ?? '');
if (!empty($rawEmail) && !str_contains($rawEmail, 'example.com')) {
    $orgSchema['email'] = $rawEmail;
}
$jsonLdGraph[] = $orgSchema;

// 2. WebSite Schema (SearchAction omitted since /services?q= search is not implemented)
$jsonLdGraph[] = [
    '@type' => 'WebSite',
    '@id' => "{$baseUrl}/#website",
    'url' => $baseUrl,
    'name' => $siteName,
    'description' => $settings['tagline'] ?? '',
    'publisher' => ['@id' => "{$baseUrl}/#organization"],
];

// 3. BreadcrumbList Schema (Sub-pages)
if (!empty($breadcrumbs) && is_array($breadcrumbs)) {
    $itemList = [];
    $pos = 1;
    foreach ($breadcrumbs as $b) {
        $itemUrl = str_starts_with($b['url'] ?? '', 'http') ? ($b['url'] ?? '') : ($baseUrl . ($b['url'] ?? ''));
        $itemList[] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'name' => $b['title'] ?? '',
            'item' => $itemUrl
        ];
    }
    $jsonLdGraph[] = [
        '@type' => 'BreadcrumbList',
        'itemListElement' => $itemList
    ];
}

// 4. FAQPage Schema (when FAQs are present on page)
$pageFaqs = $pageData['faqs'] ?? ($faqs ?? []);
if (!empty($pageFaqs) && is_array($pageFaqs)) {
    $faqEntities = [];
    foreach ($pageFaqs as $fq) {
        $q = trim($fq['question'] ?? $fq['q'] ?? '');
        $a = trim($fq['answer'] ?? $fq['a'] ?? '');
        if (!empty($q) && !empty($a)) {
            $faqEntities[] = [
                '@type' => 'Question',
                'name' => html_entity_decode($q, ENT_QUOTES, 'UTF-8'),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags(html_entity_decode($a, ENT_QUOTES, 'UTF-8'))
                ]
            ];
        }
    }
    if (!empty($faqEntities)) {
        $jsonLdGraph[] = [
            '@type' => 'FAQPage',
            'mainEntity' => $faqEntities
        ];
    }
}

// 5. Service Schema (on /services/*)
if ($schemaType === 'Service') {
    $serviceSchema = [
        '@type' => 'Service',
        'name' => $ogTitle,
        'description' => $metaDescription,
        'provider' => ['@id' => "{$baseUrl}/#organization"],
        'areaServed' => [
            '@type' => 'Country',
            'name' => 'Pakistan'
        ],
        'serviceType' => 'Umrah Pilgrimage & Travel Consultancy'
    ];
    $jsonLdGraph[] = $serviceSchema;
}

// 6. Article Schema (on /guides/*)
if ($schemaType === 'Article') {
    $articleSchema = [
        '@type' => 'Article',
        'headline' => $ogTitle,
        'description' => $metaDescription,
        'image' => $ogImage,
        'publisher' => ['@id' => "{$baseUrl}/#organization"],
        'author' => [
            '@type' => 'Organization',
            'name' => $siteName
        ],
        'mainEntityOfPage' => [
            '@type' => 'WebPage',
            '@id' => $canonicalUrl
        ]
    ];
    if (!empty($pageData['last_updated'])) {
        $articleSchema['dateModified'] = date('c', strtotime($pageData['last_updated']));
    }
    $jsonLdGraph[] = $articleSchema;
}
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

  <!-- PWA Manifest & Mobile Theming -->
  <link rel="manifest" href="/manifest.webmanifest">
  <meta name="theme-color" content="<?= htmlspecialchars($settings['theme_color'] ?? '#061D2F', ENT_QUOTES, 'UTF-8') ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($settings['short_name'] ?? 'MTS', ENT_QUOTES, 'UTF-8') ?>">

  <!-- Structured Data (JSON-LD) -->
  <script type="application/ld+json">
  <?= json_encode([
      '@context' => 'https://schema.org',
      '@graph' => $jsonLdGraph
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
  </script>

<?php if (!empty($settings['gsc_verification'])): ?>
  <!-- Google Search Console -->
  <meta name="google-site-verification" content="<?= htmlspecialchars($settings['gsc_verification'], ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>

<?php if (!empty($settings['ga4_id'])): ?>
  <!-- Google Analytics 4 (Placeholder Hook) -->
  <!-- GA4 Tag: <?= htmlspecialchars($settings['ga4_id'], ENT_QUOTES, 'UTF-8') ?> -->
<?php endif; ?>
