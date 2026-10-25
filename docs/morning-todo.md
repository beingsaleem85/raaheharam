# Pre-Launch Action Items — Marvelous Travel Services

> **Audience:** Site Owner, Technical Administrator, and Religious/Legal Reviewers.  
> **Purpose:** Sequential checklist of remaining real-world actions required before deploying to production or making the website discoverable by search engines.

---

## 1. Pre-Launch Sequence of Execution

Do NOT skip steps. Execute strictly in this numerical order:

```mermaid
flowchart TD
    Step1["1. Confirm Real Facts & Placeholders<br>(Owner, Scholar & Pre-Launch Gate)"] --> Step2["2. Run Local Verification & Tests<br>(run-checks.ps1 locally)"]
    Step2 --> Step3["3. Reset Test & Mock Data<br>(reset-test-data.php --confirm)"]
    Step3 --> Step4["4. Build & Upload Deploy Package<br>(make-deploy-package -> upload ZIP)"]
    Step4 --> Step5["5. Set Up Production config.php<br>& Configure Admin Account (Route A or B)"]
    Step5 --> Step6["6. Perform Live Production Smoke-Tests<br>(Forms, Mail, SSL, HTTP headers)"]
```

1. **Step 1: Confirm Facts & Business Details:**
   - Run `php tools/prelaunch-gate.php` initially and after each batch of content edits to monitor unresolved blockers.
   - Review and confirm vendor claims in the [Owner Verification Registry](file:///d:/AntiGravity/umrah/docs/owner-verify-list.md) (`docs/owner-verify-list.md`), which catalogs all 28 shared canonical facts and 30 page-specific confirmations (216 tags total across 26 pages, 0 blanks) and their exact source sentences.
   - Replace business contact placeholders (phone, physical address, banking, official email). Note: Company registration or DTS details should only be displayed if you actively choose to publish them.
   - Note on confirmation markers: Custom `{{CONFIRM:...}}` template placeholders do not exist in the codebase; all unconfirmed items are marked with `<span class="verify" data-fact="...">[VERIFY]</span>` and cataloged in [owner-verify-list.md](file:///d:/AntiGravity/umrah/docs/owner-verify-list.md).
   - Upload official brand logos and authentic hero photography (replacing placeholder gradients/SVGs).
   - Configure live social media URLs in site settings.
   - Set up Google Search Console verification token (`gsc_verification`) and GA4 Measurement ID (`ga4_id`) in site settings.
   - Scholar reviews and approves the 5 tagged religious guides and 2 service ritual sections (record sign-off in `/admin-editor` or `site-content.json` -> `review_signoff`).
2. **Step 2: Run Local Automated Checks:** Execute `tools/run-checks.ps1` locally.
   > [!CAUTION]
   > **SERVER ENVIRONMENT SAFETY WARNING:** Never execute `tools/run-checks.ps1` or `php tools/reset-test-data.php` on the live production server. The test suites inject mock records and the reset tool wipes database tables/outbox logs.
3. **Step 3: Reset Test Data (Locally Before Packaging):** Run `php tools/reset-test-data.php --confirm`.
   - **Admin User Persistence:** Note that `tools/reset-test-data.php` wipes `lucky_draw_entries.json`, `contact_messages.json`, `counters.json`, `mail-outbox/`, and temporary sessions. It **strictly preserves** `storage/data/admin_users.json`. Any established admin credentials remain intact.
4. **Step 4: Build & Upload Deploy Package:** Run `powershell -File tools/make-deploy-package.ps1` (or `php tools/make-deploy-package.php`) to generate a clean, hermetic `dist/mts-deploy-<timestamp>.zip`. Upload **only the ZIP contents** to the server following the layout specified in [deploy-layout.md](file:///d:/AntiGravity/umrah/docs/deploy-layout.md).
   - **Default Clean Build:** By default, the package writes an empty `admin_users.json` (`[]`), guaranteeing zero local admin credentials leak to production.
   - **Prebuilt Hash Option:** If opting for Route A (cPanel without terminal), running `make-deploy-package.php --with-admin --confirm` embeds your prebuilt hash directly.
5. **Step 5: Configure Production Credentials & Administrator Account:** Copy `config/config.example.php` to `config/config.php` on the server and populate real production secrets (`csrf_secret`, production base URL, Supabase keys, production SMTP credentials). For setting up the production administrator, choose one of two routes:
   - **Route A (Recommended for Shared Hosting / cPanel without SSH):** Run `php tools/make-admin-file.php` LOCALLY before building the package. Enter your desired production username and a strong password (minimum 14+ characters). This writes a secure bcrypt hash into `dist/prebuilt-admin-users.json`. Then run `php tools/make-deploy-package.php --with-admin --confirm`. The generated ZIP embeds the hashed credential into `storage/data/admin_users.json` (zero plaintext anywhere), allowing immediate login at `/admin-editor` upon upload without needing terminal or SSH access.
   - **Route B (VPS / Dedicated Server with SSH Terminal):** Upload the default deploy package (where `admin_users.json` is empty `[]`). Connect via SSH and run `php tools/create-admin.php` on the server to interactively establish your initial superadmin account.
6. **Step 6: Live Smoke Test:** Send a test inquiry through the contact form to confirm real transactional SMTP delivery to your inbox; test live HTTPS redirection and verify that `site.base_url` matches your custom production domain.

---

## 2. Business Details & Placeholders to Replace

Review and replace the following items in `public_html/storage/content/site-content.json` or via `/admin-editor`:

| Field | Current Placeholder in Store | Action Required |
| :--- | :--- | :--- |
| **Physical Address** | `[Office Address, Pakistan]` | Enter registered commercial office address or leave empty if operating purely online. |
| **Customer Support Phone** | `03XX-XXXXXXX` | Provide primary customer support phone number for call inquiries. |
| **WhatsApp Number** | `03XXXXXXXXX` | Provide dedicated business WhatsApp number with country code (e.g. 923001234567). |
| **Official Business Email** | `info@example.com` | Provide active domain mailbox (e.g. info@marveloustravelservices.com). |
| **Operating Working Hours** | `[Working Hours]` | Define official inquiry consultation hours (e.g. Mon–Sat 9:00 AM – 7:00 PM PKT). |
| **Lucky Draw Bank Name** | `[Bank Name]` | Set authorized collection bank (e.g. Meezan Bank, Faysal Bank). |
| **Lucky Draw Account Title** | `[Account Title / MTS]` | Set official bank account title matching commercial entity. |
| **Lucky Draw Account Number** | `00000000000000` | Set official collection account number. |
| **Lucky Draw IBAN** | `PK00XXXX0000000000000000` | Set official 24-character commercial IBAN for digital interbank transfers. |
| **Lucky Draw QR Code Image** | `/assets/img/account-qr-placeholder.svg` | Upload verified Raast / bank QR code payment graphic to assets/img/. |
| **Lucky Draw Scheme Details** | `Scheme details yahan add ki jayen gi.` | Provide complete promotional terms, draw frequency, and regulatory disclosure. |
| **Header Logo** | `/assets/img/logo.svg` | Upload official vector SVG or high-res PNG agency logo. |
| **Footer Logo** | `/assets/img/logo-footer.svg` | Upload official footer logo graphic. |
| **Hero / OG Social Image** | `/assets/img/hero-placeholder.svg` | Provide high-quality photographic hero banner (1200x630 px) for social sharing. |
| **GA4 Measurement ID** | `empty` | Configure Google Analytics 4 stream ID (G-XXXXXXXXXX) in site settings. |
| **GSC Verification Token** | `empty` | Configure Google Search Console HTML tag verification token in site settings. |
| **Social Media Links** | `Unconfigured (Facebook, Instagram, YouTube, LinkedIn, Twitter empty)` | Add official verified social media profile URLs. |
| **Package Pricing Placeholders** | `Rs. ___ (34 instances across service bodies)` | Replace pricing placeholders with current calculated package rates. |
| **Religious Scholar Review** | `8 Unsigned Religious Pages` | Obtain review and recorded approval from qualified scholar for ritual guides. |

---

## 3. Server Configuration Keys (`config/config.php`)

When setting up `config/config.php` on the hosting server, ensure every top-level key matches `config/config.example.php`:

```php
return [
    'site' => [
        'site_name'    => 'Marvelous Travel Services',
        'short_name'   => 'MTS',
        'tagline'      => 'Your Trusted Umrah & Travel Partner',
        'base_url'     => 'https://marveloustravelservices.com', // Production domain
        'timezone'     => 'Asia/Karachi',
        'environment'  => 'production', // Set to production on live server
    ],
    'smtp' => [
        'host'       => 'smtp.yourdomain.com',
        'port'       => 587,
        'encryption' => 'tls',
        'username'   => 'no-reply@yourdomain.com',
        'password'   => 'SECURE_PRODUCTION_SMTP_PASSWORD',
    ],
    'mail' => [
        'from_email'     => 'no-reply@yourdomain.com',
        'from_name'      => 'Marvelous Travel Services',
        'to_email'       => 'inquiries@yourdomain.com', // Agency alerts inbox
        'subject_prefix' => '[MTS Inquiry]',
    ],
    'supabase' => [
        'url'          => 'https://YOUR_PROJECT_ID.supabase.co',
        'service_key'  => 'YOUR_SECURE_SERVICE_ROLE_KEY',
        'use_fallback' => true,
        'tables'       => [
            'lucky_draw'   => 'lucky_draw_entries',
            'contact'      => 'contact_messages',
            'site_content' => 'site_content',
            'services'     => 'services',
            'guides'       => 'guides',
            'faqs'         => 'faqs',
            'admin_users'  => 'admin_users',
        ],
    ],
    'lucky_draw' => [
        'entry_fee'           => 500, // PKR
        'max_file_size'       => 1048576, // 1 MB
        'allowed_types'       => ['image/png', 'image/jpeg', 'image/jpg', 'application/pdf'],
        'rate_limit_per_hour' => 5,
        'duplicate_policy'    => 'warn',
    ],
    'security' => [
        'csrf_secret'      => 'LONG_RANDOM_CRYPTOGRAPHIC_STRING_64_CHARS',
        'captcha_enabled'  => false,
        'session_lifetime' => 86400,
        'allowed_origins'  => ['https://marveloustravelservices.com'],
    ],
];
```

---

## 4. Religious Rulings & Scholarly Review

There are **8 sections** containing fiqhi rulings tagged for scholarly alignment (`[SCHOLAR-REVIEW]`). An authorized religious advisor or mufti must inspect and approve these pages:

1. `public_html/storage/content/bodies/guides/ihram-rules.html` (Rulings follow the Hanafi school; general guidance on penalties).
2. `public_html/storage/content/bodies/guides/umrah-for-women.html` (Hanafi 3-day travel requirement vs. Shafi'i/Maliki allowances; ritual medical delay guidance).
3. `public_html/storage/content/bodies/guides/how-to-perform-umrah.html` (Wudu during Sa'i, shaving vs trimming hair).
4. `public_html/storage/content/bodies/guides/umrah-ka-tareeqa.html` (Urdu step-by-step rituals).
5. `public_html/storage/content/bodies/guides/hajj-vs-umrah.html` (Fundamental structural and ritual distinctions).
6. `public_html/storage/content/bodies/services/ramadan-umrah-packages.html` (Taraweeh in Haramain; voluntary ritual observations).
7. `public_html/storage/content/bodies/services/15-days-umrah-package.html` (Performing repeat Umrah from Taneem / Ji'ranah).
8. `public_html/storage/content/bodies/services/7-days-umrah-package.html` (Miqat intention timing for direct flights landing at Jeddah).