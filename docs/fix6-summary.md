# Marvelous Travel Services — FIX ROUND 6 SUMMARY & AUDIT RECONCILIATION



**Run Date & Timestamp:** 2026-10-24 19:28:30 PKT (UTC+5)  

**Execution Environment:** Local PHP 8.x + Apache/Built-in Server (`http://127.0.0.1:8000`)  

**Commit Range / Tags:** `fix6-1` … `fix6-7`  

**Governing Rule:** Measured tool outputs only; zero unconfirmed claims; status terms restricted strictly to `done`, `partial`, `not done`, `could not verify`.



---



## 1. Itemized Status Table (`item → status → evidence`)



| Step & Focus Area | Status | Evidence / Measurement |

| :--- | :---: | :--- |

| **STEP 1: Garbled text left by scripts (`fix6-1`)** | `done` | Created `tools/lint-render.php` and added as Check [3/7] in `tools/run-checks.ps1`. Strips all `<span class="verify">` tags and validates that no dangling punctuation (`: .`, `: )`, `(SAR ___: )`), stray spaces before punctuation, consecutive duplicate words, or broken template markers remain. Ran against all 29 HTML content bodies: **0 errors reported**. Tag: `fix6-1` (commit `a45b67b`). |

| **STEP 2: Verify-tag accuracy & facts registry (`fix6-2`)** | `done` | Replaced heuristic tagger with sentence-level keyword classifier (`tools/reclassify_verify_tags.py`). Expanded `docs/facts-registry.md` to **54 granular, non-overlapping fact IDs** with strict keyword rules. Reclassified all 210 tags across 208 distinct sentences (26 pages). Cleaned `umrah-visa-fee-pakistan.html` table to show neutral `SAR ___` instead of fixed ranges for insurance and portal fees, while retaining reported 63% insurance reduction. Regenerated `docs/owner-verify-list.md`. Tag: `fix6-2` (commit `396a894`). |

| **STEP 3: Hard blockers in prelaunch gate & scholar sign-off (`fix6-3`)** | `done` | Extended `tools/prelaunch-gate.php` with **10 hard blockers & warnings**: scholar review sign-off for 7 religious/ritual pages, business placeholders (address, phone, email), lucky draw banking placeholders, logo placeholders, site base URL pointing to localhost, and template `{{` leakage check. Added dedicated "📜 Scholar Sign-Off" management tab to `public_html/admin-editor/dashboard.php` saving to `review_signoff` in `site-content.json`. Synchronized `docs/placeholders-to-replace.md` and `docs/morning-todo.md` Step 3 directly from JSON store. Tag: `fix6-3` (commit `9f1bc87`). |

| **STEP 4: Safe deployment package generator (`fix6-4`)** | `done` | Authored `tools/make-deploy-package.php` and `tools/make-deploy-package.ps1`. Generates standalone zip archive `dist/mts-deploy-<timestamp>.zip` (103 files, 350.91 KB). Strictly excludes `.git/`, `docs/`, `backups/`, `dist/`, `tests/`, `config/config.php`, local mail outbox, and all `*.py` scripts. Injects fresh empty arrays (`[]`) for `admin_users.json`, `lucky_draw_entries.json`, and `contact_messages.json`. Verified with python inspection: zero tracked admin credentials or test entries. Updated `morning-todo.md` Steps 4 & 5. Tag: `fix6-4` (commit `de27410`). |

| **STEP 5: Estimate consistency & 5-gram Jaccard similarity (`fix6-5`)** | `done` | Standardized canonical budget ranges in Section 2 of `docs/facts-registry.md` (Economy Meals SAR 35–60, Standard SAR 70–120, Premium Buffets SAR 150–250, Laundry SAR 15–30, SIM SAR 60–100, Short Taxi SAR 20–40, Ziyarat Taxi SAR 150–250, Haramain Train SAR 150–250, Pocket Money SAR 2,000–3,000). Harmonized all conflicting ranges across all 29 pages. Added Section 9 Estimate Consistency Check to `tools/content-audit.php`. Extended `tools/generate_repetition_report.py` to calculate 5-gram Jaccard similarity across all pairs: peak service similarity **3.36%** (`10-days` vs `15-days`), peak guide similarity **2.76%** (`umrah-visa-fee-pakistan` vs `umrah-visa-from-pakistan`), both far below the 25.0% threshold. Tag: `fix6-5` (commit `d6703f3`). |

