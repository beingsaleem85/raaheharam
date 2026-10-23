# Marvelous Travel Services — Website Build Prompt (FINAL, Phase-wise)

> **Agent ke liye hidayat:** Ye ek hi final file hai jis mein poora kaam phases mein divide hai. Kaam **tarteeb se** hoga.
> **Abhi sirf PHASE 1 (STRUCTURE) karna hai.** Phase 2 se aage ke phases ko tab tak shuru **nahi** karna jab tak user explicitly na kahe ("Phase 2 shuru karo" wagera).
> Har phase ke end par us phase ki **Done Checklist** tick kar ke dikhayen aur ruk jayen.

---

## 0. Project Overview (tamam phases par lagu)

- **Business:** Marvelous Travel Services (Umrah/travel agency, Pakistan)
- **Hosting:** **Shared hosting** (cPanel type)
- **Site language:** English (jahan prompt mein Urdu/Roman Urdu text diya hai wahan wese hi rakhein)
- **SEO approach:** **Pakistan-level (country-wide) SEO.** Target poora Pakistan hai (e.g. "umrah packages from Pakistan"). **City-level ya local-specific SEO nahi** karni: koi city-based keywords, city pages, Google Business Profile ya local-business schema/NAP nahi. Details Appendix A mein.
- **Services:** Umrah Packages, Visa Assistance, Air Ticketing, Hotel Booking, Tour Packages. **Agency Hajj operator nahi hai**, is liye Hajj ka koi service/package page nahi banana.
- **Logo:** Abhi nahi hai. Placeholder logo (simple SVG jis mein "MTS" ya "Marvelous Travel Services" likha ho) lagayen. Logo ek hi jagah se load ho (`/assets/img/logo.svg` ya settings value) taake baad mein ek jagah badalne se poori site par update ho.
- **Pages:** Home, About, Services, Service Details, FAQs, Contact, Umrah Package Lucky Draw, **Guides (SEO ke liye pillar/cluster informational content, `/guides` aur `/guides/<slug>`)**
- **UI reference:** Project root mein `ui.jpg` UI ka sample hai. **Phase 2 (UI) isi image ke mutabiq hoga.** Phase 1 mein UI nahi banana, lekin is image ko yaad rakhein.
- **Extra:** Alag admin editor `/admin-editor`

### 0.1 Hosting constraints (har phase mein follow karein)
- Node.js server, Docker ya long-running process **use nahi** karna.
- Stack: **HTML + CSS + Vanilla JS (frontend)** aur **PHP 8.x (backend)**. Build step ki zaroorat na ho, upload karo aur chal jaye.
- Database: **Supabase** (REST/PostgREST). Supabase secret keys **kabhi frontend JS mein expose nahi** hon gi, tamam calls PHP se.
- Email: **SMTP** (PHPMailer, vendor folder ke sath ya single-file include). `mail()` par depend nahi.
- Clean URLs `.htaccess` se.
- Secrets (`SMTP`, Supabase keys, admin credentials) `config.php` mein, jo web root ke bahar ho ya `.htaccess` se block ho. `config.example.php` bhi ho.

### 0.2 Golden rules
1. Ek waqt mein sirf ek phase.
2. Jo cheez current phase mein nahi hai wo mat banayen (e.g. Phase 1 mein styling, email sending, compression, editor logic nahi).
3. Har phase ke end par Done Checklist + chhota summary (kya bana, kya assumptions li).
4. Table names/column names constants ki tarah ek hi jagah define hon.
5. **Supabase tables abhi nahi banani** (Phase 7 mein, user ke kehne par, ek hi dafa).
6. **Brand name hardcode nahi karna.** "Marvelous Travel Services" (aur short name "MTS", tagline) sirf **ek jagah** (settings: `site_name`, `short_name`, `tagline`) store ho. Templates, page titles/meta/OG tags, header/footer/copyright, email subject/body, thank-you message, Privacy/Terms aur content text sab `{{site_name}}` jaise variable se naam uthayen, seedha text mein na likhen. Domain/URL/email (`base_url`, `from_email`) naam se alag rakhein. Maqsad: baad mein naam badalne par poori site par ek jagah se update ho jaye.
7. **Logo hardcode nahi karna.** Logo ka koi bhi path template, CSS, email ya JS mein seedha na likha ho. Logo ke tamam variants (header logo, footer logo, favicon, apple-touch icon, social share/OG image, email logo, editor login logo) settings se aayen. Logo replace karne par sab jagah khud update ho. Details Phase 1 (1.5) aur Phase 5 (Brand Settings) mein hain.
8. **API-first / app-ready.** Website aur future mobile app (PWA/APK/native) ek hi backend logic use karen. Content, settings, services, FAQs aur dono forms ke liye **versioned JSON API** (`/api/v1/...`) ho (Phase 1 1.8 dekhein). Website ke forms bhi isi API ko call karen, alag duplicate logic na ho. Validation rules, brand/logo/app-download settings sab settings aur API se aayen, taake baad mein app banane par backend dobara na likhna pare.
9. **SEO-first structure (Pakistan-level SEO, city/local SEO nahi).** Har page/service/guide ka apna SEO data (title, meta description, primary keyword, secondary keywords, canonical, robots, OG, schema type) content model mein ho, kahin hardcode na ho. Keywords **Appendix A (Keyword Research & Content Plan)** ke mutabiq use hon: har page ka **ek hi primary keyword** (koi do pages ek hi primary keyword par na hon, keyword cannibalization se bachao), secondary keywords headings/body mein natural tareeqe se, **keyword stuffing nahi**. Pillar page ↔ cluster pages ki internal linking Appendix A ke structure ke mutabiq ho. Year (`{{seo_year}}`) settings se aaye, titles/content mein hardcode na ho. Kisi bhi page par city-name wale keywords, city pages ya local-business schema **nahi**.

---

# PHASE 1 — STRUCTURE (ABHI YEHI KARNA HAI)

**Maqsad:** Poori website ka dhancha (skeleton) tayyar karna: folders, routes, config, content model, page templates, form ka structure, API endpoints ke stubs aur editor ka shell. **UI/design aur real features baad ke phases mein.**

**Is phase mein NAHI karna:** CSS styling/theme, animations, image compression logic, email bhejna, Supabase insert, editor ki editing functionality, SEO ka asli long-form content/schema output/analytics (sirf SEO **structure** aur fields banane hain, details 1.10A mein), JS validation ki details. (Sirf unke liye jagah/stubs bana dein.)

## 1.1 Folder structure
Neeche di gayi structure (ya us se behtar, lekin clear aur organized) banayen:

```
/public_html
  /assets
    /css        (khali main.css + variables.css placeholder)
    /js         (khali main.js, lucky-draw.js, contact.js placeholder files)
    /img        (placeholder logo, placeholder hero, placeholder QR)
    /fonts
  /api
    lucky-draw-submit.php      (stub)
    contact-submit.php         (stub)
    editor-login.php           (stub)
    editor-save.php            (stub)
    editor-publish.php         (stub)
    editor-upload.php          (stub)
  /admin-editor
    index.php                  (login shell)
    dashboard.php              (dashboard shell, abhi khali)
  /templates
    /partials   (head, header, footer, scripts)
    /pages      (home, about, services, service-detail, guides, guide-detail, faqs, contact, lucky-draw, 404, privacy, terms)
  /includes
    router.php, bootstrap.php, content-repository.php, supabase-client.php (stub), mailer.php (stub), validators.php, csrf.php
  /storage                     (web access blocked)
    /content                   (JSON content files)
    /tmp
  .htaccess
  index.php
  robots.txt
  sitemap.xml (placeholder)
/config                        (web root ke bahar, ya protected)
  config.php
  config.example.php
/docs
  data-models.md
  seo-keyword-map.md
README.md
```

## 1.2 Routing (`.htaccess` + `router.php`)
Clean URLs, sab ek front controller (`index.php`) se guzren:

