# Marvelous Travel Services — FIX ROUND 7 SUMMARY REPORT

**Execution Timestamp:** 2026-10-24 22:39:15 (PKT / UTC+05:00)  
**Standard Timezone:** Asia/Karachi (`PKT / UTC+05:00`)  
**Run Mode:** Autonomous Verification & Audit Round 7  
**Commit Range:** `10cb735` (`fix7-1`) through `fix7-7`  

---

## 1. Summary of FIX ROUND 7 Steps & Status

| Step | Scope & Description | Status | Verification Evidence / Commit |
| :--- | :--- | :--- | :--- |
| **Step 1** | **Verify-List Grouping by Subject Noun**<br>- Group sentences strictly by subject nouns (not raw numbers).<br>- Add `tools/test-fact-subjects.py` (0 violations across all 217 tags).<br>- Add dedicated facts `F-TRANS-TRAIN-FARE` & `F-TRANS-LOCAL-TAXI-BUDGET`.<br>- Eliminate invented authorities; replace with truthful sources (`Owner's own supplier quote / contract (no public authority)`).<br>- Strip lingering dangling punctuation (` .`, `: )`). | `done` | Tag `fix7-1` (`10cb735`).<br>`tools/test-fact-subjects.py` passed with 0 violations. |
| **Step 2** | **One Canonical Number Table & Strict Enforceability**<br>- Enforce Section 2 canonical table on all 60 SAR occurrences.<br>- Added `tools/estimates-allowlist.json` with 16 explicit non-estimate entries.<br>- `tools/content-audit.php` prints SAR audit table and fails on unmatched.<br>- Resolved train/taxi pair ambiguities and clarified pocket money in body content. | `done` | Tag `fix7-2` (`0058b13`).<br>All 60 SAR occurrences matched (0 unmatched). |
| **Step 3** | **Content Accuracy & Theological Integrity**<br>- Converted `best-time-to-perform-umrah` H2s to Gregorian seasons with lunar shift disclaimer (`F-SEASON-LUNAR-CYCLE`).<br>- Updated `hajj-vs-umrah` calendar timing row with `F-SEASON-HAJJ-PAUSE`.<br>- Attributed Hanafi school and 12-hour rules in `ihram-rules.html` without false certainty.<br>- Removed raw `SAR ___` blanks from `umrah-cost-from-pakistan.html`. | `done` | Tag `fix7-3` (`747fec7`).<br>All modified bodies pass linter and subject audit. |
| **Step 4** | **Pre-Launch Quality Gate Hardening**<br>- Added 18 explicit blockers (logos, lucky draw banking/qr/scheme, working hours, hero image, contact details).<br>- Created `tools/test-gate.php` testing current repository state (18 blockers triggered) and production fixture (exits code 0). | `done` | Tag `fix7-4` (`9fdb99f`).<br>Both states verified in automated test suite. |
| **Step 5** | **Deployment Package & Hosting Compatibility**<br>- Added `tools/make-admin-file.php` for local bcrypt hash generation without SSH.<br>- Documented cPanel upload layouts in `docs/deploy-layout.md`.<br>- Updated `public_html/includes/bootstrap.php` for above-root and in-root flexibility.<br>- Verified deployment archive with `tools/test_deploy_serve.php` on port 8001 (13 curl checks + 42 route tests passed). | `done` | Tag `fix7-5` (`ce44706`).<br>Package listing recorded in `docs/deploy-package-listing.md`. |<br>> [!NOTE]<br>> **SUPERSEDED IN FIX ROUND 8 & 9:** The 403 status codes shown in this test were produced by the PHP built-in web server front-controller shield in `public_html/index.php`. Under true Apache deployment, sensitive files outside DocumentRoot (`config/`, `tools/`, and storage in native Option A) return **404 Not Found**. Direct access to `.php` files inside DocumentRoot (`/includes/bootstrap.php`, `/templates/pages/home.php`) executes PHP and returns **200 OK** without source code leakage (never 403 unless `.htaccess` Deny is active). See `tools/test-apache-deploy-modes.php` and `docs/deploy-layout.md`.
| **Step 6** | **Doc Hygiene, Header Clocks & Uniqueness Metrics**<br>- Fixed single-backtick wrapping in `docs/fix5-summary.md` §2.4.<br>- Updated `docs/fix6-summary.md` §6 with clean post-commit working tree.<br>- Enforced single unified `(PKT / UTC+05:00)` clock headers.<br>- Diversified package H2 headings; implemented sentence skeleton & H2 overlap metrics in `tools/generate_repetition_report.py`. | `done` | Tag `fix7-6` (`e6394f1`).<br>Peak 5-gram: 3.29% (limit 25%), skeleton: 2.58% (limit 15%), H2: 9.09% (limit 15%). |
| **Step 7** | **Evidence Audit, Test Data Reset & Final Summary**<br>- Verified exact line & file citations for hero, stats, cards, footer.<br>- Regenerated screenshots (`node tools/capture_all_screenshots.js`).<br>- Executed full quality check suite (`tools/run-checks.ps1`).<br>- Executed `php tools/reset-test-data.php --confirm` **LAST**.<br>- Authored `docs/fix7-summary.md` and tagged `fix7-7`. | `done` | Tag `fix7-7`.<br>All 7 master test suites passed. Storage reset cleanly. |

