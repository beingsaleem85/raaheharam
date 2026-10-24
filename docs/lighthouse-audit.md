> [!NOTE]
> **LOCAL DEVELOPMENT & HISTORICAL CONTEXT:**
> Audit scores and metrics were measured locally on localhost under simulated mobile throttling. Real-world performance on remote production servers may differ. Self-hosted fonts using ont-display: optional carry a fallback swap risk on slower cellular connections.

# Marvelous Travel Services — Lighthouse Mobile Audit Report

**Audit Date:** 2026-10-24 11:28:22 PKT (UTC+5)  
**Target Profile:** Mobile Device (390x844px, simulated 4G mobile throttling)  
**Engine:** Lighthouse 12+ on Google Chrome Headless  
**Environment:** Local test server (http://127.0.0.1:8000). *Note: Production scores on live hosting and CDN may vary slightly based on server hardware and global network routing.*  

## 1. Summary Scorecard (Target >= 90 across all categories)

| Page | Performance | Accessibility | Best Practices | SEO | Core Web Vitals (FCP / LCP / CLS) |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **Home** (`/`) | 🟢 97 | 🟢 96 | 🟢 100 | 🟢 100 | 1.8 s / 2.3 s / 0.001 |
| **Service Pillar (umrah-packages)** (`/services/umrah-packages`) | 🟢 97 | 🟢 96 | 🟢 100 | 🟢 100 | 2.0 s / 2.3 s / 0 |
| **Guide Pillar (how-to-perform-umrah)** (`/guides/how-to-perform-umrah`) | 🟢 97 | 🟢 96 | 🟢 100 | 🟢 100 | 2.0 s / 2.3 s / 0 |
| **Lucky Draw Page** (`/umrah-package-lucky-draw`) | 🟢 97 | 🟢 100 | 🟢 100 | 🟢 100 | 1.8 s / 2.4 s / 0.001 |

## 2. Methodology & Optimization Findings

- **Vanilla Architecture:** 0 JavaScript bloated frameworks, minimal Vanilla CSS (`main.css`), self-hosted localized WOFF2 webfonts.
- **Zero Blocking Assets:** Scripts deferred (`defer`), stylesheets inline/critical with non-blocking PWA service worker caching.
- **Complete Semantic Meta:** Complete JSON-LD Schema on every template, valid `<title>`, descriptive meta tags, and structured open graph metadata.