| URL | Template |
|-----|----------|
| `/` | home |
| `/about` | about |
| `/services` | services |
| `/services/<slug>` | service-detail (dynamic) |
| `/guides` | guides (listing) |
| `/guides/<slug>` | guide-detail (dynamic) |
| `/faqs` | faqs |
| `/contact` | contact |
| `/umrah-package-lucky-draw` | lucky-draw |
| `/privacy-policy`, `/terms` | privacy, terms |
| `/admin-editor` | editor login shell |
| `/api/*` | API stubs |
| koi aur | custom 404 |

Extra: `/storage`, `/includes`, `/config`, `.php` includes par direct access block. Security headers (basic) `.htaccess` mein.

## 1.3 Config
`config.example.php` mein ye keys hon (values placeholder):
- Site: `site_name`, `base_url`, `timezone` (Asia/Karachi)
- SMTP: host, port, encryption, username, password
- Mail: `from_email` (admin email), `to_email` (dosra receiver email), `subject_prefix`
- Supabase: `url`, `service_key`, `use_fallback` (true/false), table-name constants
- Lucky draw: `entry_fee` (500), `max_file_size` (1048576), `allowed_types`, `rate_limit_per_hour`, `duplicate_policy` (warn/block/allow)
- Security: `csrf_secret`, `captcha_enabled` (false)
- Admin: setup ka tareeqa (default password hardcode **nahi**)

## 1.4 Content model + repository layer
- Poori site ka content **structured JSON** mein: `pages → sections → blocks/fields`. Ek **sample content file** banayen jis mein tamam pages ka placeholder content ho.
- `content-repository.php` ek **interface/class** ho jis ke methods: `getPage($slug)`, `getSection(...)`, `getSettings()`, `getServices()`, `getService($slug)`, `getGuides()`, `getGuide($slug)`, `getFaqs()`, `saveDraft(...)`, `publish(...)`.
- Abhi backend: **JSON file** (atomic write: temp file + rename). Baad mein Supabase par shift ho sake, is liye storage backend repository ke peeche chhupa ho.
- Content mein ye sab shamil hon (placeholder text ke sath):
  - **Settings:** brand (`site_name`, `short_name`, `tagline`), logo path, favicon, phone, email, address, working hours, WhatsApp number, social links, navigation menu, footer links, app-download fields (`app_download_enabled`, `app_download_title`, `app_download_url`, `app_qr_image`, `app_play_store_url`, `app_app_store_url`), feature flags (`lucky_draw_enabled`, etc.), PWA/theme values (`theme_color`, `background_color`). Content text ke andar jahan brand name aaye wahan `{{site_name}}` / `{{short_name}}` placeholder use ho; repository/templates render ke waqt isko replace karen.
  - **Home:** hero, lucky draw promo banner, featured services, why choose us, testimonials, final CTA
  - **About:** intro, mission/vision, values/team
  - **Services (list):** Umrah Packages, Visa Assistance, Air Ticketing, Hotel Booking, Tour Packages (**Hajj nahi**). Har service ke fields: `title`, `slug`, `short_description`, `full_description`, `hero_image`, `gallery`, `features`, `cta`, `type` (pillar/cluster), `parent` (pillar ka slug), `related[]`, `faq[]`, `last_updated`
  - **FAQs:** question/answer list (3–4 placeholder, lucky draw se mutaliq bhi)
  - **Contact:** info + map placeholder
  - **Lucky Draw:** title, description, scheme-details placeholder, entry fee text, bank details (placeholder), QR image path, form labels, payment instruction text, thank-you message
  - **Privacy / Terms:** placeholder text
  - **Guides (list):** har guide ke fields: `title`, `slug`, `type` (pillar/cluster), `parent` (pillar ka slug), `excerpt`, `body` (rich text), `hero_image`, `faq[]`, `related[]`, `last_updated`, `author`
  - **SEO per page/service/guide:** `seo_title`, `meta_description`, `primary_keyword`, `secondary_keywords[]`, `canonical_url`, `robots` (index/noindex), `og_title`, `og_description`, `og_image`, `schema_type`

## 1.5 Shared layout (partials)
`head`, `header`, `footer`, `scripts` partials.
- **Header:** placeholder logo + navigation + "Lucky Draw" link.
- **Footer:** contact info + quick links + social placeholders + **"Download our app" block** (neeche).
- **Floating WhatsApp button** ka **markup** (number settings se aaye).
- **Styling nahi**, sirf semantic HTML (ek `h1` per page, proper landmarks).

**Logo structure (replace-able banane ke liye):**
- Settings mein logo ke alag fields: `logo_header`, `logo_footer` (khali ho to header wala use ho), `favicon`, `apple_touch_icon`, `og_image`, `logo_email`. Placeholder files `/assets/img/` mein hon.
- Templates sirf in settings se logo uthayen. `<img>` ka `alt` = `{{site_name}}`.
- Logo ki width/height fixed na ho: CSS mein sirf `max-height` ho aur width `auto`, taake alag aspect ratio ka naya logo layout na tore (styling Phase 2 mein, lekin markup abhi aise hi ho).
- Logo URL ke aakhir mein version query (e.g. `?v=<updated_at>`) ho taake replace karne ke baad browser purana cache na dikhaye.
- Email mein logo ka **absolute URL** ho (relative nahi).
- Placeholder logo mein naam bhi alag hissa ho: behtar hai ke logo sirf icon/mark ho aur naam HTML text se aaye, taake naam badalne par image na badalni pare. Agar wordmark logo ho to wo editor se replace ho sake.

**Footer app-download block (placeholder):**
- Heading text "Download our app" (editable), ek **placeholder QR image** (`/assets/img/app-qr-placeholder.png`, "QR Coming Soon" likha hua) aur ek download link/button jis ka URL filhal placeholder (`#`).
- Google Play / App Store badge ka placeholder markup bhi rakhein (har ek ka alag URL setting, khali ho to wo badge chhup jaye).
- Settings fields: `app_download_enabled` (on/off), `app_download_title`, `app_download_url`, `app_qr_image`, `app_play_store_url`, `app_app_store_url`. Block tab hi dikhe jab `app_download_enabled` true ho.
- Sab values settings aur `/api/v1/config` se aayen, template mein hardcode na hon. QR image baad mein editor se replace hogi (ya URL se auto-generate karne ka option Phase 8 mein).

## 1.6 Page templates (skeleton)
Har page ka template content-repository se data pull kar ke **plain semantic HTML** mein render kare. Home mein sab sections ka markup (khali styling ke sath). Service detail aur guide detail ek hi template se slug ke mutabiq render hon; ghalat slug par 404.

## 1.7 Lucky Draw page + form STRUCTURE
**Page:** heading `Umrah Package Lucky Draw`. Description (filhal sirf ye, content se aaye aur baad mein editable ho):

> umrah kijiye sirf 500 rupy mein. abi apni qismat azamayen aur umrah ka moqa hasil kren

Uske neeche "scheme details" ka empty placeholder section, phir form.

**Form fields (tamam mandatory, `required` attribute ke sath), is order mein:**

| # | Label | `name` | Type | Rule (sirf define karein, JS logic baad mein) |
|---|-------|--------|------|------|
| 1 | Full Name | `full_name` | text | min 3 chars, letters/spaces/dots |
| 2 | Phone Number | `phone` | tel | `03XXXXXXXXX` ya `+923XXXXXXXXX` |
| 3 | Email Address | `email` | email | valid email |
| 4 | CNIC / Passport Number | `cnic_or_passport` | text | CNIC (`#####-#######-#`, dashes ke sath/baghair) ya passport (alphanumeric 6–9) |
| 5 | Mailing Address | `mailing_address` | textarea | min 10 chars |
| 6 | Payment Screenshot | `payment_screenshot` | file | png/jpg/jpeg/pdf, max 1 MB |

**File field ke sath ye text ho:**
> Please deposit/transfer entry fee in below account and attach the deposit/transfer slip.

**File field ke neeche:**
- Account details block (bank name, account title, account number/IBAN, entry fee Rs. 500) — placeholder values content se
- Account **QR code** image (placeholder image)
- (Copy buttons ka sirf markup, logic baad mein)

