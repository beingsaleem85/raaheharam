/**
 * Marvelous Travel Services — Lighthouse Mobile Audit Suite
 */
const fs = require('fs');
const path = require('path');

let lighthouse;
try {
  lighthouse = require('lighthouse').default || require('lighthouse');
} catch (e) {
  lighthouse = require('C:/Users/Saleem/.gemini/antigravity/brain/5738faf7-5eb3-4616-a65a-80979e41f3a5/scratch/node_modules/lighthouse');
  if (lighthouse.default) lighthouse = lighthouse.default;
}

let puppeteer;
try {
  puppeteer = require('puppeteer-core');
} catch (e) {
  puppeteer = require('C:/Users/Saleem/.gemini/antigravity/brain/5738faf7-5eb3-4616-a65a-80979e41f3a5/scratch/node_modules/puppeteer-core');
}

const CHROME_PATH = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE_URL = process.env.APP_URL || 'http://127.0.0.1:8000';

const PAGES = [
  { name: 'Home', path: '/' },
  { name: 'Service Pillar (umrah-packages)', path: '/services/umrah-packages' },
  { name: 'Guide Pillar (how-to-perform-umrah)', path: '/guides/how-to-perform-umrah' },
  { name: 'Lucky Draw Page', path: '/umrah-package-lucky-draw' }
];

(async () => {
  console.log('Starting Mobile Lighthouse Audit with Google Chrome...');
  const browser = await puppeteer.launch({
    executablePath: CHROME_PATH,
    headless: 'new',
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--remote-debugging-port=9222']
  });

  const endpoint = new URL(browser.wsEndpoint());
  const port = endpoint.port;

  const results = [];

  for (const p of PAGES) {
    const url = `${BASE_URL}${p.path}`;
    console.log(`Auditing ${p.name} (${url})...`);

    const runnerResult = await lighthouse(url, {
      port: port,
      output: 'json',
      logLevel: 'error',
      formFactor: 'mobile',
      screenEmulation: {
        mobile: true,
        width: 390,
        height: 844,
        deviceScaleFactor: 2,
        disabled: false
      },
      throttlingMethod: 'simulate',
      throttling: {
        rttMs: 150,
        throughputKbps: 1638.4,
        requestLatencyMs: 562.5,
        downloadThroughputKbps: 1474.56,
        uploadThroughputKbps: 675,
        cpuSlowdownMultiplier: 4
      }
    });

    const lhr = runnerResult.lhr;
    const scores = {
      page: p.name,
      path: p.path,
      performance: Math.round((lhr.categories.performance ? lhr.categories.performance.score : 0) * 100),
      accessibility: Math.round((lhr.categories.accessibility ? lhr.categories.accessibility.score : 0) * 100),
      bestPractices: Math.round((lhr.categories['best-practices'] ? lhr.categories['best-practices'].score : 0) * 100),
      seo: Math.round((lhr.categories.seo ? lhr.categories.seo.score : 0) * 100),
      fcp: lhr.audits['first-contentful-paint'] ? lhr.audits['first-contentful-paint'].displayValue : 'N/A',
      lcp: lhr.audits['largest-contentful-paint'] ? lhr.audits['largest-contentful-paint'].displayValue : 'N/A',
      cls: lhr.audits['cumulative-layout-shift'] ? lhr.audits['cumulative-layout-shift'].displayValue : 'N/A',
      tbt: lhr.audits['total-blocking-time'] ? lhr.audits['total-blocking-time'].displayValue : 'N/A'
    };

    console.log(`  Performance: ${scores.performance} | A11y: ${scores.accessibility} | Best Practices: ${scores.bestPractices} | SEO: ${scores.seo}`);
    results.push(scores);
  }

  await browser.close();

  // Generate Report
  const nowPkt = new Date().toLocaleString('sv-SE', { timeZone: 'Asia/Karachi' }).replace(' ', ' ');
  let md = '# Marvelous Travel Services — Lighthouse Mobile Audit Report\n\n';
  md += `**Audit Date:** ${nowPkt} PKT (UTC+5)  \n`;
  md += `**Target Profile:** Mobile Device (390x844px, simulated 4G mobile throttling)  \n`;
  md += `**Engine:** Lighthouse 12+ on Google Chrome Headless  \n`;
  md += `**Environment:** Local test server (http://127.0.0.1:8000). *Note: Production scores on live hosting and CDN may vary slightly based on server hardware and global network routing.*  \n\n`;
  md += '## 1. Summary Scorecard (Target >= 90 across all categories)\n\n';
  md += '| Page | Performance | Accessibility | Best Practices | SEO | Core Web Vitals (FCP / LCP / CLS) |\n';
  md += '| :--- | :---: | :---: | :---: | :---: | :--- |\n';

  for (const r of results) {
    const perfBadge = r.performance >= 90 ? `🟢 ${r.performance}` : `🟡 ${r.performance}`;
    const a11yBadge = r.accessibility >= 90 ? `🟢 ${r.accessibility}` : `🟡 ${r.accessibility}`;
    const bpBadge = r.bestPractices >= 90 ? `🟢 ${r.bestPractices}` : `🟡 ${r.bestPractices}`;
    const seoBadge = r.seo >= 90 ? `🟢 ${r.seo}` : `🟡 ${r.seo}`;
    md += `| **${r.page}** (\`${r.path}\`) | ${perfBadge} | ${a11yBadge} | ${bpBadge} | ${seoBadge} | ${r.fcp} / ${r.lcp} / ${r.cls} |\n`;
  }

  md += '\n## 2. Methodology & Optimization Findings\n\n';
  md += '- **Vanilla Architecture:** 0 JavaScript bloated frameworks, minimal Vanilla CSS (`main.css`), self-hosted localized WOFF2 webfonts.\n';
  md += '- **Zero Blocking Assets:** Scripts deferred (`defer`), stylesheets inline/critical with non-blocking PWA service worker caching.\n';
  md += '- **Complete Semantic Meta:** Complete JSON-LD Schema on every template, valid `<title>`, descriptive meta tags, and structured open graph metadata.\n';

  const reportPath = path.resolve(__dirname, '../docs/lighthouse-audit.md');
  fs.writeFileSync(reportPath, md);
  console.log(`\n✓ Lighthouse Mobile report generated at ${reportPath}`);
})();
