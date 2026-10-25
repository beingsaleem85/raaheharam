# Marvelous Travel Services — Production Deployment Package & Hosting Layout Guide

**Archive Reference:** `mts-deploy-20261025_085808.zip`  
**Classification:** Technical Operations & Deployment Security Reference  
**Security Policy:** **Option A (Two-Tier Isolated Layout) is REQUIRED for Production Deployment.**  

---

## 1. Verified Directory Structure of the Deployment Archive

The tree below is generated automatically from the actual entries in `mts-deploy-20261025_085808.zip` (total 103 files). Every file listed here is physically present in the package.

```text
mts-deploy-20261025_085808.zip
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
│   ├── storage
│   │   ├── content
│   │   │   ├── bodies
│   │   │   │   ├── guides
│   │   │   │   │   ├── .gitkeep
│   │   │   │   │   ├── avoid-fake-umrah-agents-pakistan.html
│   │   │   │   │   ├── best-time-to-perform-umrah.html
│   │   │   │   │   ├── hajj-vs-umrah.html
│   │   │   │   │   ├── how-to-perform-umrah.html
│   │   │   │   │   ├── ihram-rules.html
│   │   │   │   │   ├── umrah-cost-from-pakistan.html
│   │   │   │   │   ├── umrah-for-women.html
│   │   │   │   │   ├── umrah-ka-tareeqa.html
│   │   │   │   │   ├── umrah-packing-checklist.html
│   │   │   │   │   ├── umrah-vaccination-requirements.html
│   │   │   │   │   ├── umrah-visa-documents-required.html
│   │   │   │   │   ├── umrah-visa-fee-pakistan.html
│   │   │   │   │   ├── umrah-visa-from-pakistan.html
│   │   │   │   │   └── what-is-included-in-umrah-package.html
│   │   │   │   └── services
│   │   │   │       ├── .gitkeep
│   │   │   │       ├── 10-days-umrah-package.html
│   │   │   │       ├── 15-days-umrah-package.html
│   │   │   │       ├── 21-days-umrah-package.html
│   │   │   │       ├── 3-star-umrah-packages.html
│   │   │   │       ├── 4-star-umrah-packages.html
│   │   │   │       ├── 5-star-vip-umrah-packages.html
│   │   │   │       ├── 7-days-umrah-package.html
│   │   │   │       ├── air-ticketing.html
│   │   │   │       ├── economy-umrah-packages.html
│   │   │   │       ├── family-umrah-packages.html
│   │   │   │       ├── hotel-booking.html
│   │   │   │       ├── ramadan-umrah-packages.html
│   │   │   │       ├── tour-packages.html
│   │   │   │       ├── umrah-packages.html
│   │   │   │       └── visa-assistance.html
│   │   │   ├── redirects.json
│   │   │   └── site-content.json
│   │   ├── data
│   │   │   ├── admin_users.json
│   │   │   ├── contact_messages.json
│   │   │   ├── counters.json
│   │   │   └── lucky_draw_entries.json
│   │   ├── logs
│   │   │   └── .gitkeep
│   │   ├── mail-outbox
│   │   │   └── .gitkeep
│   │   ├── tmp
│   │   │   └── .gitkeep
│   │   ├── versions
│   │   │   └── .gitkeep
│   │   └── .htaccess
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
└── tools
    └── create-admin.php
```

---

## 2. Security Decision: Option A is REQUIRED for Production

### The Reality of Shared Hosting (.htaccess Vulnerability)
On Apache shared hosting environments (cPanel, DirectAdmin, Plesk), web servers frequently operate with `AllowOverride None` or ignore `.htaccess` rules for static file serving. 
- In **Option B** (everything left inside `public_html`), static `.json` files reside directly in the web server's document root (`public_html/storage/data/`).
- If `.htaccess` is ignored, Apache serves these files directly as **HTTP 200 OK** without invoking PHP.
- This creates an immediate privacy breach because `lucky_draw_entries.json` and `contact_messages.json` store pilgrim Personally Identifiable Information (PII) including full names, mobile numbers, CNIC/passport numbers, and residential addresses.
- In automated live testing on Apache with `AllowOverride None`, `/storage/data/lucky_draw_entries.json` returned **HTTP 200 OK** under Option B, but returned **HTTP 404 Not Found** under Option A.

**Verdict:** **Option A is REQUIRED for all production deployments.** Option B is restricted to local offline testing only.

---

## 3. Step-by-Step cPanel File Manager Deployment (Option A)

Follow these exact steps in cPanel File Manager to deploy the two-tier secure layout:

### Step 1: Upload and Extract Archive
1. Log into your cPanel account and open **File Manager**.
2. Navigate to your user home root directory (e.g. `/home/username/`).
3. Click **Upload** and upload `mts-deploy-20261025_085808.zip`.
4. Right-click the uploaded ZIP file and select **Extract**. Extract it directly into `/home/username/`.
5. The extracted folder structure will contain:
   - `/home/username/config/`
   - `/home/username/tools/`
   - `/home/username/public_html/`

### Step 2: Relocate the `storage/` Directory Above Web Root
1. Open the extracted `/home/username/public_html/` folder.
2. Select the `storage/` directory.
3. Click **Move** in the top toolbar.
4. Set the destination path to `/home/username/storage` (moving it completely out of `public_html`).
5. Confirm that `/home/username/storage` exists with `content/`, `data/`, `mail-outbox/`, `tmp/`, `versions/`, and `logs/`.

### Step 3: Configure Production Settings
1. Navigate to `/home/username/config/`.
2. Rename `config.example.php` to `config.php`.
3. Edit `config.php`:
   - Set `'environment' => 'production'`
   - Set `'site.base_url' => 'https://yourdomain.com'`
   - Set your live SMTP credentials (`host`, `username`, `password`, `port`, `encryption`).
4. Save the file. Ensure file permissions are set to `0600` or `0640`.

### Step 4: Verify Deployment & Automated Protection
1. MTS Core Bootstrap (`public_html/includes/bootstrap.php`) automatically checks:
   ```php
   if (is_dir(APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'content')) {
       define('STORAGE_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
   }
   ```
   Because `storage/` is at `/home/username/storage`, it immediately attaches to the isolated directory above the web root.
2. In your web browser, navigate to:
   `https://yourdomain.com/storage/data/lucky_draw_entries.json`
3. Verify that the server returns **HTTP 404 Not Found** (or 403). The file is physically unreachable because it does not exist inside `public_html`.

---

## 4. Archive Manifest Verification

Every entry below was cross-checked against the archive manifest to guarantee zero discrepancies:
- Total archive files: 103
- Security exclusions verified: 0 `.git/`, 0 `docs/`, 0 `backups/`, 0 `*.py`, 0 credentials
- Default `admin_users.json`: verified empty array (`[]`)
