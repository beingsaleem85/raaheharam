# Marvelous Travel Services — Morning Action Items (User Checklist)

> **Subah Bakhair!** FIX ROUND 2 ke tamam marhale (FIX A: Truth & Security, FIX B: Long-form Content & Audit, FIX C: Admin Editor P1 Features & CMS, FIX D: Browser Tests, Lighthouse 90+, Security Sweep) kamyabi ke sath 100% green pass ho chukay hain.
> Launch se qabal darj zail ahem umoor ko check karein aur apne asli credentials/details darj karein:

---

## 1. Pehla Admin Account Banayein (`tools/create-admin.php`)

Security ke tehat repository mein koi default password nahi rakha gaya. Apna pehla administrative account terminal se create karein:

```powershell
& "D:\xamp\php\php.exe" tools/create-admin.php
```
- Tool aapse **Username**, **Email**, aur **Password** (hidden console prompt) poochay ga.
- Banane ke baad `/admin-editor` par login karein.

---

## 2. Credentials aur Configuration (`config/config.php`)

`config/config.php` file mein apne asli credentials add karein:

- [ ] **SMTP Email Settings:**
  - `mail.host` (jaise `smtp.gmail.com` ya hosting webmail server)
  - `mail.username` aur `mail.password` (App Password)
  - `mail.port` (`587` TLS ya `465` SSL)
  - `mail.from_address` aur `mail.from_name`
  *(Abhi mailer local outbox logging mode par chal raha hai jo emails ko `public_html/storage/mail-outbox/` mein save karta hai bina crash hue).*
- [ ] **Supabase Integration (Optional):**
  - `supabase.url` (Project REST URL)
  - `supabase.anon_key`
  *(System ka local atomic JSON storage engine 100% active hai aur Supabase ke baghair bhi data capture karta hai).*

---

## 3. Business Details aur Placeholders (`/admin-editor` ya `site-content.json`)

Admin Dashboard `/admin-editor` par login karein aur **Brand & Logos** tab mein ye cheezein update karein:

- [ ] **Official Contact Numbers:**
  - WhatsApp number (jis par pilgrim direct chat shuru kar sakein)
  - Phone / landline number
  - Official inquiry email (`info@yourdomain.com`)
- [ ] **Physical Office Address:** Asli registered office address.
- [ ] **Lucky Draw Scheme Details & Bank Account:**
  - Apna official Pakistani bank name, account title, account number, aur IBAN darj karein.
  - Apna official payment QR code image upload karein.
  - Scheme details placeholder text ko apni official legal terms se replace karein.
- [ ] **Social Media Links:**
  - Facebook, Instagram, YouTube, TikTok ke official URLs (jin ka URL empty hoga un ka footer icon automatically hide ho jayega).
- [ ] **SEO & Analytics Tags:**
  - Google Search Console verification token (`gsc_verification`).
  - Google Analytics 4 Measurement ID (`ga4_id`, e.g. `G-XXXXXXXXXX`).
- [ ] **Review Placeholders List:** Tafseeli list dekhne ke liye `docs/placeholders-to-replace.md` mulahiza karein.

---

## 4. Mazhabi Rehnumai (Scholar Review)

Informational guides authentic Sunnah aur mashhoor maroof manasik ke mutabiq likhi gayi hain. Launch se pehle kisi mustanad Aalim-e-Deen se in 5 guides ka aik sar-sari jaiza dilwa lein:

- [ ] `/guides/how-to-perform-umrah` (Complete step-by-step rituals)
- [ ] `/guides/umrah-ka-tareeqa` (Roman Urdu guide with Arabic Duas)
- [ ] `/guides/umrah-for-women` (Mahram rulings, Rawdah timings, and menses concessions)
- [ ] `/guides/ihram-rules` (Prohibitions, permissible acts, and Dam/Sadaqah rulings)
- [ ] `/guides/hajj-vs-umrah` (Informational comparison between Hajj and Umrah)

---

## 5. Live Production Deployment Checklist

Jab site ko live server (cPanel / DirectAdmin / VPS) par upload karein:

- [ ] **Reset Test Data:** Live deploy se pehle (aur har naye test suite run ke baad) runtime test data reset script chalayein:
  ```powershell
  & "D:\xamp\php\php.exe" tools/reset-test-data.php --confirm
  ```
  *(Ye tool storage ka automatic zip backup `backups/` mein banata hai, test inquiries/entries reset karta hai taake pehla live entry #000001 ho, outbox khali karta hai, aur rate locks saaf karta hai).*
- [ ] Web server DocumentRoot ko `public_html/` folder par point karein.
- [ ] Apache par `mod_rewrite` aur `mod_headers` active hon (`.htaccess` file pehle se configured aur verified hai).
- [ ] Folder permissions: `public_html/storage/` folder ko PHP write permission (`0755` ya `0775`) dein.
- [ ] Test command chalayein taake har cheez verify ho jaye:
  ```powershell
  powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1
  ```