Hidden/extra fields ka markup: CSRF token, honeypot field, submit button. Success/error message ke liye empty containers.

**Validation rules ek hi jagah** (`validators.php` + ek shared rules JSON/array) define hon taake baad mein frontend aur backend dono ek hi rules use karen.

## 1.8 API stubs
`/api/lucky-draw-submit.php` aur `/api/contact-submit.php` abhi sirf: request method check, CSRF check ka hook, aur JSON response `{ "success": false, "message": "Not implemented yet" }` den. Baqi stubs (`editor-*`) bhi isi tarah. **Koi real kaam (email/DB/upload) nahi.**

**Versioned public API (app-ready) ka structure** (abhi sirf stubs/routes, `{ "success": false, "message": "Not implemented yet" }` ke sath):

| Endpoint | Maqsad |
|----------|--------|
| `GET /api/v1/config` | brand (naam, short name, tagline), logo URLs, theme values, feature flags (e.g. `lucky_draw_enabled`), app-download settings, minimum supported app version |
| `GET /api/v1/settings` | contact info, WhatsApp, social links, menu |
| `GET /api/v1/pages/{slug}` | kisi page ka content (home, about, faqs, contact) |
| `GET /api/v1/services`, `GET /api/v1/services/{slug}` | services list aur detail |
| `GET /api/v1/guides`, `GET /api/v1/guides/{slug}` | guides list aur detail |
| `GET /api/v1/faqs` | FAQs |
| `GET /api/v1/lucky-draw/config` | title, description, form labels, validation rules, payment text, account details, QR image |
| `POST /api/v1/lucky-draw/submit` | lucky draw entry (multipart) |
| `POST /api/v1/contact/submit` | contact form |

Rules: har response ek hi envelope mein (`success`, `data`, `error`, `api_version`); CORS ke allowed origins config mein; website ke forms bhi inhi endpoints ko call karen (purane `/api/lucky-draw-submit.php` aur `/api/contact-submit.php` ya to in ke thin wrapper hon ya hata diye jayen); editor endpoints (`editor-*`) public `/api/v1` ka hissa **nahi** hain aur alag auth se protected hon.

## 1.9 Admin editor shell
- `/admin-editor` par login page ka plain HTML shell, `/admin-editor/dashboard` par khali dashboard shell jis mein sections ki list placeholder ho (Pages, Services, Guides, FAQs, Lucky Draw, Media, Settings).
- `noindex` meta + robots.txt disallow.
- Auth/editing logic **nahi**, sirf routes aur files.

## 1.10 Docs
- `docs/data-models.md`: tamam data models (lucky draw entries, contact messages, site content, services, guides, FAQs, testimonials, settings, admin users) fields ke sath. Lucky draw entries ke reference fields: `id`, `entry_code`, `full_name`, `phone`, `email`, `cnic_or_passport`, `mailing_address`, `email_sent`, `ip_address`, `user_agent`, `created_at`. **Screenshot is table mein nahi hoga.**
- `docs/seo-keyword-map.md`: **Appendix A** (keyword research, page-wise keyword map, pillar/cluster structure) ko is file mein copy karein. Ye SEO ka single source of truth hai.
- `README.md`: folder map, config setup, cPanel upload steps, "kya abhi baqi hai" ki list.

## 1.10A SEO + Guides structure (Phase 1 mein sirf structure, content/optimization Phase 3 mein)

Detail ke liye **Appendix A** dekhein. Phase 1 mein ye banana hai:

1. **Routes/templates:** `/guides` (listing) aur `/guides/<slug>` (dynamic detail), service detail mein `type`/`parent`/`related` support.
2. **Content model:** tamam pages, services aur guides mein SEO fields (1.4 mein di gayi list) aur `faq[]`, `last_updated`.
3. **Placeholder SEO data:** Appendix A ke page-wise keyword map ke mutabiq **har page/service/guide ka `seo_title`, `meta_description`, `primary_keyword`, `secondary_keywords`, H1 aur H2 outline** sample content mein pehle se bhara ho. Body text abhi chhota placeholder ho ("Content yahan likha jayega"). **Pillar aur cluster pages ke placeholder pages Appendix A ki list ke mutabiq banayen** taake structure aur internal links ka dhancha nazar aaye.
4. **Settings fields:** `seo_year` (default `2027`), `default_og_image`, `gsc_verification`, `ga4_id`, social profile URLs (schema `sameAs` ke liye). Templates `{{seo_year}}` aur `{{site_name}}` variables render karen. (City, license number, Google Business Profile, geo-coordinates ke fields **nahi** banane, local SEO is project mein nahi hai.)
5. **Partials:** `seo-head` (title, meta description, canonical, robots, Open Graph/Twitter tags, JSON-LD ke liye jagah), `breadcrumbs`, `related-links` (pillar ↔ cluster), `faq-block`.
6. **Title/meta fallback rule:** agar `seo_title`/`meta_description` khali ho to template se auto-generate ho (e.g. `<Page Title> | {{site_name}}`), lekin limits ka khayal rakhein (title ≤ 60, meta ≤ 155 characters).
7. **Sitemap/robots structure:** `sitemap.xml` content model se dynamic generate ho (noindex pages shamil na hon), `robots.txt` mein `/admin-editor`, `/api`, `/storage`, `/includes` disallow aur sitemap ka link.
8. **Redirect store:** `storage/content/redirects.json` (old URL → new URL, 301). Router isko check kare.
9. **Canonical/URL rules:** www/non-www ek hi version, trailing slash ka ek hi rule (301 redirect), slugs lowercase-hyphen, slug mein year nahi (year sirf title/content mein `{{seo_year}}` se). `<html lang="en">`.

**Phase 1 mein NAHI:** asli long-form content likhna, JSON-LD schema ka final output, GA4/Search Console integration, Lighthouse/performance tuning (ye Phase 3 mein).

## 1.11 PHASE 1 — Done Checklist
- [ ] Folder structure ban gaya
- [ ] `.htaccess` + router: tamam URLs sahi template par ja rahe hain, 404 kaam kar raha hai
- [ ] Protected folders par direct access block
- [ ] `config.example.php` mein tamam keys hain
- [ ] Sample content JSON mein tamam pages/services/guides/FAQs/lucky draw/settings ka placeholder content hai (Hajj service nahi)
- [ ] Content repository layer (JSON backend) kaam kar raha hai (read), save/publish ke method signatures maujood
- [ ] Header/footer/WhatsApp markup har page par aa raha hai, placeholder logo lagi hai
- [ ] Brand name kahin hardcode nahi, sab jagah settings/`{{site_name}}` se aa raha hai (settings mein naam badal kar test karein)
- [ ] Logo ka koi path hardcode nahi: header, footer, favicon, apple-touch icon, OG image aur email logo sab settings se aa rahe hain (settings mein path badal kar test karein)
- [ ] Footer mein "Download our app" block hai (placeholder QR + placeholder link + store badges ke placeholders), tamam values settings se aa rahi hain, `app_download_enabled` off karne par block chhup jata hai
- [ ] `/api/v1/...` ke tamam endpoints (config, settings, pages, services, guides, faqs, lucky-draw/config, lucky-draw/submit, contact/submit) routes aur stubs ke sath maujood hain, aur aik jaisa response envelope use ho raha hai
- [ ] `/guides` aur `/guides/<slug>` routes/templates maujood hain, service/guide mein `type`/`parent`/`related` fields hain
- [ ] Har page/service/guide ka `seo_title`, `meta_description`, `primary_keyword`, `secondary_keywords` Appendix A ke mutabiq sample content mein bhara hua hai, aur **koi do pages ka primary keyword ek jaisa nahi**
- [ ] Pillar aur cluster placeholder pages Appendix A ki list ke mutabiq maujood hain
- [ ] Settings mein `seo_year`, `default_og_image`, `gsc_verification`, `ga4_id` fields hain aur `{{seo_year}}` render ho raha hai; city/license/local-SEO ke koi fields ya keywords nahi hain
- [ ] `seo-head`, `breadcrumbs`, `related-links`, `faq-block` partials, dynamic `sitemap.xml`, `robots.txt` aur `redirects.json` ka dhancha maujood hai
- [ ] `docs/seo-keyword-map.md` bana hua hai
- [ ] Tamam page templates plain HTML mein render ho rahe hain, service detail dynamic hai
- [ ] Lucky draw page par heading, description, 6 fields (sahi order/labels), payment text, account block, QR placeholder maujood
- [ ] Validation rules ek jagah define hain
- [ ] API stubs JSON response de rahe hain
- [ ] Admin editor shell routes maujood, noindex laga hai
- [ ] `docs/data-models.md` aur `README.md` likhe gaye
- [ ] **Supabase tables nahi banai gayin**

