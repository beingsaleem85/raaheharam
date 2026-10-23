# Marvelous Travel Services — Data Models & Schemas

> This document defines all data structures, entity schemas, and storage conventions used across the website, API, and Supabase backend.

---

## 1. Lucky Draw Entries (`lucky_draw_entries`)

Stores verified Lucky Draw participants.

| Field | Type | Nullable | Description / Rules |
|---|---|---|---|
| `id` | UUID / BIGSERIAL | No | Primary Key |
| `entry_code` | VARCHAR(32) | No | Unique tracking code (e.g. `UPLD-2027-000123`) |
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

## 2. Contact Messages (`contact_messages`)

Inquiries received via the `/contact` form.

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

## 3. Site Content & Versioning (`site_content`)

Stores site sections and structured content.

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | VARCHAR(64) | No | Section / Entity Identifier (e.g., `global_content`) |
| `version` | INT | No | Incremental version number |
| `status` | VARCHAR(20) | No | `draft` or `published` |
| `content_json` | JSONB | No | Full JSON payload of pages, sections, and metadata |
| `updated_at` | TIMESTAMPTZ | No | Timestamp of modification |
| `updated_by` | VARCHAR(64) | Yes | Admin username or user ID |

---

## 4. Services Entity (`services`)

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | VARCHAR(64) | No | Unique slug (Primary Key, e.g. `economy-umrah-packages`) |
| `title` | VARCHAR(150) | No | Service Title |
| `short_description`| TEXT | No | Card overview text |
| `full_description` | TEXT | No | Full rich-text / markdown body |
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

## 5. Guides Entity (`guides`)

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | VARCHAR(64) | No | Slug (Primary Key, e.g. `how-to-perform-umrah`) |
| `title` | VARCHAR(200) | No | Guide Title |
| `type` | VARCHAR(20) | No | `pillar` or `cluster` |
| `parent` | VARCHAR(64) | Yes | Parent pillar slug |
| `excerpt` | TEXT | No | Summary excerpt |
| `body` | TEXT | No | Rich HTML / Markdown content |
| `hero_image` | VARCHAR(255) | Yes | Hero graphic path |
| `author` | VARCHAR(80) | No | Author / editorial reference |
| `related` | JSONB | Yes | Array of linked guides and services |
| `faqs` | JSONB | Yes | Array of `{question, answer}` |
| `seo` | JSONB | No | SEO metadata object |
| `is_published` | BOOLEAN | No | Publication toggle |
| `last_updated` | TIMESTAMPTZ | No | Last update date for freshness signals |

---

## 6. FAQs Entity (`faqs`)

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | BIGSERIAL | No | Primary Key |
| `category` | VARCHAR(50) | No | e.g. `umrah`, `visa`, `lucky_draw`, `general` |
| `question` | TEXT | No | FAQ Question |
| `answer` | TEXT | No | FAQ Answer |
| `sort_order` | INT | No | Display priority |
| `is_active` | BOOLEAN | No | Display status |

---

## 7. Global Settings (`settings`)

Stored in `site-content.json` (and eventually mapped to Supabase settings key-value or row):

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
    "seo_year": "2026",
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

## 8. Admin Users (`admin_users`)

| Field | Type | Nullable | Description |
|---|---|---|---|
| `id` | UUID / BIGSERIAL | No | Primary Key |
| `username` | VARCHAR(64) | No | Unique login username |
| `password_hash` | VARCHAR(255) | No | Secure hash via `password_hash(..., PASSWORD_DEFAULT)` |
| `email` | VARCHAR(120) | No | Admin recovery email |
| `role` | VARCHAR(20) | No | `super_admin`, `editor` |
| `failed_attempts` | INT | No | Failed login counter for brute-force protection |
| `locked_until` | TIMESTAMPTZ | Yes | Lockout timestamp |
| `last_login` | TIMESTAMPTZ | Yes | Previous successful login |
| `created_at` | TIMESTAMPTZ | No | Account creation date |

---

## 9. URL Redirects (`redirects`)

Stored in `storage/content/redirects.json`:

```json
{
  "/old-umrah-service": "/services/umrah-packages",
  "/visa-info": "/guides/umrah-visa-from-pakistan"
}
```
All mapped paths automatically issue HTTP 301 Permanent Redirects.