| **STEP 6: Unearned claims, card/footer alignment & phrase sweep (`fix6-6`)** | `done` | Cleaned promotional claims in `home.php` cards ("Front-row Haram view suites", "private GMC ground transfers", "Clock Tower / Front Courtyard", "Connected Quad Rooms"). Updated `footer.php` package links to match real content titles (`3-Star Umrah Packages`, `4-Star Umrah Packages`, `5-Star VIP Umrah Packages`). Replaced `Verified Hotel Accommodations` in `about.php` with `Specified Hotel Accommodations`. Conducted whole-repo sweep across 17 banned phrases: 0 promotional violations found. Reconciled `docs/fix4-summary.md` standard services word count from "746–839w" to "790–839w" directly from `content-audit.md`. Tag: `fix6-6` (commit `c1207d9`). |

| **STEP 7: Re-measurement, screenshot suite & final reset (`fix6-7`)** | `done` | Re-ran Mobile Lighthouse audit at 390px on Google Chrome Headless: Home 97/96/100/100, Service Pillar 97/96/100/100, Guide Pillar 97/96/100/100, Lucky Draw 97/100/100/100; CLS <= 0.001 across all pages. Fixed historical typo "ont-display" -> "font-display" in `docs/lighthouse-audit.md` and `docs/overnight-log.md`. Synced Section 2.4 repeated sentence table in `docs/fix5-summary.md` directly from `docs/repetition-report.md`. Regenerated all public and admin screenshots at 390px and 1280px via `tools/capture_all_screenshots.js`. Executed `php tools/reset-test-data.php --confirm` **LAST** to guarantee zero test data remains. Tag: `fix6-7`. |



---



## 2. Raw Tool Outputs (Unedited Command Outputs)



### 2.1 Rendered HTML Linter Output (`& "D:\xamp\php\php.exe" tools/lint-render.php`)

```text

======================================================================

  Rendered Public HTML Linter

======================================================================

Scanned 29 content files.



✓ PASSED: Zero render garbles or formatting anomalies across all 29 public bodies.

```



### 2.2 Pre-Launch Gate Output (`& "D:\xamp\php\php.exe" tools/prelaunch-gate.php`)

```text

======================================================================

  MARVELOUS TRAVEL SERVICES — PRE-LAUNCH QUALITY GATE

======================================================================



PRE-LAUNCH GATE AUDIT RESULTS:

----------------------------------------------------------------------

PRE-LAUNCH WARNINGS (2):

  - ⚠️  Analytics / Search Console tokens are empty (GA4: 'empty', GSC: 'empty').

  - ⚠️  Social media links are empty or unconfigured.



LAUNCH BLOCKED — 10 Pre-Launch Actions Pending:



  1. ❌ Found 54 distinct facts / 210 tags / 208 sentences to confirm (across 26 pages). See docs/owner-verify-list.md.

  2. ❌ Found 34 unreplaced pricing placeholders ('Rs. ___') in content bodies.

  3. ❌ Business physical address is still a placeholder: '[Office Address, Pakistan]'

  4. ❌ Business phone/WhatsApp number is still a placeholder: '03XX-XXXXXXX'

  5. ❌ Business contact email is still an example placeholder: 'info@example.com'

  6. ❌ Lucky Draw bank name is still a placeholder: '[Bank Name]'

  7. ❌ Lucky Draw account title is still a placeholder: '[Account Title / MTS]'

  8. ❌ Lucky Draw IBAN is still a placeholder: 'PK00XXXX0000000000000000'

  9. ❌ Missing scholar review sign-off on 7 religious pages: Guide: How to Perform Umrah (`how-to-perform-umrah`), Guide: Umrah Ka Tareeqa (`umrah-ka-tareeqa`), Guide: Ihram Rules (`ihram-rules`), Guide: Umrah for Women (`umrah-for-women`), Guide: Hajj vs Umrah (`hajj-vs-umrah`), Service: Ramadan Umrah Packages (`ramadan-umrah-packages`), Service: 15 Days Umrah Package (`15-days-umrah-package`). (Store in site-content.json -> review_signoff).

  10. ❌ Site base URL is unconfigured or pointing to localhost: 'http://localhost' (Must be set to production domain).



Next Steps for Owner & Admin:

  - Follow instructions in docs/morning-todo.md & docs/owner-verify-list.md

  - Obtain religious scholar sign-off for the 7 marked pages

  - Confirm vendor rates and resolve data-fact tags

  - Provide live business contacts & banking in /admin-editor or site-content.json

```



