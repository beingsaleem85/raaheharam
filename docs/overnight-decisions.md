# Marvelous Travel Services — Overnight Decisions Log

This document records architectural, technical, and editorial decisions made during the autonomous overnight run.

---

### Decision 001: Automated Testing Suite Structure (`tools/`)
- **Date:** 2026-10-24 02:56
- **Context:** An end-to-end regression and verification mechanism was needed outside `public_html` that can be run repeatedly after every phase without manual intervention.
- **Decision:** Built 4 modular components:
  1. `tools/route-test.php`: Tests all 42 HTTP endpoints (200, 403 blocks, 404 handler) with zero external dependencies via PHP cURL.
  2. `tools/content-audit.php`: Enforces 15 services, 14 guides, SEO completeness, word counts, and generates `docs/content-audit.md`.
  3. `tools/browser-test.js`: Puppeteer headless Chrome test capturing full-page screenshots at 390px and 1280px, auditing console errors, 0px horizontal scroll overflow, and UI interactions (drawer, accordion).
  4. `tools/run-checks.ps1`: Single-command runner executing PHP syntax check (`php -l`), content audit, route tests, and browser tests.
- **Result:** 100% automated verification passing across all suites.

### Decision 002: App Download Button Disabled State
- **Date:** 2026-10-24 02:55
- **Context:** App store URLs are placeholders (`""`). Linking to `#` or fake store IDs violates the truth and clarity guidelines.
- **Decision:** Rendered `<span class="btn btn-app-download disabled-pill" aria-disabled="true">Coming soon</span>` whenever the download URL is empty or `#`, styling it with `pointer-events: none` and muted contrast.
- **Result:** Legible, honest placeholder that prevents broken clicks.
