# Marvelous Travel Services — Production Deployment Package & Hosting Layout Guide

**Archive Reference:** `mts-deploy-20261025_141133.zip`  
**Classification:** Technical Operations & Deployment Security Reference  
**Native Archive Architecture:** **Option A (Two-Tier Isolated Layout) is the default and only production package structure.**  

---

## 1. Verified Directory Structure of the Deployment Archive

The tree below is generated automatically from the actual entries in `mts-deploy-20261025_141133.zip` (total 103 files). Every file listed here is physically present in the package.

```text
mts-deploy-20261025_141133.zip
├── config
│   └── config.example.php
├── public_html
│   ├── admin-editor
│   │   ├── dashboard.php
│   │   └── index.php
│   ├── api
│   │   ├── contact-submit.php
│   │   ├── editor-login.php
│   │   ├── editor-publish.php
│   │   ├── editor-save.php
│   │   ├── editor-upload.php
│   │   └── lucky-draw-submit.php
│   ├── assets
│   │   ├── css
│   │   │   ├── main.css
│   │   │   └── variables.css
│   │   ├── fonts
│   │   │   ├── inter-latin-400.woff2
│   │   │   ├── inter-latin-600.woff2
│   │   │   ├── inter-latin-700.woff2
│   │   │   ├── plus-jakarta-sans-latin-600.woff2
│   │   │   └── plus-jakarta-sans-latin-700.woff2
│   │   ├── img
│   │   │   ├── account-qr-placeholder.svg
│   │   │   ├── app-qr-placeholder.svg
│   │   │   ├── favicon.svg
│   │   │   ├── hero-placeholder.svg
│   │   │   ├── logo-footer.svg
│   │   │   └── logo.svg
│   │   └── js
│   │       ├── contact.js
│   │       ├── lucky-draw.js
│   │       └── main.js
│   ├── includes
│   │   ├── .htaccess
│   │   ├── admin-auth.php
│   │   ├── bootstrap.php
│   │   ├── content-repository.php
│   │   ├── csrf.php
│   │   ├── mailer.php
│   │   ├── router.php
│   │   ├── supabase-client.php
│   │   └── validators.php
│   ├── templates
│   │   ├── pages
│   │   │   ├── 404.php
│   │   │   ├── about.php
│   │   │   ├── contact.php
│   │   │   ├── faqs.php
│   │   │   ├── guide-detail.php
│   │   │   ├── guides.php
│   │   │   ├── home.php
│   │   │   ├── lucky-draw.php
│   │   │   ├── privacy.php
│   │   │   ├── service-detail.php
│   │   │   ├── services.php
│   │   │   └── terms.php
│   │   ├── partials
│   │   │   ├── breadcrumbs.php
│   │   │   ├── faq-block.php
│   │   │   ├── footer.php
│   │   │   ├── head.php
│   │   │   ├── header.php
│   │   │   ├── related-links.php
│   │   │   ├── scripts.php
│   │   │   └── seo-head.php
│   │   └── .htaccess
│   ├── .htaccess
│   ├── index.php
│   ├── manifest.webmanifest
│   ├── offline.html
│   └── sw.js
├── storage
│   ├── content
│   │   ├── bodies
│   │   │   ├── guides
│   │   │   │   ├── .gitkeep
│   │   │   │   ├── avoid-fake-umrah-agents-pakistan.html
│   │   │   │   ├── best-time-to-perform-umrah.html
│   │   │   │   ├── hajj-vs-umrah.html
│   │   │   │   ├── how-to-perform-umrah.html
│   │   │   │   ├── ihram-rules.html
│   │   │   │   ├── umrah-cost-from-pakistan.html
│   │   │   │   ├── umrah-for-women.html
│   │   │   │   ├── umrah-ka-tareeqa.html
│   │   │   │   ├── umrah-packing-checklist.html
│   │   │   │   ├── umrah-vaccination-requirements.html
│   │   │   │   ├── umrah-visa-documents-required.html
│   │   │   │   ├── umrah-visa-fee-pakistan.html
│   │   │   │   ├── umrah-visa-from-pakistan.html
│   │   │   │   └── what-is-included-in-umrah-package.html
│   │   │   └── services
│   │   │       ├── .gitkeep
│   │   │       ├── 10-days-umrah-package.html
│   │   │       ├── 15-days-umrah-package.html
│   │   │       ├── 21-days-umrah-package.html
│   │   │       ├── 3-star-umrah-packages.html
│   │   │       ├── 4-star-umrah-packages.html
│   │   │       ├── 5-star-vip-umrah-packages.html
│   │   │       ├── 7-days-umrah-package.html
│   │   │       ├── air-ticketing.html
│   │   │       ├── economy-umrah-packages.html
│   │   │       ├── family-umrah-packages.html
│   │   │       ├── hotel-booking.html
│   │   │       ├── ramadan-umrah-packages.html
│   │   │       ├── tour-packages.html
│   │   │       ├── umrah-packages.html
│   │   │       └── visa-assistance.html
│   │   ├── redirects.json
│   │   └── site-content.json
│   ├── data
│   │   ├── admin_users.json
│   │   ├── contact_messages.json
│   │   ├── counters.json
│   │   └── lucky_draw_entries.json
│   ├── logs
│   │   └── .gitkeep
│   ├── mail-outbox
│   │   └── .gitkeep
│   ├── tmp
│   │   └── .gitkeep
│   ├── versions
│   │   └── .gitkeep
│   └── .htaccess
└── tools
    └── create-admin.php
```