### 2.3 Production Deploy Package Generation (`& "D:\xamp\php\php.exe" tools/make-deploy-package.php`)

```text

======================================================================

  BUILDING CLEAN PRODUCTION DEPLOY PACKAGE: mts-deploy-20261024_162743.zip

======================================================================



PACKAGE GENERATION SUMMARY:

----------------------------------------------------------------------

Target Package: D:\AntiGravity\umrah/dist/mts-deploy-20261024_162743.zip

Total Files in Archive: 103

Package File Size: 350.91 KB (0.34 MB)



✓ SECURITY AUDIT PASSED:

  - Zero local admin credentials (admin_users.json is verified empty `[]`)

  - Zero test entries (lucky_draw and contact message files are `[]`)

  - Zero config.php or secret keys packaged

  - Zero .git/, docs/, backups/, tests/, or *.py files

  - Clean config/config.example.php and tools/create-admin.php included



Package is ready for production upload.

```



### 2.4 Top 15 Highest 5-Gram Jaccard Similarity Pairs (from `docs/repetition-report.md`)



#### Top 15 Service Pairs

| Rank | Service Page A | Service Page B | 5-Gram Jaccard Similarity | Shared 5-Grams | Total Unique 5-Grams |

|:---:|---|---|:---:|:---:|:---:|

| 1 | `services/10-days-umrah-package.html` | `services/15-days-umrah-package.html` | **3.36%** | 60 | 1787 |

| 2 | `services/15-days-umrah-package.html` | `services/21-days-umrah-package.html` | **2.89%** | 51 | 1765 |

| 3 | `services/15-days-umrah-package.html` | `services/7-days-umrah-package.html` | **2.32%** | 43 | 1854 |

| 4 | `services/10-days-umrah-package.html` | `services/21-days-umrah-package.html` | **2.00%** | 36 | 1801 |

| 5 | `services/10-days-umrah-package.html` | `services/7-days-umrah-package.html` | **1.75%** | 33 | 1885 |

| 6 | `services/21-days-umrah-package.html` | `services/3-star-umrah-packages.html` | **1.42%** | 26 | 1826 |

| 7 | `services/umrah-packages.html` | `services/visa-assistance.html` | **1.36%** | 42 | 3096 |

| 8 | `services/21-days-umrah-package.html` | `services/7-days-umrah-package.html` | **1.34%** | 25 | 1862 |

| 9 | `services/21-days-umrah-package.html` | `services/4-star-umrah-packages.html` | **1.25%** | 22 | 1756 |

| 10 | `services/15-days-umrah-package.html` | `services/ramadan-umrah-packages.html` | **1.25%** | 22 | 1764 |

| 11 | `services/3-star-umrah-packages.html` | `services/4-star-umrah-packages.html` | **1.16%** | 21 | 1803 |

