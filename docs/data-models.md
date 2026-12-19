# Marvelous Travel Services — Data Models & Schemas

> This document defines all data structures, entity schemas, file stores, and storage conventions used across the website, API, and administrative system.

> [!NOTE]
> **Production layout:** storage/ sits at the zip root, outside public_html/. Paths below are written for local development (public_html/storage/).

---

## 1. Storage Overview & Filesystem Layout

Marvelous Travel Services uses a hybrid data architecture: primary operational stores run on atomic local JSON files and HTML content bodies (`public_html/storage/`), with optional REST integration for Supabase backend synchronization.

```
public_html/storage/
├── content/
│   ├── bodies/
│   │   ├── guides/       (14 rich HTML guide bodies)
│   │   └── services/     (15 rich HTML service bodies)
│   ├── redirects.json    (URL 301 redirection mappings)
│   └── site-content.json (Settings, pages, services, guides metadata, review_signoff)
├── data/
│   ├── admin_users.json  (Administrator credentials; default distribution is strictly [])
│   ├── contact_messages.json (Inquiries from /contact form)
│   ├── counters.json     (Submission autoincrement sequence counters)
│   └── lucky_draw_entries.json (Entries from lucky draw scheme)
├── logs/                 (Operational and error logs)
├── mail-outbox/          (Offline / fallback email spool)
├── tmp/                  (Temporary uploads and brute-force rate-limit tracking)
└── versions/             (Historical rollback snapshots: v_{timestamp}_{user}.json)
```

---

## 2. Lucky Draw Entries (`lucky_draw_entries`)

Stores verified Lucky Draw participants. In local filesystem storage, entries are stored in `public_html/storage/data/lucky_draw_entries.json`.

| Field | Type | Nullable | Description / Rules |
|---|---|---|---|
| `id` | UUID / BIGSERIAL | No | Primary Key |
| `entry_code` | VARCHAR(32) | No | Unique tracking code (e.g. `UPLD-2026-000123`) |
| `full_name` | VARCHAR(120) | No | Participant full name (min 3 chars) |
| `phone` | VARCHAR(24) | No | Mobile number (`03XXXXXXXXX` or `+923XXXXXXXXX`) |
| `email` | VARCHAR(120) | No | Valid email address |
| `cnic_or_passport` | VARCHAR(32) | No | CNIC (`#####-#######-#`) or Passport number |
| `mailing_address` | TEXT | No | Delivery address (min 10 chars) |
| `status` | VARCHAR(20) | No | `pending`, `verified`, `rejected`, `winner` (Default: `pending`) |
| `email_sent` | BOOLEAN | No | Whether confirmation email was dispatched (Default: `false`) |
| `ip_address` | VARCHAR(45) | Yes | Submitter IP for rate-limiting and audit |
| `user_agent` | TEXT | Yes | Submitter User Agent string |
| `created_at` | TIMESTAMPTZ | No | Timestamp of submission |
| `updated_at` | TIMESTAMPTZ | Yes | Timestamp of last review |

> [!IMPORTANT]
> **Privacy & Storage Constraint:** The uploaded payment screenshot is **NEVER stored** permanently in the database or server filesystem. It is solely processed as a temporary attachment in the transactional email sent to agency administration and then immediately purged.

---

## 3. Contact Messages (`contact_messages`)

Inquiries received via the `/contact` form. In local storage: `public_html/storage/data/contact_messages.json`.

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | UUID / BIGSERIAL | No | Primary Key |
| `full_name` | VARCHAR(120) | No | Inquirer's name |
| `phone` | VARCHAR(24) | Yes | Phone / WhatsApp number |
| `email` | VARCHAR(120) | No | Inquirer's email |
| `subject` | VARCHAR(200) | No | Inquiry subject |
| `message` | TEXT | No | Inquirer's message |
| `status` | VARCHAR(20) | No | `unread`, `read`, `responded` (Default: `unread`) |
| `ip_address` | VARCHAR(45) | Yes | Submitter IP |
| `user_agent` | TEXT | Yes | Submitter User Agent |
| `created_at` | TIMESTAMPTZ | No | Submission timestamp |

---