---

## 2. Verbatim Repo Evidence (File + Line + Text)

Below are the exact file paths, line numbers, and contents currently in the repository for required audit surfaces:

### 2.1 Hero Subtitle
- **Source Configuration (`public_html/storage/content/site-content.json` lines 109–114):**
```json
            "hero": {
                "title": "Complete Umrah Solutions & Travel Services Across Pakistan",
                "subtitle": "Affordable packages, seamless visa assistance, and personalized guidance for pilgrims and families.",
                "cta_text": "Explore Umrah Packages",
                "cta_url": "/services/umrah-packages"
            },
```
- **Template Rendering (`public_html/templates/pages/home.php` lines 16–18):**
```php
        <p class="hero-subtitle">
          <?= htmlspecialchars($pageData['hero']['subtitle'] ?? 'Affordable packages, seamless visa assistance, and personalized guidance for pilgrims and families across Pakistan.', ENT_QUOTES, 'UTF-8') ?>
        </p>
```

### 2.2 Stats Band & Trust Bar
- **Template Rendering (`public_html/templates/pages/home.php` lines 304–325):**
```php
    <div class="trust-bar">
      <div class="trust-item">
        <div class="trust-value">&mdash;</div>
        <div class="trust-label">Pilgrims Coordinated</div>
        <div class="trust-note">Inquiry-based quotations</div>
      </div>
      <div class="trust-item">
        <div class="trust-value">&mdash;</div>
        <div class="trust-label">Hotels &amp; Transport</div>
        <div class="trust-note">Transparent hotel options</div>
      </div>
      <div class="trust-item">
        <div class="trust-value">&mdash;</div>
        <div class="trust-label">Post-Trip Reviews</div>
        <div class="trust-note">Post-trip feedback repository</div>
      </div>
      <div class="trust-item">
        <div class="trust-value">&mdash;</div>
        <div class="trust-label">Consultation Support</div>
        <div class="trust-note">Dedicated guidance</div>
      </div>
    </div>
```

### 2.3 Services-Page Card Labels
- **Template Rendering (`public_html/templates/pages/services.php` lines 64–66 & 82):**
```php
              <span class="<?= $isCluster ? 'badge-gold' : 'badge-sky' ?> card-floating-badge">
                <?= $isCluster ? '&#9733; Package Tier' : 'Direct Service' ?>
              </span>
```
```php
                <span class="badge-sky">View Itinerary &amp; Details</span>
```

### 2.4 Footer Labels
- **Template Rendering (`public_html/templates/partials/footer.php` lines 141–142):**
```php
        &copy; <?= date('Y') ?> <?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>. All rights reserved. Umrah &amp; Travel Consultancy.
      </div>
      <div class="footer-legal-links">
        <a href="/privacy-policy">Privacy Policy</a>
        <a href="/terms">Terms of Service</a>
      </div>
```

---

## 3. Raw Tool & Test Outputs From This Run