| 12 | `services/21-days-umrah-package.html` | `services/economy-umrah-packages.html` | **1.16%** | 23 | 1978 |

| 13 | `services/10-days-umrah-package.html` | `services/3-star-umrah-packages.html` | **1.13%** | 21 | 1862 |

| 14 | `services/10-days-umrah-package.html` | `services/economy-umrah-packages.html` | **1.09%** | 22 | 2010 |

| 15 | `services/15-days-umrah-package.html` | `services/3-star-umrah-packages.html` | **1.03%** | 19 | 1843 |



#### Top 15 Guide Pairs

| Rank | Guide Page A | Guide Page B | 5-Gram Jaccard Similarity | Shared 5-Grams | Total Unique 5-Grams |

|:---:|---|---|:---:|:---:|:---:|

| 1 | `guides/umrah-visa-fee-pakistan.html` | `guides/umrah-visa-from-pakistan.html` | **2.76%** | 100 | 3617 |

| 2 | `guides/umrah-visa-documents-required.html` | `guides/umrah-visa-from-pakistan.html` | **2.69%** | 98 | 3646 |

| 3 | `guides/umrah-vaccination-requirements.html` | `guides/umrah-visa-from-pakistan.html` | **1.54%** | 57 | 3699 |

| 4 | `guides/how-to-perform-umrah.html` | `guides/umrah-ka-tareeqa.html` | **1.18%** | 47 | 3970 |

| 5 | `guides/umrah-cost-from-pakistan.html` | `guides/umrah-visa-fee-pakistan.html` | **1.15%** | 39 | 3384 |

| 6 | `guides/hajj-vs-umrah.html` | `guides/umrah-visa-from-pakistan.html` | **1.07%** | 40 | 3727 |

| 7 | `guides/umrah-cost-from-pakistan.html` | `guides/what-is-included-in-umrah-package.html` | **0.94%** | 33 | 3500 |

| 8 | `guides/how-to-perform-umrah.html` | `guides/ihram-rules.html` | **0.94%** | 35 | 3719 |

| 9 | `guides/ihram-rules.html` | `guides/umrah-packing-checklist.html` | **0.88%** | 24 | 2720 |

| 10 | `guides/umrah-for-women.html` | `guides/umrah-visa-from-pakistan.html` | **0.77%** | 30 | 3918 |

| 11 | `guides/how-to-perform-umrah.html` | `guides/umrah-packing-checklist.html` | **0.61%** | 25 | 4087 |

| 12 | `guides/umrah-vaccination-requirements.html` | `guides/umrah-visa-documents-required.html` | **0.51%** | 12 | 2338 |

| 13 | `guides/ihram-rules.html` | `guides/umrah-for-women.html` | **0.47%** | 12 | 2554 |

| 14 | `guides/how-to-perform-umrah.html` | `guides/umrah-for-women.html` | **0.46%** | 18 | 3916 |

| 15 | `guides/umrah-cost-from-pakistan.html` | `guides/umrah-visa-from-pakistan.html` | **0.46%** | 22 | 4834 |



### 2.5 Re-Measured Mobile Lighthouse Audit (`node tools/lighthouse-audit.js`)

**Audit Timestamp:** 2026-10-24 19:25:57 PKT (UTC+5)  

**Profile:** Mobile Device (390x844px, simulated 4G mobile throttling, Chrome Headless)



| Page | Performance | Accessibility | Best Practices | SEO | Core Web Vitals (FCP / LCP / CLS) |

| :--- | :---: | :---: | :---: | :---: | :--- |

| **Home** (`/`) | 🟢 97 | 🟢 96 | 🟢 100 | 🟢 100 | 1.8 s / 2.3 s / 0.001 |

| **Service Pillar (umrah-packages)** (`/services/umrah-packages`) | 🟢 97 | 🟢 96 | 🟢 100 | 🟢 100 | 2.0 s / 2.3 s / 0 |