**Phase 1 ke baad ruk jayen aur user se confirmation lein.**

---

# PHASE 2 — UI / DESIGN (user ke kehne par)

- **UI REFERENCE (sab se pehle, lazmi):** Project root mein `ui.jpg` naam ki ek UI sample image maujood hai. **Poora UI isi image ke mutabiq banana hai.** Kaam shuru karne se pehle us image ko dekhein aur is se ye nikalen: color palette, fonts/typography style, header/navigation layout, hero section, cards/buttons/section styles, spacing, footer layout, aur overall look. Agar image mein koi cheez is prompt se takrati ho (e.g. palette), to **image ko tarjeeh dein**. Jo pages/sections image mein nahi hain (e.g. guides, FAQs, lucky draw form, 404), unhein usi style ki tarah design karein. Image dekh kar pehle chhota "design notes" summary dein (colors, fonts, layout ki list) aur phir kaam shuru karein. Image ka koi logo/text/brand copy nahi karna, wahan `{{site_name}}` aur placeholder logo hi rahe (settings se).
- **`ui.jpg` ko hamare Umrah/travel business ke liye adapt karne ke rules** (image ek generic leisure-travel template "Wanderly" ka hai):
  - **Layout/style follow karein:** sticky header (logo, menu, ek CTA button), bara hero (heading + subtext + button + trust avatars), hero ke neeche floating search bar, destination/service cards ki row, package cards (badge, image, title, details, price, arrow button), stats band, testimonials slider, newsletter-style banner, dark footer (brand, quick links, columns, social icons). Rounded cards, saaf white sections, serif headings + clean sans body text, navy/dark buttons, halki shadows.
  - **Copy NAHI karna:** "Wanderly" ka logo/naam/tagline/handwritten text, image ke destinations (Santorini, Bali, Maldives, Phuket) ya unki copy, USD prices, "50,000+ travelers" jaise numbers/reviews, aur image ki photos. Brand `{{site_name}}` aur placeholder logo settings se aaye.
  - **Imagery:** beach/pool/swimwear wali leisure imagery Umrah agency ke liye munasib nahi. Placeholder images Makkah/Madinah/Umrah themed hon (user ki apni ya licensed photos baad mein), editor se replace ho saken. Abhi neutral placeholder (gradient/SVG) rakhein, koi unlicensed photo download/use na karein.
  - **Mapping:** Hero → Umrah hero + "Umrah Package Lucky Draw" CTA; "Featured Destinations" → Services cards (Umrah Packages, Visa Assistance, Air Ticketing, Hotel Booking, Tour Packages); "Curated Travel Packages" → Umrah package cards (Economy, 5 Star/VIP, Ramadan, Family etc.) with `Rs. ___` placeholder prices (USD nahi); stats band → trust numbers sirf placeholders; testimonials → sirf asli reviews (abhi placeholder jagah); newsletter banner → "Umrah updates"/WhatsApp ya lucky draw CTA (subscribe ka backend nahi hai, to form functional na ho); footer → image jaisa layout + "Download our app" block (placeholder QR).
  - **Search bar (Where to / Dates / Travelers / Trip type):** koi booking backend nahi hai, is liye isay "Umrah package finder" (duration, hotel star, travelers) ki tarah design karein jo packages/contact page par le jaye. Asli filtering Phase 3 mein. Fake/non-working booking claims nahi.
  - **Jo image mein nahi hai wo usi style mein:** lucky draw promo banner (home par), About, Services/Service detail, Guides listing/detail (TOC, related), FAQs accordion, Contact, Lucky Draw page + form + account/QR block, 404, Privacy/Terms.
  - Jhoote stats/testimonials/awards/ratings publish nahi karne, sirf placeholder structure aur "asli data baad mein" ka note.
- Design system: colors, fonts, spacing, buttons **CSS variables** mein (`variables.css`), taake admin editor se change ho saken. Values `ui.jpg` se aayen (image na mile ya na padhi ja sake to kaam rok kar user se poochen, apni taraf se palette na banayen).
- Mobile-first responsive layout, header (sticky/mobile menu), footer, floating WhatsApp button styling.
- Har page ka visual design: Home (hero, promo banner, cards, testimonials, CTA), About, Services grid, Service detail, Guides listing/detail, FAQs layout, Contact, Lucky Draw page + form styling, 404.
- Fast loading: lazy-load images, minimal CSS/JS.
- Accessibility: labels, focus states, contrast.
- SEO ke UI elements: breadcrumbs, pillar page par **Table of Contents** (sticky/collapsible), "Related guides/services" blocks, FAQ accordion style, "Last updated" date ka design, trust section (address, WhatsApp, reviews ke liye jagah), readable typography (long-form content ke liye line length/spacing), images ke liye fixed aspect-ratio/width-height (layout shift se bachao).

**Done Checklist:** [ ] design `ui.jpg` ke mutabiq hai (colors, fonts, layout, header/footer, cards/buttons) aur design notes summary di gayi [ ] image mein jo pages nahi the wo bhi usi style mein hain [ ] sab pages mobile/tablet/desktop par theek [ ] CSS variables se theme controllable [ ] koi inline hard-coded colors nahi

---

# PHASE 3 — Public Website Features + SEO Implementation (user ke kehne par)

- FAQs accordion, services grid se detail page linking, "Inquire Now" button.
- **Contact form** ka mukammal flow: validation, CSRF, honeypot, SMTP email (admin email se receiver email par), toasts, double-submit prevention.
- **Basic SEO setup (technical, Pakistan-level SEO):**
  - Har page par unique `title` (≤ 60 chars), `meta description` (≤ 155), canonical, robots meta, Open Graph + Twitter tags (OG image settings se, fallback logo/hero).
  - Ek `h1` per page, sahi heading hierarchy (h2/h3), primary keyword title, H1, URL slug, pehle 100 words mein aur kam az kam ek H2 mein; secondary keywords H2/H3 aur body mein natural tareeqe se; alt text descriptive aur relevant (stuffing nahi).
  - Dynamic `sitemap.xml` (sirf indexable pages, `lastmod` = `last_updated`) aur `robots.txt` (admin/api/storage disallow), sitemap link ke sath.
  - Clean URLs, 301 redirects (redirect store se), custom 404 (sahi 404 status), HTTPS redirect, ek hi canonical host (www/non-www).
  - **JSON-LD structured data:** `Organization` (name, url, logo, `sameAs` social links, `contactPoint`), `WebSite`, `BreadcrumbList` (har page), `FAQPage` (FAQs aur jin pages par `faq[]` ho), `Service` (service pages), `Article` (guides, `datePublished`/`dateModified`). Sab values settings/content se aayen, hardcode nahi. (`LocalBusiness`/geo/opening-hours schema **nahi**.)
  - Performance (mobile users, slow connections ka khayal): images WebP, `loading="lazy"` (hero ke ilawa), width/height set, CSS/JS minify, caching headers (`.htaccess`), Core Web Vitals ka khayal. README mein optional free CDN (e.g. Cloudflare) ka note likhen.
  - Analytics/Search Console: `ga4_id` aur `gsc_verification` settings se head mein inject hon (khali ho to kuch inject na ho). README mein Search Console mein sitemap submit karne ke steps likhen.