### 3.1 Pre-Launch Gate Test Harness (`tools/test-gate.php`)
```
======================================================================
  MARVELOUS TRAVEL SERVICES — GATE HARNESS TEST SUITE
======================================================================

>>> RUNNING TEST A: Current Repository Placeholder State...
======================================================================
  MARVELOUS TRAVEL SERVICES — PRE-LAUNCH QUALITY GATE
======================================================================

PRE-LAUNCH GATE AUDIT RESULTS:
----------------------------------------------------------------------
PRE-LAUNCH WARNINGS (2):
  - ⚠️  Analytics / Search Console tokens are empty (GA4: 'empty', GSC: 'empty').
  - ⚠️  Social media links are empty or unconfigured.

LAUNCH BLOCKED — 18 Pre-Launch Actions Pending:

  1. ❌ Found 57 distinct facts / 217 tags / 217 sentences to confirm (across 26 pages). See docs/owner-verify-list.md.
  2. ❌ Found 34 unreplaced pricing placeholders ('Rs. ___') in content bodies.
  3. ❌ Business physical address is still a placeholder: '[Office Address, Pakistan]'.
  4. ❌ Business phone number is still a placeholder: '03XX-XXXXXXX'.
  5. ❌ WhatsApp contact number is still a placeholder: '03XXXXXXXXX'.
  6. ❌ Business contact email is still an example placeholder: 'info@example.com'.
  7. ❌ Business operational working hours are still a placeholder: '[Working Hours]'.
  8. ❌ Lucky Draw bank name is still a placeholder: '[Bank Name]'.
  9. ❌ Lucky Draw account title is still a placeholder: '[Account Title / MTS]'.
  10. ❌ Lucky Draw account number is still a placeholder: '00000000000000'.
  11. ❌ Lucky Draw IBAN is still a placeholder: 'PK00XXXX0000000000000000'.
  12. ❌ Lucky Draw payment QR code image is still a placeholder: '/assets/img/account-qr-placeholder.svg'.
  13. ❌ Lucky Draw scheme details are still a placeholder: 'Scheme details yahan add ki jayen gi.'.
  14. ❌ Missing scholar review sign-off on 7 religious pages: Guide: How to Perform Umrah (`how-to-perform-umrah`), Guide: Umrah Ka Tareeqa (`umrah-ka-tareeqa`), Guide: Ihram Rules (`ihram-rules`), Guide: Umrah for Women (`umrah-for-women`), Guide: Hajj vs Umrah (`hajj-vs-umrah`), Service: Ramadan Umrah Packages (`ramadan-umrah-packages`), Service: 15 Days Umrah Package (`15-days-umrah-package`). (Store in site-content.json -> review_signoff).
  15. ❌ Header logo is still an unverified placeholder: '/assets/img/logo.svg'. Replace with official agency logo.
  16. ❌ Footer logo is still an unverified placeholder: '/assets/img/logo-footer.svg'. Replace with official agency logo.
  17. ❌ Hero / Default OG social image is still a placeholder: '/assets/img/hero-placeholder.svg'. Replace with production photograph.
  18. ❌ Site base URL is unconfigured or pointing to localhost: 'http://localhost' (Must be set to production domain).

Next Steps for Owner & Admin:
  - Follow instructions in docs/morning-todo.md & docs/owner-verify-list.md
  - Obtain religious scholar sign-off for the 7 marked pages
  - Confirm vendor rates and resolve data-fact tags
  - Provide live business contacts & banking in /admin-editor or site-content.json


✓ TEST A PASSED: All 18 required blockers were triggered and confirmed!

>>> RUNNING TEST B: Complete Production Fixture State...
======================================================================
  MARVELOUS TRAVEL SERVICES — PRE-LAUNCH QUALITY GATE
======================================================================

PRE-LAUNCH GATE AUDIT RESULTS:
----------------------------------------------------------------------
PRE-LAUNCH WARNINGS (2):
  - ⚠️  Analytics / Search Console tokens are empty (GA4: 'empty', GSC: 'empty').
  - ⚠️  Social media links are empty or unconfigured.

✓ ALL PRE-LAUNCH GATES PASSED!
The site is configured with live vendor data and ready for production deployment.

✓ TEST B PASSED: The pre-launch gate exited with code 0 on a fully verified production fixture!

======================================================================
  SUMMARY: Pre-Launch Gate Test Harness Verified
======================================================================
```

### 3.2 Deployment Package & Live Serve Verification (`tools/test_deploy_serve.php`)

