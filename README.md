# Marvelous Travel Services — Web Platform & CMS

> A high-performance, SEO-first, mobile-optimized Umrah & Travel web platform engineered for standard shared hosting (cPanel LAMP / Apache 2.4+ / PHP 8.1+) with Vanilla JS, isolated administrative CMS (`/admin-editor`), atomic JSON/HTML publishing engine, and automated regression test suites.

---

## 1. Key Platform Architectural Highlights

1. **Vanilla Core (Zero Framework Bloat):** Built entirely in native PHP 8.x, clean Vanilla JavaScript, and semantic modern CSS3. No Node/npm production dependencies, no compilation steps required on the server.
2. **Lighthouse 95+ Mobile Verified:** Verified via Google Chrome mobile auditing across all page archetypes (Performance: 95–98, Accessibility: 93–96, Best Practices: 100, SEO: 100).
3. **Pillar-Cluster SEO Architecture:** 29 production pages authored with genuine educational and service content (4 core pillars, 10 package clusters, 10 guide clusters, 5 standard services) strictly verified for word counts, keyword density (<=1.5%), and 5-gram uniqueness (<30%).
4. **Isolated Admin Editor CMS (`/admin-editor`):** Draft workspace with live SERP preview, character counters, keyword cannibalization warnings, auto-301 redirects on slug changes, rich HTML/SVG XSS sanitizers, and one-click atomic publishing with automated version snapshots and sitemap regeneration.
5. **Privacy-First Lead Pipelines:** Contact inquiries and Lucky Draw entries are logged to local storage with automatic Supabase failover. Payment receipts are immediately purged from server disk after processing and email logs record only attachment metadata, never binary blobs.
6. **Defense-in-Depth Security:** Directory traversal blocks, honeypots, cryptographic HMAC CSRF tokens, strict `.htaccess` Apache rules (403 on `/storage/`, `/includes/`, `*.json`, `*.sql`, `.env`), and native response headers (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`).

---

## 2. Directory Structure

```text
d:/AntiGravity/umrah/
├── config/
│   ├── config.example.php         # Master configuration template
│   └── config.php                 # Active environment secrets & settings
├── docs/
│   ├── content-audit.md           # Automated word counts & 5-gram uniqueness audit report
│   ├── content-sources.md         # Official regulatory citations (Saudi MoHU, Nusuk, etc.)
│   ├── lighthouse-audit.md        # Official mobile Lighthouse scores scorecard
│   ├── morning-todo.md            # Actionable pre-launch client checklist
│   ├── prelaunch-review.md        # Page inventory, metadata, and status table
│   ├── fix2-summary.md            # End-to-end verification summary report
│   └── screenshots/               # Full-page visual regression screenshots (390px, 1280px)
├── public_html/                   # Production document root (publicly served)
│   ├── .htaccess                  # Apache rewrites, security headers, directory protection
│   ├── index.php                  # Master front-controller
│   ├── robots.txt                 # Search engine directives & sitemap reference
│   ├── admin-editor/              # Isolated administrative CMS (noindex)
│   │   ├── index.php              # Secure login shell with lockout defense
│   │   └── dashboard.php          # Interactive CMS management console
│   ├── api/                       # API handlers (CSRF, validation, rate limiting)
│   ├── assets/                    # Static CSS, self-hosted WOFF2 fonts, images, JS
│   ├── includes/                  # Core PHP backend libraries (Blocked from direct HTTP)
│   ├── storage/                   # Private data store (Blocked via .htaccess: 403 Forbidden)
│   │   ├── content/               # Live JSON repository, 301 redirects, and HTML bodies
│   │   ├── data/                  # Admin users and lucky draw participant records
│   │   ├── mail-outbox/           # Local outbox email delivery logs
│   │   └── versions/              # Automated timestamped version snapshots
│   └── templates/                 # PHP presentation views & partials
└── tools/                         # Automated test runners & CLI administration tools
```

---

## 3. Server Requirements & Local Setup

### System Prerequisites
- **Web Server:** Apache 2.4+ (with `mod_rewrite` and `mod_headers` enabled) or PHP 8.1+ built-in server for testing.
- **PHP Version:** PHP 8.1, 8.2, or 8.3+.
- **Required PHP Extensions:** `curl`, `mbstring`, `fileinfo`, `json`, `openssl`, `gd` (or `imagick`), `dom`, `libxml`.

### Option A: Local Testing with PHP Built-in Server
1. Open PowerShell / Terminal in the project root:
   ```bash
   cd d:\AntiGravity\umrah
   ```
2. Start the local server pointing to `public_html`:
   ```bash
   php -S 127.0.0.1:8000 -t public_html public_html/index.php
   ```
3. Visit `http://127.0.0.1:8000` in your web browser.

### Option B: Apache / XAMPP VirtualHost Configuration
Point your Apache VirtualHost `DocumentRoot` strictly to `public_html/`:
```apache
<VirtualHost *:80>
    ServerName marveloustravel.local
    DocumentRoot "d:/AntiGravity/umrah/public_html"
    
    <Directory "d:/AntiGravity/umrah/public_html">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog "logs/mts-error.log"
    CustomLog "logs/mts-access.log" combined
</VirtualHost>
```

### Option C: Standard cPanel Deployment
1. Upload the entire project folder to your home directory (e.g. `/home/username/mts`).
2. Symlink or copy the contents of `public_html/` to your cPanel `public_html/` directory, ensuring `APP_ROOT` in `bootstrap.php` resolves to the parent directory.
3. Ensure write permissions (`0755` directories, `0644` files) on `public_html/storage/`.

---

## 4. Administrative Account Onboarding

For security, the platform has **zero default admin passwords** in the codebase or version control.

To create your initial administrative account, execute the interactive CLI script from the terminal:
```bash
php tools/create-admin.php
```
The script will prompt you interactively:
1. **Username:** Enter your desired username (e.g. `admin_tariq`).
2. **Email Address:** Enter your official email (e.g. `admin@marveloustravel.com`).
3. **Password:** Prompts with **hidden console input** (characters will not echo to screen).
4. **Role:** Select `super_admin` (default) or `editor`.

Once created, log into the CMS at:
```
https://yourdomain.com/admin-editor
```

---

## 5. Configuration Guide (`config/config.php`)

Copy `config/config.example.php` to `config/config.php` and configure your credentials:

```php
return [
    'site' => [
        'base_url'   => 'https://marveloustravel.com',
        'site_name'  => 'Marvelous Travel Services',
        'short_name' => 'MTS',
        'timezone'   => 'Asia/Karachi',
    ],
    'mail' => [
        'driver'       => 'smtp', // 'smtp' or 'log' (local outbox fallback)
        'host'         => 'smtp.yourhost.com',
        'port'         => 587,
        'encryption'   => 'tls',
        'username'     => 'inquiries@yourdomain.com',
        'password'     => 'YOUR_SECRET_SMTP_PASSWORD',
        'from_address' => 'inquiries@yourdomain.com',
        'from_name'    => 'Marvelous Travel Services',
    ],
    'supabase' => [
        'url'      => 'https://xyzcompany.supabase.co',
        'anon_key' => 'YOUR_SUPABASE_ANON_KEY',
    ],
    'security' => [
        'session_lifetime' => 86400, // 24 hours
        'csrf_secret'      => 'GENERATE_A_64_CHAR_HEX_RANDOM_SECRET',
    ]
];
```

---

## 6. Automated Verification & Quality Assurance Suite

The platform includes an automated master regression runner that validates the entire stack:

```powershell
# Run the complete 6-suite verification runner
powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1
```

### Specialized Test Tools:
- `php tools/content-audit.php`: Evaluates all 29 pages for word count targets (Pillars 2,000–3,500w, Clusters 800–1,800w), keyword density, cross-links, and 5-gram uniqueness.
- `node tools/test-lucky-draw-browser.js`: Simulates end-to-end browser user flow, uploads 3MB slip, validates client `<canvas>` compression to <1MB, asserts tracking code, confirms zero disk leaks, and verifies IP rate limiting (429 on 6th attempt).
- `node tools/lighthouse-audit.js`: Runs Google Chrome mobile Lighthouse audits across 4 core page archetypes.
- `php tools/test-admin-editor.php`: Executes 12 automated API tests against the CMS (authentication, XSS sanitization, 301 auto-redirects, path traversal defense, media safety, sitemap auto-generation).
- `php tools/test-security-sweep.php`: Audits 15 security vectors (403 forbidden rules, environment isolation, response headers).
- `php tools/test-brand-replace.php`: Verifies instant dynamic re-branding across all pages and cache-busting query strings.

---

## 7. Versioning & Disaster Recovery

Every time an administrator clicks **"Publish to Live"** in the Admin Editor:
1. The previous live site state is automatically archived into `public_html/storage/versions/v_<timestamp>_<user>.json`.
2. Draft content is atomically committed to production.
3. The dynamic XML sitemap (`/sitemap.xml`) automatically reflects published slugs using the active domain.
4. Administrators can instantly rollback to any prior snapshot from the **Version History** tab in the dashboard.

---

## 8. Pre-Launch Test Data Reset Utility

Before deploying to live production, clear development test submissions, email outbox logs, rate-limiting counters, and draft snapshots using the automated reset CLI utility:

```bash
# Preview safety check (fails without --confirm)
php tools/reset-test-data.php

# Execute atomic reset with automated ZIP archive creation
php tools/reset-test-data.php --confirm
```

### Safety Guarantees:
- **Automatic Backup:** Creates a complete timestamped ZIP archive of `public_html/storage/` under `backups/pre_reset_storage_backup_<TIMESTAMP>.zip` before making any changes.
- **Data Cleanse:** Empties `lucky_draw_entries.json` and `contact_messages.json` to clean `[]` arrays.
- **Log Purge:** Deletes all mock emails in `public_html/storage/mail-outbox/` and resets IP rate limit tracking files in `public_html/storage/tmp/`.
- **Draft/Version Cleanup:** Clears test draft snapshots, leaving a fresh clean state.
- **Account Preservation:** Preserves all registered administrative user accounts in `admin_users.json`.
