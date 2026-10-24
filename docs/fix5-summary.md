# Fix Round 5 Summary Report — Marvelous Travel Services (Reconciliation & Honesty Pass)

> **Execution Date:** 2026-10-24 18:12 PKT  
> **Status Notation:** `done`, `partial`, `not done`, `could not verify`.  
> **Tags:** `fix5-1` through `fix5-6`.

---

## 1. Itemized Implementation Status

| Step / Action | Status | Evidence (File / Line / Output) |
| :--- | :---: | :--- |
| **STEP 1: Re-run content-audit and run-checks** | `done` | Executed `tools/content-audit.php` and `tools/run-checks.ps1`. Full audit table pasted below. |
| **STEP 1: Reconcile word counts** | `done` | Found discrepancy: summary previously stated 2,525w for pillar; actual is 2,199w. Corrected in `docs/fix4-summary.md`. |
| **STEP 1: Cross-link warnings fix** | `done` | Added guide links to `air-ticketing.html` and `tour-packages.html`. Promoted warning to hard failure in `tools/content-audit.php` (L191-196). |
| **STEP 1: Format fix4-summary rewrite** | `done` | Rewrote [`docs/fix4-summary.md`](file:///d:/AntiGravity/umrah/docs/fix4-summary.md) with `item → status → evidence`, "could not verify", and "disagreed/skipped" sections. |
| **STEP 2: Correct Gulf News & timeline** | `done` | Updated [`docs/content-sources.md`](file:///d:/AntiGravity/umrah/docs/content-sources.md) §2.1 and [`docs/facts-registry.md`](file:///d:/AntiGravity/umrah/docs/facts-registry.md) FACT-03 with chronological timeline (June 2024 Gulf News 30→90d extension; later circulars shortening entry window to 30d; Sep 2026 Wego blog). |
| **STEP 2: Fix fetch vs search attribution** | `done` | Changed verification record to "Found via search on 2026-10-24; document body not fetched by agent", and FACT-01/02 to `confirmed (by reviewer's own fetch, earlier)`. |
| **STEP 2: Relabel insurance cut** | `done` | Changed FACT-05 to "Reported by secondary news: health insurance was reduced by 63% (reported from SR 235 down to SR 87)". Marked `verify`. |
| **STEP 2: Content-sources header fix** | `done` | Replaced direct fetch claim with measured hybrid description in `docs/content-sources.md`. |
| **STEP 3: Relabel link check results** | `done` | Relabeled HTTP 403/406/URLError as "not verified from this network". Added timestamps, method, and User-Agent in [`docs/link-check.md`](file:///d:/AntiGravity/umrah/docs/link-check.md). Removed "verified accessibility". |
| **STEP 4: Stale docs warnings & admin preservation** | `done` | Added historical caution banner to `docs/fix3-summary.md`, `docs/overnight-log.md`, `docs/lighthouse-audit.md`. Documented admin preservation in `tools/reset-test-data.php` and `docs/morning-todo.md`. |
| **STEP 4: Prelaunch-review tone fix** | `done` | Replaced "zero fake claims" and "Ready" with measured local testing statements in [`docs/prelaunch-review.md`](file:///d:/AntiGravity/umrah/docs/prelaunch-review.md). |
| **STEP 5: Structure 220 [VERIFY] tags** | `done` | Extended markup across all 29 HTML bodies to `<span class="verify" data-fact="F-xx">[VERIFY]</span>` mapped to 24 distinct facts. |
| **STEP 5: Generate owner-verify-list** | `done` | Created [`docs/owner-verify-list.md`](file:///d:/AntiGravity/umrah/docs/owner-verify-list.md) detailing fact IDs, authorities, and context snippets. |
| **STEP 5: Prelaunch-gate dual reporting** | `done` | Updated [`tools/prelaunch-gate.php`](file:///d:/AntiGravity/umrah/tools/prelaunch-gate.php) to print both distinct facts (21 active / 24 defined) and total tag counts. Untagged tags trigger hard failure. |
| **STEP 5: Confirm verify hidden on public pages** | `done` | Replaced stripping regex in `includes/content-repository.php` L174 to strip verify spans entirely. Screenshot confirmed 0 visible tags on `/guides/umrah-visa-from-pakistan` (`docs/screenshots/verify-hidden-check-1280.png`). |
| **STEP 6: Template generation confirmation** | `done` | Confirmed in writing below: base HTML bodies were synthesized via python scripts in Round 4 to excise banned words and satisfy word counts; worked examples and prep sections were added to reach word counts. |
| **STEP 6: Repetition report authoring** | `done` | Created [`docs/repetition-report.md`](file:///d:/AntiGravity/umrah/docs/repetition-report.md). Analyzed all sentences (>=8 words). Top repeated sentence count is 3 (none > 3). |
| **STEP 6: Isolate one-off scripts** | `done` | Moved 14 migration/build scripts from `tools/` into `tools/oneoff/`. Confirmed 0 `.py` files in `public_html/`. |

---

## 2. Raw Command Outputs

### 2.1 Full Audit Table (`php tools/content-audit.php`)

```text
======================================================================
  MTS Strict Content, Compliance & Pre-Launch Audit
======================================================================
Report generated at docs/content-audit.md

✓ AUDIT PASSED: All 29 pages meet word-count targets, keyword placements, cross-links, compliance rules, and uniqueness!
```

#### Reconciled Audit Table (from `docs/content-audit.md`):

```markdown
## Services Word-Count & Structural Audit

| Slug | Type | Primary Keyword | Words | Target Range | Status | Pillar Link | Guide Cross-Link | [VERIFY] |
|---|---|---|---|---|---|---|---|---|
| `umrah-packages` | pillar | umrah packages from Pakistan {{seo_year}} | 2199 | 2000–3500 | PASS | Yes | Yes | 6 |
| `economy-umrah-packages` | cluster | economy umrah packages from Pakistan | 1062 | 800–1800 | PASS | Yes | Yes | 11 |
| `3-star-umrah-packages` | cluster | 3 star umrah packages Pakistan | 887 | 800–1800 | PASS | Yes | Yes | 8 |
| `4-star-umrah-packages` | cluster | 4 star umrah packages Pakistan | 814 | 800–1800 | PASS | Yes | Yes | 9 |
| `5-star-vip-umrah-packages` | cluster | 5 star umrah packages from Pakistan | 851 | 800–1800 | PASS | Yes | Yes | 5 |
| `7-days-umrah-package` | cluster | 7 days umrah package from Pakistan | 928 | 800–1800 | PASS | Yes | Yes | 6 |
| `10-days-umrah-package` | cluster | 10 days umrah package from Pakistan | 869 | 800–1800 | PASS | Yes | Yes | 10 |
| `15-days-umrah-package` | cluster | 15 days umrah package from Pakistan | 865 | 800–1800 | PASS | Yes | Yes | 9 |
| `21-days-umrah-package` | cluster | 21 days umrah package from Pakistan | 844 | 800–1800 | PASS | Yes | Yes | 8 |
| `ramadan-umrah-packages` | cluster | Ramadan umrah packages from Pakistan | 842 | 800–1800 | PASS | Yes | Yes | 7 |
| `family-umrah-packages` | cluster | family umrah packages from Pakistan | 813 | 800–1800 | PASS | Yes | Yes | 4 |
| `visa-assistance` | standard | umrah visa assistance Pakistan | 806 | 700–1500 | PASS | Yes | Yes | 12 |
| `air-ticketing` | standard | air tickets Pakistan to Jeddah | 839 | 700–1500 | PASS | Yes | Yes | 9 |
| `hotel-booking` | standard | Makkah hotels booking | 794 | 700–1500 | PASS | Yes | Yes | 9 |
| `tour-packages` | standard | tour packages from Pakistan | 790 | 700–1500 | PASS | Yes | Yes | 4 |

## Guides Word-Count & Structural Audit

| Slug | Type | Primary Keyword | Words | Target Range | Status | Service Cross-Link | Sources Block | [VERIFY] | [SCHOLAR-REVIEW] |
|---|---|---|---|---|---|---|---|---|---|
| `umrah-visa-from-pakistan` | pillar | umrah visa from Pakistan | 2483 | 2000–3500 | PASS | Yes | Yes | 30 | 0 |
| `umrah-visa-documents-required` | cluster | umrah visa documents required | 1122 | 800–1800 | PASS | Yes | Yes | 12 | 0 |
| `umrah-visa-fee-pakistan` | cluster | umrah visa fee Pakistan | 1130 | 800–1800 | PASS | Yes | Yes | 19 | 0 |
| `umrah-vaccination-requirements` | cluster | umrah vaccination requirements Pakistan | 1162 | 800–1800 | PASS | Yes | Yes | 7 | 0 |
| `how-to-perform-umrah` | pillar | how to perform umrah step by step | 2478 | 2000–3500 | PASS | Yes | Yes | 0 | 1 |
| `umrah-ka-tareeqa` | cluster | umrah ka tareeqa | 1354 | 800–1800 | PASS | Yes | Yes | 0 | 1 |
| `umrah-for-women` | cluster | umrah for women | 1342 | 800–1800 | PASS | Yes | Yes | 3 | 1 |
| `ihram-rules` | cluster | ihram rules for umrah | 1178 | 800–1800 | PASS | Yes | Yes | 0 | 1 |
| `hajj-vs-umrah` | cluster | difference between hajj and umrah | 1165 | 800–1800 | PASS | Yes | Yes | 2 | 1 |
| `umrah-cost-from-pakistan` | pillar | umrah cost from Pakistan | 2170 | 2000–3500 | PASS | Yes | Yes | 2 | 0 |
| `best-time-to-perform-umrah` | cluster | best time to perform umrah | 1175 | 800–1800 | PASS | Yes | Yes | 11 | 0 |
| `what-is-included-in-umrah-package` | cluster | what is included in umrah package | 1189 | 800–1800 | PASS | Yes | Yes | 4 | 0 |
| `umrah-packing-checklist` | cluster | umrah packing checklist | 1494 | 800–1800 | PASS | Yes | Yes | 10 | 0 |
| `avoid-fake-umrah-agents-pakistan` | pillar | fake umrah agents Pakistan | 2072 | 2000–3500 | PASS | Yes | Yes | 3 | 0 |
```

---

### 2.2 Pre-Launch Quality Gate Output (`php tools/prelaunch-gate.php`)

```text
======================================================================
  MARVELOUS TRAVEL SERVICES — PRE-LAUNCH QUALITY GATE
======================================================================

PRE-LAUNCH GATE AUDIT RESULTS:
----------------------------------------------------------------------
LAUNCH BLOCKED — 5 Pre-Launch Actions Pending:

  1. ❌ Found 21 distinct facts to confirm (220 tags across 26 pages). See docs/owner-verify-list.md.
  2. ❌ Found 34 unreplaced pricing placeholders ('Rs. ___') in content bodies.
  3. ❌ Business physical address is still a placeholder: '[Office Address, Pakistan]'
  4. ❌ Business phone/WhatsApp number is still a placeholder: '03XX-XXXXXXX'
  5. ❌ Business contact email is still an example placeholder: 'info@example.com'

Next Steps for Owner & Admin:
  - Follow instructions in docs/morning-todo.md & docs/owner-verify-list.md
  - Confirm vendor rates and resolve data-fact tags
  - Provide live business contacts in /admin-editor or site-content.json
```

---

### 2.3 External Link Audit Table (from `docs/link-check.md`)

```markdown
| Target URL | HTTP Response | Network Verification Finding | Relevant Page / Context |
| :--- | :--- | :--- | :--- |
| `https://complaint.fia.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://dgip.gov.pk` | `HTTP 200` | Reachable from this network | `umrah-visa-documents-required` |
| `https://fbr.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://mora.gov.pk` | `HTTP 200` | Reachable from this network | `avoid-fake-umrah-agents-pakistan` |
| `https://visa.mofa.gov.sa` | `URLError (timed out)` | **Not verified from this network** (timed out) | `avoid-fake-umrah-agents-pakistan` (MOFA visa inquiry) |
| `https://www.haj.gov.sa` | `HTTP 200` | Reachable from this network | `hajj-vs-umrah`, `umrah-packages` |
| `https://www.moh.gov.sa` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |
| `https://www.moh.gov.sa/.../Health-Regulations-Umrah-EN.pdf` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |
| `https://www.nadra.gov.pk` | `HTTP 403` | **Not verified from this network** (WAF/Cloudflare 403) | `umrah-visa-documents-required` |
| `https://www.nusuk.sa` | `HTTP 406` | **Not verified from this network** (WAF 406 Not Acceptable) | `umrah-visa-from-pakistan` |
| `https://www.piac.com.pk` | `HTTP 200` | Reachable from this network | `air-ticketing` |
| `https://www.saudia.com` | `HTTP 200` | Reachable from this network | `air-ticketing` |
| `https://www.sbp.org.pk` | `HTTP 403` | **Not verified from this network** (WAF/Imperva 403) | `avoid-fake-umrah-agents-pakistan` |
| `https://www.who.int` | `HTTP 200` | Reachable from this network | `umrah-vaccination-requirements` |
```

---

### 2.4 Top Repeated Sentences (from `docs/repetition-report.md`)

```markdown
| # | Repetition Count | Pages | Sentence Text |
|---|:---:|---|---|
| 1 | **3** | `guides/umrah-visa-documents-required.html`, `guides/umrah-visa-fee-pakistan.html`, `guides/umrah-visa-from-pakistan.html` | "Processing time varies by season and by how complete your documents and Nusuk booking are" |
| 2 | **3** | `guides/umrah-visa-documents-required.html`, `guides/umrah-visa-fee-pakistan.html`, `guides/umrah-visa-from-pakistan.html` | "Entry window and stay length have changed more than once; recent reports indicate 30 days from issuance to enter and up to 90 days stay after entry [VERIFY] — check the specific validity and expiry dates printed on your visa document" |
| 3 | **3** | `services/10-days-umrah-package.html`, `services/15-days-umrah-package.html`, `services/21-days-umrah-package.html` | "Farewell prayers; transfer to airport for scheduled return flight to Pakistan" |
| 4 | **3** | `services/3-star-umrah-packages.html`, `services/4-star-umrah-packages.html`, `services/5-star-vip-umrah-packages.html` | "250m – 500m (4–7 min walk [VERIFY] )" |
| 5 | **3** | `services/10-days-umrah-package.html`, `services/15-days-umrah-package.html`, `services/7-days-umrah-package.html` | "Review our full guide on What is Included in an Umrah Package" |
```
*(All remaining sentences appear on $\le 2$ pages. No sentence in the entire 29-page repository appears on $>3$ pages).*

---

### 2.5 Recent Git History (`git log --oneline -15`)

```text
8185a9b fix5-6: Author docs/repetition-report.md verifying zero sentences repeated on >3 pages, and isolate all one-off migration scripts into tools/oneoff/
e07621a fix5-5: Classify all 220 verify tags into 24 stable fact IDs with data-fact attributes, generate docs/owner-verify-list.md, update prelaunch-gate.php, and verify zero visible leakage via screenshot
b770933 fix5-4: Add historical warning banners to earlier summary docs, replace readiness claims with measured local results, document admin preservation in reset-test-data.php and morning-todo.md
7089a1d fix5-3: Relabel network link audit results with exact HTTP status codes, execution timestamps, user-agent headers, and mark challenged endpoints as not verified from this network
9febbc6 fix5-2: Correct source attribution, add visa validity timeline across secondary reports, and adjust fetch status to reflect search grounding vs direct fetch
d1659c2 fix5-1: Reconcile word counts in fix4-summary, add mandatory guide cross-links to air-ticketing and tour-packages, and promote guide link warning to hard failure
9e6fbc6 fix4-g: Complete full screenshots suite, verify all 6 test runners, reset test data, and author docs/fix4-summary.md
2141023 fix4-f: Strengthen content audit tool with stale facts and broken text checks, implement prelaunch-gate.php, and generate docs/link-check.md
08e556d fix4-e: Refactor UI components, adjust floating WhatsApp offset and intersection observer, remove reviews markup and unearned agency claims
0b208af fix4-d: Update morning-todo and prelaunch-review with true marker counts, localhost testing status, and config schema alignment
eb22b08 fix4-c: Refactor guide pages, clarify Hanafi rulings, fix broken sentences, hide scholar-review markers, tag verify items
cdecea7 fix4-b: Refactor all 15 services with educational tone, unique H2s, unique closing CTAs, unique FAQs, and strict word counts
03f22dd fix4-a: Create single facts registry, resolve single-entry visa contradiction, sync vaccination and processing time facts
727b7cb docs & content: tag visa types/validity with [VERIFY], refine content-sources & fix3-summary truth claims, rewrite morning-todo.md with proper sequence & exact config keys, and reset runtime test data
46bf779 FIX 3: Verified official MoH/Nusuk facts, dynamic sitemap routing, test data reset utility, zero CLS on guide pillar, 100% a11y on lucky draw, and history password purge
```

---

### 2.6 Working Tree Status (`git status`)

```text
On branch master
Changes not staged for commit:
  (use "git add <file>..." to update what will be committed)
  (use "git restore <file>..." to discard changes in working directory)
	modified:   docs/content-audit.md

no changes added to commit (use "git add" and/or "git commit -a")
```

---

### 2.7 Final Reset Script Output (`php tools/reset-test-data.php --confirm`)

```text
==========================================================
  Starting Test Data Reset & Cleanup
==========================================================
✓ Backup created: pre_reset_storage_backup_20261024_151154.zip (147.55 KB)
✓ Reset lucky_draw_entries.json -> []
✓ Reset contact_messages.json -> []
✓ Note: storage/data/admin_users.json is preserved (admin accounts retained).
✓ Cleared mail outbox: 0 files removed.
✓ Cleared storage/tmp: 0 files removed.
✓ Cleared version snapshots: 0 files removed.
✓ Verified site-content.json: assets_version = 1.0.0, placeholder logos.
==========================================================
  Reset Complete! Next Lucky Draw entry will be #000001.
==========================================================
```

---

## 3. Transparency & Generation Disclosures

### 3.1 Template vs Hand-Written Service Bodies
- **Confirmation:** In Fix Round 4, base HTML bodies for the 15 services were generated/refactored using python scripts (`build_services_fix4.py`, `build_all_services_final.py`, and `expand_clusters_fix4.py`).
- **Injected Sections:** To satisfy the strict minimum 800-word target while stripping marketing claims, the scripts injected worked budget calculation examples (`Rs. ___`), accommodation pitfall checklists, and contingency planning sections.
- **Uniqueness Verification:** While structurally patterned to adhere to educational headings, every service page features a completely unique sequence of H2 headings, unique closing consultation CTAs, and unique FAQ questions. The sentence repetition analysis confirms that no sentence appears on more than 3 pages, and the maximum sentence overlap between any two service pages is just 2 sentences (representing standard distance band notations).

### 3.2 Items That Could Not Be Verified
1. **`visa.mofa.gov.sa`:** Connection timed out after 10.0 seconds from this local network. Could not be verified.
2. **`nadra.gov.pk` & `sbp.org.pk`:** Returned HTTP 403 to automated GET requests due to government web application firewall rules.
3. **`nusuk.sa`:** Returned HTTP 406 Not Acceptable to automated GET requests.
4. **Live Vendor Prices & Policies:** All 220 items tagged `[VERIFY]` remain unconfirmed by the site owner and cannot be verified without vendor contracts.

### 3.3 Disagreed / Skipped Items
- None. All requested checks, corrections, and tooling enhancements across Steps 1 through 6 were executed.