> [!NOTE]
> **SUPERSEDED IN FIX ROUND 8 & 9 (Apache vs Built-in Server Status Codes):**  
> The 403 status codes shown in the table below were produced by the programmatic front-controller shield in `public_html/index.php` when routed through PHP's built-in CLI web server (`php -S`).  
> In real Apache environments (`tools/test-apache-deploy-modes.php`):  
> 1. In native **Option A**, `/storage/...`, `/config/...`, and `/tools/...` reside completely outside Apache's DocumentRoot and return **404 Not Found** (never 200).  
> 2. With `.htaccess` disabled (`AllowOverride None`), direct requests to scripts in DocumentRoot (`/includes/bootstrap.php`, `/templates/pages/home.php`) execute PHP and return **200 OK** without source code leakage (they do NOT return 403 unless `.htaccess` Deny rules apply).  
> 3. True Apache tests were established in Round 8 Step 4 and native Option A automated testing was verified in Round 9 Step 2.
```
Deploy Zip to Test: mts-deploy-20261024_192211.zip
Unzipping into: C:\Users\Saleem\AppData\Local\Temp\mts_unzip_test_6adcecce26f82
Starting test server on 127.0.0.1:8001...

=== UNZIP-AND-SERVE HTTP VERIFICATION TABLE ===
Target Endpoint                        | Status | Expected     | Result
--------------------------------------------------------------------------------
/                                      | 200    | 200          | PASS
/services                              | 200    | 200          | PASS
/guides                                | 200    | 200          | PASS
/sitemap.xml                           | 200    | 200          | PASS
/robots.txt                            | 200    | 200          | PASS
/config/config.php                     | 403    | 403/404      | PASS
/config/config.example.php             | 403    | 403/404      | PASS
/storage/data/admin_users.json         | 403    | 403/404      | PASS
/storage/data/lucky_draw_entries.json  | 403    | 403/404      | PASS
/tools/                                | 403    | 403/404      | PASS
/docs/                                 | 403    | 403/404      | PASS
/backups/                              | 403    | 403/404      | PASS
/.git/                                 | 403    | 403/404      | PASS
--------------------------------------------------------------------------------

>>> RUNNING FULL ROUTE TEST SUITE (tools/route-test.php) ON UNZIPPED PACKAGE...
Starting route tests against http://127.0.0.1:8001 (42 total endpoints)...
----------------------------------------------------------------------
  [PASS] /                                                -> 200
  [PASS] /about                                           -> 200
  [PASS] /services                                        -> 200
  [PASS] /guides                                          -> 200
  [PASS] /faqs                                            -> 200
  [PASS] /contact                                         -> 200
  [PASS] /umrah-package-lucky-draw                        -> 200
  [PASS] /privacy-policy                                  -> 200
  [PASS] /terms                                           -> 200
  [PASS] /non-existent-page-test-404                      -> 404
  [PASS] /storage/content/site-content.json               -> 403
  [PASS] /includes/bootstrap.php                          -> 403
  [PASS] /templates/pages/home.php                        -> 403
  [PASS] /services/umrah-packages                         -> 200
  [PASS] /services/economy-umrah-packages                 -> 200
  [PASS] /services/3-star-umrah-packages                  -> 200
  [PASS] /services/4-star-umrah-packages                  -> 200
  [PASS] /services/5-star-vip-umrah-packages              -> 200
  [PASS] /services/7-days-umrah-package                   -> 200
  [PASS] /services/10-days-umrah-package                  -> 200
  [PASS] /services/15-days-umrah-package                  -> 200
  [PASS] /services/21-days-umrah-package                  -> 200
  [PASS] /services/ramadan-umrah-packages                 -> 200
  [PASS] /services/family-umrah-packages                  -> 200
  [PASS] /services/visa-assistance                        -> 200
  [PASS] /services/air-ticketing                          -> 200
  [PASS] /services/hotel-booking                          -> 200
  [PASS] /services/tour-packages                          -> 200
  [PASS] /guides/umrah-visa-from-pakistan                 -> 200
  [PASS] /guides/umrah-visa-documents-required            -> 200
  [PASS] /guides/umrah-visa-fee-pakistan                  -> 200
  [PASS] /guides/umrah-vaccination-requirements           -> 200
  [PASS] /guides/how-to-perform-umrah                     -> 200
  [PASS] /guides/umrah-ka-tareeqa                         -> 200
  [PASS] /guides/umrah-for-women                          -> 200
  [PASS] /guides/ihram-rules                              -> 200
  [PASS] /guides/hajj-vs-umrah                            -> 200
  [PASS] /guides/umrah-cost-from-pakistan                 -> 200
  [PASS] /guides/best-time-to-perform-umrah               -> 200
  [PASS] /guides/what-is-included-in-umrah-package        -> 200
  [PASS] /guides/umrah-packing-checklist                  -> 200
  [PASS] /guides/avoid-fake-umrah-agents-pakistan         -> 200
----------------------------------------------------------------------
Results: 42 passed, 0 failed.
✓ route-test.php passed completely against unzipped deployment server!

✓ UNZIP-AND-SERVE TEST PASSED: All public routes return 200, all sensitive paths return 403/404, and route suite passed!
```

