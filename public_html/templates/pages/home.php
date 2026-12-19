<?php
/**
 * Marvelous Travel Services — Home Page Template (Phase 2 UI)
 * Layout inspired by UI.jpg: Hero, Floating Filter, Categories, Curated Packages, Trust Bar, Testimonials, Promo Box
 */
require TEMPLATES_ROOT . '/partials/head.php';
require TEMPLATES_ROOT . '/partials/header.php';
?>
<main id="main-content">
  <!-- Full-Width Hero Banner (UI.jpg Style) -->
  <section class="hero-fullwidth">
    <div class="container hero-container">
      <div class="hero-center-content">
        <span class="badge-tagline hero-badge">SACRED PILGRIMAGES • PURPOSEFUL JOURNEYS</span>
        <h1 class="hero-title"><?= htmlspecialchars($pageData['h1'] ?? 'Trusted Umrah & Travel Services Across Pakistan', ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="hero-subtitle">
          <?= htmlspecialchars($pageData['hero']['subtitle'] ?? 'Affordable packages, seamless visa assistance, and personalized guidance for pilgrims and families across Pakistan.', ENT_QUOTES, 'UTF-8') ?>
        </p>

        <!-- Hero Actions -->
        <div class="hero-actions hero-actions-center">
          <a href="/services/umrah-packages" class="btn btn-primary btn-lg">
            Explore Packages &rarr;
          </a>
          <a href="/contact" class="btn btn-outline-white btn-lg">
            Inquire Custom Trip
          </a>
        </div>

        <!-- Social Proof (Placeholder Structure - No Fake Numbers) -->
        <div class="hero-social-proof hero-social-proof-center">
          <div class="avatar-stack">
            <div class="avatar-circle">M</div>
            <div class="avatar-circle">T</div>
            <div class="avatar-circle">S</div>
          </div>
          <div>
            <strong>Umrah &amp; Travel Consultancy Across Pakistan</strong> &bull; Personalized pilgrim guidance
          </div>
        </div>
      </div>
    </div>

    <!-- Floating Quick Search / Filter Bar (Overlapping bottom of hero) -->
    <div class="container finder-container">
      <form class="quick-search-card" role="search" aria-label="Quick Package Finder">
        <div class="quick-search-col">
          <label class="quick-search-label" for="search-tier">Package Tier</label>
          <select id="search-tier" class="quick-search-select" aria-label="Package Tier">
            <option value="umrah-packages">All Umrah Packages</option>
            <option value="economy-umrah-packages">Economy Umrah</option>
            <option value="3-star-umrah-packages">3-Star Family</option>
            <option value="4-star-umrah-packages">4-Star Comfort</option>
            <option value="5-star-vip-umrah-packages">5-Star VIP Luxury</option>
            <option value="ramadan-umrah-packages">Ramadan Specials</option>
          </select>
        </div>

        <div class="quick-search-col">
          <label class="quick-search-label" for="search-duration">Duration</label>
          <select id="search-duration" class="quick-search-select" aria-label="Duration">
            <option value="7">7 Days (Express)</option>
            <option value="10">10 Days</option>
            <option value="15" selected>15 Days (Recommended)</option>
            <option value="21">21 Days (Extended)</option>
          </select>
        </div>

        <div class="quick-search-col">
          <label class="quick-search-label" for="search-travelers">Travelers</label>
          <select id="search-travelers" class="quick-search-select" aria-label="Travelers">
            <option value="individual">1 Pilgrim</option>
            <option value="couple">2 Pilgrims (Couple)</option>
            <option value="family" selected>Family / Group</option>
          </select>
        </div>

        <div class="quick-search-col">
          <label class="quick-search-label" for="search-departure">Departures</label>
          <select id="search-departure" class="quick-search-select" aria-label="Departure Airport">
            <option value="all">Major Pakistan Airports</option>
            <option value="north">Northern Region Departures</option>
            <option value="central">Central Region Departures</option>
            <option value="south">Southern Region Departures</option>
          </select>
        </div>

        <div>
          <button type="button" id="btn-quick-search" class="btn btn-primary">
            Search Now &rarr;
          </button>
        </div>
      </form>
    </div>
  </section>

  <!-- Featured Categories / Services Grid (4 Columns, UI.jpg Style) -->
  <section class="section hero-overlap-spacing">
    <div class="container">
      <div class="section-header">
        <div>
          <h2 class="section-title">Featured Services</h2>
          <p class="section-subtitle">Comprehensive pilgrimage and travel arrangements handled with integrity.</p>
        </div>
        <div>
          <a href="/services" class="section-link-more">View All Services &rarr;</a>
        </div>
      </div>

      <div class="grid-4">
        <!-- Service 1: Umrah Packages -->
        <article class="card-category">
          <div class="card-category-media">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="64" height="64" rx="12" fill="#E0F2FE"/>
              <path d="M 32 16 A 14 14 0 1 0 32 44 A 11 11 0 1 1 32 16 Z" fill="#0284C7"/>
              <polygon points="34,22 36,26 40,26 37,28 38,32 34,30 30,32 31,28 28,26 32,26" fill="#F59E0B"/>
            </svg>
          </div>
          <div class="card-category-body">
            <div>
              <h3 class="card-category-title">
                <a href="/services/umrah-packages" class="link-inherit">Umrah Packages</a>
              </h3>
              <p class="card-category-subtitle">ALL TIERS &bull; NATIONWIDE</p>
            </div>
            <a href="/services/umrah-packages" class="btn-arrow" aria-label="View Umrah Packages">&rarr;</a>
          </div>
        </article>

        <!-- Service 2: Visa Assistance -->
        <article class="card-category">
          <div class="card-category-media">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="64" height="64" rx="12" fill="#E0F2FE"/>
              <rect x="18" y="18" width="28" height="30" rx="3" stroke="#0284C7" stroke-width="2"/>
              <line x1="24" y1="26" x2="38" y2="26" stroke="#0284C7" stroke-width="2"/>
              <line x1="24" y1="32" x2="34" y2="32" stroke="#0284C7" stroke-width="2"/>
              <circle cx="38" cy="38" r="4" fill="#F59E0B"/>
            </svg>
          </div>
          <div class="card-category-body">
            <div>
              <h3 class="card-category-title">
                <a href="/services/visa-assistance" class="link-inherit">Visa Assistance</a>
              </h3>
              <p class="card-category-subtitle">SAUDI E-VISA &bull; TOURIST</p>
            </div>
            <a href="/services/visa-assistance" class="btn-arrow" aria-label="View Visa Assistance">&rarr;</a>
          </div>
        </article>

        <!-- Service 3: Air Ticketing -->
        <article class="card-category">
          <div class="card-category-media">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="64" height="64" rx="12" fill="#E0F2FE"/>
              <path d="M 20 34 L 30 30 L 44 20 L 46 22 L 36 34 L 46 42 L 44 44 L 28 38 L 24 44 L 20 44 L 22 36 Z" fill="#0284C7"/>
            </svg>
          </div>
          <div class="card-category-body">
            <div>
              <h3 class="card-category-title">
                <a href="/services/air-ticketing" class="link-inherit">Air Ticketing</a>
              </h3>
              <p class="card-category-subtitle">JEDDAH &bull; MADINAH FLIGHTS</p>
            </div>
            <a href="/services/air-ticketing" class="btn-arrow" aria-label="View Air Ticketing">&rarr;</a>
          </div>
        </article>

        <!-- Service 4: Hotel Booking -->
        <article class="card-category">
          <div class="card-category-media">
            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="64" height="64" rx="12" fill="#E0F2FE"/>
              <rect x="20" y="20" width="24" height="28" rx="2" stroke="#0284C7" stroke-width="2"/>
              <rect x="25" y="26" width="4" height="4" fill="#0284C7"/>
              <rect x="35" y="26" width="4" height="4" fill="#0284C7"/>
              <rect x="25" y="34" width="4" height="4" fill="#0284C7"/>
              <rect x="35" y="34" width="4" height="4" fill="#0284C7"/>
            </svg>
          </div>
          <div class="card-category-body">
            <div>
              <h3 class="card-category-title">
                <a href="/services/hotel-booking" class="link-inherit">Hotel Booking</a>
              </h3>
              <p class="card-category-subtitle">MAKKAH &bull; MADINAH HARAM</p>
            </div>
            <a href="/services/hotel-booking" class="btn-arrow" aria-label="View Hotel Booking">&rarr;</a>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- Curated Travel Packages Grid (3 Columns, UI.jpg Style) -->
  <section class="section section-bg-alt">
    <div class="container">
      <div class="section-header">
        <div>
          <h2 class="section-title">Curated Umrah Packages</h2>
          <p class="section-subtitle">Tailored options for budget travelers, comfortable families, and luxury seekers.</p>
        </div>
        <div>
          <a href="/services/umrah-packages" class="section-link-more">View All Packages &rarr;</a>
        </div>
      </div>

      <div class="grid-3">
        <!-- Package 1: Economy -->
        <article class="card-package">
          <div class="card-package-media">
            <span class="badge-gold card-floating-badge">&#9733; Budget Choice</span>
            <svg width="100%" height="100%" viewBox="0 0 360 200" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="360" height="200" fill="#E0F2FE"/>
              <text x="50%" y="50%" font-family="system-ui" font-size="14" fill="#0284C7" text-anchor="middle" dy=".3em">Economy Package Visual</text>
            </svg>
          </div>
          <div class="card-package-body">
            <h3 class="card-package-title">
              <a href="/services/economy-umrah-packages" class="link-inherit">Economy Umrah Packages</a>
            </h3>
            <div class="card-package-meta">
              <span>&#9201; 15 Days</span> &bull; <span>Makkah &amp; Madinah Stay</span>
            </div>
            <p class="card-package-desc">
              Affordable hotels with shuttle transfers, reliable group transportation, and complete visa facilitation.
            </p>
            <div class="card-package-footer">
              <div>
                <div class="card-price-label">Starting From</div>
                <div class="card-price-value">Rs. ___ <span class="price-unit">/ person</span></div>
              </div>
              <a href="/services/economy-umrah-packages" class="btn-arrow" aria-label="Economy Package Details">&rarr;</a>
            </div>
          </div>
        </article>

        <!-- Package 2: 5-Star VIP -->
        <article class="card-package">
          <div class="card-package-media">
            <span class="badge-gold card-floating-badge">&#9733; VIP Luxury</span>
            <svg width="100%" height="100%" viewBox="0 0 360 200" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="360" height="200" fill="#E0F2FE"/>
              <text x="50%" y="50%" font-family="system-ui" font-size="14" fill="#0284C7" text-anchor="middle" dy=".3em">5-Star VIP Package Visual</text>
            </svg>
          </div>
          <div class="card-package-body">
            <h3 class="card-package-title">
              <a href="/services/5-star-vip-umrah-packages" class="link-inherit">5 Star VIP Umrah Packages</a>
            </h3>
            <div class="card-package-meta">
              <span>&#9201; 10–14 Days</span> &bull; <span>Front Courtyard Proximity</span>
            </div>
            <p class="card-package-desc">
              Front courtyard hotels within brief walking distance, scheduled ground transfers, and personalized pilgrimage coordination.
            </p>
            <div class="card-package-footer">
              <div>
                <div class="card-price-label">Starting From</div>
                <div class="card-price-value">Rs. ___ <span class="price-unit">/ person</span></div>
              </div>
              <a href="/services/5-star-vip-umrah-packages" class="btn-arrow" aria-label="VIP Package Details">&rarr;</a>
            </div>
          </div>
        </article>

        <!-- Package 3: Family Comfort -->
        <article class="card-package">
          <div class="card-package-media">
            <span class="badge-gold card-floating-badge">&#9733; Family Special</span>
            <svg width="100%" height="100%" viewBox="0 0 360 200" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
              <rect width="360" height="200" fill="#E0F2FE"/>
              <text x="50%" y="50%" font-family="system-ui" font-size="14" fill="#0284C7" text-anchor="middle" dy=".3em">Family Comfort Package Visual</text>
            </svg>
          </div>
          <div class="card-package-body">
            <h3 class="card-package-title">
              <a href="/services/family-umrah-packages" class="link-inherit">Family Umrah Packages</a>
            </h3>
            <div class="card-package-meta">
              <span>&#9201; 15 Days</span> &bull; <span>Family &amp; Group Rooms</span>
            </div>
            <p class="card-package-desc">
              Comfortable hotels close to Haram for elderly parents and children, with private family van coordination.
            </p>
            <div class="card-package-footer">
              <div>
                <div class="card-price-label">Starting From</div>
                <div class="card-price-value">Rs. ___ <span class="price-unit">/ person</span></div>
              </div>
              <a href="/services/family-umrah-packages" class="btn-arrow" aria-label="Family Package Details">&rarr;</a>
            </div>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- Trust Metrics Bar (Hidden until real verified metrics are available) -->
  <?php if (!empty($settings['show_trust_bar'])): ?>
  <section class="container section-sm">
    <div class="trust-bar">
      <?php if (!empty($pageData['trust_stats'])): ?>
        <?php foreach ($pageData['trust_stats'] as $stat): ?>
          <div class="trust-item">
            <div class="trust-value"><?= htmlspecialchars($stat['value'] ?? '&mdash;', ENT_QUOTES, 'UTF-8') ?></div>
            <div class="trust-label"><?= htmlspecialchars($stat['label'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
            <div class="trust-note"><?= htmlspecialchars($stat['note'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="trust-item">
          <div class="trust-value">&mdash;</div>
          <div class="trust-label">Pilgrims Coordinated</div>
          <div class="trust-note">Inquiry-based quotations</div>
        </div>
        <div class="trust-item">
          <div class="trust-value">&mdash;</div>
          <div class="trust-label">Hotels &amp; Transport</div>
          <div class="trust-note">Transparent hotel options</div>
        </div>
        <div class="trust-item">
          <div class="trust-value">&mdash;</div>
          <div class="trust-label">Post-Trip Reviews</div>
          <div class="trust-note">Post-trip feedback repository</div>
        </div>
        <div class="trust-item">
          <div class="trust-value">&mdash;</div>
          <div class="trust-label">Consultation Support</div>
          <div class="trust-note">Dedicated guidance</div>
        </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Lucky Draw Promo Banner (UI.jpg Newsletter Box Style) -->
  <?php if (!empty($pageData['promo_banner']['enabled'])): ?>
  <section class="section">
    <div class="container">
      <div class="promo-box">
        <div class="promo-box-content">
          <span class="badge-tagline badge-tagline-blue">SPECIAL PROMOTIONAL SCHEME</span>
          <h2 class="promo-box-title"><?= htmlspecialchars($pageData['promo_banner']['title'], ENT_QUOTES, 'UTF-8') ?></h2>
          <p class="promo-box-text"><?= htmlspecialchars($pageData['promo_banner']['text'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <div>
          <a href="/umrah-package-lucky-draw" class="btn btn-primary btn-lg">
            <?= htmlspecialchars($pageData['promo_banner']['cta_text'] ?? 'Enter Lucky Draw', ENT_QUOTES, 'UTF-8') ?> &rarr;
          </a>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Testimonials Grid (Placeholder Structure) -->
  <section class="section section-bg-sky">
    <div class="container">
      <div class="section-header">
        <div>
          <h2 class="section-title">Pilgrim Reviews &amp; Feedback</h2>
          <p class="section-subtitle">Real experiences and feedback from travelers across Pakistan (Placeholder section).</p>
        </div>
        <div class="nav-arrows">
          <button type="button" class="btn-arrow" aria-label="Previous">&larr;</button>
          <button type="button" class="btn-arrow" aria-label="Next">&rarr;</button>
        </div>
      </div>

      <div class="grid-3">
        <?php foreach (($pageData['testimonials'] ?? []) as $test): ?>
          <article class="card-testimonial">
            <div>
              <div class="stars-row" style="color:var(--color-primary); font-size:0.8rem; font-weight:600; text-transform:uppercase; letter-spacing:0.05em;">Client Feedback</div>
              <p class="testimonial-quote">
                &ldquo;<?= htmlspecialchars($test['text'], ENT_QUOTES, 'UTF-8') ?>&rdquo;
              </p>
            </div>
            <div class="testimonial-author">
              <div class="author-avatar">P</div>
              <div>
                <div class="author-name"><?= htmlspecialchars($test['name'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="author-meta">Pilgrim Inquirer &bull; Pakistan</div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- Umrah Updates Banner (ui.jpg newsletter style). Links only: no subscribe form, since there is no backend for one. -->
  <section class="section">
    <div class="container">
      <div class="updates-box">
        <div class="updates-box-content">
          <span class="badge-tagline">STAY INFORMED</span>
          <h2 class="updates-box-title">Umrah Updates &amp; Lucky Draw News</h2>
          <p class="updates-box-text">Package details, visa updates and lucky draw announcements, shared directly on WhatsApp.</p>
        </div>
        <div class="updates-box-actions">
          <a href="https://wa.me/<?= htmlspecialchars(preg_replace('/\D/', '', (string)($settings['whatsapp_number'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-accent btn-lg" target="_blank" rel="noopener noreferrer">Chat on WhatsApp &rarr;</a>
          <a href="/umrah-package-lucky-draw" class="btn btn-outline btn-lg">Lucky Draw (Rs. 500)</a>
        </div>
      </div>
    </div>
  </section>

  <!-- Final CTA -->
  <section class="section">
    <div class="container">
      <div class="cta-dark-card">
        <h2 class="cta-dark-title"><?= htmlspecialchars($pageData['final_cta']['title'] ?? 'Ready to Plan Your Umrah?', ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="cta-dark-text">
          <?= htmlspecialchars($pageData['final_cta']['text'] ?? 'Get in touch with our team for customized itineraries and quick visa processing.', ENT_QUOTES, 'UTF-8') ?>
        </p>
        <a href="<?= htmlspecialchars($pageData['final_cta']['btn_url'] ?? '/contact', ENT_QUOTES, 'UTF-8') ?>" class="btn btn-accent btn-lg">
          <?= htmlspecialchars($pageData['final_cta']['btn_text'] ?? 'Contact Us Now', ENT_QUOTES, 'UTF-8') ?> &rarr;
        </a>
      </div>
    </div>
  </section>
</main>
<?php
require TEMPLATES_ROOT . '/partials/footer.php';
require TEMPLATES_ROOT . '/partials/scripts.php';
?>