---

## 2. Security Decision: Native Option A Packaging

### Protection Against Shared Hosting Vulnerabilities
On Apache shared hosting environments (cPanel, DirectAdmin, Plesk), web servers frequently run with `AllowOverride None` or ignore `.htaccess` rules when serving static files. 
- If `storage/` resides inside the web document root (Option B), static JSON files containing customer PII (e.g., `lucky_draw_entries.json` and `contact_messages.json`) are served directly as **HTTP 200 OK** without executing PHP.
- In **Native Option A**, the release archive is packaged so that `storage/`, `config/`, and `tools/` extract directly above the web root. `public_html/` contains only publicly accessible assets and entry points.
- If a client attempts to browse to `/storage/data/lucky_draw_entries.json`, Apache returns **HTTP 404 Not Found** even if `.htaccess` is completely disabled by the hosting provider, because the file physically does not exist inside the web root.

> **Important Policy:**
> - **Option A is REQUIRED for all production deployments.** The production release archive is structured as Option A by default.
> - **Option B is restricted strictly to local offline development environments (`public_html/storage`). It is NEVER permitted in production.**

---

## 3. Step-by-Step Production Deployment (cPanel File Manager)

Because the release archive is built in the Option A layout natively, deployment requires a single extraction step with zero manual directory moves:

### Step 1: Upload and Extract Archive
1. Log into your cPanel account and open **File Manager**.
2. Navigate to your user home root directory (e.g. `/home/username/`).
3. Click **Upload** and upload `mts-deploy-20261025_141133.zip`.
4. Right-click the uploaded ZIP file and select **Extract**. Extract it directly into `/home/username/`.
5. The extracted folder structure will immediately establish:
   - `/home/username/config/` (contains `config.example.php` — isolated above web root)
   - `/home/username/storage/` (contains `content/`, `data/`, `logs/`, `mail-outbox/`, `tmp/`, `versions/` — isolated above web root)
   - `/home/username/tools/` (contains `create-admin.php` CLI utility — isolated above web root)
   - `/home/username/public_html/` (web document root containing only public entry points and assets)

### Step 2: Configure Production Settings
1. Navigate to `/home/username/config/`.
2. Copy `config.example.php` to `config.php`:
   - Set `'environment' => 'production'`
   - Set `'site.base_url' => 'https://yourdomain.com'`
   - Configure your live SMTP credentials (`host`, `username`, `password`, `port`, `encryption`).
3. Set file permissions on `config/config.php` to `0600` or `0640` (`chmod 600 config.php`). Secrets must never be world-readable.

### Step 3: Create Initial Production Admin Account
1. Connect via SSH (or cPanel Terminal) and run:
   ```bash
   php /home/username/tools/create-admin.php
   ```
2. Follow the secure prompts to create your primary administrator account. Credentials will be securely hashed and stored in `/home/username/storage/data/admin_users.json`.

### Step 4: Verification & Automated Protection Check
1. MTS Core Bootstrap (`public_html/includes/bootstrap.php`) automatically checks:
   ```php
   if (is_dir(APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'content')) {
       define('STORAGE_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
   }
   ```
   Because `storage/` resides at `/home/username/storage`, it automatically attaches to the isolated directory above the web root.
2. In your web browser, navigate to:
   `https://yourdomain.com/storage/data/lucky_draw_entries.json`
3. Verify that the server returns **HTTP 404 Not Found** (or 403 Forbidden). The sensitive data repository is physically unreachable via HTTP.

---

## 4. Archive Manifest Verification

Every entry below was cross-checked against the archive manifest to guarantee zero discrepancies:
- Total archive files: 103
- Security exclusions verified: 0 `.git/`, 0 `docs/`, 0 `backups/`, 0 `*.py`, 0 credentials
- Default `admin_users.json`: verified empty array (`[]`)
- Option A isolation: 0 `storage/` directories or `.json` data files inside `public_html/`
