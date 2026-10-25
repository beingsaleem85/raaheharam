# Fix Round 9 Checkpoint Document

- **Checkpoint Time:** 2026-10-25 15:13:00 +05:00 (Asia/Karachi)
- **Current State:** Paused cleanly after Step 6 (`fix9-6` committed and tagged).
- **Working Tree:** Clean (`git status` shows nothing to commit, working tree clean).

---

## 1. Completed Steps

| Step | Description | Status | Commit | Evidence / Validation |
|---|---|---|---|---|
| **Step 1** | Zero-byte files prevention and deploy zip integrity; restore `dashboard.php` & `editor-upload.php` | `done` | `51d8333` | 220 tracked files audited; zero 0-byte entries except 6 `.gitkeep`; dynamic `STORAGE_ROOT` in scripts; deploy packager zero-byte safeguard added. |
| **Step 2** | Native Option A packaging layout outside `public_html/` & live Apache test | `done` | `41ed89c` | `tools/test-apache-deploy-modes.php` passed on Apache ports 8086 (`AllowOverride All`) and 8087 (`AllowOverride None`); DocumentRoot separation verified; `docs/deploy-layout.md` regenerated. |
| **Step 3** | Close Round 8 evidence gaps, document 322 B admin source, test default `[]` vs `--with-admin`, Apache vs built-in server status codes | `done` | `bdca485` | `admin_users.json` default `[]` verified; `--with-admin` test confirms prompt requirement, refusal on dev usernames (`admin`), and `$2y$` leak scanner passing; `docs/fix7-summary.md` §3.2 annotated. |
| **Step 4** | Hand-authored verify mapping (`docs/verify-assignments.json`), subject classification, negative self-test harness | `done` | `7b94ccc` | `test-fact-subjects.py` passed with 0 violations and 3 negative self-tests; scissors/train reclassified; Zamzam wording unified with `[VERIFY]` tags; counts synced (216 tags, 196 distinct sentences, 58 distinct facts). |
| **Step 5** | Strict SAR audit rule, remove repeat-Umrah SAR 2,000 rumor sentence, qualify guide estimates | `done` | `74e0987` | `content-audit.php` strictly requires `tagged = yes` OR `illustrative: true` on every matched SAR amount; SAR 2,000 rumor deleted; calculation examples qualified with illustrative phrasing and allowlist entries. |
| **Step 6** | Harmonize walking/shuttle distances, train transit, timing, add 7-days scholar sign-off requirement | `done` | `e8f0cbe` | Walking/shuttle distances aligned in economy and 3-star; Day 1 Jeddah arrival aligned; `[SCHOLAR-REVIEW]` marker added to 7-days; gate requirement expanded from 7 to 8 pages; verify registries regenerated and synced. |

---

## 2. Active Paused Step
- **Step 6 is COMPLETE and TAGGED (`fix9-6`, commit `e8f0cbe`).**
- No half-written or zero-byte files exist.
- All lints and harnesses (`test-fact-subjects.py`, `content-audit.php`, `test-gate.php`, `lint-render.php`) pass.

---

## 3. Remaining Steps (In Order)

1. **Step 7 (tag `fix9-7`):**
   - Verify clock sync in all tools via `tools/tool-bootstrap.php` and `Asia/Karachi` timezone.
   - Extend `tools/test-clock-sync.py` to check zip names, backup names, and audit report timestamps within 2 minutes of system clock.
   - Wire all tests into `tools/run-checks.ps1` with consistent `[n/N]` numbering.
   - Update `.gitignore` (`!tools/*.py`) and verify fresh clone in `%TEMP%\mts_clone`.
   - Commit and tag `fix9-7`.

2. **Step 8 (tag `fix9-8`):**
   - Programmatically generate `docs/morning-todo.md` §2 table from `site-content.json` with a staleness test.
   - Run `run-checks.ps1`, `prelaunch-gate.php`, `test-gate.php`.
   - Regenerate screenshots (`node tools/capture_all_screenshots.js`).
   - Run `D:\xamp\php\php.exe tools/reset-test-data.php --confirm` **LAST**.
   - Build final clean production zip and regenerate `docs/deploy-package-listing.md`.
   - Commit and tag `fix9-8`.
   - Author `docs/fix9-summary.md` post-commit containing raw command outputs, commit history, and status table.

---

## 4. Prohibited Actions During Pause
- `reset-test-data.php --confirm` has **NOT** been run.
- Final deploy zip has **NOT** been built.
- Final screenshots have **NOT** been captured.
- `docs/fix9-summary.md` has **NOT** been created.

---

## 5. Git State at Pause

```
$ git status
On branch master
nothing to commit, working tree clean

$ git log --oneline -5
e8f0cbe fix9-6: Harmonize walking/shuttle distances, train transit, timing, add 7-days scholar signoff requirement, and update verify registries
74e0987 fix9-5: Enforce strict SAR tag audit rule, remove repeat-Umrah SAR 2,000 rumor sentence, add illustrative qualifiers to guide estimates
7b94ccc fix9-4: Author verify-assignments.json mapping, add negative self-test harness with required_any and forbidden terms, update verify counts and review action, unify Zamzam wording
bdca485 fix9-3: Close Round 8 evidence gaps, document 322 B source and verification suite, add superseded Apache notes to fix7 doc
41ed89c fix9-2: Enforce native Option A packaging layout, update Apache deployment test suite, and regenerate deploy docs

$ git stash list
(empty)
```

---

## 6. Commands to Run on Resume

```powershell
python tools/test-fact-subjects.py
D:\xamp\php\php.exe tools/content-audit.php
D:\xamp\php\php.exe tools/test-gate.php
D:\xamp\php\php.exe tools/lint-render.php
```
