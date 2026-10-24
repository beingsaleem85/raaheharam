# Marvelous Travel Services — Production Deployment Package & Hosting Layout Guide

**Date Created:** 2026-10-24  
**Classification:** Technical Operations & Deployment Reference  
**Scope:** ZIP Archive Structure, cPanel / Shared Hosting Layouts, and PII Protection Protocols  

---

## 1. Structure of the Deployment Archive (`mts-deploy-<timestamp>.zip`)

When built using `php tools/make-deploy-package.php`, the generated ZIP contains exclusively production-ready files. All development tools, tests, markdown documentation, git histories, local credentials, and test inquiries are strictly omitted.

```text
mts-deploy-<timestamp>.zip
├── config/
│   └── config.example.php                # Template configuration file (secrets never bundled)
├── tools/
│   └── create-admin.php                  # Interactive CLI superadmin creation tool (for SSH servers)
└── public_html/                          # Web document root directory
    ├── .htaccess                         # Apache routing, security headers & directory protection
    ├── index.php                         # Front controller with programmatic 403 shield
    ├── manifest.webmanifest              # Progressive Web App (PWA) manifest
    ├── offline.html                      # PWA offline fallback screen
    ├── sw.js                             # Service worker caching core static assets & pages
    ├── admin-editor/                     # Isolated CMS administration portal
    │   ├── .htaccess
    │   ├── dashboard.php                 # Administrative interface & editor tabs
    │   ├── index.php                     # Gateway redirector
    │   ├── login.php                     # Rate-limited authentication entrypoint
    │   └── logout.php                    # Session termination
    ├── api/                              # Public REST endpoints
    │   ├── .htaccess
    │   ├── contact-submit.php            # Transactional contact form processor
    │   ├── lucky-draw-status.php         # Entry verification lookup
    │   └── lucky-draw-submit.php         # Entry submission & proof upload handler
    ├── assets/                           # Static assets
    │   ├── css/                          # CSS stylesheets (custom properties & responsive design)
    │   ├── js/                           # Vanilla JS front-end behaviors & validation
    │   └── img/                          # Brand logos, icons, and diagrams
    ├── includes/                         # Core application libraries
    │   ├── .htaccess                     # Apache 403 forbidden protection
    │   ├── admin-auth.php                # Session management, lockout & brute-force defense
    │   ├── bootstrap.php                 # Flexible path resolver (detects in-root & above-root)
    │   ├── mailer.php                    # SMTP / SendGrid / local mail-outbox sender
    │   ├── router.php                    # Declarative URL routing engine
    │   └── supabase-client.php           # REST fallback integration client
    ├── storage/                          # Data store & content repositories
    │   ├── .htaccess                     # Apache 403 deny-all protection
    │   ├── content/
    │   │   ├── site-content.json         # Main atomic CMS data store
    │   │   └── bodies/
    │   │       ├── services/*.html       # 15 long-form commercial package service bodies
    │   │       └── guides/*.html         # 14 long-form educational pilgrimage guide bodies
    │   ├── data/                         # Local transactional JSON stores
    │   │   ├── .htaccess                 # Apache 403 deny-all protection
    │   │   ├── admin_users.json          # Admin user store (empty [] or prebuilt bcrypt hash)
    │   │   ├── lucky_draw_entries.json   # Verified lucky draw entries ([])
    │   │   ├── contact_messages.json     # Contact inquiries ([])
    │   │   └── counters.json             # Atomic sequence tracking counters
    │   ├── mail-outbox/                  # Local transactional mail backup directory (.gitkeep)
    │   ├── tmp/                          # Temporary file uploads (.gitkeep)
    │   ├── versions/                     # CMS revision rollback backups (.gitkeep)
    │   └── logs/                         # Application security and error logs (.gitkeep)
    └── templates/                        # PHP presentation views & layouts
        ├── .htaccess                     # Apache 403 forbidden protection
        ├── layout.php                    # Master HTML5 skeleton & typography
        ├── pages/*.php                   # Home, services, guides, lucky draw, contact, 404
        └── partials/*.php                # Header, footer, nav drawer, finder card, schema, meta
```

---

## 2. Shared Hosting & cPanel Deployment Layouts

### Option A: Recommended Two-Tier Directory Isolation (Maximum Security)