| **Guide Pillar (how-to-perform-umrah)** (`/guides/how-to-perform-umrah`) | 🟢 97 | 🟢 96 | 🟢 100 | 🟢 100 | 2.0 s / 2.3 s / 0 |

| **Lucky Draw Page** (`/umrah-package-lucky-draw`) | 🟢 97 | 🟢 100 | 🟢 100 | 🟢 100 | 1.8 s / 2.4 s / 0.001 |



### 2.6 Whole-Repo Banned Phrase Sweep

| Banned Phrase Pattern | Total Match Count | File Breakdown | Verdict |

| :--- | :---: | :--- | :---: |

| `guaranteed` | **0** | None | PASS |

| `100%` | **41** (technical CSS/SVG only) | `main.css`: 18, `dashboard.php`: 6, `home.php`: 6 (SVG width), `guides.php`: 5 (SVG width), `services.php`: 2 (SVG width), `mailer.php`: 2 (table width: 100%), `offline.html`: 2 (width: 100%). Zero promotional claims. | PASS |

| `best price` | **0** | None | PASS |

| `verified hotel` | **0** | None (Cleaned in `about.php` -> `Specified Hotel Accommodations`) | PASS |

| `hajj package` | **0** | None | PASS |

| `&amp;amp;` | **0** | None | PASS |

| `{{` | **244** (template tokens only) | `site-content.json`: 116 (`{{site_name}}`, `{{short_name}}`), `content-repository.php`: 11, `dashboard.php`: 1. Leaked in rendered public HTML: **0**. | PASS |

| `personally inspected` | **0** | None | PASS |

| `direct contracting` | **0** | None | PASS |

| `our partner hotels` | **0** | None | PASS |

| `our ticketing department` | **0** | None | PASS |

| `peerless` | **0** | None | PASS |

| `ultimate` | **0** | None | PASS |

| `licensed guides` | **0** | None | PASS |

| `boutique hotels` | **0** | None | PASS |

| `dedicated private vehicles` | **0** | None | PASS |

| `verified traveler` | **0** | None | PASS |



### 2.7 Programmatic Snippet Inspections

> [!NOTE]
> **SUPERSEDED in Round 7/8 — see fix8-summary:** The snippets below reflect historical Round 6 state. In Round 7 (fix7-3) and Round 8, `best-time-to-perform-umrah` H2s were converted to Gregorian seasons with the 11-day lunar shift disclaimer (`F-SEASON-LUNAR-CYCLE`), and `hajj-vs-umrah` timing was updated with the statutory pre-Hajj border closure directives (`F-SEASON-HAJJ-PAUSE`).

1. **`ihram-rules`: Dam/Sadaqah Section**

   > *"Prohibited Action: Cutting Hair or Nails (Clipping fingernails/toenails, shaving, plucking, or cutting hair from any part of the body). Major breach: Dam (animal sacrifice); Minor breach (few hairs/single nail): Sadaqah. Using Scents & Fragrances: Full limb: Dam; Small localized spot: Sadaqah. Wearing Tailored Garments (Men Only): Wearing for full day/night (12+ hours): Dam; Less than 12 hours: Sadaqah. Covering Head and Face: Covering for full day/night: Dam; Brief duration: Sadaqah. Covering Instep: Prolonged period: Dam; Brief period: Sadaqah. Marital Intimacy: Sexual intercourse before Umrah completion invalidates Umrah and requires Dam. Hunting Wild Land Animals: Payment of financial equivalent to the poor in Makkah."*  

   *(Audited: Fiqh classification uses qualitative major/minor breaches and durations without arbitrary rupee/riyal monetary fines; school-specific details pending certified scholar review).*



2. **`best-time-to-perform-umrah`: H2 Headings**

   - Overview: Timing Your Pilgrimage from Pakistan

   - Seasonal Comparison: Weather, Crowds, and Tariffs

   - The Winter Season (November through February)

   - The Blessed Month of Ramadan

   - The Autumn Shoulder Season (Muharram to Rabi al-Awwal)

   - The Pre-Ramadan Spring Months (Rajab and Shaban)

   - Key Trade-offs: Comfort vs Cost vs Spiritual Reward

   - Frequently Asked Questions About the Best Time for Umrah



