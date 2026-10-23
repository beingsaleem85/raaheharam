# Marvelous Travel Services — Web Platform

> A lightweight, SEO-first, API-ready web architecture engineered for standard shared hosting (cPanel LAMP/LEMP environment) with PHP 8.x, Vanilla JS, Supabase integration readiness, and dynamic content management.

---

## 1. Directory Structure

```text
/
├── config/
│   ├── config.example.php         # Master configuration template
│   └── config.php                 # Active environment secrets & settings
├── docs/
│   ├── data-models.md             # Entity schemas & storage specifications
│   └── seo-keyword-map.md         # Master SEO keyword research & pillar/cluster map
├── public_html/                   # cPanel web root
│   ├── .htaccess                  # Apache rewrites, security headers, folder protection
│   ├── index.php                  # Front controller
│   ├── robots.txt                 # Search engine directives & sitemap link
│   ├── sitemap.xml                # Dynamic XML sitemap
│   ├── admin-editor/              # Admin editor shell (noindex)
│   │   ├── index.php              # Login view shell
│   │   └── dashboard.php          # Management sections dashboard shell
│   ├── api/                       # Legacy & helper API stubs
│   │   ├── contact-submit.php
│   │   ├── lucky-draw-submit.php
│   │   ├── editor-login.php
│   │   ├── editor-save.php
│   │   ├── editor-publish.php
│   │   └── editor-upload.php
│   ├── assets/
│   │   ├── css/
│   │   │   ├── variables.css      # Design tokens (colors, typography)
│   │   │   └── main.css           # Semantic layout & reset styles
│   │   ├── js/
│   │   │   ├── main.js            # Global scripts
│   │   │   ├── lucky-draw.js      # Form validation & canvas compression hook
│   │   │   └── contact.js         # Contact submission handler
│   │   ├── img/
│   │   │   ├── logo.svg           # Header logo mark
│   │   │   ├── logo-footer.svg    # Footer logo variant
│   │   │   ├── favicon.svg        # Browser icon
│   │   │   ├── hero-placeholder.svg # OG image & hero graphic
│   │   │   ├── app-qr-placeholder.svg # "QR Coming Soon" footer asset
│   │   │   └── account-qr-placeholder.svg # Payment slip bank transfer QR
│   │   └── fonts/
│   ├── includes/                  # Core PHP backend libraries (Protected from direct web access)
│   │   ├── bootstrap.php          # Environment initialization, constants & sessions
│   │   ├── router.php             # URL routing, redirects & API v1 dispatcher
│   │   ├── content-repository.php # Atomic JSON content layer & variable interpolator
│   │   ├── validators.php         # Central validation engine & rules
│   │   ├── csrf.php               # HMAC CSRF token generator & verifier
│   │   ├── mailer.php             # Outbound SMTP transaction stub
│   │   └── supabase-client.php    # PostgREST data client stub
│   ├── storage/                   # Private storage (Web access blocked via .htaccess)
│   │   ├── .htaccess              # Require all denied
│   │   ├── content/
│   │   │   ├── site-content.json  # Structured JSON content repository
│   │   │   └── redirects.json     # 301 permanent redirects mapping
│   │   └── tmp/                   # Temporary upload directory
│   └── templates/                 # View layer
│       ├── partials/
│       │   ├── head.php           # DOCTYPE, viewport & stylesheet tags
│       │   ├── seo-head.php       # Dynamic titles, meta descriptions, canonical & OG
│       │   ├── header.php         # Nav bar & logo with cache-busting query
│       │   ├── footer.php         # Dynamic footer, app-download block, WhatsApp button
│       │   ├── breadcrumbs.php    # Structured breadcrumb hierarchy
│       │   ├── related-links.php  # Pillar <-> cluster cross links
│       │   ├── faq-block.php      # Reusable question & answer accordion
│       │   └── scripts.php        # Script includes & closing tags
│       └── pages/
│           ├── home.php           # Home page
│           ├── about.php          # About company
│           ├── services.php       # Services collection
│           ├── service-detail.php # Dynamic single service / cluster page
│           ├── guides.php         # Guides listing (SEO informational pillar/clusters)
│           ├── guide-detail.php   # Dynamic single guide page
│           ├── faqs.php           # Global FAQ repository
│           ├── contact.php        # Contact channels & inquiry form
│           ├── lucky-draw.php     # Umrah Package Lucky Draw landing & entry form
│           ├── 404.php            # Custom 404 error page
│           ├── privacy.php        # Privacy policy
│           └── terms.php          # Terms & conditions
└── README.md                      # Documentation & deployment guidelines
```

