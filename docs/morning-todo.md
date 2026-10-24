# Pre-Launch Action Items — Marvelous Travel Services

> **Audience:** Site Owner, Technical Administrator, and Religious/Legal Reviewers.  
> **Purpose:** Sequential checklist of remaining real-world actions required before deploying to production or making the website discoverable by search engines.

---

## 1. Pre-Launch Sequence of Execution

Do NOT skip steps. Execute strictly in this numerical order:

```mermaid
flowchart TD
    Step1["1. Confirm Real Facts & Placeholders<br>(Owner & Scholar)"] --> Step2["2. Run Local Verification & Tests<br>(run-checks.ps1)"]
    Step2 --> Step3["3. Reset Test & Mock Data<br>(reset-test-data.php --confirm)"]
    Step3 --> Step4["4. Deploy Files to Hosting Server<br>(Upload via Git / SFTP)"]
    Step4 --> Step5["5. Set Up Production config.php<br>& Create First Admin Account"]
    Step5 --> Step6["6. Perform Live Production Smoke-Tests<br>(Forms, Mail, SSL, HTTP headers)"]
```

1. **Step 1: Confirm Facts & Business Details:** Site owner fills in real business parameters (phone, physical address, banking, DTS registration) and scholar reviews tagged religious rulings.
2. **Step 2: Run Local Automated Checks:** Execute `tools/run-checks.ps1` and verify all tests pass locally.
3. **Step 3: Reset Test Data:** Run `php tools/reset-test-data.php --confirm` to flush all local mock inquiries and test lucky draw receipts before packaging.
4. **Step 4: Deploy Files to Server:** Upload clean production files to your web server (e.g. Apache/Nginx webroot `public_html`).
5. **Step 5: Configure Production Credentials:** Copy `config/config.example.php` to `config/config.php` on the server and populate real secrets. Run `php tools/create-admin.php` on the server to create the initial admin account.
6. **Step 6: Live Smoke Test:** Verify form submissions, outbound transactional SMTP delivery, SSL enforcement, and mobile responsiveness.

---

## 2. Business Details & Placeholders to Replace

Review and replace the following items in `public_html/storage/content/site-content.json` or via `/admin-editor`:

| Field | Current Placeholder | Action Required |
| :--- | :--- | :--- |
| **Physical Address** | `[Shop/Office #, Building, Road, City, Pakistan]` | Enter registered commercial address or leave blank if operating purely online. |
| **Phone / WhatsApp** | `03XX-XXXXXXX` | Provide dedicated customer support phone and active WhatsApp number. |
| **Official Email** | `info@example.com` / `admin@example.com` | Provide active business domain mailboxes (e.g., `info@marveloustravelservices.com`). |
| **Operating Hours** | `[Operating Hours, e.g. Mon–Sat 10:00 AM – 7:00 PM]` | Define actual client support hours and time zone. |
| **Bank Account** | `[Bank Name, Title, Account Number, IBAN]` | Set official collection account details for lucky draw entry verification. |
| **Package Prices** | `Rs. ___` | Replace placeholders with seasonal calculated package quotations. |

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

There are **7 sections** containing fiqhi rulings tagged for scholarly alignment (`[SCHOLAR-REVIEW]`). An authorized religious advisor or mufti must inspect and approve these pages:

1. `public_html/storage/content/bodies/guides/ihram-rules.html` (Rulings follow the Hanafi school; general guidance on penalties).
2. `public_html/storage/content/bodies/guides/umrah-for-women.html` (Hanafi 3-day travel requirement vs. Shafi'i/Maliki allowances; ritual medical delay guidance).
3. `public_html/storage/content/bodies/guides/how-to-perform-umrah.html` (Wudu during Sa'i, shaving vs trimming hair).
4. `public_html/storage/content/bodies/guides/umrah-ka-tareeqa.html` (Urdu step-by-step rituals).
5. `public_html/storage/content/bodies/guides/hajj-vs-umrah.html` (Fundamental structural and ritual distinctions).
6. `public_html/storage/content/bodies/services/ramadan-umrah-packages.html` (Taraweeh in Haramain; voluntary ritual observations).
7. `public_html/storage/content/bodies/services/15-days-umrah-package.html` (Performing repeat Umrah from Taneem / Ji'ranah).

---

## 5. Verification Markers Status

- **Total `[VERIFY]` tags in published bodies:** 220 tags. These represent time-sensitive facts (vaccination window rules, visa fees, dynamic hotel distances, infant fare policies). They remain tagged until the owner confirms live vendor rates and policies.
- **Pre-Launch Gate Rule:** The gate script `php tools/prelaunch-gate.php` will enforce that all `[VERIFY]` markers and price placeholders (`Rs. ___`) are replaced with confirmed figures prior to production release.