## 4. Sequence Counters (`counters.json`)

Stores autoincrementing integer sequences used for generating sequential submission IDs without database collisions. In local storage: `public_html/storage/data/counters.json`.

| Counter Key | Type | Description | Initial Value |
|---|---|---|---|
| `lucky_draw` | INT | Sequential counter for lucky draw entry codes | `0` |
| `contact` | INT | Sequential counter for inquiry tickets | `0` |

---

## 5. Site Content & Versioning (`site-content.json` & `versions/`)

Stores site configuration, structured metadata, and audit records in `public_html/storage/content/site-content.json`.

### Top-Level Keys

| Key | Type | Description |
|---|---|---|
| `settings` | OBJECT | Global site configuration (brand, contact, SEO, feature flags) |
| `pages` | OBJECT | Static core pages metadata (home, about, contact, faqs, etc.) |
| `services` | OBJECT | Metadata, FAQs, features, and SEO for 15 service offerings |
| `guides` | OBJECT | Metadata, author, FAQs, and SEO for 14 informational guides |
| `review_signoff` | OBJECT | Scholarly approval records for 8 religious guides & ritual services |

### Historical Snapshots (`storage/versions/`)
Before any administrative publish or content update, `ContentRepository` creates an immutable historical copy:
`storage/versions/v_{timestamp}_{username}.json`
When reverting a version, the pre-revert state is safely backed up to:
`storage/versions/v_{timestamp}_before_revert_{username}.json`

---

## 6. Content HTML Bodies (`storage/content/bodies/`)

To keep `site-content.json` lightweight and clean, rich-text HTML bodies for all services and guides are stored as standalone HTML files in:
- `public_html/storage/content/bodies/guides/*.html` (14 guide body files)
- `public_html/storage/content/bodies/services/*.html` (15 service body files)

Each body file is referenced in `site-content.json` via the `body_file` property (e.g., `bodies/guides/how-to-perform-umrah.html`).

---

## 7. Religious Scholarly Review Sign-Off (`review_signoff`)

Stores formal Islamic scholarly review and verification records for ritual guides and service pages containing religious guidance. Stored under `review_signoff` in `site-content.json`.

| Key / Property | Type | Description |
|---|---|---|
| Page Slug Key | STRING | E.g. `how-to-perform-umrah`, `umrah-ka-tareeqa`, `ihram-rules`, `umrah-for-women`, `hajj-vs-umrah`, `ramadan-umrah-packages`, `15-days-umrah-package`, `7-days-umrah-package` |
| `name` | STRING | Full name and credentials of the reviewing Islamic scholar |
| `date` | STRING | ISO date of review and sign-off |

---

## 8. Services Entity (`services`)

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | VARCHAR(64) | No | Unique slug (Primary Key, e.g. `economy-umrah-packages`) |
| `title` | VARCHAR(150) | No | Service Title |
| `short_description`| TEXT | No | Card overview text |
| `full_description` | TEXT | No | Full rich-text / markdown body |
| `body_file` | VARCHAR(120) | Yes | Relative path to HTML body file |
| `type` | VARCHAR(20) | No | `pillar`, `cluster`, or `standard` |
| `parent` | VARCHAR(64) | Yes | Parent slug if cluster (e.g. `umrah-packages`) |
| `hero_image` | VARCHAR(255) | Yes | Path to hero image |
| `gallery` | JSONB | Yes | Array of image paths |
| `features` | JSONB | Yes | Array of key features |
| `related` | JSONB | Yes | Array of related slugs |
| `faqs` | JSONB | Yes | Array of `{question, answer}` |
| `seo` | JSONB | No | SEO object (`seo_title`, `meta_description`, `primary_keyword`, etc.) |
| `sort_order` | INT | No | Display sorting order |
| `is_active` | BOOLEAN | No | Publication status |
| `last_updated` | TIMESTAMPTZ | No | Content last modified date |

---