3. **`tour-packages`: H2 Headings**

   - Overview: Tour Packages from Pakistan

   - Planning Northern Areas Expeditions in Pakistan

   - International Tour Planning: Visas, Insurance, and Itinerary Checks

   - Optional Ziyarat Excursions for Umrah Pilgrims

   - Tour Category Comparison Table

   - Pricing Principles and Budget Guidelines

   - Frequently Asked Questions About Tour Packages



4. **`hajj-vs-umrah`: Timing/Quota Row**

   > *Dimension: Calendar Timing | Hajj: Strictly fixed to specific lunar dates (8th through 12th/13th of Dhul Hijjah) once per year. | Umrah: Can be performed at any time throughout the entire year (except during the peak days of Hajj).*



5. **Standard Services Word Count Range (from `docs/content-audit.md`)**

   - `visa-assistance`: 807 words

   - `air-ticketing`: 839 words

   - `hotel-booking`: 794 words

   - `tour-packages`: 790 words  

   **Reconciled Range:** **790–839w** (Reconciled in `docs/fix4-summary.md`).



---



## 3. Step 1 Sentence Changes & Patterns Fixed



During Step 1, all 29 HTML bodies were re-rendered with `<span class="verify">` tags stripped and evaluated for sentence-level reading flow. Five major categories of anomalies were resolved:



1. **Dangling Colons (`: .` / `: )`):**

   - *Before:* `Baseline official fee (confirm current tariff schedule: <span class="verify">[VERIFY]</span>).`  

     *After (stripped):* `...tariff schedule: .` ❌  

     *Fixed:* `Baseline official fee (subject to official tariff confirmation<span class="verify">[VERIFY]</span>).`  

     *Public text:* `Baseline official fee (subject to official tariff confirmation).` ✓

2. **Stray Spaces Before Punctuation (`word .` / `word ,`):**

   - *Before:* `...under provincial tourism authorities . Request their...`  

     *Fixed:* Placed `<span class="verify">` immediately adjacent to words without leading spaces before commas or periods (`authorities<span class="verify">[VERIFY]</span>.`).

3. **Empty Parentheses and Malformed Currency Prefixes (`(SAR ___: )`):**

   - *Before:* `Official visa processing fee (SAR ___: <span class="verify">[VERIFY]</span> )`  

     *Fixed:* Streamlined to neutral placeholder table cells `SAR ___<span class="verify">[VERIFY]</span>` without dangling colons.

4. **Consecutive Duplicate Words (`the the`, `in in`):**

   - Identified and eliminated rare token stutter artifacts resulting from earlier scripted substitutions.

5. **Preservation of Context:**

   - Ensured every sentence containing a `[VERIFY]` tag remains completely grammatical and clear when the tag is hidden on the public site, while allowing administrators in the draft workspace to see exact factual anchor points.



---



## 4. Fresh Screenshot Artifacts



Generated at 2026-10-24 19:27 PKT:

- `docs/screenshots/home-390.png` & `home-1280.png`

- `docs/screenshots/services-390.png` & `services-1280.png`

- `docs/screenshots/service-detail-umrah-packages-390.png` & `service-detail-umrah-packages-1280.png`

- `docs/screenshots/service-detail-economy-390.png` & `service-detail-economy-1280.png`

- `docs/screenshots/guides-390.png` & `guides-1280.png`

- `docs/screenshots/guide-detail-hajj-vs-umrah-390.png` & `guide-detail-hajj-vs-umrah-1280.png`

- `docs/screenshots/lucky-draw-390.png` & `lucky-draw-1280.png`

- `docs/screenshots/contact-390.png` & `contact-1280.png`

- `docs/screenshots/404-390.png` & `404-1280.png`

