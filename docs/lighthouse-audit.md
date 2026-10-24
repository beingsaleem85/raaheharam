# Marvelous Travel Services — Lighthouse Mobile Audit Report

**Audit Date:** 2026-10-24 05:41:39 PKT  
**Target Profile:** Mobile Device (390x844px, simulated 4G mobile throttling)  
**Engine:** Lighthouse 12+ on Google Chrome Headless  

## 1. Summary Scorecard (Target >= 90 across all categories)

| Page | Performance | Accessibility | Best Practices | SEO | Core Web Vitals (FCP / LCP / CLS) |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **Home** (`/`) | 🟢 98 | 🟢 96 | 🟢 100 | 🟢 100 | 1.8 s / 2.1 s / 0.006 |
| **Service Pillar (umrah-packages)** (`/services/umrah-packages`) | 🟢 97 | 🟢 96 | 🟢 100 | 🟢 100 | 2.0 s / 2.1 s / 0 |
| **Guide Pillar (how-to-perform-umrah)** (`/guides/how-to-perform-umrah`) | 🟢 95 | 🟢 96 | 🟢 100 | 🟢 100 | 2.0 s / 2.1 s / 0.103 |
| **Lucky Draw Page** (`/umrah-package-lucky-draw`) | 🟢 97 | 🟢 93 | 🟢 100 | 🟢 100 | 1.8 s / 2.3 s / 0.002 |

## 2. Methodology & Optimization Findings

- **Vanilla Architecture:** 0 JavaScript bloated frameworks, minimal Vanilla CSS (`main.css`), self-hosted localized WOFF2 webfonts.
- **Zero Blocking Assets:** Scripts deferred (`defer`), stylesheets inline/critical with non-blocking PWA service worker caching.
- **Complete Semantic Meta:** Complete JSON-LD Schema on every template, valid `<title>`, descriptive meta tags, and structured open graph metadata.