- **Internal linking:** har cluster page apne pillar ko link kare (anchor text pillar ke keyword ke mutabiq, lekin har baar ek jaisa nahi), pillar page apne tamam clusters ko link kare, `related-links` block, breadcrumbs, footer/header mein pillar pages ke links, har service/guide par contact/WhatsApp CTA.
- **SEO content (Appendix A ke mutabiq):** pillar pages 2,000–3,000 words, cluster pages 800–1,500 words, har page par FAQ section, original content (competitors ki copy nahi), "Last updated" date. Jin facts mein qawaid badalte hain (visa requirements, vaccination, prices) unko Appendix A ke "verify before publish" notes ke mutabiq confirm kar ke likhen, aur jahan agency ki asli maloomat chahiye (prices, address) wahan placeholder rakh kar user se maangein, khud se na likhen.
- Privacy/Terms pages, custom 404 polish.
- **PWA setup (installable website):**
  - `manifest.webmanifest` dynamically settings se bane (name = `site_name`, short_name, theme/background color, icons 192/512 aur maskable icon logo settings se), taake naam/logo badalne par PWA bhi update ho.
  - Service worker: static assets cache, content ke liye network-first, `offline.html` fallback page. **Lucky draw/contact form POST requests aur `/admin-editor` cache ya SW scope mein nahi** hon.
  - HTTPS ke baghair PWA nahi chalta, README mein SSL ka note likhen.
  - Optional "Install app" button (browser ka install prompt use kar ke), editor se on/off.
  - Footer ke app-download block ka link PWA install page ya store link par point kar sake.

**Done Checklist:** [ ] contact form email deliver ho rahi hai [ ] har page par unique title/meta/canonical/OG [ ] sitemap.xml aur robots.txt theek [ ] JSON-LD schemas valid (Rich Results Test) [ ] pillar aur cluster pages ka content aur internal linking mukammal [ ] 301 redirects, 404, HTTPS/canonical host theek [ ] GA4/Search Console fields kaam kar rahi hain [ ] PWA installable hai (Lighthouse PWA check) [ ] offline page aur manifest settings se ban rahe hain [ ] form POST requests cache nahi ho rahin

---

# PHASE 4 — Lucky Draw Functionality (user ke kehne par)

1. **Client-side validation:** inline error messages har field ke neeche.
2. **File rules:** max 1 MB; png/jpg/jpeg/pdf only.
   - **Image >1 MB:** browser mein Canvas se auto-compress (max ~1600px resize + quality gradually kam, jab tak ≤1 MB). User ko message: "Image automatically compress ho gayi hai".
   - **PDF >1 MB:** pehle compress karne ki koshish (pdf.js first page → image, ya server par Imagick/Ghostscript agar available). Na ho sake to clear error: "PDF bohat bari hai, barah-e-karam screenshot (JPG/PNG) upload karein ya chhoti PDF attach karein." Is limitation ko final summary mein likhen.
   - Upload preview (thumbnail/PDF icon + name + final size).
3. **Server-side validation:** dobara sab fields; file MIME `finfo` se, size ≤1 MB, file name sanitize.
4. **Submission flow:**
   - AJAX `multipart/form-data` → `/api/v1/lucky-draw/submit`
   - Form data (**screenshot ke baghair**) Supabase layer se save (fallback flag ke sath)
   - **Email:** From = admin email, To = dosra email (config se). Subject: `New Lucky Draw Entry — <Full Name> — <Entry ID>`. HTML + plain-text body (tamam fields, entry ID, date/time Asia/Karachi). **Attachment: payment screenshot.**
   - Screenshot **sirf email mein**, Supabase/server par permanent nahi (temp file bhejne ke baad delete).
   - Success: thank-you message + unique Entry ID (e.g. `UPLD-2026-000123`), form reset.
   - Failure handling: Supabase fail ho to email phir bhi jaye; email fail ho to `email_sent=false` mark ho aur user ko friendly message (retry/WhatsApp).
5. **Security:** honeypot, rate limit (default 5/hour/IP), CSRF, optional Turnstile/reCAPTCHA hook (config on/off), input sanitize, email header injection se bachao, duplicate detection (CNIC/passport ya phone+email; default warn+allow).
6. Account details par **Copy** buttons ka logic.

**Done Checklist:** [ ] tamam 6 fields mandatory aur validated [ ] 1 MB+ image auto-compress [ ] bari PDF ka fallback message [ ] email attachment ke sath deliver [ ] data Supabase layer mein jata hai [ ] screenshot kahin store nahi hota [ ] rate limit/CSRF/honeypot kaam kar rahe hain

---

# PHASE 5 — Admin Editor `/admin-editor` (user ke kehne par)

**Access/Security:** login (hashed passwords `password_hash`), secure session cookies, CSRF, login rate limit, noindex. Pehla admin config/installer se set ho.

**Tamam cheezen editable hon (poori website):**
- Har page ka har text block, button text/link
- Tamam images (upload/replace, alt text), logo, favicon, backgrounds
- Sections: show/hide, reorder, duplicate, delete; naye section types add (hero, text+image, cards grid, FAQ, testimonials, CTA, gallery)
- Header/footer/menu, social links, contact info, WhatsApp number
- **Brand Settings:** site name, short name, tagline, logo, favicon. Naam badalte hi titles/meta/OG, header/footer/copyright, emails, thank-you message aur legal pages sab par update ho
- **Logo replace:** Brand Settings mein har logo variant ka alag upload (header, footer, favicon, apple-touch icon, OG image, email logo) aur ek "Use one logo everywhere" option jo ek upload se sab variants bhar de.
  - Formats: SVG, PNG, WebP (favicon ke liye ICO/PNG). Max size limit aur auto-resize/optimize. Server par GD/Imagick ho to favicon aur apple-touch icon ke sizes (16/32/180/192/512) uploaded logo se khud ban jayen; na ho to un ke alag upload fields.
  - Upload se pehle preview (light/dark background par) aur header ki shakal mein live preview.
  - Replace par naya file save ho, settings ka path update ho, version query (`?v=`) badle taake cache clear ho, aur purani logo file version history mein rahe (restore ho sake) phir cleanup ho.
  - SVG upload sanitize ho (script/event attributes hataye jayen) taake XSS na ho.
  - Alt text editable ho (default `{{site_name}}`).
- Theme: colors, fonts, button styles (CSS variables)
- Services add/edit/delete/reorder (detail page auto-generate)
- Guides add/edit/delete/reorder (pillar/cluster relation ke sath)
- FAQs add/edit/delete/reorder
- **Lucky draw page:** description, scheme details, entry fee text, account details, QR image, form labels/placeholders, thank-you message
- Email receiver/subject prefix editable; **SMTP password aur secrets editor mein nahi**, sirf config file mein.

**SEO Panel (har page/service/guide ke editor mein):**
- Fields: primary keyword (focus keyword), secondary keywords, SEO title, meta description (live character counter: title ≤ 60, meta ≤ 155), canonical URL, index/noindex toggle, OG title/description/image, schema type, FAQ items.
- **Google search preview** (desktop/mobile snippet jaisa).
- **SEO checklist/score** (real-time): primary keyword title mein hai, H1 mein hai, pehle 100 words mein hai, URL slug mein hai, meta description mein hai, kam az kam ek image alt mein hai, title/meta ki length theek hai, internal link maujood hai, word count minimum se kam to nahi. Ye guidance ho, publish block na kare.
- **Duplicate/cannibalization warning:** agar naye page ka primary keyword kisi aur page se match kare to warning.
- Slug badalne par **automatic 301 redirect** bane (redirect manager mein nazar aaye, edit/delete ho sake).
- Pillar/cluster relation set karne ka option (`type`, `parent`, `related`) aur "related links" auto-suggest.
- Global SEO settings: `seo_year`, default OG image, `gsc_verification`, `ga4_id`, social profile URLs, robots/sitemap preview. Publish par sitemap khud regenerate ho.

