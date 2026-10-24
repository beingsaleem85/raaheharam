# Marvelous Travel Services — Pre-Launch Action Items (Client Checklist)

> **Subah Bakhair!** Platform ki tamam development, security hardening, dynamic sitemap routing, zero layout shifts, aur content verification mukammal ho chuki hai.
> Production launch se qabal darj zail marhale ba-tarteeb anjam dein:

---

## 1. Pehle Local Environment Par Verification Tests Run Karein

Deployment se pehle apne local computer par master automated regression runner chalayein taake tamam 6 test suites ki 100% green status confirm ho:

```powershell
powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1
```
*Ye runner PHP syntax (59 files), 29 content pages ka word-count audit, 42 HTTP routes, backend security/mailer/lucky draw APIs, Apache .htaccess headers, aur Headless Chrome browser layout (0px overflow) ko test karega.*

---

## 2. Content, Pricing, Branding aur [VERIFY] Items Confirm Karein

Admin Dashboard `/admin-editor` par login karein ya seedha files mein apni official commercial details update karein:

- [ ] **[VERIFY] Items ki Tasdeeq:**
  - Site mein 36 muqamat par `<span class="verify">[VERIFY]</span>` tags lagaye gaye hain (maslan visa entry windows, Rawdah booking interval, female solo travel airline check-in rules, Zamzam 5L baggage allowance, aur passport renewal fee standards). Inhein apne agency SOPs ke mutabiq verify ya update karein.
- [ ] **Package Prices (Asli Qematein):**
  - Package cards, duration tables, aur service pages mein mojood placeholder qematon (`Rs. ___` ya `SAR ___`) ko apni asli packages pricing se tabdeel karein.
- [ ] **Logos aur Hero Photos:**
  - `public_html/assets/img/` mein mojood placeholder SVG logos aur generic banners ko apne company ke official high-resolution logo aur licensed photos se replace karein.
- [ ] **Official Contact Numbers & Office Address:**
  - WhatsApp number (jis par pilgrim direct chat shuru karein)
  - Phone / landline number
  - Official inquiry email (`info@yourdomain.com`)
  - Asli registered office address (head office & branches)
- [ ] **Lucky Draw Scheme Details & Bank Account:**
  - Apna official Pakistani bank name, account title, account number, aur IBAN darj karein.
  - Apna official payment QR code image upload karein.
  - Scheme details placeholder text ko apni official legal terms se replace karein.
- [ ] **Social Media Links:**
  - Facebook, Instagram, YouTube, TikTok ke official URLs darj karein (jin ka URL empty hoga un ka footer icon automatically hide ho jayega).
- [ ] **SEO & Analytics Tags:**
  - Google Search Console verification token (`gsc_verification`).
  - Google Analytics 4 Measurement ID (`ga4_id`, maslan `G-XXXXXXXXXX`).

---

## 3. Server aur Credentials Configuration (`config/config.php`)

`config/config.example.php` ko copy kar ke `config/config.php` banayein aur exact configuration keys set karein:

- [ ] **Base URL & HTTPS (`site`):**
  - `'site.base_url' => 'https://yourdomain.com'` *(Production domain with HTTPS)*
  - `'site.environment' => 'production'`
- [ ] **Outbound SMTP Settings (`smtp`):**
  - `'smtp.host' => 'smtp.yourhost.com'`
  - `'smtp.port' => 587` *(TLS) ya 465 (SSL)*
  - `'smtp.encryption' => 'tls'`
  - `'smtp.username' => 'inquiries@yourdomain.com'`
  - `'smtp.password' => 'YOUR_ACTUAL_SMTP_PASSWORD'`
- [ ] **Mail Routing (`mail`):**
  - `'mail.from_email' => 'inquiries@yourdomain.com'`
  - `'mail.from_name' => 'Marvelous Travel Services'`
  - `'mail.to_email' => 'admin@yourdomain.com'` *(Inquiries & Lucky Draw alerts receiver inbox)*
- [ ] **SMTP Test Mail Verification:**
  - Contact form ya inquiry submit kar ke check karein ke email receiver inbox tak pohanchi hai aur local outbox fallback mode se nikal kar asli delivery ho rahi hai.
- [ ] **Supabase REST / PostgREST Config (`supabase` - Optional):**
  - `'supabase.url' => 'https://YOUR_PROJECT.supabase.co'`
  - `'supabase.service_key' => 'YOUR_SUPABASE_SERVICE_ROLE_KEY'`
  - `'supabase.use_fallback' => true` *(Local atomic JSON engine tab bhi active rehta hai agar Supabase offline ho)*
- [ ] **Security Settings (`security`):**
  - `'security.csrf_secret' => 'RANDOM_LONG_STRING_64_CHARACTERS_FOR_HMAC'`
  - `'security.session_lifetime' => 86400` *(24 hours)*

---

## 4. Deeni Review (5 Pages Aalim Ko Review Ke Liye)

Public launch se qabal kisi mustanad Aalim-e-Deen se in 5 pages ka sar-sari jaiza dilwa lein:

- [ ] `/guides/how-to-perform-umrah`
- [ ] `/guides/umrah-ka-tareeqa`
- [ ] `/guides/umrah-for-women`
- [ ] `/guides/ihram-rules`
- [ ] `/guides/hajj-vs-umrah`

---

## 5. Aakhir Mein Runtime Test Data Reset Karein

Local testing aur verification ke baad, live upload karne se theek pehle test data reset script chalayein:

```powershell
& "D:\xamp\php\php.exe" tools/reset-test-data.php --confirm
```

**Ye script kya karta hai:**
1. `public_html/storage/` ka automatic timestamped ZIP backup `backups/pre_reset_storage_backup_<TIMESTAMP>.zip` banata hai.
2. `lucky_draw_entries.json` aur `contact_messages.json` ko khali `[]` karta hai taake pehli live lucky draw entry **#000001** se shuru ho.
3. Test outbox emails (`storage/mail-outbox/`) aur rate limits (`storage/tmp/`) ko delete karta hai.
4. Draft snapshots aur temporary files ko saaf karta hai.
5. Tamam registered admin users ko mehfooz rakhta hai.

---

## 6. Live Server Par Upload Karein (Production Deployment)

Reset hone ke baad site ko production server (cPanel / LAMP / Nginx / VPS) par deploy karein:

- [ ] Project files ko server par upload karein.
- [ ] Web server DocumentRoot ko strictly `public_html/` folder par point karein.
- [ ] Apache par `mod_rewrite` aur `mod_headers` active hon (`.htaccess` file pehle se security headers, HTTPS, aur directory protection provide karti hai).
- [ ] Folder permissions: `public_html/storage/` folder ko PHP write permission (`0755` ya `0775`) dein.
- [ ] Live server terminal par pehla super admin account create karein:
  ```bash
  php tools/create-admin.php
  ```
  *(Tool aapse Username, Email, aur console-hidden Password poochay ga).*
- [ ] **Note:** Live shared hosting server par `run-checks.ps1` chalane ki zaroorat nahi hai kyun ke wahan Node.js aur Headless Chrome mojood nahi hotay. Testing local environment par pehle hi mukammal ho chuki hai.
- [ ] Browser mein `https://yourdomain.com` khol kar site ka live test karein.