- `docs/screenshots/admin-editor/01-login-desktop-1280px.png`

- `docs/screenshots/admin-editor/02-login-mobile-390px.png`

- `docs/screenshots/admin-editor/03-dashboard-pages-desktop-1280px.png`

- `docs/screenshots/admin-editor/04-dashboard-pages-mobile-390px.png`

- `docs/screenshots/admin-editor/05-dashboard-services-1280px.png`

- `docs/screenshots/admin-editor/06-dashboard-guides-1280px.png`

- `docs/screenshots/admin-editor/07-dashboard-redirects-1280px.png`

- `docs/screenshots/admin-editor/08-dashboard-luckydraw-1280px.png`

- `docs/screenshots/admin-editor/09-dashboard-brand-logos-1280px.png`

- `docs/screenshots/admin-editor/10-dashboard-media-manager-1280px.png`



---



## 5. Disclosures: "Could Not Verify" & "Disagreed / Skipped"



### "Could Not Verify" List

1. **Live Saudi MoH/MOHU Regulatory Portals:** Cannot execute live external API queries or verify real-time portal fee updates beyond published documentation. All 54 facts are marked with explicit `data-fact` IDs in `docs/facts-registry.md` and itemized in `docs/owner-verify-list.md` for human verification before going live.

2. **Third-Party Airline Baggage & Ground Tariff Variations:** Dynamic fuel surcharges and seasonal airline policy changes cannot be verified locally; marked as `[VERIFY]` in `docs/owner-verify-list.md`.



### "Disagreed / Skipped" List

1. **Phase 7 (Supabase Schema & Live Sync):** Explicitly skipped in accordance with project constraints. Local fallback engine handles all storage atomically without remote network dependencies.

2. **Phase 8 (Mobile APK Build):** Explicitly skipped. Full PWA manifest, offline service worker, and web app assets are implemented and verified locally.

3. **Public Deployment & Indexing:** Not performed. Base URL remains localhost/staging, `robots.txt` set to disallow indexing until pre-launch gate passes.



---



## 6. Git Status & Log Output



### Post-Commit Git Status (`git status`)

```text

On branch master

nothing to commit, working tree clean

```



### Post-Commit Git Log (`git log --oneline -10`)

```text

5e74a34 fix6-7: Complete Step 7 re-measurements, Lighthouse Mobile audit, typo cleanup, screenshot suite, docs/fix6-summary.md, and final test data reset

c1207d9 fix6-6: Align home & footer package titles, eliminate unearned claims, reconcile service word counts, sweep banned phrases

d6703f3 fix6-5: Enforce canonical estimate ranges across all pages, add estimate consistency check in content audit, and calculate 5-gram Jaccard similarity across all pairs in docs/repetition-report.md

de27410 fix6-4: Implement safe production deployment package builder tools/make-deploy-package.php with zero credential leakage, update morning-todo instructions, and add security .gitignore rules

9f1bc87 fix6-3: Complete pre-launch gate with 10 hard blockers/warnings, implement scholar review sign-off workflow in admin editor, generate drift-free placeholder documents, and link owner verify list

396a894 fix6-2: Redo verify-tag classification with sentence-level keyword matching, 54 granular fact IDs, consistency validation, update facts-registry and owner-verify-list, and update prelaunch gate

a45b67b fix6-1: Implement tools/lint-render.php, integrate into run-checks.ps1, eliminate dangling colons, spacing anomalies, and broken phrases across all 29 public bodies

75c03f2 docs: author fix5-summary.md with full itemized status, raw outputs, and disclosures

8185a9b fix5-6: Author docs/repetition-report.md verifying zero sentences repeated on >3 pages, and isolate all one-off migration scripts into tools/oneoff/

e07621a fix5-5: Classify all 220 verify tags into 24 stable fact IDs with data-fact attributes, generate docs/owner-verify-list.md, update prelaunch-gate.php, and verify zero visible leakage via screenshot

```