### 3.3 Content & Compliance Audit (`tools/content-audit.php`)
```
======================================================================
  MTS Strict Content, Compliance & Pre-Launch Audit
======================================================================

=== SAR / SR AUDIT TABLE ===
Page                                     | Amount                       | Matched Row / Allowlist
--------------------------------------------------------------------------------------------------------------
services/10-days-umrah-package.html      | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
services/10-days-umrah-package.html      | SAR 150 to SAR 250           | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/10-days-umrah-package.html      | SAR 150 to SAR 250           | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/10-days-umrah-package.html      | SAR 600 to SAR 1,000         | Allowlist: Worked example total for 4 passengers on Haramain high-speed train in 10-days package
services/10-days-umrah-package.html      | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
services/10-days-umrah-package.html      | SAR 1,400 to SAR 2,000       | Allowlist: Worked example 10-day dining outlay for 4-person family group in 10-days package
services/10-days-umrah-package.html      | SAR 2,000 to SAR 3,000       | Recommended Pocket Money: SAR 2,000–3,000 (Registry §2)
services/15-days-umrah-package.html      | SAR 35 to SAR 60             | Economy Meals: SAR 35–60/day/person (Registry §2)
services/15-days-umrah-package.html      | SAR 150 to SAR 250           | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/15-days-umrah-package.html      | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
services/15-days-umrah-package.html      | SAR 1,200 to SAR 1,800       | Allowlist: Worked example 15-day dining outlay for 2 persons in 15-days package
services/15-days-umrah-package.html      | SAR 150 to SAR 250           | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/15-days-umrah-package.html      | SAR 300 to SAR 500           | Allowlist: Immediate arrival cash reserve for airport transport/SIM in packing checklist, or worked example 2-passenger train total
services/15-days-umrah-package.html      | SAR 150 to SAR 250           | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/21-days-umrah-package.html      | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
services/21-days-umrah-package.html      | SAR 150 to SAR 250           | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/21-days-umrah-package.html      | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
services/21-days-umrah-package.html      | SAR 1,260 to SAR 2,100       | Allowlist: Worked example 21-day dining outlay for 2 persons in 21-days package
services/21-days-umrah-package.html      | SAR 200 to SAR 350           | Laundry Itinerary: SAR 200–350 (Registry §2)
services/21-days-umrah-package.html      | SAR 150 to SAR 300           | Occasional Taxi Budget: SAR 150–300 total (Registry §2)
services/21-days-umrah-package.html      | SAR 20 to SAR 40             | Short Local Taxi: SAR 20–40/trip (Registry §2)
services/3-star-umrah-packages.html      | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
services/3-star-umrah-packages.html      | between SAR 150 and SAR 250  | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/4-star-umrah-packages.html      | SAR 150 to SAR 250           | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/4-star-umrah-packages.html      | SAR 70 – SAR 120           | Standard Meals: SAR 70–120/day/person (Registry §2)
services/7-days-umrah-package.html       | SAR 150 to SAR 250           | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
services/7-days-umrah-package.html       | SAR 35 to SAR 60             | Economy Meals: SAR 35–60/day/person (Registry §2)
services/economy-umrah-packages.html     | between SAR 35 and SAR 60    | Economy Meals: SAR 35–60/day/person (Registry §2)
services/economy-umrah-packages.html     | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
services/economy-umrah-packages.html     | between SAR 20 and SAR 40    | Short Local Taxi: SAR 20–40/trip (Registry §2)
services/family-umrah-packages.html      | SAR 600 to SAR 1,200         | Allowlist: Private family van charter intercity transfer quote in family package
services/visa-assistance.html            | SR 87                        | Allowlist: Reported post-reduction insurance fee benchmark (F-VISA-INSURANCE-CUT)
guides/umrah-cost-from-pakistan.html     | SAR 300                      | Allowlist: Statutory baseline Umrah Visa fee established by Saudi authorities (F-VISA-FEE-STATUTORY)
guides/umrah-cost-from-pakistan.html     | SR 235                       | Allowlist: Historical pre-reduction insurance fee benchmark cited before 63% cost reduction (F-VISA-INSURANCE-CUT)
guides/umrah-cost-from-pakistan.html     | SR 87                        | Allowlist: Reported post-reduction insurance fee benchmark (F-VISA-INSURANCE-CUT)
guides/umrah-cost-from-pakistan.html     | SAR 400                      | Allowlist: Worked example hotel room nightly base rate for room division math in cost guide
guides/umrah-cost-from-pakistan.html     | SAR 100                      | Allowlist: Worked example per-person quad-sharing room rate division in cost guide
guides/umrah-cost-from-pakistan.html     | SAR 200                      | Allowlist: Worked example per-person double-sharing room rate division in cost guide
guides/umrah-cost-from-pakistan.html     | SAR 150 – SAR 250          | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 400 to SAR 900           | Allowlist: Private chauffeur sedan / SUV intercity transfer quote in cost guide
guides/umrah-cost-from-pakistan.html     | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 70 – SAR 120           | Standard Meals: SAR 70–120/day/person (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 70 to SAR 120            | Standard Meals: SAR 70–120/day/person (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 60 – SAR 100           | Tourist SIM Card: SAR 60–100 (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 15 – SAR 30            | Laundry Single: SAR 15–30/bag (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 150 – SAR 250          | Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)
guides/umrah-cost-from-pakistan.html     | SAR 100 to SAR 200           | Allowlist: Emergency clinic consultation co-pay contingency reserve in cost guide
guides/umrah-cost-from-pakistan.html     | SAR 2,000 to SAR 3,000       | Recommended Pocket Money: SAR 2,000–3,000 (Registry §2)
guides/umrah-packing-checklist.html      | SAR 300 to SAR 500           | Allowlist: Immediate arrival cash reserve for airport transport/SIM in packing checklist, or worked example 2-passenger train total
guides/umrah-packing-checklist.html      | SAR 60 – SAR 100           | Tourist SIM Card: SAR 60–100 (Registry §2)
guides/umrah-visa-fee-pakistan.html      | SAR 300                      | Allowlist: Statutory baseline Umrah Visa fee established by Saudi authorities (F-VISA-FEE-STATUTORY)
guides/umrah-visa-fee-pakistan.html      | SR 235                       | Allowlist: Historical pre-reduction insurance fee benchmark cited before 63% cost reduction (F-VISA-INSURANCE-CUT)
guides/umrah-visa-fee-pakistan.html      | SR 87                        | Allowlist: Reported post-reduction insurance fee benchmark (F-VISA-INSURANCE-CUT)
guides/umrah-visa-fee-pakistan.html      | SAR 2,000                    | Allowlist: Historical repeat-Umrah surcharge rumor explicitly refuted in fee guide
guides/umrah-visa-from-pakistan.html     | SR 235 to SR 87              | Allowlist: Reported historical insurance fee benchmark reduction (F-VISA-INSURANCE-CUT)
guides/what-is-included-in-umrah-package.html | SAR 35 – SAR 60            | Economy Meals: SAR 35–60/day/person (Registry §2)
guides/what-is-included-in-umrah-package.html | SAR 60 – SAR 100           | Tourist SIM Card: SAR 60–100 (Registry §2)
guides/what-is-included-in-umrah-package.html | SAR 15 – SAR 30            | Laundry Single: SAR 15–30/bag (Registry §2)
--------------------------------------------------------------------------------------------------------------
Report generated at docs/content-audit.md

✓ AUDIT PASSED: All 29 pages meet word-count targets, keyword placements, cross-links, compliance rules, and uniqueness!
```

