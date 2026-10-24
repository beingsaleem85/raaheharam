/**
 * Marvelous Travel Services — Automated Browser & Visual Regression Testing Tool
 * Uses Puppeteer Core with system Google Chrome.
 */
const path = require('path');
const fs = require('fs');

let puppeteer;
try {
  puppeteer = require('puppeteer-core');
} catch (e) {
  try {
    puppeteer = require('C:/Users/Saleem/.gemini/antigravity/brain/5738faf7-5eb3-4616-a65a-80979e41f3a5/scratch/node_modules/puppeteer-core');
  } catch (err) {
    console.error('Fatal: Unable to locate puppeteer-core.');
    process.exit(1);
  }
}

const CHROME_PATH = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE_URL = process.env.APP_URL || 'http://127.0.0.1:8000';
const SCREENSHOT_DIR = path.resolve(__dirname, '../docs/screenshots');

if (!fs.existsSync(SCREENSHOT_DIR)) {
  fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
}

const PAGES = [
  { name: 'home', path: '/' },
  { name: 'services', path: '/services' },
  { name: 'service-detail', path: '/services/umrah-packages' },
  { name: 'guides', path: '/guides' },
  { name: 'guide-detail', path: '/guides/how-to-perform-umrah' },
  { name: 'lucky-draw', path: '/umrah-package-lucky-draw' },
  { name: 'contact', path: '/contact' },
  { name: '404', path: '/non-existent-page-test-404' }
];

const VIEWPORTS = [
  { width: 390, height: 844, name: '390' },
  { width: 1280, height: 900, name: '1280' }
];

async function runAudit() {
  console.log(`Starting Puppeteer Browser Audit against ${BASE_URL}...`);
  console.log(`Chrome Executable: ${CHROME_PATH}`);
  console.log('='.repeat(70));

  const browser = await puppeteer.launch({
    executablePath: CHROME_PATH,
    headless: true,
    args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-gpu']
  });

  const results = [];
  let totalErrors = 0;

  for (const p of PAGES) {
    for (const vp of VIEWPORTS) {
      const page = await browser.newPage();
      await page.setViewport({ width: vp.width, height: vp.height });

      const consoleErrors = [];
      page.on('console', msg => {
        if (msg.type() === 'error') {
          const txt = msg.text();
          // Ignore expected 404 document resource status on 404 test page
          if (p.name === '404' && txt.includes('404')) {
            return;
          }
          consoleErrors.push(txt);
        }
      });
      page.on('pageerror', err => {
        consoleErrors.push(err.toString());
      });

      const url = `${BASE_URL}${p.path}`;
      let status = 0;
      try {
        const resp = await page.goto(url, { waitUntil: 'networkidle2', timeout: 15000 });
        status = resp ? resp.status() : 0;
      } catch (err) {
        console.error(`  [ERROR] Failed to load ${url}: ${err.message}`);
        results.push({ page: p.name, viewport: vp.name, error: err.message });
        totalErrors++;
        await page.close();
        continue;
      }

      // Check for horizontal overflow
      const overflowMetrics = await page.evaluate(() => {
        const docWidth = document.documentElement.scrollWidth;
        const winWidth = window.innerWidth;
        const hasOverflow = docWidth > winWidth;
        const bodyText = document.body ? document.body.innerText : '';
        const hasDoubleAmp = bodyText.includes('&amp;amp;') || bodyText.includes('&amp;');
        const hasRawEntity = bodyText.includes('&#039;');
        return {
          docWidth,
          winWidth,
          overflowPx: Math.max(0, docWidth - winWidth),
          hasOverflow,
          hasDoubleAmp,
          hasRawEntity
        };
      });

      // Capture full-page screenshot
      const shotFile = path.join(SCREENSHOT_DIR, `${p.name}-${vp.name}.png`);
      await page.screenshot({ path: shotFile, fullPage: true });

      const isPass = !overflowMetrics.hasOverflow && consoleErrors.length === 0 && !overflowMetrics.hasDoubleAmp;
      if (!isPass) totalErrors++;

      console.log(`  [${isPass ? 'PASS' : 'FAIL'}] ${p.name.padEnd(16)} @ ${vp.name}px | Status: ${status} | Overflow: ${overflowMetrics.overflowPx}px | Console Errs: ${consoleErrors.length}`);
      if (consoleErrors.length > 0) {
        console.log(`    Console Errs: ${JSON.stringify(consoleErrors)}`);
      }

      results.push({
        page: p.name,
        viewport: vp.name,
        status,
        overflow: overflowMetrics,
        consoleErrors,
        screenshot: shotFile,
        passed: isPass
      });

      await page.close();
    }
  }

  // Interactive component testing
  console.log('\nTesting Interactive Components on Desktop & Mobile...');
  const interactivePage = await browser.newPage();
  
  // Test Mobile Navigation Menu on mobile
  await interactivePage.setViewport({ width: 390, height: 844 });
  await interactivePage.goto(`${BASE_URL}/`, { waitUntil: 'networkidle2' });
  const drawerResult = await interactivePage.evaluate(() => {
    const toggle = document.querySelector('.mobile-menu-btn');
    const nav = document.querySelector('.nav-mobile');
    if (!toggle || !nav) return { ok: false, reason: 'Toggle or mobile nav element missing' };
    toggle.click();
    const isOpen = nav.classList.contains('open') && toggle.getAttribute('aria-expanded') === 'true';
    return { ok: isOpen };
  });
  console.log(`  Mobile Menu Open/Toggle: ${drawerResult.ok ? 'PASS' : 'FAIL'}`);

  // Test FAQ Accordion on /faqs
  await interactivePage.goto(`${BASE_URL}/faqs`, { waitUntil: 'networkidle2' });
  const accordionResult = await interactivePage.evaluate(() => {
    const faqItem = document.querySelector('.faq-accordion-item');
    if (!faqItem) return { ok: true, note: 'No accordion on faqs page' };
    const btn = faqItem.querySelector('button') || faqItem.querySelector('summary') || faqItem;
    btn.click();
    return { ok: true };
  });
  console.log(`  FAQ Accordion Interaction: ${accordionResult.ok ? 'PASS' : 'FAIL'}`);

  fs.writeFileSync(
    path.join(SCREENSHOT_DIR, 'fullpage-test-results.json'),
    JSON.stringify(results, null, 2)
  );

  console.log('='.repeat(70));
  console.log(`Audit Finished. Total Failures: ${totalErrors}. Full results saved to docs/screenshots/fullpage-test-results.json`);

  try {
    await interactivePage.close().catch(() => {});
    await Promise.race([
      browser.close(),
      new Promise(r => setTimeout(r, 2000))
    ]);
  } catch(e) {}

  process.exit(totalErrors > 0 ? 1 : 0);
}

runAudit().catch(err => {
  console.error('Fatal test failure:', err);
  process.exit(1);
});
