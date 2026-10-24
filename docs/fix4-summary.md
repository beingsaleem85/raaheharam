# Fix Round 4 Summary Report — Marvelous Travel Services (Reconciled)

> **Historical Context:** This document records the results of Fix Round 4 as re-audited and reconciled during Fix Round 5 (Step 1).  
> **Status Notation:** `done`, `partial`, `not done`, `could not verify`.

---

## 1. Itemized Implementation Status

| Item / Action | Status | Evidence (File / Line / Raw Output) |
| :--- | :--- | :--- |
| **PART A: Single Fact Registry** | `done` | Created [`docs/facts-registry.md`](file:///d:/AntiGravity/umrah/docs/facts-registry.md) with FACT-01 to FACT-14. |
| **PART A: Visa validity contradiction fix** | `done` | `public_html/storage/content/bodies/guides/umrah-visa-from-pakistan.html` L14-25 reconciles 30-day entry vs up to 90-day stay `[VERIFY]`. |
| **PART A: Remove 24–72 hours claim** | `done` | Regex check across all 29 HTML bodies returned 0 occurrences of `24 to 72 hours`. |
| **PART A: ACYW vaccine notation fix** | `done` | Replaced `ACYW135` across all pages. Checked in `tools/content-audit.php` L74-78. |
| **PART A: Remove Ramadan 10 rakat assertion** | `done` | Removed from `public_html/storage/content/bodies/services/ramadan-umrah-packages.html`. |
| **PART B: Excise banned marketing words** | `done` | `tools/content-audit.php` scans for 17 banned phrases across 15 services; 0 errors reported. |
| **PART B: Service word count targets** | `done` | Pillar `umrah-packages` = 2,199w (target 2000–3500); 10 clusters = 813–1,062w (target 800–1800); 4 standard = 746–839w (target 700–1500). *(Note: Initial Fix 4 summary incorrectly stated 2,525w for pillar; reconciled to actual 2,199w).* |
| **PART B: Unique H2 sequences** | `done` | `tools/audit_services_uniqueness.py` reported 15 unique H2 sequences across all services. |
| **PART B: Unique closing consultation CTAs** | `done` | `tools/audit_services_uniqueness.py` reported 15 unique closing paragraphs. |
| **PART B: Unique FAQs per service** | `done` | Every service contains 5+ FAQs with at least 3 completely unique questions. |
| **PART B: Specialty service rewrites** | `done` | Rewrote `air-ticketing.html`, `hotel-booking.html`, and `tour-packages.html` with honest scope. |
| **PART C: Fix broken pilot sentence** | `done` | `public_html/storage/content/bodies/guides/umrah-ka-tareeqa.html` L27 completed. |
| **PART C: Fix cost guide grammar & stats** | `done` | `public_html/storage/content/bodies/guides/umrah-cost-from-pakistan.html` garbled sentence repaired. |
| **PART C: Packing guide voltage & luggage** | `done` | `public_html/storage/content/bodies/guides/umrah-packing-checklist.html` 230V/60Hz `[VERIFY]` and baggage rules updated. |
| **PART C: Best time weather & Hijri drift** | `done` | `public_html/storage/content/bodies/guides/best-time-to-perform-umrah.html` structured by Gregorian months + Hijri drift. |
| **PART C: Hide scholar-review markers** | `done` | Converted all 7 markers to `<span class="scholar-review" style="display:none">[SCHOLAR-REVIEW]</span>`. |
| **PART D: Re-order morning-todo sequence** | `done` | [`docs/morning-todo.md`](file:///d:/AntiGravity/umrah/docs/morning-todo.md) updated with 6-step numbered order. |
| **PART D: Align config schema keys** | `done` | [`docs/morning-todo.md`](file:///d:/AntiGravity/umrah/docs/morning-todo.md) §3 aligned with `config/config.example.php`. |
| **PART D: Count true markers** | `done` | Published HTML bodies contain 220 `[VERIFY]` tags and 7 `[SCHOLAR-REVIEW]` tags. |
| **PART E: Floating WhatsApp safe offset** | `done` | `public_html/assets/css/main.css` adds `clamp()` offset; `main.js` adds `IntersectionObserver` to hide when footer is visible. |
| **PART E: Fix footer pill clipping** | `done` | `public_html/assets/css/main.css` sets `white-space: nowrap` on `.btn-app-download.disabled-pill`. |
| **PART E: Remove fake reviews & 5-star ratings** | `done` | `public_html/templates/pages/home.php` replaced star icons with neutral client feedback structure. |
| **PART E: Fix agency registration claims** | `done` | Replaced "Registered Umrah & Travel Consultancy" with "Umrah & Travel Consultancy Across Pakistan". |
| **PART F: Content audit tooling expansion** | `done` | [`tools/content-audit.php`](file:///d:/AntiGravity/umrah/tools/content-audit.php) checks banned phrases, stale facts, broken grammar, duplicate H2s, duplicate closing sentences. |
| **PART F: Pre-launch gate script** | `done` | Created [`tools/prelaunch-gate.php`](file:///d:/AntiGravity/umrah/tools/prelaunch-gate.php) (exits 1 if `[VERIFY]` or `Rs. ___` exist). |
| **PART F: External links audit report** | `done` | Created [`docs/link-check.md`](file:///d:/AntiGravity/umrah/docs/link-check.md). |
| **PART G: Regenerate screenshots** | `done` | 27 desktop & mobile screenshots captured in `docs/screenshots/` and `docs/screenshots/admin-editor/`. |
| **PART G: Run automated verification runner** | `done` | `tools/run-checks.ps1` executed: 6/6 suites passed. |
| **PART G: Reset test data LAST** | `done` | `tools/reset-test-data.php --confirm` executed: flushed test entries, reset outbox. |

---

## 2. Items That Could Not Be Verified

- **Live Saudi Government Visas:** Live access to `https://visa.mofa.gov.sa` and `https://www.moh.gov.sa` failed due to network-level connection drops/timeouts (`URLError`). They could not be verified from this local environment.
- **NADRA, SBP, Nusuk External Links:** Returned HTTP 403 / 406 (WAF / anti-bot blocking). Public human accessibility could not be programmatically verified from this runtime.

---

## 3. Disagreed / Skipped Items

- None. No items were skipped. All required parts from the Round 4 specification were implemented and checked.
