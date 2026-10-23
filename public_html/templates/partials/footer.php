<?php
/**
 * Marvelous Travel Services — Global Footer Partial (Phase 2 UI)
 */
$siteName = $settings['site_name'] ?? 'Marvelous Travel Services';
$footerLogo = !empty($settings['logo_footer']) ? $settings['logo_footer'] : ($settings['logo_header'] ?? '/assets/img/logo.svg');
$assetsVersion = $settings['assets_version'] ?? ($settings['logo_version'] ?? '1.0.0');
$footerLinks = $settings['footer_links'] ?? [];
$phone = $settings['phone'] ?? '';
$email = $settings['email'] ?? '';
$address = $settings['address'] ?? '';
$workingHours = $settings['working_hours'] ?? '';
$whatsappNumber = $settings['whatsapp_number'] ?? '';
$socialLinks = $settings['social_links'] ?? [];

// App Download block settings
$appDownloadEnabled = !empty($settings['app_download_enabled']);
$appDownloadTitle = $settings['app_download_title'] ?? 'Download our app';
$appDownloadUrl = $settings['app_download_url'] ?? '#';
$appQrImage = $settings['app_qr_image'] ?? '/assets/img/app-qr-placeholder.svg';
$appPlayStoreUrl = $settings['app_play_store_url'] ?? '';
$appAppStoreUrl = $settings['app_app_store_url'] ?? '';

