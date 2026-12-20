<?php
/**
 * Marvelous Travel Services — Admin Editor Interactive Dashboard
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

AdminAuth::requireAuth();

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    AdminAuth::logout();
    header('Location: /admin-editor');
    exit;
}

$currentUser = AdminAuth::user();
$hasDraft = ContentRepository::hasDraft();
$content = ContentRepository::getDraftContent();

$settings = $content['settings'] ?? [];
$pages = $content['pages'] ?? [];
$services = $content['services'] ?? [];
$guides = $content['guides'] ?? [];
// Body HTML is read here on the server. storage/ is blocked from the web (Apache and Vercel),
// so the browser must never fetch these files itself.
$bodies = ['services' => [], 'guides' => []];
foreach ($services as $svc) {
    if (!empty($svc['slug'])) $bodies['services'][$svc['slug']] = ContentRepository::getBody('services', $svc['slug'], false);
}
foreach ($guides as $gd) {
    if (!empty($gd['slug'])) $bodies['guides'][$gd['slug']] = ContentRepository::getBody('guides', $gd['slug'], false);
}
$faqs = $content['pages']['faqs']['faq_list'] ?? [];
$signoffs = $content['review_signoff'] ?? [];
$redirects = ContentRepository::getRedirects();

// Lucky Draw entries & settings
$ldFile = STORAGE_ROOT . '/data/lucky_draw_entries.json';
$ldEntries = file_exists($ldFile) ? (json_decode(file_get_contents($ldFile), true) ?: []) : [];
$ldSettings = $settings['lucky_draw'] ?? [];

// Versions
$versions = ContentRepository::getVersions();

// Media files with usage
$mediaList = ContentRepository::getMediaList();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard | <?= htmlspecialchars($settings['site_name'] ?? 'MTS', ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="/assets/css/variables.css">
  <link rel="stylesheet" href="/assets/css/main.css">
  <style>
    .admin-layout {
      display: flex;
      min-height: 100vh;
      background: #F8FAFC;
    }
    .admin-sidebar {
      width: 260px;
      background: #061D2F;
      color: #FFFFFF;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
    }
    .admin-sidebar-header {
      padding: 1.5rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }
    .admin-nav {
      list-style: none;
      padding: 1rem 0;
      margin: 0;
      flex-grow: 1;
      overflow-y: auto;
    }
    .admin-nav li a {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.75rem 1.5rem;
      color: #94A3B8;
      text-decoration: none;
      font-size: 0.92rem;
      font-weight: 500;
      transition: all 0.2s ease;
    }
    .admin-nav li a:hover,
    .admin-nav li a.active {
      color: #FFFFFF;
      background: rgba(2, 132, 199, 0.2);
      border-left: 4px solid #0284C7;
    }
    .admin-main {
      flex-grow: 1;
      display: flex;
      flex-direction: column;
      min-width: 0;
    }
    .admin-header {
      background: #FFFFFF;
      border-bottom: 1px solid #E2E8F0;
      padding: 1rem 2rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      flex-wrap: wrap;
    }
    .admin-content-area {
      padding: 2rem;
      flex-grow: 1;
      overflow-y: auto;
    }
    .admin-card {
      background: #FFFFFF;
      border: 1px solid #E2E8F0;
      border-radius: 12px;
      padding: 1.75rem;
      margin-bottom: 2rem;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .admin-card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.25rem;
      flex-wrap: wrap;
      gap: 1rem;
    }
    .tab-pane {
      display: none;
    }
    .tab-pane.active {
      display: block;
    }
    .form-group {
      margin-bottom: 1.25rem;
    }
    .form-label {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-weight: 600;
      margin-bottom: 0.5rem;
      font-size: 0.9rem;
      color: #1E293B;
    }
    .char-counter {
      font-size: 0.78rem;
      font-weight: 600;
      padding: 0.15rem 0.5rem;
      border-radius: 4px;
    }
    .char-counter.optimal { background: #DCFCE7; color: #166534; }
    .char-counter.warning { background: #FEF3C7; color: #92400E; }
    .char-counter.excess  { background: #FEE2E2; color: #991B1B; }

    .cannibal-alert {
      display: none;
      background: #FFFBEB;
      border: 1px solid #FDE68A;
      color: #92400E;
      padding: 0.75rem 1rem;
      border-radius: 8px;
      font-size: 0.88rem;
      margin-top: 0.5rem;
    }

    /* Google SERP Snippet Preview */
    .serp-preview-box {
      background: #FFFFFF;
      border: 1px solid #E2E8F0;
      border-radius: 8px;
      padding: 1.25rem;
      margin: 1.5rem 0;
      max-width: 600px;
    }
    .serp-toggle-bar {
      display: flex;
      gap: 0.5rem;
      margin-bottom: 1rem;
    }
    .serp-toggle-btn {
      font-size: 0.8rem;
      padding: 0.25rem 0.75rem;
      border: 1px solid #CBD5E1;
      background: #F8FAFC;
      border-radius: 4px;
      cursor: pointer;
    }
    .serp-toggle-btn.active {
      background: #0284C7;
      color: #FFFFFF;
      border-color: #0284C7;
    }
    .serp-card {
      font-family: Arial, sans-serif;
    }
    .serp-card.mobile {
      max-width: 360px;
      border: 1px dashed #CBD5E1;
      padding: 0.75rem;
      border-radius: 8px;
    }
    .serp-breadcrumb {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      font-size: 0.8rem;
      color: #202124;
      margin-bottom: 0.25rem;
    }
    .serp-favicon {
      width: 16px;
      height: 16px;
      border-radius: 50%;
    }
    .serp-title {
      font-size: 1.2rem;
      color: #1a0dab;
      line-height: 1.3;
      margin: 0.2rem 0;
      cursor: pointer;
      text-decoration: none;
      display: block;
    }
    .serp-title:hover {
      text-decoration: underline;
    }
    .serp-snippet {
      font-size: 0.88rem;
      color: #4d5156;
      line-height: 1.4;
      margin: 0;
    }

    .admin-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.9rem;
    }
    .admin-table th, .admin-table td {
      padding: 0.75rem 1rem;
      border-bottom: 1px solid #E2E8F0;
      text-align: left;
    }
    .admin-table th {
      background: #F8FAFC;
      font-weight: 600;
      color: #475569;
    }

    .badge-pill {
      display: inline-block;
      padding: 0.2rem 0.6rem;
      border-radius: 9999px;
      font-size: 0.75rem;
      font-weight: 600;
    }
    .badge-verified { background: #DCFCE7; color: #166534; }
    .badge-pending  { background: #FEF3C7; color: #92400E; }
    .badge-danger   { background: #FEE2E2; color: #991B1B; }

    .draft-alert-banner {
      background: #FEF3C7;
      border-left: 4px solid #F59E0B;
      color: #92400E;
      padding: 0.9rem 1.25rem;
      border-radius: 4px;
      margin-bottom: 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 1rem;
    }

    .grid-2col {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.5rem;
    }

    .media-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 1.25rem;
    }
    .media-card {
      border: 1px solid #E2E8F0;
      border-radius: 8px;
      padding: 0.75rem;
      text-align: center;
      background: #FFFFFF;
      position: relative;
    }

    @media (max-width: 900px) {
      .admin-layout {
        flex-direction: column;
      }
      .admin-sidebar {
        width: 100%;
      }
      .grid-2col {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <div class="admin-layout">
    <!-- Sidebar -->
    <aside class="admin-sidebar">
      <div class="admin-sidebar-header">
        <span style="font-size: 1.5rem;">⚙️</span>
        <div>
          <div style="font-weight: 700; font-size: 1.05rem;"><?= htmlspecialchars($settings['short_name'] ?? 'MTS', ENT_QUOTES, 'UTF-8') ?> CMS</div>
          <div style="font-size: 0.75rem; color: #0284C7;">Authenticated: <?= htmlspecialchars($currentUser['username'] ?? 'admin', ENT_QUOTES, 'UTF-8') ?></div>
        </div>
      </div>
      <ul class="admin-nav">
        <li><a href="#pages" class="nav-tab-link active" data-tab="pages">📄 Core Pages</a></li>
        <li><a href="#services" class="nav-tab-link" data-tab="services">🕋 Services (<?= count($services) ?>)</a></li>
        <li><a href="#guides" class="nav-tab-link" data-tab="guides">📚 Guides (<?= count($guides) ?>)</a></li>
        <li><a href="#redirects" class="nav-tab-link" data-tab="redirects">🔀 301 Redirects</a></li>
        <li><a href="#luckydraw" class="nav-tab-link" data-tab="luckydraw">🎁 Lucky Draw CMS</a></li>
        <li><a href="#brand" class="nav-tab-link" data-tab="brand">🏢 Brand &amp; Logos</a></li>
        <li><a href="#media" class="nav-tab-link" data-tab="media">🖼️ Media Manager</a></li>
        <li><a href="#faqs" class="nav-tab-link" data-tab="faqs">❓ FAQs (<?= count($faqs) ?>)</a></li>
        <li><a href="#signoff" class="nav-tab-link" data-tab="signoff">📜 Scholar Sign-Off</a></li>
        <li><a href="#versions" class="nav-tab-link" data-tab="versions">⏱️ Version History</a></li>
      </ul>
      <div style="padding: 1rem 1.5rem; font-size: 0.75rem; color: #64748B; border-top: 1px solid rgba(255,255,255,0.1);">
        Assets Ver: <code><?= htmlspecialchars($settings['assets_version'] ?? '1.0', ENT_QUOTES, 'UTF-8') ?></code>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="admin-main">
      <header class="admin-header">
        <div>
          <h2 id="current-tab-title" style="margin: 0; font-size: 1.35rem; color: #0F172A;">Core Pages Management</h2>
          <span id="draft-status-badge" class="badge-pill badge-pending" style="display: <?= $hasDraft ? 'inline-block' : 'none' ?>; margin-top: 0.25rem;">Draft Active</span>
        </div>
        <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
          <a href="/" target="_blank" class="btn btn-outline btn-sm">View Website &rarr;</a>
          <button id="btn-publish-all" class="btn btn-primary btn-sm" <?= !$hasDraft ? 'disabled' : '' ?>>
            Publish to Live &#9650;
          </button>
          <a href="/admin-editor/dashboard?action=logout" class="btn btn-outline btn-sm" style="color: #EF4444; border-color: #FCA5A5;">
            Logout
          </a>
        </div>
      </header>

      <div class="admin-content-area">
        <!-- Draft Alert Banner -->
        <div id="draft-banner" class="draft-alert-banner" style="display: <?= $hasDraft ? 'flex' : 'none' ?>;">
          <div>
            <strong>You have pending unpublished draft changes.</strong> Live website visitors continue seeing published content until you click "Publish to Live".
          </div>
          <div style="display: flex; gap: 0.5rem;">
            <button id="btn-discard-draft" class="btn btn-sm" style="background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569;">
              Discard Draft
            </button>
          </div>
        </div>

        <input type="hidden" id="admin_csrf_token" value="<?= htmlspecialchars(CSRF::getToken(), ENT_QUOTES, 'UTF-8') ?>">

        <!-- ========================================== -->
        <!-- TAB 1: CORE PAGES                          -->
        <!-- ========================================== -->
        <section id="tab-pages" class="tab-pane active">
          <div class="admin-card">
            <div class="admin-card-header">
              <div>
                <h3 style="margin: 0;">Core Page Headings &amp; SEO Meta</h3>
                <p class="trust-note" style="margin: 0.25rem 0 0 0;">Manage titles, H1 headlines, keywords, and live SERP previews for core pages.</p>
              </div>
              <div>
                <label for="page-select" style="font-size: 0.85rem; font-weight: 600; margin-right: 0.5rem;">Select Page:</label>
                <select id="page-select" class="form-control" style="display: inline-block; width: auto; max-width: 260px;">
                  <?php foreach ($pages as $pKey => $pData): ?>
                    <option value="<?= htmlspecialchars($pKey, ENT_QUOTES, 'UTF-8') ?>">
                      <?= htmlspecialchars(ucfirst($pKey), ENT_QUOTES, 'UTF-8') ?> (/<?= $pKey === 'home' ? '' : $pKey ?>)
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <form id="form-edit-page">
              <div class="grid-2col">
                <div>
                  <div class="form-group">
                    <label class="form-label">
                      <span>Page Title (&lt;title&gt;)</span>
                      <span id="p_title_cnt" class="char-counter optimal">0 / 60</span>
                    </label>
                    <input type="text" id="p_title" class="form-control" value="<?= htmlspecialchars($pages['home']['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">H1 Headline</label>
                    <input type="text" id="p_h1" class="form-control" value="<?= htmlspecialchars($pages['home']['h1'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Focus Keyword</label>
                    <input type="text" id="p_focus_keyword" class="form-control" value="<?= htmlspecialchars($pages['home']['seo']['primary_keyword'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <div id="p_cannibal_alert" class="cannibal-alert"></div>
                  </div>
                </div>

                <div>
                  <div class="form-group">
                    <label class="form-label">
                      <span>Meta Description</span>
                      <span id="p_meta_cnt" class="char-counter optimal">0 / 155</span>
                    </label>
                    <textarea id="p_meta_desc" class="form-control" rows="3"><?= htmlspecialchars($pages['home']['seo']['meta_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Robots Index Tag</label>
                    <select id="p_robots" class="form-control">
                      <option value="index, follow" selected>index, follow (Default - Recommended)</option>
                      <option value="noindex, follow">noindex, follow</option>
                      <option value="noindex, nofollow">noindex, nofollow</option>
                    </select>
                  </div>
                  <div class="form-group">
                    <label class="form-label">Canonical URL (Leave blank to use default)</label>
                    <input type="text" id="p_canonical" class="form-control" placeholder="https://marveloustravel.com/...">
                  </div>
                </div>
              </div>

              <!-- Google SERP Snippet Preview -->
              <div class="serp-preview-box">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                  <strong style="font-size: 0.85rem; color: #475569;">Google Search Snippet Preview</strong>
                  <div class="serp-toggle-bar">
                    <button type="button" class="serp-toggle-btn active" data-mode="desktop" onclick="toggleSerpMode('p', 'desktop')">Desktop</button>
                    <button type="button" class="serp-toggle-btn" data-mode="mobile" onclick="toggleSerpMode('p', 'mobile')">Mobile</button>
                  </div>
                </div>
                <div id="p_serp_card" class="serp-card">
                  <div class="serp-breadcrumb">
                    <img src="/assets/img/favicon.svg" alt="" class="serp-favicon">
                    <span>marveloustravel.com <span id="p_serp_slug">› home</span></span>
                  </div>
                  <a href="#" class="serp-title" id="p_serp_title">Title Preview</a>
                  <p class="serp-snippet" id="p_serp_snippet">Meta description snippet preview will render here...</p>
                </div>
              </div>

              <div class="page-preview-box" style="margin-top: 1.5rem;">
                <div class="serp-toggle-bar" style="margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem; align-items: center;">
                  <strong style="margin-right: 0.5rem;">Live preview</strong>
                  <button type="button" class="serp-toggle-btn preview-device active" data-width="100%">Desktop</button>
                  <button type="button" class="serp-toggle-btn preview-device" data-width="768px">Tablet</button>
                  <button type="button" class="serp-toggle-btn preview-device" data-width="375px">Mobile</button>
                  <button type="button" id="btn-preview-refresh" class="serp-toggle-btn">Refresh</button>
                </div>
                <p class="trust-note" style="margin: 0 0 0.5rem 0;">Shows the live page. Save to draft and publish to see your changes here.</p>
                <div style="display: flex; justify-content: center; background: #f1f5f9; border-radius: 8px; padding: 0.75rem;">
                  <iframe id="page-preview-frame" title="Page preview" style="width: 100%; height: 520px; max-width: 100%; border: 1px solid #cbd5e1; background: #fff; border-radius: 6px;"></iframe>
                </div>
              </div>

              <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; margin-top: 1rem;">
                <button type="button" id="btn-save-page" class="btn btn-primary">Save Page to Draft</button>
                <span id="autosave-status" class="trust-note" aria-live="polite"></span>
                <span class="trust-note">Ctrl+Z undo &middot; Ctrl+Y redo</span>
              </div>
            </form>
          </div>
        </section>

        <!-- ========================================== -->
        <!-- TAB 2: SERVICES                            -->
        <!-- ========================================== -->
        <section id="tab-services" class="tab-pane">
          <div class="admin-card">
            <div class="admin-card-header">
              <div>
                <h3 style="margin: 0;">Services Directory (<?= count($services) ?> Services)</h3>
                <p class="trust-note" style="margin: 0.25rem 0 0 0;">Create, edit, reorder services, customize slugs with auto-301 redirects, and sanitize HTML.</p>
              </div>
              <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="button" onclick="openCreateItemModal('services')" class="btn btn-outline btn-sm">+ New Service</button>
                <select id="service-select" class="form-control" style="display: inline-block; width: auto; max-width: 320px;">
                  <?php foreach ($services as $sSlug => $sData): ?>
                    <option value="<?= htmlspecialchars($sSlug, ENT_QUOTES, 'UTF-8') ?>">
                      [<?= strtoupper($sData['type'] ?? 'STD') ?>] <?= htmlspecialchars($sData['title'] ?? $sSlug, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <form id="form-edit-service">
              <input type="hidden" id="s_current_slug" value="umrah-packages">

              <div class="grid-2col">
                <div>
                  <div class="form-group">
                    <label class="form-label">
                      <span>Service Title</span>
                      <span id="s_title_cnt" class="char-counter optimal">0 / 60</span>
                    </label>
                    <input type="text" id="s_title" class="form-control" value="<?= htmlspecialchars($services['umrah-packages']['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="form-group">
                    <label class="form-label">
                      <span>URL Slug (Changing creates automatic 301 redirect)</span>
                    </label>
                    <input type="text" id="s_slug" class="form-control" value="umrah-packages">
                    <div id="s_slug_warning" style="display: none; font-size: 0.8rem; color: #B45309; margin-top: 0.25rem;">
                      ⚠️ Changing this slug will automatically establish a 301 Permanent Redirect from the old URL.
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="form-label">Package Type / Tier</label>
                    <select id="s_type" class="form-control">
                      <option value="pillar">Pillar Hub (Comprehensive)</option>
                      <option value="cluster">Cluster Package (Specific Duration/Tier)</option>
                      <option value="standard">Standard Service</option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label class="form-label">Parent Service (for Clusters)</label>
                    <input type="text" id="s_parent" class="form-control" value="<?= htmlspecialchars($services['umrah-packages']['parent_service'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="e.g. umrah-packages">
                  </div>
                </div>

                <div>
                  <div class="form-group">
                    <label class="form-label">Focus Keyword</label>
                    <input type="text" id="s_keyword" class="form-control" value="<?= htmlspecialchars($services['umrah-packages']['seo']['primary_keyword'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <div id="s_cannibal_alert" class="cannibal-alert"></div>
                  </div>

                  <div class="form-group">
                    <label class="form-label">
                      <span>Short Summary / Excerpt</span>
                      <span id="s_meta_cnt" class="char-counter optimal">0 / 155</span>
                    </label>
                    <textarea id="s_summary" class="form-control" rows="3"><?= htmlspecialchars($services['umrah-packages']['short_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>

                  <div class="form-group">
                    <label class="form-label">Key Features &amp; Inclusions (one per line)</label>
                    <textarea id="s_features" class="form-control" rows="3"><?= htmlspecialchars(implode("\n", $services['umrah-packages']['features'] ?? []), ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>
                </div>
              </div>

              <!-- Google SERP Snippet Preview -->
              <div class="serp-preview-box">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                  <strong style="font-size: 0.85rem; color: #475569;">Google Search Snippet Preview</strong>
                  <div class="serp-toggle-bar">
                    <button type="button" class="serp-toggle-btn active" data-mode="desktop" onclick="toggleSerpMode('s', 'desktop')">Desktop</button>
                    <button type="button" class="serp-toggle-btn" data-mode="mobile" onclick="toggleSerpMode('s', 'mobile')">Mobile</button>
                  </div>
                </div>
                <div id="s_serp_card" class="serp-card">
                  <div class="serp-breadcrumb">
                    <img src="/assets/img/favicon.svg" alt="" class="serp-favicon">
                    <span>marveloustravel.com <span id="s_serp_slug">› services › umrah-packages</span></span>
                  </div>
                  <a href="#" class="serp-title" id="s_serp_title">Title Preview</a>
                  <p class="serp-snippet" id="s_serp_snippet">Summary preview...</p>
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">
                  <span>Rich HTML Body Content (Strictly sanitized on save)</span>
                  <span class="trust-note">Allowed: h2, h3, p, ul, ol, li, table, blockquote, strong, em, a</span>
                </label>
                <textarea id="s_body" class="form-control" rows="14" style="font-family: monospace; font-size: 0.9rem;"><?= htmlspecialchars(ContentRepository::getBody('services', 'umrah-packages', false), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>

              <div style="display: flex; gap: 0.75rem; justify-content: space-between;">
                <button type="button" id="btn-save-service" class="btn btn-primary">Save Service to Draft</button>
                <button type="button" id="btn-delete-service" class="btn btn-sm" style="background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5;">Delete Service</button>
              </div>
            </form>
          </div>
        </section>

        <!-- ========================================== -->
        <!-- TAB 3: GUIDES                              -->
        <!-- ========================================== -->
        <section id="tab-guides" class="tab-pane">
          <div class="admin-card">
            <div class="admin-card-header">
              <div>
                <h3 style="margin: 0;">Pilgrim Guidance Center (<?= count($guides) ?> Guides)</h3>
                <p class="trust-note" style="margin: 0.25rem 0 0 0;">Manage informational articles, scholarly review flags, keyword targeting, and rich text bodies.</p>
              </div>
              <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="button" onclick="openCreateItemModal('guides')" class="btn btn-outline btn-sm">+ New Guide</button>
                <select id="guide-select" class="form-control" style="display: inline-block; width: auto; max-width: 320px;">
                  <?php foreach ($guides as $gSlug => $gData): ?>
                    <option value="<?= htmlspecialchars($gSlug, ENT_QUOTES, 'UTF-8') ?>">
                      [<?= strtoupper($gData['type'] ?? 'CLUSTER') ?>] <?= htmlspecialchars($gData['title'] ?? $gSlug, ENT_QUOTES, 'UTF-8') ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <form id="form-edit-guide">
              <input type="hidden" id="g_current_slug" value="how-to-perform-umrah">

              <div class="grid-2col">
                <div>
                  <div class="form-group">
                    <label class="form-label">
                      <span>Guide Title</span>
                      <span id="g_title_cnt" class="char-counter optimal">0 / 60</span>
                    </label>
                    <input type="text" id="g_title" class="form-control" value="<?= htmlspecialchars($guides['how-to-perform-umrah']['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="form-group">
                    <label class="form-label">
                      <span>URL Slug (Changing creates automatic 301 redirect)</span>
                    </label>
                    <input type="text" id="g_slug" class="form-control" value="how-to-perform-umrah">
                    <div id="g_slug_warning" style="display: none; font-size: 0.8rem; color: #B45309; margin-top: 0.25rem;">
                      ⚠️ Changing this slug will automatically establish a 301 Permanent Redirect from the old URL.
                    </div>
                  </div>

                  <div class="form-group">
                    <label class="form-label">Guide Structure</label>
                    <select id="g_type" class="form-control">
                      <option value="pillar">Pillar Guide (Comprehensive Core Guide)</option>
                      <option value="cluster">Cluster Topic (Focused Sub-Guide)</option>
                    </select>
                  </div>
                </div>

                <div>
                  <div class="form-group">
                    <label class="form-label">Author / Editorial Desk</label>
                    <input type="text" id="g_author" class="form-control" value="<?= htmlspecialchars($guides['how-to-perform-umrah']['author'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="form-group">
                    <label class="form-label">Focus Keyword</label>
                    <input type="text" id="g_keyword" class="form-control" value="<?= htmlspecialchars($guides['how-to-perform-umrah']['seo']['primary_keyword'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <div id="g_cannibal_alert" class="cannibal-alert"></div>
                  </div>

                  <div class="form-group">
                    <label class="form-label">
                      <span>Key Takeaway / Excerpt</span>
                      <span id="g_meta_cnt" class="char-counter optimal">0 / 155</span>
                    </label>
                    <textarea id="g_excerpt" class="form-control" rows="3"><?= htmlspecialchars($guides['how-to-perform-umrah']['excerpt'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>
                </div>
              </div>

              <!-- Google SERP Snippet Preview -->
              <div class="serp-preview-box">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                  <strong style="font-size: 0.85rem; color: #475569;">Google Search Snippet Preview</strong>
                  <div class="serp-toggle-bar">
                    <button type="button" class="serp-toggle-btn active" data-mode="desktop" onclick="toggleSerpMode('g', 'desktop')">Desktop</button>
                    <button type="button" class="serp-toggle-btn" data-mode="mobile" onclick="toggleSerpMode('g', 'mobile')">Mobile</button>
                  </div>
                </div>
                <div id="g_serp_card" class="serp-card">
                  <div class="serp-breadcrumb">
                    <img src="/assets/img/favicon.svg" alt="" class="serp-favicon">
                    <span>marveloustravel.com <span id="g_serp_slug">› guides › how-to-perform-umrah</span></span>
                  </div>
                  <a href="#" class="serp-title" id="g_serp_title">Title Preview</a>
                  <p class="serp-snippet" id="g_serp_snippet">Summary preview...</p>
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">
                  <span>Rich HTML Body Content (Sanitized on save)</span>
                  <span class="trust-note">Allowed: h2, h3, p, ul, ol, li, table, blockquote, strong, em, a</span>
                </label>
                <textarea id="g_body" class="form-control" rows="14" style="font-family: monospace; font-size: 0.9rem;"><?= htmlspecialchars(ContentRepository::getBody('guides', 'how-to-perform-umrah', false), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>

              <div style="display: flex; gap: 0.75rem; justify-content: space-between;">
                <button type="button" id="btn-save-guide" class="btn btn-primary">Save Guide to Draft</button>
                <button type="button" id="btn-delete-guide" class="btn btn-sm" style="background: #FEE2E2; color: #991B1B; border: 1px solid #FCA5A5;">Delete Guide</button>
              </div>
            </form>
          </div>
        </section>

        <!-- ========================================== -->
        <!-- TAB 4: 301 REDIRECTS                       -->
        <!-- ========================================== -->
        <section id="tab-redirects" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">301 Permanent Redirects (storage/content/redirects.json)</h3>
            <p class="trust-note">Protect SEO equity when page URLs or service slugs change. Tested and enforced by the front controller.</p>

            <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 1.25rem; margin-bottom: 1.5rem;">
              <h4 style="margin: 0 0 0.75rem 0;">Add Custom 301 Redirect</h4>
              <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                <input type="text" id="new_redir_from" class="form-control" placeholder="/old-path" style="flex: 1; min-width: 200px;">
                <input type="text" id="new_redir_to" class="form-control" placeholder="/new-destination" style="flex: 1; min-width: 200px;">
                <button type="button" id="btn-add-redirect" class="btn btn-primary btn-sm">Add Redirect</button>
              </div>
            </div>

            <table class="admin-table">
              <thead>
                <tr>
                  <th>Old Incoming Path</th>
                  <th>Target Destination</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($redirects)): ?>
                  <tr><td colspan="4" style="text-align: center; color: #64748B;">No redirects defined.</td></tr>
                <?php else: ?>
                  <?php foreach ($redirects as $rf => $rt): ?>
                    <tr>
                      <td><code><?= htmlspecialchars($rf, ENT_QUOTES, 'UTF-8') ?></code></td>
                      <td><code><?= htmlspecialchars($rt, ENT_QUOTES, 'UTF-8') ?></code></td>
                      <td><span class="badge-pill badge-verified">301 Permanent</span></td>
                      <td>
                        <button onclick="deleteRedirect('<?= htmlspecialchars($rf, ENT_QUOTES, 'UTF-8') ?>')" class="btn btn-sm" style="background: #FEE2E2; color: #991B1B; padding: 0.2rem 0.5rem; font-size: 0.75rem;">Delete</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <!-- ========================================== -->
        <!-- TAB 5: LUCKY DRAW CMS                      -->
        <!-- ========================================== -->
        <section id="tab-luckydraw" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Lucky Draw Scheme &amp; Payment Settings</h3>
            <form id="form-edit-luckydraw">
              <div class="grid-2col">
                <div>
                  <div class="form-group">
                    <label class="form-label">Scheme Description / Subtitle</label>
                    <input type="text" id="ld_desc" class="form-control" value="<?= htmlspecialchars($ldSettings['description'] ?? 'Participate in our transparent promotional balloting for an all-inclusive Umrah package.', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Entry Fee Amount (e.g. Rs. 500)</label>
                    <input type="text" id="ld_fee" class="form-control" value="<?= htmlspecialchars($ldSettings['entry_fee'] ?? 'Rs. 500', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Bank Name</label>
                    <input type="text" id="ld_bank_name" class="form-control" value="<?= htmlspecialchars($ldSettings['bank_name'] ?? '[Bank Name]', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Account Title</label>
                    <input type="text" id="ld_acc_title" class="form-control" value="<?= htmlspecialchars($ldSettings['account_title'] ?? '[Account Title / MTS]', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>

                <div>
                  <div class="form-group">
                    <label class="form-label">Account Number</label>
                    <input type="text" id="ld_acc_no" class="form-control" value="<?= htmlspecialchars($ldSettings['account_number'] ?? '00000000000000', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">IBAN</label>
                    <input type="text" id="ld_iban" class="form-control" value="<?= htmlspecialchars($ldSettings['iban'] ?? 'PK00XXXX0000000000000000', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">QR Payment Slip Image URL</label>
                    <input type="text" id="ld_qr_image" class="form-control" value="<?= htmlspecialchars($ldSettings['qr_image'] ?? '/assets/img/qr-placeholder.svg', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Submission Thank You Message</label>
                    <textarea id="ld_thanks" class="form-control" rows="2"><?= htmlspecialchars($ldSettings['thank_you_message'] ?? 'Your application and payment slip have been received. We will verify your transaction shortly.', ENT_QUOTES, 'UTF-8') ?></textarea>
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label class="form-label">Scheme Details / Neutral Terms Placeholder</label>
                <textarea id="ld_terms" class="form-control" rows="4"><?= htmlspecialchars($ldSettings['scheme_details'] ?? 'Scheme details yahan add ki jayen gi.', ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>

              <button type="button" id="btn-save-luckydraw" class="btn btn-primary">Save Scheme Settings</button>
            </form>
          </div>

          <div class="admin-card">
            <div class="admin-card-header">
              <h3 style="margin: 0;">Participant Registrations (<?= count($ldEntries) ?> Total)</h3>
              <button onclick="exportTableToCSV('lucky_draw_entries.csv')" class="btn btn-outline btn-sm">Export to CSV</button>
            </div>
            <table id="luckydraw-table" class="admin-table">
              <thead>
                <tr>
                  <th>Tracking Code</th>
                  <th>Participant</th>
                  <th>Phone</th>
                  <th>CNIC / Passport</th>
                  <th>Status</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($ldEntries)): ?>
                  <tr><td colspan="6" style="text-align: center; color: #64748B;">No submissions registered yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($ldEntries as $row): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars($row['entry_code'] ?? '—', ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars($row['full_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars($row['phone'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars($row['cnic_or_passport'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                      <td><span class="badge-pill badge-pending"><?= htmlspecialchars($row['status'] ?? 'pending', ENT_QUOTES, 'UTF-8') ?></span></td>
                      <td><?= htmlspecialchars(substr($row['created_at'] ?? '', 0, 10), ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <!-- ========================================== -->
        <!-- TAB 6: BRAND SETTINGS & LOGO VARIANTS      -->
        <!-- ========================================== -->
        <section id="tab-brand" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Brand Identity, Contact &amp; Theme Colors</h3>
            <form id="form-edit-settings">
              <div class="grid-2col">
                <div>
                  <div class="form-group">
                    <label class="form-label">Brand Site Name</label>
                    <input type="text" id="b_sitename" class="form-control" value="<?= htmlspecialchars($settings['site_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Short Acronym / Name</label>
                    <input type="text" id="b_shortname" class="form-control" value="<?= htmlspecialchars($settings['short_name'] ?? 'MTS', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Tagline</label>
                    <input type="text" id="b_tagline" class="form-control" value="<?= htmlspecialchars($settings['tagline'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Customer Support Phone</label>
                    <input type="text" id="b_phone" class="form-control" value="<?= htmlspecialchars($settings['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Official Inquiry Email</label>
                    <input type="email" id="b_email" class="form-control" value="<?= htmlspecialchars($settings['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>

                <div>
                  <div class="form-group">
                    <label class="form-label">WhatsApp Number (e.g. 03XXXXXXXXX)</label>
                    <input type="text" id="b_whatsapp" class="form-control" value="<?= htmlspecialchars($settings['whatsapp_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Physical Office Address</label>
                    <input type="text" id="b_address" class="form-control" value="<?= htmlspecialchars($settings['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Theme Primary Color Hex</label>
                    <input type="text" id="b_themecolor" class="form-control" value="<?= htmlspecialchars($settings['theme_color'] ?? '#061D2F', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group">
                    <label class="form-label">Accent Color Hex</label>
                    <input type="text" id="b_accentcolor" class="form-control" value="<?= htmlspecialchars($settings['accent_color'] ?? '#0284C7', ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>
              </div>

              <h4 style="margin: 1.5rem 0 0.75rem 0; border-top: 1px solid #E2E8F0; padding-top: 1.25rem;">Social Media Links</h4>
              <div class="grid-2col">
                <div class="form-group">
                  <label class="form-label">Facebook Page URL</label>
                  <input type="text" id="b_soc_fb" class="form-control" value="<?= htmlspecialchars($settings['social_links']['facebook'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Instagram Profile URL</label>
                  <input type="text" id="b_soc_ig" class="form-control" value="<?= htmlspecialchars($settings['social_links']['instagram'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">YouTube Channel URL</label>
                  <input type="text" id="b_soc_yt" class="form-control" value="<?= htmlspecialchars($settings['social_links']['youtube'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">TikTok Profile URL</label>
                  <input type="text" id="b_soc_tt" class="form-control" value="<?= htmlspecialchars($settings['social_links']['tiktok'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
              </div>

              <h4 style="margin: 1.5rem 0 0.75rem 0; border-top: 1px solid #E2E8F0; padding-top: 1.25rem;">Global SEO &amp; Analytics Tags</h4>
              <div class="grid-2col">
                <div class="form-group">
                  <label class="form-label">SEO Year Token ({{seo_year}})</label>
                  <input type="text" id="b_seoyear" class="form-control" value="<?= htmlspecialchars($settings['seo_year'] ?? date('Y'), ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="form-group">
                  <label class="form-label">Google Search Console Verification Token</label>
                  <input type="text" id="b_gsc" class="form-control" value="<?= htmlspecialchars($settings['gsc_verification'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="google-site-verification token">
                </div>
                <div class="form-group">
                  <label class="form-label">Google Analytics 4 Measurement ID</label>
                  <input type="text" id="b_ga4" class="form-control" value="<?= htmlspecialchars($settings['ga4_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="G-XXXXXXXXXX">
                </div>
              </div>

              <button type="button" id="btn-save-settings" class="btn btn-primary" style="margin-top: 1rem;">Save Brand Settings to Draft</button>
            </form>
          </div>

          <!-- Logo Variants & Upload -->
          <div class="admin-card">
            <h3 style="margin-top: 0;">Logo Variants &amp; Instant Cache-Buster</h3>
            <p class="trust-note">Uploading a logo updates the file, sanitizes SVG if applicable, archives the previous logo in <code>storage/versions/logos/</code>, and automatically bumps the cache-busting timestamp.</p>

            <div style="margin-bottom: 1.25rem;">
              <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                <input type="checkbox" id="use_single_logo" checked>
                <strong>Use One Master Logo Everywhere</strong> (Applies uploaded logo to Header, Footer, and Favicon)
              </label>
            </div>

            <div class="media-grid">
              <!-- Header Logo -->
              <div class="media-card">
                <div style="font-weight: 600; font-size: 0.85rem; margin-bottom: 0.5rem;">Header Logo</div>
                <img id="prev_logo_header" src="<?= htmlspecialchars($settings['logo_header'] ?? '/assets/img/logo.svg', ENT_QUOTES, 'UTF-8') ?>" alt="" style="max-height: 60px; max-width: 100%; object-fit: contain; margin-bottom: 0.5rem;">
                <div><input type="file" id="upload_logo_header" accept="image/*" style="font-size: 0.75rem;"></div>
                <button type="button" onclick="uploadLogoVariant('header')" class="btn btn-outline btn-sm" style="margin-top: 0.5rem;">Upload Header Logo</button>
              </div>

              <!-- Footer Logo -->
              <div class="media-card">
                <div style="font-weight: 600; font-size: 0.85rem; margin-bottom: 0.5rem;">Footer Logo</div>
                <img id="prev_logo_footer" src="<?= htmlspecialchars($settings['logo_footer'] ?? '/assets/img/logo.svg', ENT_QUOTES, 'UTF-8') ?>" alt="" style="max-height: 60px; max-width: 100%; object-fit: contain; margin-bottom: 0.5rem;">
                <div><input type="file" id="upload_logo_footer" accept="image/*" style="font-size: 0.75rem;"></div>
                <button type="button" onclick="uploadLogoVariant('footer')" class="btn btn-outline btn-sm" style="margin-top: 0.5rem;">Upload Footer Logo</button>
              </div>

              <!-- Favicon -->
              <div class="media-card">
                <div style="font-weight: 600; font-size: 0.85rem; margin-bottom: 0.5rem;">Favicon / App Icon</div>
                <img id="prev_logo_favicon" src="<?= htmlspecialchars($settings['favicon'] ?? '/assets/img/favicon.svg', ENT_QUOTES, 'UTF-8') ?>" alt="" style="max-height: 48px; max-width: 100%; object-fit: contain; margin-bottom: 0.5rem;">
                <div><input type="file" id="upload_logo_favicon" accept="image/*" style="font-size: 0.75rem;"></div>
                <button type="button" onclick="uploadLogoVariant('favicon')" class="btn btn-outline btn-sm" style="margin-top: 0.5rem;">Upload Favicon</button>
              </div>
            </div>
          </div>
        </section>

        <!-- ========================================== -->
        <!-- TAB 7: MEDIA MANAGER                       -->
        <!-- ========================================== -->
        <section id="tab-media" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Media Manager (/assets/img/)</h3>
            <div style="margin-bottom: 1.5rem; padding: 1.5rem; border: 2px dashed #CBD5E1; border-radius: 8px; text-align: center; background: #F8FAFC;">
              <input type="file" id="media_upload_input" accept="image/png, image/jpeg, image/svg+xml, image/webp" style="display: none;">
              <button type="button" onclick="document.getElementById('media_upload_input').click()" class="btn btn-outline btn-sm">Select Image to Upload</button>
              <div class="trust-note" style="margin-top: 0.5rem;">Formats: PNG, JPG, WebP, SVG (Max 5MB). Large images automatically resized/optimized.</div>
            </div>

            <div class="media-grid">
              <?php foreach ($mediaList as $mf): ?>
                <div class="media-card">
                  <?php if (in_array($mf['ext'], ['svg', 'png', 'jpg', 'jpeg', 'webp'])): ?>
                    <img src="<?= htmlspecialchars($mf['url'], ENT_QUOTES, 'UTF-8') ?>" alt="" style="max-height: 80px; max-width: 100%; object-fit: contain; margin-bottom: 0.5rem;">
                  <?php else: ?>
                    <div style="height: 60px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">📁</div>
                  <?php endif; ?>
                  
                  <div style="font-size: 0.8rem; font-weight: 600; word-break: break-all; color: #1E293B;"><?= htmlspecialchars($mf['filename'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div style="font-size: 0.75rem; color: #64748B; margin: 0.2rem 0;"><?= $mf['size_formatted'] ?> <?php if (!empty($mf['dimensions']['width'])): ?>• <?= $mf['dimensions']['width'] ?>x<?= $mf['dimensions']['height'] ?><?php endif; ?></div>
                  
                  <div>
                    <?php if ($mf['in_use']): ?>
                      <span class="badge-pill badge-verified" style="font-size: 0.7rem;" title="<?= htmlspecialchars(implode(', ', $mf['references']), ENT_QUOTES, 'UTF-8') ?>">In Use (<?= count($mf['references']) ?>)</span>
                    <?php else: ?>
                      <span class="badge-pill" style="font-size: 0.7rem; background: #F1F5F9; color: #64748B;">Unused</span>
                    <?php endif; ?>
                  </div>

                  <div style="display: flex; gap: 0.25rem; justify-content: center; margin-top: 0.5rem;">
                    <button onclick="navigator.clipboard.writeText('<?= htmlspecialchars($mf['url'], ENT_QUOTES, 'UTF-8') ?>'); alert('Copied URL: <?= htmlspecialchars($mf['url'], ENT_QUOTES, 'UTF-8') ?>');" class="btn btn-sm" style="font-size: 0.72rem; padding: 0.2rem 0.4rem; background: #F1F5F9;">Copy URL</button>
                    <button onclick="deleteMediaFile('<?= htmlspecialchars($mf['filename'], ENT_QUOTES, 'UTF-8') ?>', <?= $mf['in_use'] ? 'true' : 'false' ?>)" class="btn btn-sm" style="font-size: 0.72rem; padding: 0.2rem 0.4rem; background: #FEE2E2; color: #991B1B;">Delete</button>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </section>

        <!-- ========================================== -->
        <!-- TAB 8: FAQS                                -->
        <!-- ========================================== -->
        <section id="tab-faqs" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Frequently Asked Questions (<?= count($faqs) ?> Total)</h3>
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Category</th>
                  <th>Question</th>
                  <th>Answer Summary</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($faqs as $fq): ?>
                  <tr>
                    <td><span class="badge-pill badge-verified"><?= htmlspecialchars($fq['category'] ?? 'General', ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><strong><?= htmlspecialchars($fq['q'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><?= htmlspecialchars(mb_strimwidth($fq['a'] ?? '', 0, 90, '...'), ENT_QUOTES, 'UTF-8') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <!-- ========================================== -->
        <!-- TAB 9: VERSION HISTORY                     -->
        <!-- ========================================== -->
                <!-- Scholar Sign-Off Tab -->
        <section id="tab-signoff" class="tab-pane">
          <div class="admin-card">
            <div class="admin-card-header">
              <div>
                <h3 style="margin: 0; font-size: 1.15rem; color: #0F172A;">Religious Scholar Review &amp; Sign-Off</h3>
                <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #64748B;">Pre-launch requirement: Record formal verification from a recognized Islamic scholar for the 7 pages covering ritual obligations.</p>
              </div>
              <button id="btn-save-signoffs" class="btn btn-primary btn-sm">Save Sign-Offs</button>
            </div>

            <table class="admin-table">
              <thead>
                <tr>
                  <th>Page / Topic</th>
                  <th>Type</th>
                  <th>Scholar Name</th>
                  <th>Review Date</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php
                $signoffPages = [
                    'how-to-perform-umrah' => ['How to Perform Umrah', 'Guide'],
                    'umrah-ka-tareeqa' => ['Umrah Ka Tareeqa (Urdu)', 'Guide'],
                    'ihram-rules' => ['Ihram Rules & Prohibitions', 'Guide'],
                    'umrah-for-women' => ['Umrah for Women', 'Guide'],
                    'hajj-vs-umrah' => ['Hajj vs Umrah Comparison', 'Guide'],
                    'ramadan-umrah-packages' => ['Ramadan Umrah Packages (Taraweeh/Itikaf)', 'Service'],
                    '15-days-umrah-package' => ['15 Days Umrah Package (Ritual Itinerary)', 'Service'],
                ];
                foreach ($signoffPages as $slug => $info):
                    $curSignoff = $signoffs[$slug] ?? ['name' => '', 'date' => ''];
                    $isSigned = !empty(trim($curSignoff['name'])) && !empty(trim($curSignoff['date']));
                ?>
                <tr>
                  <td>
                    <strong><?= htmlspecialchars($info[0], ENT_QUOTES, 'UTF-8') ?></strong>
                    <div style="font-size: 0.78rem; color: #64748B;"><code><?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?></code></div>
                  </td>
                  <td><span class="badge-pill" style="background: #E2E8F0; color: #334155;"><?= $info[1] ?></span></td>
                  <td>
                    <input type="text" class="form-control signoff-name" data-slug="<?= $slug ?>" placeholder="e.g. Mufti Muhammad Tariq" value="<?= htmlspecialchars($curSignoff['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" style="padding: 0.4rem 0.6rem; font-size: 0.88rem;">
                  </td>
                  <td>
                    <input type="date" class="form-control signoff-date" data-slug="<?= $slug ?>" value="<?= htmlspecialchars($curSignoff['date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" style="padding: 0.4rem 0.6rem; font-size: 0.88rem;">
                  </td>
                  <td>
                    <?php if ($isSigned): ?>
                      <span class="badge-pill badge-verified">✓ Signed Off</span>
                    <?php else: ?>
                      <span class="badge-pill badge-pending">Pending Review</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </section>

        <section id="tab-versions" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Automated Version Snapshots (storage/versions/)</h3>
            <p class="trust-note">Every time changes are published, an atomic snapshot is preserved here for instant rollback.</p>
            <table class="admin-table">
              <thead>
                <tr>
                  <th>Snapshot File</th>
                  <th>Created Date</th>
                  <th>File Size</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($versions)): ?>
                  <tr><td colspan="4" style="text-align: center; color: #64748B;">No prior versions recorded yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($versions as $v): ?>
                    <tr>
                      <td><strong><?= htmlspecialchars($v['file'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><?= htmlspecialchars($v['date'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= round($v['size'] / 1024, 1) ?> KB</td>
                      <td>
                        <button onclick="revertVersion('<?= htmlspecialchars($v['file'], ENT_QUOTES, 'UTF-8') ?>')" class="btn btn-sm" style="background: #FEE2E2; color: #991B1B;">Rollback to this</button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </main>
  </div>

  <!-- Create Item Modal -->
  <div id="create-modal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: #FFFFFF; border-radius: 12px; padding: 2rem; width: 90%; max-width: 500px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
      <h3 id="create-modal-title" style="margin-top: 0;">Add New Service</h3>
      <input type="hidden" id="create-modal-type" value="services">
      <div class="form-group">
        <label class="form-label">Title</label>
        <input type="text" id="create-item-title" class="form-control" placeholder="e.g. VIP Custom Umrah Package">
      </div>
      <div class="form-group">
        <label class="form-label">URL Slug (e.g. vip-custom-umrah-package)</label>
        <input type="text" id="create-item-slug" class="form-control" placeholder="slug-name">
      </div>
      <div class="form-group">
        <label class="form-label">Focus Keyword</label>
        <input type="text" id="create-item-keyword" class="form-control" placeholder="primary focus keyword">
      </div>
      <div class="form-group">
        <label class="form-label">Short Summary</label>
        <textarea id="create-item-summary" class="form-control" rows="2"></textarea>
      </div>
      <div style="display: flex; gap: 0.5rem; justify-content: flex-end; margin-top: 1rem;">
        <button type="button" onclick="closeCreateItemModal()" class="btn btn-outline btn-sm">Cancel</button>
        <button type="button" onclick="submitCreateItem()" class="btn btn-primary btn-sm">Create in Draft</button>
      </div>
    </div>
  </div>

  <script>
    // State Store
    const allPages = <?= json_encode($pages) ?>;
    const allServices = <?= json_encode($services) ?>;
    const allGuides = <?= json_encode($guides) ?>;
    const allBodies = <?= json_encode($bodies, JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    // Tab Switching
    const tabLinks = document.querySelectorAll('.nav-tab-link');
    const tabPanes = document.querySelectorAll('.tab-pane');
    const tabTitle = document.getElementById('current-tab-title');

    tabLinks.forEach(link => {
      link.addEventListener('click', (e) => {
        e.preventDefault();
        const targetTab = link.getAttribute('data-tab');
        tabLinks.forEach(l => l.classList.remove('active'));
        tabPanes.forEach(p => p.classList.remove('active'));
        link.classList.add('active');
        document.getElementById('tab-' + targetTab).classList.add('active');
        tabTitle.textContent = link.textContent.trim().replace(/^[^\w]+/, '');
      });
    });

    // Character Counter & Color Coding
    function updateCharCounter(inputEl, counterEl, minOpt, maxOpt) {
      const len = inputEl.value.length;
      counterEl.textContent = `${len} / ${maxOpt}`;
      counterEl.classList.remove('optimal', 'warning', 'excess');
      if (len >= minOpt && len <= maxOpt) {
        counterEl.classList.add('optimal');
      } else if (len > maxOpt) {
        counterEl.classList.add('excess');
      } else {
        counterEl.classList.add('warning');
      }
    }

    // Keyword Cannibalization Checker
    function checkCannibalization(keyword, currentType, currentSlug) {
      if (!keyword || keyword.trim().length < 3) return null;
      const cleanKw = keyword.trim().toLowerCase();

      // Check Pages
      for (const [k, p] of Object.entries(allPages)) {
        if (currentType === 'pages' && currentSlug === k) continue;
        const kw = (p.seo && p.seo.primary_keyword) ? p.seo.primary_keyword.toLowerCase() : '';
        if (kw === cleanKw) return { type: 'Page', title: p.title || k, slug: k };
      }
      // Check Services
      for (const [k, s] of Object.entries(allServices)) {
        if (currentType === 'services' && currentSlug === k) continue;
        const kw = (s.seo && s.seo.primary_keyword) ? s.seo.primary_keyword.toLowerCase() : '';
        if (kw === cleanKw) return { type: 'Service', title: s.title || k, slug: '/services/' + k };
      }
      // Check Guides
      for (const [k, g] of Object.entries(allGuides)) {
        if (currentType === 'guides' && currentSlug === k) continue;
        const kw = (g.seo && g.seo.primary_keyword) ? g.seo.primary_keyword.toLowerCase() : '';
        if (kw === cleanKw) return { type: 'Guide', title: g.title || k, slug: '/guides/' + k };
      }
      return null;
    }

    // Google SERP Snippet Preview Updates
    function updateSerpPreview(prefix, title, snippet, slugPath) {
      const serpTitle = document.getElementById(prefix + '_serp_title');
      const serpSnippet = document.getElementById(prefix + '_serp_snippet');
      const serpSlug = document.getElementById(prefix + '_serp_slug');

      if (serpTitle) {
        serpTitle.textContent = title ? (title.length > 60 ? title.substring(0, 57) + '...' : title) : 'Untitled';
      }
      if (serpSnippet) {
        serpSnippet.textContent = snippet ? (snippet.length > 155 ? snippet.substring(0, 152) + '...' : snippet) : 'No description provided.';
      }
      if (serpSlug && slugPath) {
        serpSlug.textContent = '› ' + slugPath.replace(/^\//, '').replace(/\//g, ' › ');
      }
    }

    function toggleSerpMode(prefix, mode) {
      const card = document.getElementById(prefix + '_serp_card');
      const container = card.closest('.serp-preview-box');
      const btns = container.querySelectorAll('.serp-toggle-btn');
      btns.forEach(b => b.classList.remove('active'));
      const activeBtn = container.querySelector(`.serp-toggle-btn[data-mode="${mode}"]`);
      if (activeBtn) activeBtn.classList.add('active');

      if (mode === 'mobile') {
        card.classList.add('mobile');
      } else {
        card.classList.remove('mobile');
      }
    }

    // Bind Page Inputs
    const pTitle = document.getElementById('p_title');
    const pMeta = document.getElementById('p_meta_desc');
    const pKw = document.getElementById('p_focus_keyword');
    const pSelect = document.getElementById('page-select');

    function syncPageForm() {
      const slug = pSelect.value;
      const data = allPages[slug] || {};
      pTitle.value = data.title || '';
      document.getElementById('p_h1').value = data.h1 || '';
      pMeta.value = (data.seo && data.seo.meta_description) ? data.seo.meta_description : '';
      pKw.value = (data.seo && data.seo.primary_keyword) ? data.seo.primary_keyword : '';

      updateCharCounter(pTitle, document.getElementById('p_title_cnt'), 40, 60);
      updateCharCounter(pMeta, document.getElementById('p_meta_cnt'), 120, 155);
      updateSerpPreview('p', pTitle.value, pMeta.value, slug === 'home' ? '' : slug);
      checkCannibalForPage();
    }

    pSelect.addEventListener('change', syncPageForm);
    pTitle.addEventListener('input', () => {
      updateCharCounter(pTitle, document.getElementById('p_title_cnt'), 40, 60);
      updateSerpPreview('p', pTitle.value, pMeta.value, pSelect.value === 'home' ? '' : pSelect.value);
    });
    pMeta.addEventListener('input', () => {
      updateCharCounter(pMeta, document.getElementById('p_meta_cnt'), 120, 155);
      updateSerpPreview('p', pTitle.value, pMeta.value, pSelect.value === 'home' ? '' : pSelect.value);
    });
    pKw.addEventListener('input', checkCannibalForPage);

    function checkCannibalForPage() {
      const alertBox = document.getElementById('p_cannibal_alert');
      const conflict = checkCannibalization(pKw.value, 'pages', pSelect.value);
      if (conflict) {
        alertBox.style.display = 'block';
        alertBox.innerHTML = `⚠️ <strong>Keyword Cannibalization Alert:</strong> "${pKw.value}" is already used by <strong>${conflict.title}</strong> (${conflict.slug}). Multiple pages competing for the exact same focus keyword hurts Google rankings.`;
      } else {
        alertBox.style.display = 'none';
      }
    }

    // Bind Services Form
    const sSelect = document.getElementById('service-select');
    const sTitle = document.getElementById('s_title');
    const sSlug = document.getElementById('s_slug');
    const sMeta = document.getElementById('s_summary');
    const sKw = document.getElementById('s_keyword');

    async function syncServiceForm() {
      const slug = sSelect.value;
      const data = allServices[slug] || {};
      document.getElementById('s_current_slug').value = slug;
      sTitle.value = data.title || '';
      sSlug.value = slug;
      document.getElementById('s_slug_warning').style.display = 'none';
      sKw.value = (data.seo && data.seo.primary_keyword) ? data.seo.primary_keyword : '';
      sMeta.value = data.short_description || '';
      document.getElementById('s_parent').value = data.parent_service || '';
      document.getElementById('s_type').value = data.type || 'standard';
      document.getElementById('s_features').value = (data.features || []).join('\n');

      updateCharCounter(sTitle, document.getElementById('s_title_cnt'), 40, 60);
      updateCharCounter(sMeta, document.getElementById('s_meta_cnt'), 120, 155);
      updateSerpPreview('s', sTitle.value, sMeta.value, 'services/' + slug);

      // Fetch body HTML
      document.getElementById('s_body').value = allBodies.services[slug] ?? '';
      checkCannibalForService();
    }

    sSelect.addEventListener('change', syncServiceForm);
    sSlug.addEventListener('input', () => {
      const orig = document.getElementById('s_current_slug').value;
      document.getElementById('s_slug_warning').style.display = (sSlug.value !== orig) ? 'block' : 'none';
      updateSerpPreview('s', sTitle.value, sMeta.value, 'services/' + sSlug.value);
    });
    sTitle.addEventListener('input', () => {
      updateCharCounter(sTitle, document.getElementById('s_title_cnt'), 40, 60);
      updateSerpPreview('s', sTitle.value, sMeta.value, 'services/' + sSlug.value);
    });
    sMeta.addEventListener('input', () => {
      updateCharCounter(sMeta, document.getElementById('s_meta_cnt'), 120, 155);
      updateSerpPreview('s', sTitle.value, sMeta.value, 'services/' + sSlug.value);
    });
    sKw.addEventListener('input', checkCannibalForService);

    function checkCannibalForService() {
      const alertBox = document.getElementById('s_cannibal_alert');
      const conflict = checkCannibalization(sKw.value, 'services', document.getElementById('s_current_slug').value);
      if (conflict) {
        alertBox.style.display = 'block';
        alertBox.innerHTML = `⚠️ <strong>Keyword Cannibalization Alert:</strong> "${sKw.value}" is already used by <strong>${conflict.title}</strong> (${conflict.slug}).`;
      } else {
        alertBox.style.display = 'none';
      }
    }

    // Bind Guides Form
    const gSelect = document.getElementById('guide-select');
    const gTitle = document.getElementById('g_title');
    const gSlug = document.getElementById('g_slug');
    const gMeta = document.getElementById('g_excerpt');
    const gKw = document.getElementById('g_keyword');

    async function syncGuideForm() {
      const slug = gSelect.value;
      const data = allGuides[slug] || {};
      document.getElementById('g_current_slug').value = slug;
      gTitle.value = data.title || '';
      gSlug.value = slug;
      document.getElementById('g_slug_warning').style.display = 'none';
      gKw.value = (data.seo && data.seo.primary_keyword) ? data.seo.primary_keyword : '';
      gMeta.value = data.excerpt || '';
      document.getElementById('g_author').value = data.author || '';
      document.getElementById('g_type').value = data.type || 'cluster';

      updateCharCounter(gTitle, document.getElementById('g_title_cnt'), 40, 60);
      updateCharCounter(gMeta, document.getElementById('g_meta_cnt'), 120, 155);
      updateSerpPreview('g', gTitle.value, gMeta.value, 'guides/' + slug);

      document.getElementById('g_body').value = allBodies.guides[slug] ?? '';
      checkCannibalForGuide();
    }

    gSelect.addEventListener('change', syncGuideForm);
    gSlug.addEventListener('input', () => {
      const orig = document.getElementById('g_current_slug').value;
      document.getElementById('g_slug_warning').style.display = (gSlug.value !== orig) ? 'block' : 'none';
      updateSerpPreview('g', gTitle.value, gMeta.value, 'guides/' + gSlug.value);
    });
    gTitle.addEventListener('input', () => {
      updateCharCounter(gTitle, document.getElementById('g_title_cnt'), 40, 60);
      updateSerpPreview('g', gTitle.value, gMeta.value, 'guides/' + gSlug.value);
    });
    gMeta.addEventListener('input', () => {
      updateCharCounter(gMeta, document.getElementById('g_meta_cnt'), 120, 155);
      updateSerpPreview('g', gTitle.value, gMeta.value, 'guides/' + gSlug.value);
    });
    gKw.addEventListener('input', checkCannibalForGuide);

    function checkCannibalForGuide() {
      const alertBox = document.getElementById('g_cannibal_alert');
      const conflict = checkCannibalization(gKw.value, 'guides', document.getElementById('g_current_slug').value);
      if (conflict) {
        alertBox.style.display = 'block';
        alertBox.innerHTML = `⚠️ <strong>Keyword Cannibalization Alert:</strong> "${gKw.value}" is already used by <strong>${conflict.title}</strong> (${conflict.slug}).`;
      } else {
        alertBox.style.display = 'none';
      }
    }

    // Initialize Counters on Load
    syncPageForm();
    syncServiceForm();
    syncGuideForm();

    // Save Page Draft
    function pageFormData() {
      return {
        title: pTitle.value,
        h1: document.getElementById('p_h1').value,
        seo: {
          meta_description: pMeta.value,
          primary_keyword: pKw.value
        }
      };
    }

    document.getElementById('btn-save-page').addEventListener('click', async () => {
      await sendSave('pages', pSelect.value, pageFormData());
    });

    // ---- Core page: live preview, device toggle, autosave, undo/redo ----
    const pageForm = document.getElementById('form-edit-page');
    const previewFrame = document.getElementById('page-preview-frame');
    const autosaveStatus = document.getElementById('autosave-status');

    function pagePreviewPath(key) {
      return key === 'home' ? '/' : '/' + key;
    }

    function refreshPagePreview() {
      // Query string busts the browser cache so the frame shows the newest published page.
      previewFrame.src = pagePreviewPath(pSelect.value) + '?_preview=' + Date.now();
    }

    document.querySelectorAll('.preview-device').forEach(btn => {
      btn.addEventListener('click', () => {
        document.querySelectorAll('.preview-device').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        previewFrame.style.width = btn.dataset.width;
      });
    });
    document.getElementById('btn-preview-refresh').addEventListener('click', refreshPagePreview);
    pSelect.addEventListener('change', refreshPagePreview);
    refreshPagePreview();

    // Autosave: saves to DRAFT only (never publishes), 30 s after the last edit.
    // The data and page key are captured at edit time, so switching pages cannot send them to the wrong page.
    let pendingSave = null;
    let autosaveTimer = null;

    function markPageDirty() {
      pendingSave = { key: pSelect.value, data: pageFormData() };
      clearTimeout(autosaveTimer);
      autosaveTimer = setTimeout(autosavePage, 30000);
    }

    async function autosavePage() {
      if (!pendingSave) return;
      const job = pendingSave;
      pendingSave = null;
      const ok = await sendSave('pages', job.key, job.data, null, null, true);
      if (ok) {
        autosaveStatus.textContent = 'Draft auto-saved at ' + new Date().toLocaleTimeString();
      } else {
        autosaveStatus.textContent = 'Auto-save failed. Click Save Page to Draft.';
        pendingSave = job;
      }
    }

    // Undo/redo: snapshots of the four text fields, taken 400 ms after the last keystroke.
    const undoStack = [];
    const redoStack = [];
    let lastSnapshot = null;
    let snapshotTimer = null;

    function currentPageSnapshot() {
      return JSON.stringify([pTitle.value, document.getElementById('p_h1').value, pMeta.value, pKw.value]);
    }

    function resetPageHistory() {
      // Drop any pending snapshot from the previous page so it cannot land in this page's history.
      clearTimeout(snapshotTimer);
      undoStack.length = 0;
      redoStack.length = 0;
      lastSnapshot = currentPageSnapshot();
    }

    function recordPageSnapshot() {
      const snap = currentPageSnapshot();
      if (snap === lastSnapshot) return;
      if (lastSnapshot !== null) {
        undoStack.push(lastSnapshot);
        if (undoStack.length > 100) undoStack.shift();
      }
      redoStack.length = 0;
      lastSnapshot = snap;
    }

    function applyPageSnapshot(snap) {
      const [t, h, m, k] = JSON.parse(snap);
      pTitle.value = t;
      document.getElementById('p_h1').value = h;
      pMeta.value = m;
      pKw.value = k;
      updateCharCounter(pTitle, document.getElementById('p_title_cnt'), 40, 60);
      updateCharCounter(pMeta, document.getElementById('p_meta_cnt'), 120, 155);
      updateSerpPreview('p', pTitle.value, pMeta.value, pSelect.value === 'home' ? '' : pSelect.value);
      checkCannibalForPage();
      lastSnapshot = snap;
      markPageDirty();
    }

    function flushPageSnapshot() {
      clearTimeout(snapshotTimer);
      recordPageSnapshot();
    }

    function undoPageEdit() {
      flushPageSnapshot();
      if (!undoStack.length) return;
      redoStack.push(lastSnapshot);
      applyPageSnapshot(undoStack.pop());
    }

    function redoPageEdit() {
      flushPageSnapshot();
      if (!redoStack.length) return;
      undoStack.push(lastSnapshot);
      applyPageSnapshot(redoStack.pop());
    }

    pageForm.addEventListener('input', () => {
      markPageDirty();
      clearTimeout(snapshotTimer);
      snapshotTimer = setTimeout(recordPageSnapshot, 400);
    });

    pageForm.addEventListener('keydown', (e) => {
      const mod = e.ctrlKey || e.metaKey;
      if (!mod) return;
      const key = e.key.toLowerCase();
      if (key === 'z' && !e.shiftKey) {
        e.preventDefault();
        undoPageEdit();
      } else if (key === 'y' || (key === 'z' && e.shiftKey)) {
        e.preventDefault();
        redoPageEdit();
      }
    });

    pSelect.addEventListener('change', resetPageHistory);
    resetPageHistory();

    // Save Service Draft
    document.getElementById('btn-save-service').addEventListener('click', async () => {
      const oldSlug = document.getElementById('s_current_slug').value;
      const newSlug = sSlug.value.trim();
      const feats = document.getElementById('s_features').value.split('\n').map(f => f.trim()).filter(Boolean);
      const data = {
        title: sTitle.value,
        short_description: sMeta.value,
        type: document.getElementById('s_type').value,
        parent_service: document.getElementById('s_parent').value.trim() || null,
        features: feats,
        seo: { primary_keyword: sKw.value }
      };
      const bodyHtml = document.getElementById('s_body').value;
      await sendSave('services', newSlug, data, bodyHtml, oldSlug);
    });

    // Save Guide Draft
    document.getElementById('btn-save-guide').addEventListener('click', async () => {
      const oldSlug = document.getElementById('g_current_slug').value;
      const newSlug = gSlug.value.trim();
      const data = {
        title: gTitle.value,
        author: document.getElementById('g_author').value,
        type: document.getElementById('g_type').value,
        excerpt: gMeta.value,
        seo: { primary_keyword: gKw.value }
      };
      const bodyHtml = document.getElementById('g_body').value;
      await sendSave('guides', newSlug, data, bodyHtml, oldSlug);
    });

    // Save Brand Settings Draft
    document.getElementById('btn-save-settings').addEventListener('click', async () => {
      const data = {
        site_name: document.getElementById('b_sitename').value,
        short_name: document.getElementById('b_shortname').value,
        tagline: document.getElementById('b_tagline').value,
        phone: document.getElementById('b_phone').value,
        email: document.getElementById('b_email').value,
        whatsapp_number: document.getElementById('b_whatsapp').value,
        address: document.getElementById('b_address').value,
        theme_color: document.getElementById('b_themecolor').value,
        accent_color: document.getElementById('b_accentcolor').value,
        social_links: {
          facebook: document.getElementById('b_soc_fb').value,
          instagram: document.getElementById('b_soc_ig').value,
          youtube: document.getElementById('b_soc_yt').value,
          tiktok: document.getElementById('b_soc_tt').value
        },
        seo_year: document.getElementById('b_seoyear').value,
        gsc_verification: document.getElementById('b_gsc').value,
        ga4_id: document.getElementById('b_ga4').value
      };
      await sendSave('settings', 'global', data);
    });

    // Save Lucky Draw Draft
    document.getElementById('btn-save-luckydraw').addEventListener('click', async () => {
      const data = {
        description: document.getElementById('ld_desc').value,
        entry_fee: document.getElementById('ld_fee').value,
        bank_name: document.getElementById('ld_bank_name').value,
        account_title: document.getElementById('ld_acc_title').value,
        account_number: document.getElementById('ld_acc_no').value,
        iban: document.getElementById('ld_iban').value,
        qr_image: document.getElementById('ld_qr_image').value,
        thank_you_message: document.getElementById('ld_thanks').value,
        scheme_details: document.getElementById('ld_terms').value
      };
      await sendSave('lucky_draw', 'global', data);
    });

    // 301 Redirect Handlers
    document.getElementById('btn-add-redirect').addEventListener('click', async () => {
      const from = document.getElementById('new_redir_from').value.trim();
      const to = document.getElementById('new_redir_to').value.trim();
      if (!from || !to) return alert('Both from and to paths are required.');

      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'save_redirect');
      fd.append('from', from);
      fd.append('to', to);

      const resp = await fetch('/api/editor-save.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ ' + res.message);
        window.location.reload();
      } else {
        alert('Error: ' + res.message);
      }
    });

    async function deleteRedirect(from) {
      if (!confirm(`Delete 301 redirect for '${from}'?`)) return;
      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'delete_redirect');
      fd.append('from', from);

      const resp = await fetch('/api/editor-save.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ ' + res.message);
        window.location.reload();
      }
    }

    // Modal Create Item
    function openCreateItemModal(type) {
      document.getElementById('create-modal-type').value = type;
      document.getElementById('create-modal-title').textContent = type === 'services' ? 'Add New Service' : 'Add New Guide';
      document.getElementById('create-modal').style.display = 'flex';
    }
    function closeCreateItemModal() {
      document.getElementById('create-modal').style.display = 'none';
    }

    async function submitCreateItem() {
      const type = document.getElementById('create-modal-type').value;
      const title = document.getElementById('create-item-title').value.trim();
      const slug = document.getElementById('create-item-slug').value.trim();
      const kw = document.getElementById('create-item-keyword').value.trim();
      const summary = document.getElementById('create-item-summary').value.trim();

      if (!title || !slug) return alert('Title and slug are required.');

      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'create_item');
      fd.append('type', type);
      fd.append('slug', slug);
      fd.append('data', JSON.stringify({
        title,
        short_description: summary,
        excerpt: summary,
        seo: { primary_keyword: kw }
      }));
      fd.append('body_html', `<h2>Overview</h2><p>${summary || title}</p>`);

      const resp = await fetch('/api/editor-save.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ ' + res.message);
        window.location.reload();
      } else {
        alert('Error: ' + res.message);
      }
    }

    // Delete Item
    document.getElementById('btn-delete-service').addEventListener('click', async () => {
      const slug = document.getElementById('s_current_slug').value;
      if (!confirm(`Are you sure you want to delete service '${slug}'? This cannot be undone.`)) return;
      await sendDeleteItem('services', slug);
    });

    document.getElementById('btn-delete-guide').addEventListener('click', async () => {
      const slug = document.getElementById('g_current_slug').value;
      if (!confirm(`Are you sure you want to delete guide '${slug}'? This cannot be undone.`)) return;
      await sendDeleteItem('guides', slug);
    });

    async function sendDeleteItem(type, slug) {
      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'delete_item');
      fd.append('type', type);
      fd.append('slug', slug);

      const resp = await fetch('/api/editor-save.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ ' + res.message);
        window.location.reload();
      } else {
        alert('Error: ' + res.message);
      }
    }

    // Logo Variant Upload
    async function uploadLogoVariant(variant) {
      const input = document.getElementById('upload_logo_' + variant);
      if (!input || !input.files || !input.files[0]) {
        return alert('Please select an image file first.');
      }
      const useSingle = document.getElementById('use_single_logo').checked;
      const csrf = document.getElementById('admin_csrf_token').value;

      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'upload_logo');
      fd.append('variant', variant);
      if (useSingle) fd.append('use_single', '1');
      fd.append('logo_file', input.files[0]);

      const resp = await fetch('/api/editor-upload.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ ' + res.message);
        window.location.reload();
      } else {
        alert('Upload failed: ' + res.message);
      }
    }

    // Media File Delete
    async function deleteMediaFile(filename, inUse) {
      let force = 0;
      if (inUse) {
        if (!confirm(`⚠️ Warning: "${filename}" is in use across public pages! Deleting it will cause broken image links. Are you sure you want to force delete it?`)) {
          return;
        }
        force = 1;
      } else {
        if (!confirm(`Delete image "${filename}"?`)) return;
      }

      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'delete');
      fd.append('filename', filename);
      if (force) fd.append('force', '1');

      const resp = await fetch('/api/editor-upload.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ ' + res.message);
        window.location.reload();
      } else {
        alert('Delete failed: ' + res.message);
      }
    }

    // Standard Save API Sender
    // silent: no alert popups (used by autosave). Resolves true when the draft was saved.
    async function sendSave(type, slug, data, bodyHtml = null, oldSlug = null, silent = false) {
      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'save');
      fd.append('type', type);
      fd.append('slug', slug);
      if (oldSlug) fd.append('old_slug', oldSlug);
      fd.append('data', JSON.stringify(data));
      if (bodyHtml !== null) fd.append('body_html', bodyHtml);

      try {
        const resp = await fetch('/api/editor-save.php', { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.success) {
          if (!silent) alert('✓ ' + res.message);
          document.getElementById('draft-status-badge').style.display = 'inline-block';
          document.getElementById('draft-banner').style.display = 'flex';
          document.getElementById('btn-publish-all').disabled = false;
          return true;
        }
        if (!silent) alert('Error: ' + res.message);
        return false;
      } catch (e) {
        if (!silent) alert('Network error saving draft.');
        return false;
      }
    }

    // Publish All
    document.getElementById('btn-publish-all').addEventListener('click', async () => {
      if (!confirm('Publish all draft updates to the live website? A version snapshot will be saved and sitemap.xml regenerated.')) return;
      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'publish');

      const resp = await fetch('/api/editor-publish.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ Published! ' + res.message + ' (Snapshot: ' + res.version_snapshot + ')');
        window.location.reload();
      } else {
        alert('Error publishing: ' + res.message);
      }
    });

    // Discard Draft
    document.getElementById('btn-discard-draft').addEventListener('click', async () => {
      if (!confirm('Discard all draft updates and revert to the live version?')) return;
      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'discard');

      const resp = await fetch('/api/editor-publish.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ Draft discarded.');
        window.location.reload();
      }
    });

    // Media Upload
    const mediaInput = document.getElementById('media_upload_input');
    if (mediaInput) {
      mediaInput.addEventListener('change', async (e) => {
        const file = e.target.files[0];
        if (!file) return;
        const csrf = document.getElementById('admin_csrf_token').value;
        const fd = new FormData();
        fd.append('csrf_token', csrf);
        fd.append('media_file', file);

        const resp = await fetch('/api/editor-upload.php', { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.success) {
          alert('✓ Uploaded successfully: ' + res.url);
          window.location.reload();
        } else {
          alert('Upload failed: ' + res.message);
        }
      });
    }

    // Rollback Version
    async function revertVersion(vFile) {
      if (!confirm(`Rollback public website to snapshot '${vFile}'? A safety backup will be taken before revert.`)) return;
      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('action', 'revert');
      fd.append('version_file', vFile);

      const resp = await fetch('/api/editor-publish.php', { method: 'POST', body: fd });
      const res = await resp.json();
      if (res.success) {
        alert('✓ ' + res.message);
        window.location.reload();
      } else {
        alert('Revert failed: ' + res.message);
      }
    }

    // CSV Export
    function exportTableToCSV(filename) {
      const table = document.getElementById('luckydraw-table');
      let csv = [];
      for (let row of table.rows) {
        let cols = Array.from(row.cells).map(c => '"' + c.innerText.replace(/"/g, '""') + '"');
        csv.push(cols.join(','));
      }
      const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
      const url = window.URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      a.click();
    }
  </script>
</body>
</html>
