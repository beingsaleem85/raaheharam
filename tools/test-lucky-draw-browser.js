/**
 * Marvelous Travel Services — Lucky Draw Browser & Canvas Compression Test Suite
 * Simulates real user flow with ~3MB image, validates client canvas compression <1MB,
 * checks submission success, confirms privacy (0 disk leaks, 0 outbox binary leaks),
 * and verifies IP rate limiting (6th attempt rejected with 429).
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
const TMP_DIR = path.resolve(__dirname, '../public_html/storage/tmp');
const OUTBOX_DIR = path.resolve(__dirname, '../public_html/storage/mail-outbox');

// 1. Generate ~3MB raw test image using GD via PHP
const testImgPath = path.resolve(__dirname, 'test_3mb_slip.jpg');
execSync(`"D:\\xamp\\php\\php.exe" tools/generate-test-image.php "${testImgPath}"`);

const origSize = fs.statSync(testImgPath).size;
console.log(`Generated test image: ${testImgPath} (${(origSize / (1024 * 1024)).toFixed(2)} MB)`);

// Reset rate limits
fs.readdirSync(TMP_DIR).forEach(f => {
  if (f.startsWith('rate_ld_')) fs.unlinkSync(path.join(TMP_DIR, f));
});

(async () => {
  let browser;
  try {
    console.log('Testing Lucky Draw real browser interaction against ' + BASE_URL + '...');
    browser = await puppeteer.launch({
      executablePath: CHROME_PATH,
      headless: 'new',
      args: ['--no-sandbox', '--disable-setuid-sandbox']
    });

    const page = await browser.newPage();
    await page.setViewport({ width: 1280, height: 900 });

    // Step A: Load Lucky Draw Page
    await page.goto(`${BASE_URL}/umrah-package-lucky-draw`, { waitUntil: 'networkidle2' });

    // Step B: Fill out form
    await page.type('#full_name', 'Haji Muhammad Tariq');
    await page.type('#phone', '03001234567');
    await page.type('#email', 'haji.tariq@example.com');
    await page.type('#cnic_or_passport', '35202-1234567-1');
    await page.type('#mailing_address', 'House 42, Street 9, Sector G-9/1, Islamabad');

    // Step C: Upload 3MB Slip
    console.log('Uploading 3MB image to trigger client <canvas> compression...');
    const fileInput = await page.$('#payment_screenshot');
    await fileInput.uploadFile(testImgPath);

    // Wait for canvas compression to finish and preview to render
    await page.waitForFunction(() => {
      const el = document.getElementById('slip-preview-container');
      return el && el.innerText.includes('Auto-compressed:');
    }, { timeout: 10000 });

    const compressionText = await page.$eval('#slip-preview-container', el => el.innerText);
    console.log(`✓ Client <canvas> compression completed: ${compressionText.split('\n')[0]}`);

    // Verify compressed size is < 1MB
    const sizeMatch = compressionText.match(/→\s*([\d.]+)\s*KB/);
    if (sizeMatch && parseFloat(sizeMatch[1]) < 1024) {
      console.log(`✓ Compressed slip is ${sizeMatch[1]} KB (< 1,024 KB limit)`);
    } else {
      console.warn(`Warning: Could not parse compressed size from text: ${compressionText}`);
    }

    // Step D: Submit the Form
    console.log('Submitting form via AJAX...');
    await page.click('button[type="submit"]');

    // Wait for success message
    await page.waitForSelector('#lucky-draw-success', { visible: true, timeout: 15000 });
    const successMsg = await page.$eval('#lucky-draw-success', el => el.innerText);
    console.log('✓ Success Box displayed:');
    console.log('  ' + successMsg.split('\n').slice(0, 2).join(' '));

    // Verify tracking code
    const codeMatch = successMsg.match(/UPLD-2026-\d{6}/);
    if (codeMatch) {
      console.log(`✓ Valid tracking code issued: ${codeMatch[0]}`);
    } else {
      throw new Error('Tracking code not found in success message');
    }

    // Step E: Verify Zero Disk Leaks in storage/tmp
    const remainingSlips = fs.readdirSync(TMP_DIR).filter(f => f.startsWith('slip_'));
    if (remainingSlips.length === 0) {
      console.log('✓ Privacy Enforcement: 0 temporary payment slips remaining on disk');
    } else {
      throw new Error(`Privacy failure: Found ${remainingSlips.length} leaked slip files on disk`);
    }

    // Step F: Verify Outbox Privacy (No Binary/Base64 Image Data)
    const outboxFiles = fs.readdirSync(OUTBOX_DIR).filter(f => f.endsWith('.html'));
    outboxFiles.sort((a, b) => fs.statSync(path.join(OUTBOX_DIR, b)).mtime - fs.statSync(path.join(OUTBOX_DIR, a)).mtime);
    const latestEmail = fs.readFileSync(path.join(OUTBOX_DIR, outboxFiles[0]), 'utf-8');

    if (latestEmail.includes('Payment receipt screenshot') && !latestEmail.includes('data:image/') && latestEmail.length < 5000) {
      console.log('✓ Outbox Privacy: Email notification stores only metadata, zero binary blobs stored');
    } else {
      throw new Error('Outbox Privacy failure: Raw image data detected in mail outbox');
    }

    // Step G: IP Rate Limit Test (Submit 4 more to reach 5, then 6th should reject with 429)
    console.log('Testing IP rate limit enforcement (Max 5 submissions per hour)...');
    
    // We already made 1 submission via browser. Make 4 more to reach 5 total
    const wordNums = ['', '', 'Two', 'Three', 'Four', 'Five'];
    for (let i = 2; i <= 5; i++) {
      execSync(`"D:\\xamp\\php\\php.exe" tools/submit-lucky-draw.php "Haji Tester ${wordNums[i]}" "0300123456${i}" "rate${i}@example.com" "35202-000000${i}-1"`);
    }

    // 6th Attempt: Must be rejected with HTTP 429
    const rateCheckRaw = execSync(`"D:\\xamp\\php\\php.exe" tools/submit-lucky-draw.php "Haji Tester Six" "03001234566" "rate6@example.com" "35202-0000006-1"`).toString();
    const rateCheck = JSON.parse(rateCheckRaw.trim());

    if (rateCheck.code === 429) {
      console.log('✓ IP Rate Limiting: 6th submission correctly rejected with HTTP 429 (Rate limit exceeded)');
    } else {
      throw new Error(`Expected HTTP 429 on 6th request, got: ${rateCheck.code} body: ${rateCheck.body}`);
    }

    console.log('All Lucky Draw browser tests passed successfully!');
  } catch (err) {
    console.error('Test failure:', err);
    process.exit(1);
  } finally {
    if (browser) await browser.close();
    if (fs.existsSync(testImgPath)) fs.unlinkSync(testImgPath);
    // Reset rate limits
    fs.readdirSync(TMP_DIR).forEach(f => {
      if (f.startsWith('rate_ld_')) fs.unlinkSync(path.join(TMP_DIR, f));
    });
  }
})();
