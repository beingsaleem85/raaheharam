<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Editor Dashboard | <?= htmlspecialchars($settings['site_name'] ?? 'Marvelous Travel Services') ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="/assets/css/variables.css">
  <link rel="stylesheet" href="/assets/css/main.css">
</head>
<body class="admin-dashboard-body">
  <div class="admin-dashboard-container">
    <header class="admin-dashboard-header">
      <div class="brand-container">
        <img src="<?= htmlspecialchars($settings['logo_header'] ?? '/assets/img/logo.svg') ?>?v=<?= htmlspecialchars($settings['assets_version'] ?? '1.0.0') ?>" alt="Logo" class="site-logo">
        <div>
          <h1 class="card-package-title">Website Editor Dashboard (Shell)</h1>
          <p class="trust-note">Content &amp; SEO Administration</p>
        </div>
      </div>
      <div class="hero-actions">
        <a href="/" target="_blank" class="btn btn-outline btn-sm">View Website &rarr;</a>
        <a href="/admin-editor" class="btn btn-sm btn-primary">Logout</a>
      </div>
    </header>

    <div class="admin-dashboard-alert">
      This is the Phase 1 &amp; 2 dashboard skeleton. Live in-place editing, preview panels, version history, and Supabase data synchronization will be wired in Phase 5.
    </div>

    <h2 class="section-title">Management Sections</h2>
    <div class="admin-dashboard-grid">
      <div class="admin-module-card">
        <h3 class="admin-module-title">Pages</h3>
        <p class="admin-module-desc">Manage Home, About, FAQs, Contact, and Legal pages</p>
      </div>
      <div class="admin-module-card">
        <h3 class="admin-module-title">Services (15)</h3>
        <p class="admin-module-desc">Manage Pillars, Tiers, Durations, Seasons, and Standalone services</p>
      </div>
      <div class="admin-module-card">
        <h3 class="admin-module-title">Guides (14)</h3>
        <p class="admin-module-desc">Manage Pillars, Clusters, How-To, and Visa Guides</p>
      </div>
      <div class="admin-module-card">
        <h3 class="admin-module-title">FAQs</h3>
        <p class="admin-module-desc">Edit question &amp; answer repository and structured data</p>
      </div>
      <div class="admin-module-card">
        <h3 class="admin-module-title">Lucky Draw</h3>
        <p class="admin-module-desc">Bank details, description, fee, copy, and entry management</p>
      </div>
      <div class="admin-module-card">
        <h3 class="admin-module-title">Media Manager</h3>
        <p class="admin-module-desc">Upload, logo replacement, WebP image generation</p>
      </div>
      <div class="admin-module-card">
        <h3 class="admin-module-title">Brand &amp; Settings</h3>
        <p class="admin-module-desc">Site name, colors, SEO defaults, app download configuration</p>
      </div>
    </div>
  </div>
</body>
</html>
