# Marvelous Travel Services — Pre-Launch Placeholders Replacement Manifesto

This document provides a comprehensive inventory of all placeholder values, mockup assets, and configuration stubs currently in the codebase that must be updated with authentic production credentials and verified data prior to public launch.

---

## 1. Global Brand & Contact Settings (`storage/content/site-content.json` &rarr; `settings`)

| Key | Current Value | Production Requirement | File / Location |
|---|---|---|---|
| `address` | `[Office Address, Pakistan]` | Physical head office / branch address in Pakistan | `site-content.json` &rarr; `settings.address` |
| `phone` | `03XX-XXXXXXX` | Direct customer support phone number | `site-content.json` &rarr; `settings.phone` |
| `email` | `info@example.com` | Official domain inquiry email address | `site-content.json` &rarr; `settings.email` |
| `working_hours` | `[Working Hours]` | Operational business hours (e.g., Mon–Sat 9am–6pm PKT) | `site-content.json` &rarr; `settings.working_hours` |
| `whatsapp_number` | `03XXXXXXXXX` | Active WhatsApp Business number (international format without +) | `site-content.json` &rarr; `settings.whatsapp_number` |
| `social_links.facebook` | `""` | Official Facebook business page URL | `site-content.json` &rarr; `settings.social_links.facebook` |
| `social_links.instagram` | `""` | Official Instagram business handle URL | `site-content.json` &rarr; `settings.social_links.instagram` |
| `social_links.youtube` | `""` | Official YouTube channel URL | `site-content.json` &rarr; `settings.social_links.youtube` |
| `social_links.tiktok` | `""` | Official TikTok channel URL | `site-content.json` &rarr; `settings.social_links.tiktok` |
| `app_download_enabled` | `true` | Toggle `false` if native mobile app is not yet available at launch | `site-content.json` &rarr; `settings.app_download_enabled` |
| `app_download_url` | `""` | App direct download / landing page link | `site-content.json` &rarr; `settings.app_download_url` |
| `app_play_store_url` | `""` | Valid Google Play Store listing link | `site-content.json` &rarr; `settings.app_play_store_url` |
| `app_app_store_url` | `""` | Valid Apple App Store listing link | `site-content.json` &rarr; `settings.app_app_store_url` |
| `gsc_verification` | `""` | Google Search Console site ownership verification token | `site-content.json` &rarr; `settings.gsc_verification` |
| `ga4_id` | `""` | Google Analytics 4 Measurement ID (`G-XXXXXXXXXX`) | `site-content.json` &rarr; `settings.ga4_id` |

---

## 2. Promotional Lucky Draw Settings (`storage/content/site-content.json` &rarr; `pages.lucky-draw`)

| Key | Current Value | Production Requirement | File / Location |
|---|---|---|---|
| `scheme_details` | `"Scheme details yahan add ki jayen gi."` | Legal terms, verified balloting procedures, dates, eligibility criteria | `site-content.json` &rarr; `pages.lucky-draw.scheme_details` |
| `bank_name` | `"[Bank Name]"` | Commercial bank name where entry fee is received | `site-content.json` &rarr; `pages.lucky-draw.bank_name` |
| `account_title` | `"[Account Title / MTS]"` | Exact legal title on bank account statement | `site-content.json` &rarr; `pages.lucky-draw.account_title` |
| `account_number` | `"00000000000000"` | Real account number for domestic transfers | `site-content.json` &rarr; `pages.lucky-draw.account_number` |
| `iban` | `"PK00XXXX0000000000000000"` | Complete 24-character IBAN | `site-content.json` &rarr; `pages.lucky-draw.iban` |
| `qr_image` | `/assets/img/account-qr-placeholder.svg` | Authentic bank payment QR code image | `public_html/assets/img/account-qr-placeholder.svg` |
| `entry_fee_amount` | `500` | Official approved registration fee in PKR | `site-content.json` &rarr; `pages.lucky-draw.entry_fee` |

---

## 3. Commercial Pricing & Hotel Information

| Item | Current Value | Production Requirement | Location |
|---|---|---|---|
| Package Pricing | `Rs. ___ / person` | Actual seasonal starting prices in PKR | `public_html/templates/pages/home.php` & package detail pages |
| Hotel Proximity | `Makkah & Madinah Stay` | Exact approved hotel names and walking distance in meters | `storage/content/site-content.json` &rarr; `services.*` |
| Airlines & Departures | `Scheduled flights from Pakistan` | Specific airline partner flights (PIA, Saudia, etc.) | `storage/content/site-content.json` &rarr; `services.*` |

---

## 4. Media & Visual Assets (`public_html/assets/img/`)

| File | Current Asset | Production Replacement |
|---|---|---|
| `logo.svg` | Vector placeholder logo | Final brand corporate identity vector |
| `logo-footer.svg` | Inverted monochrome placeholder logo | Final brand footer vector |
| `favicon.svg` | Vector brand monogram | Final production favicon |
| `hero-placeholder.svg` | Gradient vector graphic | High-res licensed photography / brand artwork |
| `app-qr-placeholder.svg` | Mockup QR code | Production app store deep-link QR code |
| `account-qr-placeholder.svg` | Mockup banking QR | Official Raast / Bank transfer QR code |

---

## 5. Environment Secrets (`config/config.php`)

| Config Key | Current Development Value | Production Target |
|---|---|---|
| `app.secret_key` | `"dev_insecure_secret_key_change_in_production_mts_2026"` | 64+ char random cryptographically secure string |
| `site.base_url` | `"http://localhost:8000"` | Production live domain (e.g. `https://marveloustravelservices.com`) |
| `database.supabase_url` | `""` | Live Supabase project URL |
| `database.supabase_service_key` | `""` | Supabase Service Role secret key |
| `mail.smtp_host` | `""` | Transactional SMTP server hostname |
| `mail.smtp_user` | `""` | SMTP username |
| `mail.smtp_pass` | `""` | SMTP password / API token |