This layout isolates sensitive visitor Personally Identifiable Information (PII) like names, mobile numbers, CNIC/passport numbers, payment receipts, and administrative passwords completely outside the web server's reachable document root.

```text
/home/username/
├── config/
│   └── config.php                        # Live production credentials & SMTP passwords (ABOVE WEB ROOT)
├── storage/
│   ├── data/                             # PII JSON stores & receipts (ABOVE WEB ROOT)
│   │   ├── admin_users.json
│   │   ├── lucky_draw_entries.json
│   │   ├── contact_messages.json
│   │   └── counters.json
│   ├── mail-outbox/
│   ├── logs/
│   ├── tmp/
│   ├── versions/
│   └── content/                          # (Optional) Content store
└── public_html/                          # Web document root (accessible via HTTP/HTTPS)
    ├── .htaccess
    ├── index.php
    ├── manifest.webmanifest
    ├── sw.js
    ├── admin-editor/
    ├── api/
    ├── assets/
    ├── includes/
    └── templates/
```

> [!TIP]
> **Automatic Path Detection:**  
> The core bootstrap (`public_html/includes/bootstrap.php`) automatically checks if `APP_ROOT/config/config.php` and `APP_ROOT/storage` exist. If detected, it automatically routes all data writes and configuration loads to the secure folder above `public_html/` without requiring any code edits.

---

### Option B: Standard Single-Root Upload (cPanel Document Root)

If your hosting provider restricts write permissions outside the designated `public_html/` folder, upload the entire contents of the ZIP's `public_html/` into your domain's web directory.

In this layout, sensitive data is protected by **three independent defensive layers**:
1. **Operating System File Permissions:** Ensure files in `storage/data/` are set to `0600` or `0640` and folders to `0750`.
2. **Apache Server Directives (`public_html/.htaccess` and `public_html/storage/.htaccess`):** Denies all direct HTTP requests to `/storage/`, `/includes/`, and `/templates/`, returning `403 Forbidden`. Requests for files ending in `.json`, `.md`, `.sql`, `.log`, `.bak`, or `.env` are globally rejected.
3. **Front Controller Hard Shield (`public_html/index.php`):** Before static assets are resolved, `index.php` programmatically checks `$_SERVER['REQUEST_URI']`. If the URL points to `/storage`, `/config`, `/includes`, or any `.json` file, it immediately terminates with `http_response_code(403)` and exits.

---

## 3. Administrator Setup Routes

| Scenario | Recommended Route | Procedure |
| :--- | :--- | :--- |
| **Shared Hosting / cPanel (No SSH)** | **Route A: Local Hash Generation** | 1. Run `php tools/make-admin-file.php` on your local workstation.<br>2. Enter your desired production username and a strong password.<br>3. Run `php tools/make-deploy-package.php --with-admin`.<br>4. Upload ZIP. Admin credentials are live immediately without shell access. |
| **VPS / Cloud Dedicated Server (SSH Terminal)** | **Route B: Interactive SSH Initialization** | 1. Build and upload standard deployment ZIP (`admin_users.json` is `[]`).<br>2. Connect to server via SSH.<br>3. Run `php tools/create-admin.php` on the server to interactively establish your initial account. |

---

## 4. Verification Checklist After Upload

Execute these curl checks against your live domain or staging server to confirm security boundaries:

```bash
# 1. Public pages must return HTTP 200
curl -I https://yourdomain.com/
curl -I https://yourdomain.com/services
curl -I https://yourdomain.com/guides
curl -I https://yourdomain.com/sitemap.xml
curl -I https://yourdomain.com/robots.txt

# 2. Sensitive directories & files MUST return HTTP 403 or HTTP 404
curl -I https://yourdomain.com/storage/data/admin_users.json        # Must be 403 Forbidden
curl -I https://yourdomain.com/storage/data/lucky_draw_entries.json # Must be 403 Forbidden
curl -I https://yourdomain.com/config/config.php                   # Must be 403 or 404
curl -I https://yourdomain.com/tools/                              # Must be 404 Not Found
curl -I https://yourdomain.com/docs/                               # Must be 404 Not Found
curl -I https://yourdomain.com/.git/                               # Must be 403 or 404
```