// Social SVG helper
$socialIcons = [
    'facebook' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>',
    'instagram' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>',
    'youtube' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>',
    'tiktok' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.24 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>'
];
?>
<footer class="site-footer" role="contentinfo">
  <div class="container">
    <div class="footer-grid">
      <!-- Col 1: Brand & Bio -->
      <div>
        <a href="/" class="footer-brand-link">
          <img 
            src="<?= htmlspecialchars($footerLogo, ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars($assetsVersion, ENT_QUOTES, 'UTF-8') ?>" 
            alt="<?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>" 
            class="footer-brand-logo"
          >
        </a>
        <p class="footer-brand-desc">
          <?= htmlspecialchars($settings['tagline'] ?? 'Your Trusted Umrah & Travel Partner Across Pakistan', ENT_QUOTES, 'UTF-8') ?>
        </p>

        <!-- Social Links (Inline SVG Icons, hidden if URL empty) -->
        <div class="footer-social-links">
          <?php foreach ($socialLinks as $platform => $url): 
            $cleanUrl = trim((string)$url);
            if (empty($cleanUrl) || $cleanUrl === '#') continue;
            $platformKey = strtolower(trim((string)$platform));
            $svgIcon = $socialIcons[$platformKey] ?? strtoupper(substr($platformKey, 0, 1));
          ?>
            <a href="<?= htmlspecialchars($cleanUrl, ENT_QUOTES, 'UTF-8') ?>" class="social-circle-btn" target="_blank" rel="noopener noreferrer" aria-label="<?= ucfirst(htmlspecialchars($platform, ENT_QUOTES, 'UTF-8')) ?>">
              <?= $svgIcon ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Col 2: Quick Links -->
      <div>
        <div class="footer-col-title">Quick Links</div>
        <ul class="footer-links-list">
          <?php foreach ($footerLinks as $link): ?>
            <li>
              <a href="<?= htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($link['title'], ENT_QUOTES, 'UTF-8') ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- Col 3: Popular Services -->
      <div>
        <div class="footer-col-title">Umrah Packages</div>
        <ul class="footer-links-list">
          <li><a href="/services/economy-umrah-packages">Economy Umrah Packages</a></li>
          <li><a href="/services/3-star-umrah-packages">3-Star Family Packages</a></li>
          <li><a href="/services/4-star-umrah-packages">4-Star Comfort Packages</a></li>
          <li><a href="/services/5-star-vip-umrah-packages">5-Star VIP Clock Tower</a></li>
          <li><a href="/services/ramadan-umrah-packages">Ramadan Umrah Packages</a></li>
          <li><a href="/guides/how-to-perform-umrah">How to Perform Umrah</a></li>
        </ul>
      </div>

      <!-- Col 4: App Download Block or Contact -->
      <div>
        <?php if ($appDownloadEnabled): ?>
          <div class="footer-app-block">
            <div class="footer-col-title">
              <?= htmlspecialchars($appDownloadTitle, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="footer-app-row">
              <img 
                src="<?= htmlspecialchars($appQrImage, ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars($assetsVersion, ENT_QUOTES, 'UTF-8') ?>" 
                alt="App Download QR Code" 
                class="footer-app-qr"
                width="76"
                height="76"
              >
              <div>
                <p class="trust-note">Scan QR code or download for mobile.</p>
                <?php if (!empty($appDownloadUrl) && $appDownloadUrl !== '#'): ?>
                  <a href="<?= htmlspecialchars($appDownloadUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-app-download">
                    Download App
                  </a>
                <?php else: ?>
                  <span class="btn btn-app-download disabled-pill" aria-disabled="true">
                    Coming soon
                  </span>
                <?php endif; ?>
              </div>
            </div>
            <div class="footer-store-row">
              <?php if (!empty($appPlayStoreUrl)): ?>
                <a href="<?= htmlspecialchars($appPlayStoreUrl, ENT_QUOTES, 'UTF-8') ?>" class="footer-store-badge">Google Play</a>
              <?php endif; ?>
              <?php if (!empty($appAppStoreUrl)): ?>
                <a href="<?= htmlspecialchars($appAppStoreUrl, ENT_QUOTES, 'UTF-8') ?>" class="footer-store-badge">App Store</a>
              <?php endif; ?>
            </div>
          </div>
        <?php else: ?>
          <div class="footer-col-title">Contact &amp; Inquiries</div>
          <address class="footer-address">
            <?php if ($address): ?><strong>Address:</strong> <?= htmlspecialchars($address, ENT_QUOTES, 'UTF-8') ?><br><?php endif; ?>
            <?php if ($phone): ?><strong>Phone:</strong> <?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?><br><?php endif; ?>
            <?php if ($email): ?><strong>Email:</strong> <?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?><br><?php endif; ?>
          </address>
        <?php endif; ?>
      </div>
    </div>

    <!-- Bottom Copyright -->
    <div class="footer-bottom">
      <div>
        &copy; <?= date('Y') ?> <?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8') ?>. All rights reserved. Registered Umrah &amp; Travel Consultancy.
      </div>
      <div class="footer-legal-links">
        <a href="/privacy-policy">Privacy Policy</a>
        <a href="/terms">Terms of Service</a>
      </div>
    </div>
  </div>
</footer>

<!-- Floating WhatsApp Button -->
<?php if (!empty($whatsappNumber)): ?>
<div class="floating-whatsapp" role="complementary">
  <a 
    href="https://wa.me/<?= htmlspecialchars($whatsappNumber, ENT_QUOTES, 'UTF-8') ?>" 
    class="whatsapp-pill-btn"
    target="_blank" 
    rel="noopener noreferrer" 
    aria-label="Contact on WhatsApp"
  >
    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" class="whatsapp-svg">
      <path d="M16 2C8.268 2 2 8.268 2 16c0 2.68.756 5.187 2.063 7.323L2.2 29.8l6.677-1.838A13.916 13.916 0 0016 30c7.732 0 14-6.268 14-14S23.732 2 16 2zm8.01 19.824c-.334.94-1.654 1.74-2.695 1.964-.712.152-1.644.275-4.782-1.025-4.01-1.66-6.6-5.748-6.8-6.015-.2-.267-1.635-2.176-1.635-4.15 0-1.975 1.036-2.946 1.403-3.347.367-.401.801-.501 1.069-.501.267 0 .534.003.768.014.247.012.579-.094.907.693.334.801 1.135 2.771 1.236 2.972.1.201.167.435.033.7-.134.267-.2.435-.4.668-.2.234-.42.521-.6.7-.2.2-.41.417-.177.818.234.401 1.042 1.72 2.237 2.784 1.54 1.371 2.837 1.796 3.238 1.996.401.2.635.167.868-.1.234-.267 1.002-1.169 1.269-1.57.267-.401.534-.334.901-.201.367.134 2.338 1.102 2.739 1.303.401.201.668.301.768.468.1.167.1 1.002-.234 1.942z" fill="#FFFFFF"/>
    </svg>
  </a>
</div>
<?php endif; ?>