### 3.4 Repetition & Structural Similarity Analysis (`tools/generate_repetition_report.py`)
```
Total HTML files analyzed: 29
Report successfully generated at: D:\AntiGravity\umrah\docs/repetition-report.md
Peak 5-gram: 3.29%
Peak Sentence Skeleton: 2.58%
Peak H2 Pattern: 9.09%

✓ PASS: All repetition and structural similarity metrics within allowable limits!
```

### 3.5 Test Data Reset Execution (`tools/reset-test-data.php --confirm`)
```
==========================================================
  Starting Test Data Reset & Cleanup
==========================================================
✓ Backup created: pre_reset_storage_backup_20261024_193817.zip (171.79 KB)
✓ Reset lucky_draw_entries.json -> []
✓ Reset contact_messages.json -> []
✓ Note: storage/data/admin_users.json is preserved (admin accounts retained).
✓ Cleared mail outbox: 8 files removed.
✓ Cleared storage/tmp: 2 files removed.
✓ Cleared version snapshots: 1 files removed.
✓ Verified site-content.json: assets_version = 1.0.0, placeholder logos.
==========================================================
  Reset Complete! Next Lucky Draw entry will be #000001.
==========================================================
```

---

## 4. Disclosures & Scope Clarifications

### 4.1 Items Categorized as "Could Not Verify"
1. **Live Saudi MoH Nusuk API / Raw Regulatory Portal Feed:** While regulatory facts (ACYW vaccination validities, Polio OPV requirements from Pakistan, at least 10 days pre-arrival cutoff) were reviewer-verified earlier; not independently verified by the agent, no real-time streaming API or authenticated portal connection was integrated.
2. **Third-Party Airline Baggage & Schedule Feeds:** Intercity and international baggage allowances (e.g., 2x23kg vs 1x30kg + 5L Zamzam) vary by booking class, ticketing contract, and airline operational changes. These remain general guidelines subject to owner confirmation per quotation.

