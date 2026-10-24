/**
 * Marvelous Travel Services — Complete Screenshot Capture Suite
 * Captures all public pages and admin tabs at 390px (mobile) and 1280px (desktop).
 */
const path = require('path');
const fs = require('fs');
const { execSync } = require('child_process');

let puppeteer;
try {
  puppeteer = require('puppeteer-core');
} catch (e) {
  puppeteer = require('C:/Users/Saleem/.gemini/antigravity/brain/5738faf7-5eb3-4616-a65a-80979e41f3a5/scratch/node_modules/puppeteer-core');
}

const CHROME_PATH = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const BASE_URL = process.env.APP_URL || 'http://127.0.0.1:8000';
const OUT_DIR = path.resolve(__dirname, '../docs/screenshots');

if (!fs.existsSync(OUT_DIR)) {
  fs.mkdirSync(OUT_DIR, { recursive: true });
}

// Public pages to capture
const publicPages = [
  { name: 'home', url: '/' },
  { name: 'services', url: '/services' },
  { name: 'service-detail-umrah-packages', url: '/services/umrah-packages' },
  { name: 'service-detail-economy', url: '/services/economy-umrah-packages' },
  { name: 'guides', url: '/guides' },
  { name: 'guide-detail-hajj-vs-umrah', url: '/guides/hajj-vs-umrah' },
  { name: 'lucky-draw', url: '/umrah-package-lucky-draw' },
  { name: 'contact', url: '/contact' },
  { name: '404', url: '/non-existent-test-page-404' }
];

(async () => {
  let browser;
  try {
    console.log('Launching headless Chrome for full screenshot suite...');
    browser = await puppeteer.launch({
      executablePath: CHROME_PATH,
      headless: 'new',
      args: ['--no-sandbox', '--disable-setuid-sandbox', '--font-render-hinting=none']
    });

    const page = await browser.newPage();

    // 1. Capture Public Pages at 1280px (desktop) and 390px (mobile)
    for (const p of publicPages) {
      console.log(`Capturing public page: ${p.name} (${p.url})...`);
      
      // Desktop 1280px
      await page.setViewport({ width: 1280, height: 900 });
      await page.goto(`${BASE_URL}${p.url}`, { waitUntil: 'networkidle2' });
      await page.screenshot({ path: path.join(OUT_DIR, `${p.name}-1280.png`), fullPage: true });

      // Mobile 390px
      await page.setViewport({ width: 390, height: 844 });
      await page.goto(`${BASE_URL}${p.url}`, { waitUntil: 'networkidle2' });
      await page.screenshot({ path: path.join(OUT_DIR, `${p.name}-390.png`), fullPage: true });
    }

    // 2. Capture Admin Editor Tabs
    const adminOutDir = path.join(OUT_DIR, 'admin-editor');
    if (!fs.existsSync(adminOutDir)) {
      fs.mkdirSync(adminOutDir, { recursive: true });
    }

    const genOutput = execSync(`"D:\\xamp\\php\\php.exe" tools/admin-helper.php create`).toString();
    const creds = JSON.parse(genOutput.trim());
    console.log(`Capturing Admin Editor using temporary account ${creds.u}...`);

    await page.setViewport({ width: 1280, height: 900 });
    await page.goto(`${BASE_URL}/admin-editor`, { waitUntil: 'networkidle2' });
    await page.screenshot({ path: path.join(adminOutDir, '01-login-desktop-1280px.png'), fullPage: true });

    await page.type('#username', creds.u);
    await page.type('#password', creds.p);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle2' }),
      page.click('button[type="submit"]')
    ]);

    // Dashboard Tabs
    const tabs = [
      { id: 'pages', file: '03-dashboard-pages-desktop-1280px.png' },
      { id: 'services', file: '05-dashboard-services-1280px.png' },
      { id: 'guides', file: '06-dashboard-guides-1280px.png' },
      { id: 'redirects', file: '07-dashboard-redirects-1280px.png' },
      { id: 'lucky-draw', file: '08-dashboard-lucky-draw-1280px.png' },
      { id: 'settings', file: '09-dashboard-settings-1280px.png' },
      { id: 'activity', file: '10-dashboard-activity-1280px.png' }
    ];

    for (const t of tabs) {
      const tabSelector = `a[data-tab="${t.id}"]`;
      const tabEl = await page.$(tabSelector);
      if (tabEl) {
        await page.click(tabSelector);
        await new Promise(r => setTimeout(r, 400));
        await page.screenshot({ path: path.join(adminOutDir, t.file), fullPage: true });
      }
    }

    // Clean up temporary admin
    execSync(`"D:\\xamp\\php\\php.exe" tools/admin-helper.php delete "${creds.u}"`);
    console.log('✓ All public and admin screenshots generated successfully.');

  } catch (err) {
    console.error('Screenshot suite error:', err);
    process.exit(1);
  } finally {
    if (browser) await browser.close();
  }
})();