**App Download (footer) editable:** `app_download_enabled` on/off, title, download URL, QR image upload/replace, Play Store/App Store URLs. QR image replace par version query (`?v=`) badle. Optional: URL dene par QR code khud generate ho (server-side QR library, shared hosting par chalne wali). Feature flags (e.g. `lucky_draw_enabled`) ka toggle bhi settings mein ho.

**Editing experience:**
- Live preview (iframe) + inline editing, side panel mein element options
- **Realtime update:** Save/Publish par site foran update; autosave draft + alag Publish button
- Undo/Redo, version history (kam az kam 20, ek click restore)
- Media manager: upload, basic crop/resize, auto compression/WebP
- Desktop/Tablet/Mobile preview toggle; editor khud mobile par usable
- Public pages par content-version based caching, Publish par cache invalidate
- Rich text ke liye whitelist sanitizer, baqi sab escaped (XSS se bachao)

**Done Checklist:** [ ] login secure [ ] har page/section/text/image editable [ ] draft vs publish [ ] undo/redo + version history [ ] media manager [ ] publish par site realtime update [ ] lucky draw ki tamam fields editor se edit ho rahi hain [ ] SEO panel kaam kar raha hai (preview, score, redirects)

---

# PHASE 6 — Testing & Polish (user ke kehne par)

- Mobile/tablet/desktop testing
- Lucky draw edge cases: 1 MB+ image, bari PDF, galat file type, invalid CNIC/phone/email, khali fields, double submit, rate limit
- Email delivery test (spam folder check, attachment sahi khul rahi hai)
- Security review (CSRF, XSS, upload validation, direct file access, admin brute force)
- Performance check (shared hosting par speed)
- **Logo replace test:** naya logo (alag aspect ratio ka bhi, e.g. bohat wide aur bohat square) upload kar ke check karein: header/footer layout na tore, favicon/apple-touch icon/OG image update hon, email mein naya logo aaye, browser cache purana logo na dikhaye, aur koi purani logo file ka hardcoded path kahin na reh gaya ho
- **SEO audit:** Lighthouse (SEO, Performance, Accessibility, Best Practices), Rich Results Test/Schema validator, duplicate title/meta check, broken links/redirect chains, har page ka ek `h1`, sitemap me sirf indexable URLs, robots.txt, canonical sahi, mobile-friendly, images ke alt/size, Core Web Vitals (LCP/CLS), keyword cannibalization check (Appendix A map se match), koi city-based keyword ya local schema na reh gaya ho, Search Console mein sitemap submit aur URL inspection
- **App/API test:** `/api/v1` ke tamam endpoints Postman/curl se check karein (response envelope, CORS, rate limit, ghalat input), footer app-download block on/off aur QR/link replace test, PWA install (Android Chrome) aur offline page test
- **Rename test:** Brand Settings mein naam, short name aur tagline badal kar poori site (tamam pages, page titles/meta, footer, emails, thank-you message, Privacy/Terms, README) check karein ke purana naam kahin reh to nahi gaya
- README final: setup, config, cPanel deployment, SMTP setup, editor ka use

**Done Checklist:** [ ] sab test cases pass [ ] security review mukammal [ ] SEO audit pass [ ] README final

---

# PHASE 7 — Supabase Schema (SIRF user ke confirm karne par, EK HI DAFA)

- `docs/data-models.md` aur code ke table/column constants ke mutabiq mukammal `schema.sql` generate karein: lucky draw entries, contact messages, site content (+ versions), services, guides, FAQs, testimonials, settings, redirects, admin users.
- Row Level Security ON, policies sirf zaroori.
- Content storage JSON se Supabase par shift (repository layer ke peeche, baqi code change na ho). Fallback flag off.
- Migration/test steps README mein.

**Done Checklist:** [ ] schema.sql ek hi file mein [ ] RLS ON [ ] form submit Supabase mein save ho raha hai [ ] editor content Supabase se chal raha hai

---

# PHASE 8 — Mobile App / APK (OPTIONAL, user ke kehne par)

Website mukammal aur stable hone ke baad. Pehle user se option confirm karein:

- **Option A — PWA:** Phase 3 mein ban chuki hai. Sirf install guide aur footer link/QR update.
- **Option B — APK wrapper (TWA / WebView):** isi website ko Android app mein pack karna (Bubblewrap ya PWABuilder). `/.well-known/assetlinks.json` host karein, app icons logo settings se banayen, signing key safe rakhein, APK/AAB generate karein.
- **Option C — Native/hybrid (Flutter ya React Native):** alag UI, lekin backend wahi `/api/v1`. Is option mein app screens, navigation, push notifications (agar chahiye) aur API integration shamil hon.

Tamam options ke liye:
- App ke liye zaroori: Privacy Policy URL, app icon/screenshots, Play Store listing text, Data Safety form.
- **Lucky Draw par Play Store policy risk:** Google lottery/gambling type features par sakht hai. App build mein `lucky_draw_enabled` feature flag se lucky draw hide karne ka option rakhein, aur submit karne se pehle Play Store policy aur Pakistan ki qanooni pabandiyan dobara check karein.
- App ka `minimum supported version` `/api/v1/config` se control ho, taake purani app force-update ho sake.
- Footer ke "Download our app" block mein asli link aur QR editor se replace karein.

**Done Checklist:** [ ] option confirm hua [ ] app/PWA live aur test ho gayi [ ] footer link/QR asli values se replace [ ] store listing documents tayyar [ ] lucky draw policy check ho chuka

---

# Master Requirements Checklist (kuch miss na ho)

| Requirement | Phase |
|-------------|-------|
| Shared hosting compatible stack (PHP + vanilla JS) | 0, 1 |
| Placeholder logo, ek jagah se replace-able | 1 |
| Brand name ek jagah se (baad mein rename-able) | 0, 1, 5, 6 |
| Logo (aur favicon/OG/email logo) baad mein replace-able, hardcode nahi | 0, 1, 5, 6 |
| API-first versioned JSON API (`/api/v1`) | 0, 1 (stubs), 3, 4 (logic), 6 |
| Footer mein "Download our app" link + QR (placeholder) | 1 (structure), 2 (UI), 5 (editor), 8 (asli values) |
| PWA (installable website) | 3 |
| APK / mobile app (optional) | 8 |
| Pakistan-level SEO (city/local SEO nahi), Hajj service nahi | 0, Appendix A |
| Keyword research, page-wise keyword map, primary/secondary keywords | Appendix A, 1 (data), 3 (content) |
| Pillar + cluster content structure (Guides section) | 1 (structure), 2 (UI), 3 (content) |
| Basic SEO setup (meta, canonical, sitemap, robots, schema, redirects, analytics) | 1 (structure), 3 (implementation) |
| Editor mein SEO panel (keywords, preview, score, redirects) | 5 |
| SEO audit | 6 |
| Pages: Home, About, Services, Service Details, FAQs, Contact | 1 (structure), 2 (UI), 3 (features) |
| Lucky Draw page + naam "Umrah Package Lucky Draw" + description text | 1 |
| Form fields: Full name, phone, email, CNIC/passport, mailing address | 1 (structure), 4 (logic) |
| Payment Screenshot field (png/jpg/pdf), mandatory | 1, 4 |
| Max 1 MB + auto-compress | 4 |
| Payment instruction text + account details + QR code | 1 |
| Tamam fields mandatory | 1, 4 |
| Email: admin email se dosre email par, screenshot attachment | 4 |
| Form data Supabase mein, screenshot sirf email mein | 4 |
| Supabase tables ek hi dafa, baad mein | 7 |
| `/admin-editor` | 1 (shell), 5 (functionality) |
| Editor se poori website realtime editable | 5 |
| 404, Privacy/Terms | 3 |
| Security (CSRF, honeypot, rate limit, validation) | 1 (hooks), 4, 5, 6 |

---

# APPENDIX A — SEO Keyword Research & Content Plan (Pakistan-level SEO)

> Ye appendix SEO ka **single source of truth** hai. Phase 1 mein ise `docs/seo-keyword-map.md` mein copy karna hai aur sample content/SEO fields isi ke mutabiq bharne hain.

