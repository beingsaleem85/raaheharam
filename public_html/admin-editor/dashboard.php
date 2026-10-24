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
$faqs = $content['pages']['faqs']['faq_list'] ?? [];

// Lucky Draw entries
$ldFile = dirname(__DIR__) . '/storage/data/lucky_draw_entries.json';
$ldEntries = file_exists($ldFile) ? (json_decode(file_get_contents($ldFile), true) ?: []) : [];

// Versions
$versions = ContentRepository::getVersions();

// Media files
$mediaFiles = [];
$imgDir = dirname(__DIR__) . '/assets/img';
if (is_dir($imgDir)) {
    foreach (scandir($imgDir) as $f) {
        if ($f !== '.' && $f !== '..' && !is_dir("{$imgDir}/{$f}")) {
            $mediaFiles[] = $f;
        }
    }
}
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
    }
    .admin-nav li a {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.75rem 1.5rem;
      color: #94A3B8;
      text-decoration: none;
      font-size: 0.95rem;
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
    .admin-topbar {
      background: #FFFFFF;
      border-bottom: 1px solid #E2E8F0;
      padding: 1rem 2rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
    }
    .admin-content-area {
      padding: 2rem;
      overflow-y: auto;
      flex-grow: 1;
    }
    .draft-alert-banner {
      background: #FEF3C7;
      border: 1px solid #F59E0B;
      color: #92400E;
      padding: 0.75rem 1.5rem;
      border-radius: 8px;
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
    }
    .tab-pane {
      display: none;
    }
    .tab-pane.active {
      display: block;
    }
    .admin-card {
      background: #FFFFFF;
      border: 1px solid #E2E8F0;
      border-radius: 10px;
      padding: 1.75rem;
      margin-bottom: 1.5rem;
      box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }
    .admin-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 1rem;
    }
    .admin-table th, .admin-table td {
      padding: 0.75rem 1rem;
      border-bottom: 1px solid #E2E8F0;
      text-align: left;
      font-size: 0.9rem;
    }
    .admin-table th {
      background: #F8FAFC;
      color: #475569;
      font-weight: 600;
    }
    .badge-pill {
      display: inline-block;
      padding: 0.2rem 0.6rem;
      border-radius: 999px;
      font-size: 0.75rem;
      font-weight: 600;
    }
    .badge-pending { background: #FEF3C7; color: #92400E; }
    .badge-verified { background: #DCFCE7; color: #166534; }
  </style>
</head>
<body>
  <div class="admin-layout">
    <!-- Sidebar Navigation -->
    <aside class="admin-sidebar">
      <div class="admin-sidebar-header">
        <img src="<?= htmlspecialchars($settings['logo_header'] ?? '/assets/img/logo.svg', ENT_QUOTES, 'UTF-8') ?>" alt="Logo" width="32" height="32">
        <strong>MTS Control Panel</strong>
      </div>
      <ul class="admin-nav">
        <li><a href="#tab-pages" class="nav-tab-link active" data-tab="pages">&#128196; Pages</a></li>
        <li><a href="#tab-services" class="nav-tab-link" data-tab="services">&#128507; Services (15)</a></li>
        <li><a href="#tab-guides" class="nav-tab-link" data-tab="guides">&#128214; Guides (14)</a></li>
        <li><a href="#tab-faqs" class="nav-tab-link" data-tab="faqs">&#10067; FAQs (<?= count($faqs) ?>)</a></li>
        <li><a href="#tab-luckydraw" class="nav-tab-link" data-tab="luckydraw">&#127915; Lucky Draw (<?= count($ldEntries) ?>)</a></li>
        <li><a href="#tab-brand" class="nav-tab-link" data-tab="brand">&#9881; Brand Settings</a></li>
        <li><a href="#tab-media" class="nav-tab-link" data-tab="media">&#128444; Media Manager</a></li>
        <li><a href="#tab-versions" class="nav-tab-link" data-tab="versions">&#9200; Version History</a></li>
      </ul>
      <div style="padding: 1.5rem; border-top: 1px solid rgba(255,255,255,0.1); font-size: 0.85rem; color: #94A3B8;">
        User: <strong><?= htmlspecialchars($currentUser['username'] ?? 'admin', ENT_QUOTES, 'UTF-8') ?></strong><br>
        Role: <span style="color: #38BDF8;"><?= htmlspecialchars($currentUser['role'] ?? 'editor', ENT_QUOTES, 'UTF-8') ?></span>
      </div>
    </aside>

    <!-- Main Content Panel -->
    <main class="admin-main">
      <!-- Topbar Header -->
      <header class="admin-topbar">
        <div style="display: flex; align-items: center; gap: 1rem;">
          <h2 id="current-tab-title" style="margin: 0; font-size: 1.25rem; color: #0F172A;">Pages Management</h2>
          <span id="draft-status-badge" class="badge-pill" style="display: <?= $hasDraft ? 'inline-block' : 'none' ?>; background: #FEF3C7; color: #92400E;">Unpublished Draft</span>
        </div>
        <div style="display: flex; align-items: center; gap: 0.75rem;">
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
            <strong>You have pending unpublished draft changes.</strong> Public visitors continue seeing the live published version until you click "Publish to Live".
          </div>
          <div style="display: flex; gap: 0.5rem;">
            <button id="btn-discard-draft" class="btn btn-sm" style="background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569;">
              Discard Draft
            </button>
          </div>
        </div>

        <input type="hidden" id="admin_csrf_token" value="<?= htmlspecialchars(CSRF::getToken(), ENT_QUOTES, 'UTF-8') ?>">

        <!-- TAB 1: PAGES -->
        <section id="tab-pages" class="tab-pane active">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Core Page Headings &amp; Meta Descriptions</h3>
            <p class="trust-note">Edit page titles, intros, and primary SEO keywords for the core pages.</p>
            
            <div style="margin-bottom: 1.5rem;">
              <label for="page-select" class="form-label">Select Page to Edit</label>
              <select id="page-select" class="form-control" style="max-width: 320px;">
                <?php foreach ($pages as $pKey => $pData): ?>
                  <option value="<?= htmlspecialchars($pKey, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst($pKey), ENT_QUOTES, 'UTF-8') ?> (/<?= $pKey === 'home' ? '' : $pKey ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>

            <form id="form-edit-page">
              <div class="form-group">
                <label class="form-label">Page Title</label>
                <input type="text" id="p_title" class="form-control" value="<?= htmlspecialchars($pages['home']['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">H1 Headline</label>
                <input type="text" id="p_h1" class="form-control" value="<?= htmlspecialchars($pages['home']['h1'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">SEO Meta Description (Max 155 chars)</label>
                <textarea id="p_meta_desc" class="form-control" rows="3"><?= htmlspecialchars($pages['home']['seo']['meta_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <button type="button" id="btn-save-page" class="btn btn-primary">Save Page to Draft</button>
            </form>
          </div>
        </section>

        <!-- TAB 2: SERVICES (15) -->
        <section id="tab-services" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Services Directory (15 Registered Services)</h3>
            <div style="margin-bottom: 1.5rem;">
              <label for="service-select" class="form-label">Select Service</label>
              <select id="service-select" class="form-control" style="max-width: 400px;">
                <?php foreach ($services as $sSlug => $sData): ?>
                  <option value="<?= htmlspecialchars($sSlug, ENT_QUOTES, 'UTF-8') ?>">
                    [<?= strtoupper($sData['type'] ?? 'STD') ?>] <?= htmlspecialchars($sData['title'] ?? $sSlug, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <form id="form-edit-service">
              <div class="form-group">
                <label class="form-label">Service Title</label>
                <input type="text" id="s_title" class="form-control" value="<?= htmlspecialchars($services['umrah-packages']['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Primary SEO Keyword</label>
                <input type="text" id="s_keyword" class="form-control" value="<?= htmlspecialchars($services['umrah-packages']['seo']['primary_keyword'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Short Summary</label>
                <textarea id="s_summary" class="form-control" rows="3"><?= htmlspecialchars($services['umrah-packages']['short_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <div class="form-group">
                <label class="form-label">Rich HTML Body Content</label>
                <textarea id="s_body" class="form-control" rows="12" style="font-family: monospace; font-size: 0.9rem;"><?= htmlspecialchars(ContentRepository::getBody('services', 'umrah-packages', false), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <button type="button" id="btn-save-service" class="btn btn-primary">Save Service to Draft</button>
            </form>
          </div>
        </section>

        <!-- TAB 3: GUIDES (14) -->
        <section id="tab-guides" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Pilgrim Guidance Center (14 Guides)</h3>
            <div style="margin-bottom: 1.5rem;">
              <label for="guide-select" class="form-label">Select Guide</label>
              <select id="guide-select" class="form-control" style="max-width: 400px;">
                <?php foreach ($guides as $gSlug => $gData): ?>
                  <option value="<?= htmlspecialchars($gSlug, ENT_QUOTES, 'UTF-8') ?>">
                    [<?= strtoupper($gData['type'] ?? 'CLUSTER') ?>] <?= htmlspecialchars($gData['title'] ?? $gSlug, ENT_QUOTES, 'UTF-8') ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <form id="form-edit-guide">
              <div class="form-group">
                <label class="form-label">Guide Title</label>
                <input type="text" id="g_title" class="form-control" value="<?= htmlspecialchars($guides['how-to-perform-umrah']['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Author / Reviewer</label>
                <input type="text" id="g_author" class="form-control" value="<?= htmlspecialchars($guides['how-to-perform-umrah']['author'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Key Takeaway / Excerpt</label>
                <textarea id="g_excerpt" class="form-control" rows="3"><?= htmlspecialchars($guides['how-to-perform-umrah']['excerpt'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <div class="form-group">
                <label class="form-label">Rich HTML Body Content</label>
                <textarea id="g_body" class="form-control" rows="12" style="font-family: monospace; font-size: 0.9rem;"><?= htmlspecialchars(ContentRepository::getBody('guides', 'how-to-perform-umrah', false), ENT_QUOTES, 'UTF-8') ?></textarea>
              </div>
              <button type="button" id="btn-save-guide" class="btn btn-primary">Save Guide to Draft</button>
            </form>
          </div>
        </section>

        <!-- TAB 4: FAQS -->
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

        <!-- TAB 5: LUCKY DRAW -->
        <section id="tab-luckydraw" class="tab-pane">
          <div class="admin-card">
            <div style="display: flex; justify-content: space-between; align-items: center;">
              <h3 style="margin: 0;">Lucky Draw Registrations (<?= count($ldEntries) ?> Total)</h3>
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

        <!-- TAB 6: BRAND SETTINGS -->
        <section id="tab-brand" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Global Brand &amp; Contact Information</h3>
            <form id="form-edit-settings">
              <div class="form-group">
                <label class="form-label">Brand Site Name</label>
                <input type="text" id="b_sitename" class="form-control" value="<?= htmlspecialchars($settings['site_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Customer Support Phone</label>
                <input type="text" id="b_phone" class="form-control" value="<?= htmlspecialchars($settings['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Official Inquiry Email</label>
                <input type="email" id="b_email" class="form-control" value="<?= htmlspecialchars($settings['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">WhatsApp Number (e.g. 03XXXXXXXXX)</label>
                <input type="text" id="b_whatsapp" class="form-control" value="<?= htmlspecialchars($settings['whatsapp_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Physical Office Address</label>
                <input type="text" id="b_address" class="form-control" value="<?= htmlspecialchars($settings['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Theme Color Hex (Default: #061D2F)</label>
                <input type="text" id="b_themecolor" class="form-control" style="max-width: 180px;" value="<?= htmlspecialchars($settings['theme_color'] ?? '#061D2F', ENT_QUOTES, 'UTF-8') ?>">
              </div>
              <button type="button" id="btn-save-settings" class="btn btn-primary">Save Settings to Draft</button>
            </form>
          </div>
        </section>

        <!-- TAB 7: MEDIA MANAGER -->
        <section id="tab-media" class="tab-pane">
          <div class="admin-card">
            <h3 style="margin-top: 0;">Media Manager (/assets/img/)</h3>
            <div style="margin-bottom: 1.5rem; padding: 1.5rem; border: 2px dashed #CBD5E1; border-radius: 8px; text-align: center; background: #F8FAFC;">
              <input type="file" id="media_upload_input" accept="image/png, image/jpeg, image/svg+xml, image/webp" style="display: none;">
              <button type="button" onclick="document.getElementById('media_upload_input').click()" class="btn btn-outline btn-sm">Select Image to Upload</button>
              <div class="trust-note" style="margin-top: 0.5rem;">Supported formats: PNG, JPG, WebP, SVG. Automatically stored in /assets/img/</div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem;">
              <?php foreach ($mediaFiles as $mf): ?>
                <div style="border: 1px solid #E2E8F0; border-radius: 8px; padding: 0.75rem; text-align: center; background: #FFFFFF;">
                  <img src="/assets/img/<?= htmlspecialchars($mf, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($mf, ENT_QUOTES, 'UTF-8') ?>" style="max-height: 80px; max-width: 100%; object-fit: contain; margin-bottom: 0.5rem;">
                  <div style="font-size: 0.8rem; word-break: break-all; color: #475569;"><?= htmlspecialchars($mf, ENT_QUOTES, 'UTF-8') ?></div>
                  <button onclick="navigator.clipboard.writeText('/assets/img/<?= htmlspecialchars($mf, ENT_QUOTES, 'UTF-8') ?>'); alert('Copied path: /assets/img/<?= htmlspecialchars($mf, ENT_QUOTES, 'UTF-8') ?>');" class="btn btn-sm" style="margin-top: 0.5rem; font-size: 0.75rem; padding: 0.2rem 0.5rem; background: #F1F5F9;">Copy URL</button>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </section>

        <!-- TAB 8: VERSION HISTORY -->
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
                  <tr><td colspan="4" style="text-align: center; color: #64748B;">No prior versions recorded yet. First publish will create v1.</td></tr>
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

  <script>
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
        tabTitle.textContent = link.textContent.trim() + ' Management';
      });
    });

    // Save Page Draft
    document.getElementById('btn-save-page').addEventListener('click', async () => {
      const pageKey = document.getElementById('page-select').value;
      const data = {
        title: document.getElementById('p_title').value,
        h1: document.getElementById('p_h1').value,
        seo: { meta_description: document.getElementById('p_meta_desc').value }
      };
      await sendSave('pages', pageKey, data);
    });

    // Save Service Draft
    document.getElementById('btn-save-service').addEventListener('click', async () => {
      const slug = document.getElementById('service-select').value;
      const data = {
        title: document.getElementById('s_title').value,
        short_description: document.getElementById('s_summary').value,
        seo: { primary_keyword: document.getElementById('s_keyword').value }
      };
      const bodyHtml = document.getElementById('s_body').value;
      await sendSave('services', slug, data, bodyHtml);
    });

    // Save Guide Draft
    document.getElementById('btn-save-guide').addEventListener('click', async () => {
      const slug = document.getElementById('guide-select').value;
      const data = {
        title: document.getElementById('g_title').value,
        author: document.getElementById('g_author').value,
        excerpt: document.getElementById('g_excerpt').value
      };
      const bodyHtml = document.getElementById('g_body').value;
      await sendSave('guides', slug, data, bodyHtml);
    });

    // Save Settings Draft
    document.getElementById('btn-save-settings').addEventListener('click', async () => {
      const data = {
        site_name: document.getElementById('b_sitename').value,
        phone: document.getElementById('b_phone').value,
        email: document.getElementById('b_email').value,
        whatsapp_number: document.getElementById('b_whatsapp').value,
        address: document.getElementById('b_address').value,
        theme_color: document.getElementById('b_themecolor').value
      };
      await sendSave('settings', 'global', data);
    });

    async function sendSave(type, slug, data, bodyHtml = null) {
      const csrf = document.getElementById('admin_csrf_token').value;
      const fd = new FormData();
      fd.append('csrf_token', csrf);
      fd.append('type', type);
      fd.append('slug', slug);
      fd.append('data', JSON.stringify(data));
      if (bodyHtml !== null) fd.append('body_html', bodyHtml);

      try {
        const resp = await fetch('/api/editor-save.php', { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.success) {
          alert('✓ ' + res.message);
          document.getElementById('draft-status-badge').style.display = 'inline-block';
          document.getElementById('draft-banner').style.display = 'flex';
          document.getElementById('btn-publish-all').disabled = false;
        } else {
          alert('Error: ' + res.message);
        }
      } catch (e) {
        alert('Network error saving draft.');
      }
    }

    // Publish All
    document.getElementById('btn-publish-all').addEventListener('click', async () => {
      if (!confirm('Publish all draft updates to the live website? A version snapshot will be saved.')) return;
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
