# Marvelous Travel Services — Morning Action Items (User Checklist)

> **Subah Bakhair!** Raat bhar ke autonomous run ke dauran Phase 3, Phase 4, Phase 5, Content Batch 1, Content Batch 2, aur Phase 6 (Testing & Hardening) kamyabi ke sath mukammal ho chukay hain. Master automated test suite 100% green pass hua hai.
> Launch se qabal darj zail ahem umoor ko check karein aur apne asli credentials/details darj karein:

---

## 1. Credentials aur Configuration (`config/config.php`)

Project root ya `config/config.php` mein apne asli credentials add karein:

- [ ] **SMTP Email Settings:**
  - `smtp.host` (jaise `smtp.gmail.com` ya webmail server)
  - `smtp.username` aur `smtp.password` (App Password)
  - `smtp.port` (`587` for TLS ya `465` for SSL)
  - `smtp.from_email` aur `smtp.from_name`
  *(Abhi mailer `'log'` mode par chal raha hai jo emails ko `public_html/storage/mail-outbox/` mein save karta hai).*
- [ ] **Supabase Integration (Optional):**
  - `supabase.url` (Project REST URL)
  - `supabase.anon_key`
  *(Abhi system local atomic JSON storage engine par 100% chal raha hai jo bina Supabase ke bhi live data capture karta hai).*

---

## 2. Business Details aur Placeholders (`/admin-editor` ya `site-content.json`)

Admin Dashboard `/admin-editor` par login karein (User: `admin`, Pass: `[ADMIN-PASSWORD-REDACTED]`) aur **Brand Settings** tab mein ye cheezein update karein:

- [ ] **DTS License Number:** Apni official Department of Tourist Services (DTS) registration number darj karein.
- [ ] **Contact Numbers:**
  - Official WhatsApp number (jis par customer chat shuru karein)
  - Official phone/landline number
  - Official email address (`info@marveloustravelservices.com`)
- [ ] **Office Address:** Asli physical office ka pata.
- [ ] **Bank Account Details:** Lucky draw fee (Rs. 500) ke liye apna official Pakistani bank name, account title, aur IBAN darj karein.
- [ ] **Social Media Links:**
  - Facebook, Instagram, YouTube, TikTok ke official page links (jin ka link empty hoga un ka footer icon automatically hide ho jayega).

---

## 3. Mazhabi Rehnumai (Aalim Review)

Tamam religious guides authentic Hanfi/Sunnah references ke mutabiq likhi gayi hain. Launch se pehle kisi mustanad Aalim-e-Deen se in 3 guides ka aik sar-sari jaiza dilwa lein:

- [ ] `/guides/umrah-ka-tareeqa` (Roman Urdu guide with Arabic Duas)
- [ ] `/guides/umrah-for-women` (Mahram rulings, Rawdah timings, and menses concessions)
- [ ] `/guides/ihram-rules` (Prohibitions, permissible acts, and Dam/Sadaqah rulings)

---

## 4. Admin Security

- [ ] **Admin Password Change:** CLI tool chala kar ya code se default temporary password (`[ADMIN-PASSWORD-REDACTED]`) ko apne secret strong password mein badal dein:
  ```powershell
  & "D:\xamp\php\php.exe" tools/create-admin.php admin "ApnaNayaPassword123!"
  ```

---

## 5. Live Production Deployment Checklist

Jab site ko live server (cPanel / DirectAdmin / VPS) par upload karein:

- [ ] Web server DocumentRoot ko `public_html/` folder par point karein.
- [ ] Apache par `mod_rewrite` aur `mod_headers` active hon (`.htaccess` file pehle se configured aur verified hai).
- [ ] Folder permissions: `public_html/storage/` folder ko PHP write permission (0755 ya 0775) dein.
- [ ] Test command chalayein:
  ```powershell
  powershell -ExecutionPolicy Bypass -File tools/run-checks.ps1
  ```