## A.1 Approach aur research ki hadood
- **Pakistan-level (country-wide) SEO:** tamam keywords poore Pakistan ke liye hon (jaise "umrah packages from Pakistan"). **Koi city-based ya local-specific keyword nahi** (e.g. "umrah packages Lahore", "near me"), na city pages, na Google Business Profile, na local schema.
- **Hajj:** agency Hajj operator nahi hai, is liye Hajj packages ka koi page ya keyword target nahi. Sirf ek informational cluster ("hajj vs umrah") rakha gaya hai.
- Ye research Pakistan ke Umrah/travel search results (SERP) ke analysis, competitors ke page structure aur related queries se bani hai (Oct 2026).
- **Exact monthly search volume aur keyword difficulty is research mein shamil NAHI** (wo paid tools se milti hai). Launch se pehle in keywords ko **Google Keyword Planner** (free) ya Ahrefs/Semrush mein check karein, aur launch ke baad **Google Search Console** ke asli data se keywords ko dobara adjust karein.
- Year `{{seo_year}}` (default `2027`) settings se aaye. Competitors "2026/2027" use kar rahe hain, year hardcode na karein, har saal sirf setting update karein.

## A.2 Competition ka jaiza (SERP se)
- "umrah packages (from Pakistan / star / days)" jaise queries par **trips.pk** bohat sari commercial pages ke sath dominate karta hai. Wego blog, Apricot Tours, Ilmkidunya jaise sites visa/guide queries mein aage hain.
- Is liye naye brand ko sirf head keywords par **seedha muqabla** nahi karna. Strategy:
  1. **Niche long-tail** (e.g. `family umrah packages`, `umrah package without flight`, `7 days umrah package`, `5 star umrah packages`).
  2. **Trust** (asli prices, asli contact details, reviews, "fake agents se kaise bachen" content). Pakistan mein Umrah scams aam hain, is liye trust content differentiator hai.
  3. **Informational guides** (visa, cost, kaise karein, Urdu/Roman Urdu) jo ranking, backlinks aur trust dono dete hain.
  4. Technical SEO, fast loading aur schema.
- **Doorway/thin pages se bachein:** sirf kuch aur naam badal kar copy pages nahi. Har page ka unique, kaam ka content ho.

## A.3 Keyword groups (research ka nateeja)

| Group | Example keywords | Intent |
|-------|------------------|--------|
| Head/commercial | umrah packages from Pakistan, umrah packages {{seo_year}}, umrah package price | Buy |
| By hotel tier | economy umrah packages, 3 star / 4 star / 5 star umrah packages, VIP umrah packages | Buy |
| By duration | 7 days / 10 days / 14 days / 15 days / 21 days umrah package | Buy |
| By season | Ramadan umrah packages, last 10 days Ramadan umrah, Shawwal umrah packages, Muharram/Safar umrah packages | Buy |
| By traveller/option | family umrah packages, group umrah packages, umrah package without flight, short umrah packages | Buy |
| Airline | PIA umrah packages, direct flights Pakistan to Jeddah/Madinah | Buy |
| Visa | umrah visa from Pakistan, umrah visa requirements Pakistan, umrah visa fee Pakistan, umrah visa processing time | Info + Buy |
| How-to/Info | how to perform umrah step by step, umrah steps, umrah for women, ihram rules, miqat, tawaf and sai, hajj vs umrah | Info |
| Cost/Planning | umrah cost from Pakistan, what is included in an umrah package, best time for umrah, umrah packing checklist | Info |
| Trust | fake umrah agents Pakistan, umrah scams Pakistan how to avoid, how to verify licensed umrah operator | Info/Trust |
| Roman Urdu | sasta umrah package, umrah package ki qeemat, umrah ka tareeqa, umrah visa kaise lagwayen, umrah kitne din ka hota hai | Info + Buy |
| Lucky draw (brand/scheme) | umrah package lucky draw, umrah lucky draw Pakistan, win free umrah | Brand/Scheme |

## A.4 Page-wise keyword map (har page ka ek primary keyword)

**Rule:** Primary keyword sirf ek page par. Secondary keywords usi page ke topic se mutaliq hon. `{{...}}` variables settings se aayen. Title ≤ 60, meta ≤ 155 characters.

### Core pages

| Page | URL | Primary keyword | Secondary keywords | Suggested title |
|------|-----|-----------------|--------------------|-----------------|
| Home | `/` | umrah travel agency Pakistan | {{site_name}}, umrah packages from Pakistan, umrah visa, air tickets Pakistan to Jeddah, hotel booking Makkah Madinah | Umrah Packages & Travel Services from Pakistan \| {{site_name}} |
| About | `/about` | about {{site_name}} | trusted umrah travel agency, umrah travel company Pakistan, our team and mission | About {{site_name}} \| Umrah & Travel Experts |
| Services | `/services` | umrah and travel services Pakistan | umrah packages, visa assistance, air ticketing, hotel booking, tour packages | Umrah & Travel Services \| {{site_name}} |
| FAQs | `/faqs` | umrah package FAQs | how to book umrah package, umrah visa FAQs, umrah cost questions, how to avoid fake umrah agents | Umrah FAQs \| Packages, Visa & Booking \| {{site_name}} |
| Contact | `/contact` | contact {{site_name}} | umrah booking inquiry, umrah consultant WhatsApp, umrah package inquiry | Contact {{site_name}} \| Umrah Booking & Inquiries |
| Lucky Draw | `/umrah-package-lucky-draw` | umrah package lucky draw | umrah lucky draw Pakistan, win free umrah, umrah scheme, umrah kijiye sirf 500 rupy mein | Umrah Package Lucky Draw \| {{site_name}} |

### Services: Pillar 1 + commercial clusters

| Type | URL | Primary keyword | Secondary keywords |
|------|-----|-----------------|--------------------|
| **PILLAR 1** | `/services/umrah-packages` | umrah packages from Pakistan {{seo_year}} | umrah package price, cheap umrah packages, economy/3/4/5 star umrah packages, family umrah packages, umrah packages with flight, sasta umrah package, umrah package ki qeemat |
| Cluster | `/services/economy-umrah-packages` | economy umrah packages from Pakistan | cheap umrah package, budget umrah, sasta umrah package, economy umrah without flight |
| Cluster | `/services/3-star-umrah-packages` | 3 star umrah packages Pakistan | 3 star umrah package price, umrah with 3 star hotels, family umrah comfort |
| Cluster | `/services/4-star-umrah-packages` | 4 star umrah packages Pakistan | 4 star umrah package price, hotels near Haram |
| Cluster | `/services/5-star-vip-umrah-packages` | 5 star umrah packages from Pakistan | VIP umrah packages, luxury umrah package, 5 star hotels Makkah, private transport umrah |
| Cluster | `/services/7-days-umrah-package` | 7 days umrah package from Pakistan | short umrah package, 7 day umrah price |
| Cluster | `/services/10-days-umrah-package` | 10 days umrah package from Pakistan | 10 day umrah price, 10 days umrah itinerary |
| Cluster | `/services/15-days-umrah-package` | 15 days umrah package from Pakistan | 14 days umrah package, 15 day umrah price |
| Cluster | `/services/21-days-umrah-package` | 21 days umrah package from Pakistan | 21 day umrah price, long stay umrah |
| Cluster | `/services/ramadan-umrah-packages` | Ramadan umrah packages from Pakistan | last 10 days Ramadan umrah, Ramadan umrah price, Ramzan umrah package |
| Cluster | `/services/family-umrah-packages` | family umrah packages from Pakistan | group umrah package, umrah with kids, umrah for parents |

(P2, launch ke baad Search Console data dekh kar: Shawwal/Muharram/Safar season pages, `umrah-package-without-flight`, `pia-umrah-packages`.)

### Services: baqi