---

## 2. Configuration & Quick Start

1. **Copy Configuration:**
   Ensure `config/config.php` exists:
   ```bash
   cp config/config.example.php config/config.php
   ```
2. **Review Config Values:**
   Open `config/config.php` and verify:
   - `site.base_url`: Set to your local domain (e.g., `http://localhost`) or production URL.
   - `site.timezone`: Defaulted to `Asia/Karachi`.
   - `security.csrf_secret`: Random string for token generation.
   - `lucky_draw`: Fee (Rs. 500), file size limit (1 MB).

---

## 3. Deployment on Shared Hosting (cPanel)

1. **Document Root Alignment:**
   - Upload the contents of `public_html/` directly into your cPanel `public_html/` directory.
   - Upload `config/` and `docs/` one level above the web root (e.g., `/home/username/config/`), or keep it secured via `.htaccess`.
2. **File Permissions:**
   - `public_html/storage/tmp/` must be writable by PHP (`755` or `775`).
   - `public_html/storage/content/site-content.json` must be writable by PHP if editor updates are made (`644` or `664`).
3. **Apache Modules:**
   - Ensure `mod_rewrite` is enabled (standard on all cPanel hosts).
   - `.htaccess` handles clean URLs and redirects all requests to `index.php`.

---

## 4. Key Architectural Highlights (Phase 1)

- **Zero Hardcoded Brand Name:**
  "Marvelous Travel Services", "MTS", and the tagline are stored strictly in `settings`. The `ContentRepository` dynamically replaces `{{site_name}}`, `{{short_name}}`, `{{tagline}}`, and `{{seo_year}}` everywhere across the site.
- **Dynamic & Replace-able Logo System:**
  Header logo, footer logo, favicon, apple touch icon, and OG image are configured via settings with cache-busting queries (`?v=1.0`). Logo sizing enforces `max-height: 48px; width: auto;` to prevent layout breaks when replacing assets.
- **Footer App-Download Block:**
  Includes heading, placeholder QR code ("QR Coming Soon"), download button, and app store badge markup. Toggled entirely by the `app_download_enabled` setting.
- **Strict Pakistan-Level SEO (No City/Local SEO):**
  Targets nationwide queries (e.g. "umrah packages from Pakistan"). Every page, service, and guide possesses a distinct and unique **Primary Keyword** based on `docs/seo-keyword-map.md`.
- **API-First (`/api/v1/...`):**
  Standard envelope format across all versioned endpoints (`config`, `settings`, `pages`, `services`, `guides`, `faqs`, `lucky-draw/config`, `lucky-draw/submit`, `contact/submit`).
- **Umrah Package Lucky Draw:**
  6 mandatory fields in order (Full Name, Phone, Email, CNIC/Passport, Address, Payment Screenshot). Payment instructions, bank details, and payment QR code placed directly below the file field.

---

## 5. Development Status & Roadmap

- [x] **PHASE 1 — Structure (COMPLETED)**
- [ ] **PHASE 2 — UI / Design** (Awaiting user command)
- [ ] **PHASE 3 — Public Features & SEO Implementation** (Awaiting user command)
- [ ] **PHASE 4 — Lucky Draw Functionality** (Awaiting user command)
- [ ] **PHASE 5 — Admin Editor** (Awaiting user command)
- [ ] **PHASE 6 — Testing & Polish** (Awaiting user command)
- [ ] **PHASE 7 — Supabase Schema** (Awaiting user confirmation)
- [ ] **PHASE 8 — Mobile App / APK** (Optional, awaiting user confirmation)