## 9. Guides Entity (`guides`)

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | VARCHAR(64) | No | Slug (Primary Key, e.g. `how-to-perform-umrah`) |
| `title` | VARCHAR(200) | No | Guide Title |
| `type` | VARCHAR(20) | No | `pillar` or `cluster` |
| `parent` | VARCHAR(64) | Yes | Parent pillar slug |
| `excerpt` | TEXT | No | Summary excerpt |
| `body` | TEXT | No | Rich HTML / Markdown content |
| `body_file` | VARCHAR(120) | Yes | Relative path to HTML body file |
| `hero_image` | VARCHAR(255) | Yes | Hero graphic path |
| `author` | VARCHAR(80) | No | Author / editorial reference |
| `related` | JSONB | Yes | Array of linked guides and services |
| `faqs` | JSONB | Yes | Array of `{question, answer}` |
| `seo` | JSONB | No | SEO metadata object |
| `is_published` | BOOLEAN | No | Publication toggle |
| `last_updated` | TIMESTAMPTZ | No | Last update date for freshness signals |

---

## 10. FAQs Entity (`faqs`)

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | BIGSERIAL | No | Primary Key |
| `category` | VARCHAR(50) | No | e.g. `umrah`, `visa`, `lucky_draw`, `general` |
| `question` | TEXT | No | FAQ Question |
| `answer` | TEXT | No | FAQ Answer |
| `sort_order` | INT | No | Display priority |
| `is_active` | BOOLEAN | No | Display status |

---

## 11. Global Settings (`settings`)

Stored in `site-content.json`:

```json
{
  "brand": {
    "site_name": "Marvelous Travel Services",
    "short_name": "MTS",
    "tagline": "Your Trusted Umrah & Travel Partner",
    "logo_header": "/assets/img/logo.svg",
    "logo_footer": "/assets/img/logo-footer.svg",
    "favicon": "/assets/img/favicon.svg",
    "apple_touch_icon": "/assets/img/favicon.svg",
    "og_image": "/assets/img/hero-placeholder.svg",
    "logo_email": "http://localhost/assets/img/logo.svg",
    "logo_version": "1.0.0",
    "assets_version": "1.0.0"
  },
  "contact": {
    "phone": "03XX-XXXXXXX",
    "email": "info@example.com",
    "address": "[Office Address, Pakistan]",
    "working_hours": "[Working Hours]",
    "whatsapp_number": "03XXXXXXXXX"
  },
  "seo_global": {
    "seo_year": "2027",
    "default_og_image": "/assets/img/hero-placeholder.svg",
    "gsc_verification": "",
    "ga4_id": ""
  },
  "app_download": {
    "app_download_enabled": true,
    "app_download_title": "Download our app",
    "app_download_url": "",
    "app_qr_image": "/assets/img/app-qr-placeholder.svg",
    "app_play_store_url": "",
    "app_app_store_url": ""
  },
  "feature_flags": {
    "lucky_draw_enabled": true
  },
  "theme": {
    "theme_color": "#061D2F",
    "background_color": "#FFFFFF"
  }
}
```

---

## 12. Admin Users (`admin_users.json`)

Stored in `public_html/storage/data/admin_users.json`. Default production package provides strictly `[]`.

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | VARCHAR(32) | No | Generated user identifier (e.g. `usr_...`) |
| `username` | VARCHAR(64) | No | Unique login username |
| `email` | VARCHAR(120) | No | Administrator email address |
| `password_hash` | VARCHAR(255) | No | Secure hash generated via `password_hash($password, PASSWORD_DEFAULT)` |
| `role` | VARCHAR(20) | No | Access role (`super_admin` or `editor`) |
| `created_at` | TIMESTAMPTZ | No | Account creation timestamp |
| `updated_at` | TIMESTAMPTZ | Yes | Account modification timestamp |

> **Brute-Force Lockout Tracking:** Failed attempts and temporary IP locks are tracked separately in ephemeral lock files inside `public_html/storage/tmp/admin_lock_{hash}.json` (up to 5 attempts, 15-minute lockout).

---

## 13. URL Redirects (`redirects.json`)

Stored in `public_html/storage/content/redirects.json`:

```json
{
  "/old-umrah-service": "/services/umrah-packages",
  "/visa-info": "/guides/umrah-visa-from-pakistan"
}
```
All mapped paths automatically issue HTTP 301 Permanent Redirects.