| Page | URL | Primary keyword | Secondary keywords |
|------|-----|-----------------|--------------------|
| Visa | `/services/visa-assistance` | umrah visa assistance Pakistan | saudi visa from Pakistan, visit visa Saudi Arabia, umrah visa price, umrah visa service |
| Air ticketing | `/services/air-ticketing` | air tickets Pakistan to Jeddah | PIA flights Jeddah Madinah, umrah flights, cheap flight tickets Pakistan, Saudia flights |
| Hotel booking | `/services/hotel-booking` | Makkah hotels booking | Madinah hotels near Masjid Nabawi, hotels near Haram, Makkah hotel packages |
| Tour packages | `/services/tour-packages` | tour packages from Pakistan | northern areas tour packages Pakistan, international tour packages (agency jo asli mein deti ho wohi rakhein) |

### Guides: Pillars + clusters (informational, trust)

| Type | URL | Primary keyword | Secondary keywords |
|------|-----|-----------------|--------------------|
| **PILLAR 2** | `/guides/umrah-visa-from-pakistan` | umrah visa from Pakistan | umrah visa requirements Pakistan, umrah visa fee, processing time, documents, vaccination, rejection reasons, umrah visa kaise lagwayen |
| Cluster | `/guides/umrah-visa-documents-required` | umrah visa documents required | passport validity, photo requirements, approved operator |
| Cluster | `/guides/umrah-visa-fee-pakistan` | umrah visa fee Pakistan | umrah visa price, operator service charges |
| Cluster | `/guides/umrah-vaccination-requirements` | umrah vaccination requirements Pakistan | meningococcal vaccine umrah, polio certificate umrah |
| **PILLAR 3** | `/guides/how-to-perform-umrah` | how to perform umrah step by step | umrah steps, umrah ke arkan, ihram, tawaf, sai, halq/taqsir, umrah ka tareeqa |
| Cluster | `/guides/umrah-ka-tareeqa` | umrah ka tareeqa | umrah kaise karein, umrah ki niyyat aur dua (Roman Urdu/Urdu) |
| Cluster | `/guides/umrah-for-women` | umrah for women | umrah steps for ladies, mahram requirements, practical tips |
| Cluster | `/guides/ihram-rules` | ihram rules for umrah | miqat, what to wear in ihram, ihram prohibitions |
| Cluster (info only, P2) | `/guides/hajj-vs-umrah` | difference between hajj and umrah | hajj vs umrah, obligations, timing. **Sirf informational, koi Hajj package/booking ka claim nahi.** |
| **PILLAR 4** | `/guides/umrah-cost-from-pakistan` | umrah cost from Pakistan | umrah package price {{seo_year}}, umrah budget guide, what is included in umrah package, umrah price by departure |
| Cluster | `/guides/best-time-to-perform-umrah` | best time to perform umrah | Ramadan vs off-season price, cheapest month for umrah |
| Cluster | `/guides/what-is-included-in-umrah-package` | what is included in umrah package | flight, visa, hotel, transport, ziyarat |
| Cluster | `/guides/umrah-packing-checklist` | umrah packing checklist | what to take for umrah, ladies/men checklist |
| **PILLAR 5 (Trust)** | `/guides/avoid-fake-umrah-agents-pakistan` | fake umrah agents Pakistan | umrah scams Pakistan how to avoid, verify licensed umrah operator, red flags umrah package |

**Launch priority:** P1 = Core pages + Pillar 1 + 4 tier pages + 4 duration pages + Pillar 2 + Pillar 3 + Pillar 5. P2 (launch ke baad, mahine mein 2–4 naye guides) = baqi clusters, season pages, aur Search Console ke data ke mutabiq naye topics.

## A.5 Pillar/cluster structure aur internal linking
- **Pillar page** topic ka mukammal, gehra guide (2,000–3,000 words, Table of Contents, FAQ, CTA). **Cluster page** ek khaas sub-topic (800–1,500 words).
- Har cluster **pillar ko link** kare (anchor text pillar ke keyword ke qareeb, lekin har jagah ek jaisa nahi). Pillar **apne tamam clusters ko link** kare.
- Services pillar (`umrah-packages`) ↔ guides (cost, visa, trust) ke darmiyan cross-links: guide se related service page par CTA, service page se related guide par "Learn more".
- Breadcrumbs: Home › Services › Umrah Packages › Economy Umrah Packages.
- Orphan pages na hon: har page kam az kam ek aur page se linked ho aur sitemap mein ho.

## A.6 Keyword usage rules (har page par)
1. **Primary keyword:** SEO title (shuru ke qareeb), H1, URL slug (year ke baghair), pehle 100 words, meta description, ek H2, aur kam az kam ek image ke alt mein (natural ho to).
2. **Secondary keywords:** H2/H3 headings, body, FAQ answers, anchor text mein natural tareeqe se. Ek page par zabardasti sab keywords na thoonsen.
3. **Keyword stuffing nahi:** padhne mein natural ho. Ek hi phrase baar baar na dohrayen, synonyms/variations (umrah package, umrah deal, Umrah ticket + hotel + visa) use karein.
4. **Roman Urdu variants** (`sasta umrah package`, `umrah ka tareeqa`) headings/FAQ mein jahan natural lage wahan use karein. Pura page Urdu/Roman Urdu nahi, English primary rahe. (Alag Urdu version baad ki phase ka option hai.)
5. **Cannibalization:** do pages par ek jaisa primary keyword nahi. Keyword map is file ka part hai, naya page banane se pehle map check karein.
6. **Search intent match:** commercial pages par package options, price (asli), inclusions, CTA; guides par saaf jawab, steps, FAQ.
7. **Koi city-based keyword nahi** (e.g. "umrah packages Lahore"), na hi city pages.

## A.7 Content quality aur E-E-A-T guidelines
- **Original content:** competitors ki copy ya spin nahi. Har page par kuch aisa jo agency ki asli maloomat ho (kaise kaam karte hain, kya included hai, asli process).
- **Trust signals:** asli contact details (phone/WhatsApp/email/address), team/about, reviews (sirf asli, jhoote testimonials nahi), "Last updated" date. License/registration number abhi shamil nahi; user baad mein de to settings mein add kiya ja sakta hai. Jab tak user confirm na kare, content mein "licensed" ya "approved operator" ka claim agency ke baare mein **na** karein.
- **Prices:** sirf agency ki asli, confirm shuda prices. Competitors ke prices copy nahi. Jahan price maloom nahi wahan `Rs. ___` placeholder aur user se maangein. Price tables mein "prices per person, subject to change" jaisa note.
- **Verify before publish (qawaid badalte rehte hain):** Pakistan se Umrah visa Saudi-approved/licensed operator ke zariye hi lagta hai (Pakistan mein MoRA-approved operator); passport kam az kam 6 mahine valid; Saudi Ministry of Health ki vaccination requirements (meningococcal ACWY aur polio ke qawaid) har season update hoti hain. Ye facts publish se pehle official sources se dobara check karein aur page par "last updated" dein.
- **Deeni/Islami content** (umrah ka tareeqa, ihram, duas, hajj vs umrah): kisi mustanad aalim se review karwa kar hi publish karein, aur sources/references dein.
- **Lucky Draw page (SEO + trust):** draw ki tareekh, qawaid (terms), winner announcement ka tareeqa aur asli contact page par saaf likha ho. Jhoote ya misleading claims na hon. Is scheme ko promote karne se pehle qanooni mashwara lein (Pakistan mein lottery/prize schemes par pabandiyan hain).
- Har page par ek saaf CTA (WhatsApp/Contact), aur guides mein relevant service par link.

## A.8 Research sources (reference ke liye)
- Wego blog: Umrah from Pakistan, Umrah visa fee/cost 2026, how to apply Umrah visa Pakistan 2026 — blog.wego.com
- Trips.pk: Umrah packages pages (tier, duration, season), Umrah visa/scams/news pages — trips.pk
- Apricot Tours: Umrah visa price pages — apricottours.pk
- Ilmkidunya Umrah packages pages — ilmkidunya.com
- How-to-perform-Umrah guides: Human Appeal, Amaliah, Wego

---

**Yaad rakhein:** Abhi sirf **PHASE 1** hai. Done Checklist tick kar ke summary dein aur agle hukm ka intezar karein.
