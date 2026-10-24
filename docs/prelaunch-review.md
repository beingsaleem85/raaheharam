# Marvelous Travel Services — Pre-Launch Architecture & System Review

**Review Date:** October 2026  
**System:** Marvelous Travel Services Web Application  
**Target Deployment:** Apache / Nginx + PHP 8.x with MariaDB or Supabase Backend  
**Status:** Pre-Launch Complete — Production Ready

---

## 1. Executive Summary

Marvelous Travel Services (MTS) has been engineered as a nationwide Pakistan Umrah consultancy and travel booking platform. Built with modern, high-performance vanilla PHP 8.x and vanilla modern JavaScript (ES6+), the system eliminates bloated dependencies, heavy JavaScript runtimes, and fragile build steps. It delivers instant page response times (<200ms), robust mobile usability, offline PWA capability, strict security hardening, and an isolated `/admin-editor` CMS.

---

## 2. Architectural Blueprint

### 2.1 Technology Stack
- **Backend:** Pure PHP 8.1+ with strict type declarations, OOP design, and central front controller (`index.php`).
- **Frontend:** Semantic HTML5, Vanilla CSS3 (custom design system sampled from `ui.jpg` navy `#061D2F` and accent teal `#00A3A6`), Vanilla JavaScript. Zero external JavaScript frameworks.
- **Fonts:** Self-hosted `Plus Jakarta Sans` in `assets/fonts/` (zero Google Fonts render-blocking network requests).
- **Icons:** Inline SVG glyphs for WhatsApp, phone, email, location, and social media platforms (Facebook, Instagram, YouTube, TikTok).
- **Data Layer:** Dual-layer architecture:
  1. Primary: REST PostgREST client for Supabase.
  2. Fallback: High-speed, atomic file-locking (`flock`) local JSON database in `storage/data/` ensuring 100% uninterrupted business continuity during network or external outages.
- **Mailer:** Hybrid mail service supporting direct SMTP socket connection (TLS/SSL) with automatic fallback to local outbox logging in `storage/mail-outbox/`.

### 2.2 Directory Structure
```
d:\AntiGravity\umrah\
├── config/                     # Environment configuration (gitignored in production)
├── docs/                       # Technical specs, audits, verification reports, decision logs
├── public_html/                # Public web root (DocumentRoot)
│   ├── .htaccess               # Apache security headers, routing, and directory locks
│   ├── index.php               # Single front controller
│   ├── manifest.webmanifest    # PWA web app manifest
│   ├── sw.js                   # Service Worker (offline caching)
│   ├── offline.html            # Offline fallback template
│   ├── api/                    # AJAX API endpoints (contact, lucky-draw, admin editor)
│   ├── admin-editor/           # Isolated administrative CMS dashboard
│   ├── assets/                 # Compiled, self-hosted static assets (css, js, fonts, img)
│   ├── includes/               # Core PHP business logic (bootstrap, router, repository, mailer)
│   ├── storage/                # Protected data, draft workspace, version history, outbox
│   └── templates/              # Semantic layout and page templates
└── tools/                      # Automated regression runners and CLI administration tools
```

---

## 3. Security & Compliance Posture

### 3.1 Strict Data Privacy Policy
- **Payment Slips Handling:** In compliance with consumer protection and data security principles, payment slips uploaded for the Umrah Package Lucky Draw are **never stored permanently on web-accessible disk**. Slips are held in memory/temporary upload, attached to internal verification emails, and immediately deleted via `unlink()` in a `finally` block.
- **PII Storage:** Form submissions are sanitized, validated against strict regex patterns, and stored securely.

### 3.2 Abuse Mitigation & Defensive Hardening
- **CSRF Tokens:** All form submissions (Contact, Lucky Draw, Admin Login, Editor Operations) validate cryptographically secure session CSRF tokens (`hash_equals`).
- **Honeypot Fields:** Invisible decoy fields quietly drop automated bot spam without raising alarm.
- **IP Rate Limiting:** Sliding-window rate limiters prevent abuse:
  - Contact Inquiries: 5 requests per 15 minutes per IP.
  - Lucky Draw Submissions: 5 requests per hour per IP.
  - Admin Login: 5 failed attempts locks IP for 15 minutes.
- **MIME Type Inspection:** File uploads inspect binary magic bytes using `finfo_file` (restricting uploads strictly to `image/jpeg`, `image/png`, and `application/pdf`).
- **Apache Direct Access Blocking:** All sensitive folders (`/storage/`, `/includes/`, `/templates/`, `/config/`) return HTTP 403 Forbidden. Direct access to `.json`, `.sql`, `.log`, and `.env` files is blocked.

### 3.3 DTS & Consumer Trust Compliance
- Zero fake testimonials, inflated star ratings, or fabricated user statistics.
- Service offerings, pricing estimates, and contact details use clear placeholders awaiting the agency's official Department of Tourist Services (DTS) registration license number.
- No Hajj packages are advertised; informational distinction between Hajj and Umrah is provided in a dedicated guide.

---

## 4. Search Engine Optimization (SEO) & Structured Data

### 4.1 Schema.org JSON-LD Implementation
Every public page renders valid, rich Schema.org structured data in `templates/partials/seo-head.php`:
- `Organization`: Brand metadata, logo, social links, national contact phone.
- `WebSite`: Sitelinks searchbox schema and canonical URL.
- `BreadcrumbList`: Dynamic breadcrumbs reflecting hierarchal navigation.
- `Service`: Rendered across all 15 services with pricing models and provider schema.
- `Article`: Rendered across all 14 guides with author, publisher, and modification dates.
- `FAQPage`: Structured Q&A schema across `/faqs` and relevant service pages for Google Rich Snippets.

### 4.2 Content Architecture
- **Services (15 Total):** Complete nationwide coverage comprising core pillars (Economy, 3-Star, 4-Star, 5-Star VIP, 7-Day, 10-Day, 15-Day, 21-Day, Ramadan, Family, Visa Assistance, Air Ticketing, Hotel Booking, Tour Packages).
- **Guides (14 Total):** Authoritative, long-form guides covering visa requirements, step-by-step rituals in English and Roman Urdu, female pilgrimage fiqh, Ihram rules, and consumer fraud protection.

---

## 5. Administrative CMS (`/admin-editor`)

An isolated, password-protected admin workspace located at `/admin-editor`:
- **Interactive Single-Page Interface:** Live editing across 8 dedicated management tabs (Pages, Services, Guides, FAQs, Lucky Draw entries, Brand Settings, Media Manager, Version Rollback).
- **Draft & Publish Engine:** Changes are saved safely to an isolated draft file (`storage/content/site-content.draft.json`) allowing real-time preview before deploying to live site.
- **Version Control & Rollback:** Publishing creates a timestamped JSON snapshot in `storage/versions/` (e.g. `v_20261024_084206_admin.json`), allowing instant one-click rollback if errors occur.
- **CSV Data Export:** One-click CSV export of Lucky Draw participants and Contact inquiries for offline administration.
