/**
 * Marvelous Travel Services — Admin Editor Screenshots Tool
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
const OUT_DIR = path.resolve(__dirname, '../docs/screenshots/admin-editor');

if (!fs.existsSync(OUT_DIR)) {
  fs.mkdirSync(OUT_DIR, { recursive: true });
}

// Generate ephemeral credentials using PHP helper
const genOutput = execSync(`"D:\\xamp\\php\\php.exe" tools/admin-helper.php create`).toString();
const creds = JSON.parse(genOutput.trim());

(async () => {
  let browser;
  try {
    console.log(`Starting Admin Editor Screenshot Suite using ${creds.u}...`);
    browser = await puppeteer.launch({
      executablePath: CHROME_PATH,
      headless: 'new',
      args: ['--no-sandbox', '--disable-setuid-sandbox']
    });

    const page = await browser.newPage();

    // 1. Screenshot Login Page at Desktop (1280px) and Mobile (390px)
    await page.setViewport({ width: 1280, height: 800 });
    await page.goto(`${BASE_URL}/admin-editor`, { waitUntil: 'networkidle2' });
    await page.screenshot({ path: path.join(OUT_DIR, '01-login-desktop-1280px.png'), fullPage: true });

    await page.setViewport({ width: 390, height: 844 });
    await page.screenshot({ path: path.join(OUT_DIR, '02-login-mobile-390px.png'), fullPage: true });

    // 2. Perform Login
    await page.setViewport({ width: 1280, height: 900 });
    await page.goto(`${BASE_URL}/admin-editor`, { waitUntil: 'networkidle2' });
    await page.type('#username', creds.u);
    await page.type('#password', creds.p);
    await Promise.all([
      page.waitForNavigation({ waitUntil: 'networkidle2' }),
      page.click('button[type="submit"]')
    ]);

    console.log('✓ Successfully logged in, capturing dashboard tabs...');

    // 3. Capture Core Pages Tab (Desktop & Mobile)
    await page.screenshot({ path: path.join(OUT_DIR, '03-dashboard-pages-desktop-1280px.png'), fullPage: true });

    await page.setViewport({ width: 390, height: 844 });
    await page.screenshot({ path: path.join(OUT_DIR, '04-dashboard-pages-mobile-390px.png'), fullPage: true });

    // Switch back to desktop for remaining tabs
    await page.setViewport({ width: 1280, height: 900 });

    // 4. Capture Services Tab
    await page.click('a[data-tab="services"]');
    await new Promise(r => setTimeout(r, 600));
    await page.screenshot({ path: path.join(OUT_DIR, '05-dashboard-services-1280px.png'), fullPage: true });

    // 5. Capture Guides Tab
    await page.click('a[data-tab="guides"]');
    await new Promise(r => setTimeout(r, 600));
    await page.screenshot({ path: path.join(OUT_DIR, '06-dashboard-guides-1280px.png'), fullPage: true });

    // 6. Capture 301 Redirects Tab
    await page.click('a[data-tab="redirects"]');
    await new Promise(r => setTimeout(r, 600));
    await page.screenshot({ path: path.join(OUT_DIR, '07-dashboard-redirects-1280px.png'), fullPage: true });

    // 7. Capture Lucky Draw CMS Tab
    await page.click('a[data-tab="luckydraw"]');
    await new Promise(r => setTimeout(r, 600));
    await page.screenshot({ path: path.join(OUT_DIR, '08-dashboard-luckydraw-1280px.png'), fullPage: true });

    // 8. Capture Brand & Logos Tab
    await page.click('a[data-tab="brand"]');
    await new Promise(r => setTimeout(r, 600));
    await page.screenshot({ path: path.join(OUT_DIR, '09-dashboard-brand-logos-1280px.png'), fullPage: true });

    // 9. Capture Media Manager Tab
    await page.click('a[data-tab="media"]');
    await new Promise(r => setTimeout(r, 600));
    await page.screenshot({ path: path.join(OUT_DIR, '10-dashboard-media-manager-1280px.png'), fullPage: true });

    console.log('✓ All 10 admin editor screenshots captured successfully in docs/screenshots/admin-editor/');
  } catch (err) {
    console.error('Screenshot error:', err);
    process.exit(1);
  } finally {
    if (browser) await browser.close();
    // Cleanup ephemeral user
    execSync(`"D:\\xamp\\php\\php.exe" tools/admin-helper.php delete "${creds.u}"`);
    console.log(`✓ Cleaned up ephemeral admin user ${creds.u}`);
  }
})();
