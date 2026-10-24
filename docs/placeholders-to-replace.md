# Marvelous Travel Services — Pre-Launch Placeholders Replacement Manifesto

> **Auto-Generated:** Synchronized directly with `public_html/storage/content/site-content.json`.
> **Purpose:** Comprehensive, drift-free inventory of all placeholder values and stubs requiring live production data.

---

## 1. Global Brand & Contact Settings (`storage/content/site-content.json` -> `settings`)

| Key | Current Value in Store | Production Requirement | Location in CMS / JSON |
| :--- | :--- | :--- | :--- |
| `address` | `[Office Address, Pakistan]` | Physical head office / branch address in Pakistan | `settings.address` |
| `phone` | `03XX-XXXXXXX` | Direct customer support phone number | `settings.phone` |
| `email` | `info@example.com` | Official domain inquiry email address | `settings.email` |
| `working_hours` | `[Working Hours]` | Operational business hours (e.g. Mon–Sat 9am–6pm PKT) | `settings.working_hours` |
| `whatsapp_number` | `03XXXXXXXXX` | Active WhatsApp Business number (international without +) | `settings.whatsapp_number` |
| `social_links.facebook` | `""` | Official Facebook business page URL | `settings.social_links.facebook` |
| `social_links.instagram` | `""` | Official Instagram business handle URL | `settings.social_links.instagram` |
| `social_links.youtube` | `""` | Official YouTube channel URL | `settings.social_links.youtube` |
| `social_links.tiktok` | `""` | Official TikTok channel URL | `settings.social_links.tiktok` |
| `gsc_verification` | `""` | Google Search Console site ownership verification token | `settings.gsc_verification` |
| `ga4_id` | `""` | Google Analytics 4 Measurement ID (`G-XXXXXXXXXX`) | `settings.ga4_id` |

---

## 2. Promotional Lucky Draw Bank Settings (`storage/content/site-content.json` -> `pages.lucky-draw`)

| Key | Current Value in Store | Production Requirement | Location in CMS / JSON |
| :--- | :--- | :--- | :--- |
| `bank_name` | `"[Bank Name]"` | Commercial bank name where entry fee is received | `pages.lucky-draw.bank_name` |
| `account_title` | `"[Account Title / MTS]"` | Exact legal title on bank account statement | `pages.lucky-draw.account_title` |
| `account_number` | `"00000000000000"` | Real account number for domestic transfers | `pages.lucky-draw.account_number` |
| `iban` | `"PK00XXXX0000000000000000"` | Complete 24-character IBAN | `pages.lucky-draw.iban` |
| `qr_image` | `"/assets/img/account-qr-placeholder.svg"` | Authentic bank payment QR code image | `pages.lucky-draw.qr_image` |
| `scheme_details` | `"Scheme details yahan add ki jayen gi."` | Legal terms, verified balloting procedures, dates | `pages.lucky-draw.scheme_details` |

---

## 3. Religious Scholar Review Sign-Offs (7 Pages)

| Page Slug | Topic / Type | Required Sign-off | Current Status |
| :--- | :--- | :--- | :--- |
| `how-to-perform-umrah` | Guide: How to Perform Umrah | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `umrah-ka-tareeqa` | Guide: Umrah Ka Tareeqa | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `ihram-rules` | Guide: Ihram Rules | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `umrah-for-women` | Guide: Umrah for Women | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `hajj-vs-umrah` | Guide: Hajj vs Umrah | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `ramadan-umrah-packages` | Service: Ramadan Umrah Packages | Scholar Name & Review Date | Pending (`name: "", date: ""`) |
| `15-days-umrah-package` | Service: 15 Days Umrah Package | Scholar Name & Review Date | Pending (`name: "", date: ""`) |

---

## 4. Content Pricing & Verification Placeholders

| Item | Current Value | Production Requirement | Location |
| :--- | :--- | :--- | :--- |
| Package Starting Prices | `Rs. ___` (34 occurrences) | Actual seasonal calculated package prices | Content bodies & package cards |
| Fact Verification Tags | `[VERIFY]` (210 occurrences across 54 facts) | Confirm against vendor contracts & resolve | See `docs/owner-verify-list.md` |