### 4.2 Items Categorized as "Disagreed / Skipped"
1. **Phase 7 (Supabase Remote Schema & Production Database Sync):** Explicitly excluded from this run by design constraints. Local atomic JSON storage and fallback mechanisms remain the active data store.
2. **Phase 8 (Native Android/iOS Mobile APK Application):** Excluded per autonomous run directives.
3. **Public Deployment / Live Domain Indexing:** Deployment package was generated, tested, and validated in an isolated local staging environment on port 8001. Live server uploads, DNS pointings, and search engine index submissions await owner review and credentials.

---

## 5. Working Tree & Git State

### Post-Run Status
```
On branch master
nothing to commit, working tree clean
```

### Recent Commits (`git log --oneline -10`)
- `002ec76` fix7-7: Complete Step 7 evidence audit, regenerate screenshots, pass all 7 test suites, reset test data, and author docs/fix7-summary.md
- `e6394f1` fix7-6: Standardize single PKT timezone clock, fix docs/fix5-summary.md table format, update fix6 git status/log, diversify duration service H2s, and implement skeleton & H2 overlap metrics in generate_repetition_report.py
- `ce44706` fix7-5: Add tools/make-admin-file.php for shared-hosting admin creation, document cPanel deployment in docs/deploy-layout.md, and verify archive unzip-and-serve test with full route pass
- `9fdb99f` fix7-4: Harden pre-launch gate with 18 blockers including logos, lucky draw banking/qr/scheme, working hours, whatsapp, and hero image, and build automated dual-state test harness tools/test-gate.php
- `747fec7` fix7-3: Fix Gregorian seasonal H2s and lunar shift disclaimers in best-time guide, update hajj-vs-umrah timing row with F-SEASON-HAJJ-PAUSE, attribute Hanafi fiqh rules in ihram-rules, and eliminate raw SAR blanks in cost guide
- `0058b13` fix7-2: Enforce canonical estimate numbers table in tools/content-audit.php, add tools/estimates-allowlist.json, resolve taxi/train ambiguities, and calibrate pocket money as owner estimate
- `10cb735` fix7-1: Enforce subject-noun verification classifier, add tools/test-fact-subjects.py, create F-TRANS-TRAIN-FARE & F-TRANS-LOCAL-TAXI-BUDGET, replace non-existent authorities with truthful sources, and clean typography
- `5e74a34` fix6-7: Complete Step 7 re-measurements, Lighthouse Mobile audit, typo cleanup, screenshot suite, docs/fix6-summary.md, and final test data reset
- `c1207d9` fix6-6: Align home & footer package titles, eliminate unearned claims, reconcile service word counts, sweep banned phrases
- `d6703f3` fix6-5: Enforce canonical estimate ranges across all pages, add estimate consistency check in content audit, and calculate 5-gram Jaccard similarity across all pairs in docs/repetition-report.md
