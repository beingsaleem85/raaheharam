import os
import json
import re

# 1. Update public_html/templates/partials/footer.php
footer_path = "public_html/templates/partials/footer.php"
with open(footer_path, "r", encoding="utf-8") as f:
    fc = f.read()

# Change "Registered Umrah & Travel Consultancy" to "Umrah & Travel Consultancy"
fc = fc.replace("Registered Umrah &amp; Travel Consultancy", "Umrah &amp; Travel Consultancy")
fc = fc.replace("Registered Umrah & Travel Consultancy", "Umrah & Travel Consultancy")

with open(footer_path, "w", encoding="utf-8") as f:
    f.write(fc)
print("Updated footer.php")

# 2. Update public_html/templates/pages/home.php
home_path = "public_html/templates/pages/home.php"
with open(home_path, "r", encoding="utf-8") as f:
    hc = f.read()

# Remove "departures" claim in hero social proof -> "Umrah & travel consultancy across Pakistan"
# Look for line: <strong>Dedicated Pilgrimage Coordination</strong> &bull; Nationwide departures
hc = re.sub(
    r'<strong>Dedicated Pilgrimage Coordination</strong>\s*&bull;\s*Nationwide departures',
    '<strong>Umrah &amp; Travel Consultancy Across Pakistan</strong> &bull; Personalized pilgrim guidance',
    hc
)

# Testimonials: Remove 5-star icons and "Verified Traveler" labels; show neutral feedback placeholder structure
hc = hc.replace('<div class="stars-row">&#9733;&#9733;&#9733;&#9733;&#9733;</div>', '<div class="stars-row" style="color:var(--color-primary); font-size:0.8rem; font-weight:600; text-transform:uppercase; letter-spacing:0.05em;">Client Feedback</div>')
hc = hc.replace('Verified Traveler &bull; Pakistan', 'Pilgrim Inquirer &bull; Pakistan')

# Stats band: Neutral descriptors with "—" or remove unconfirmed text
hc = hc.replace('<div class="trust-note">Real metrics to be confirmed</div>', '<div class="trust-note">Inquiry-based quotations</div>')
hc = hc.replace('<div class="trust-note">Verified network options</div>', '<div class="trust-note">Transparent hotel options</div>')
hc = hc.replace('<div class="trust-note">Authentic feedback repository</div>', '<div class="trust-note">Post-trip feedback repository</div>')
hc = hc.replace('<div class="trust-note">Dedicated pilgrim advisory</div>', '<div class="trust-note">Dedicated guidance</div>')

with open(home_path, "w", encoding="utf-8") as f:
    f.write(hc)
print("Updated home.php")

# 3. Update public_html/storage/content/site-content.json
content_path = "public_html/storage/content/site-content.json"
with open(content_path, "r", encoding="utf-8") as f:
    sc = f.read()

# "Guaranteed hotel reservations" -> "Hotel booking guidance"
sc = sc.replace("Guaranteed hotel reservations", "Hotel booking guidance")
sc = sc.replace("guaranteed hotel reservations", "hotel booking guidance")

# remove "competitive rates" -> "customized itineraries"
sc = sc.replace("competitive rates", "customized itineraries")
sc = sc.replace("Competitive rates", "Customized itineraries")

# Remove "Verified Traveler" in site-content.json if present
sc = sc.replace("Verified Traveler", "Pilgrim Inquirer")

# Remove "Registered Umrah" in site-content.json if present
sc = sc.replace("Registered Umrah & Travel Consultancy", "Umrah & Travel Consultancy")
sc = sc.replace("Registered Umrah &amp; Travel Consultancy", "Umrah &amp; Travel Consultancy")
sc = sc.replace("Registered Umrah", "Umrah")

with open(content_path, "w", encoding="utf-8") as f:
    f.write(sc)
print("Updated site-content.json")

# 4. Update assets/css/main.css for floating WhatsApp and footer pill clipping
css_path = "public_html/assets/css/main.css"
with open(css_path, "r", encoding="utf-8") as f:
    css = f.read()

# Ensure .btn-app-download .disabled-pill has clean white-space: nowrap and max-width / padding
css_additions = """
/* Part E Fixes: Safe offsets, footer wrapping, and floating WhatsApp positioning */
.floating-whatsapp {
  position: fixed;
  bottom: clamp(20px, 4vw, 32px);
  right: clamp(16px, 3vw, 28px);
  z-index: 999;
  transition: transform var(--transition-fast), opacity var(--transition-fast);
}

.floating-whatsapp.is-hidden {
  opacity: 0;
  pointer-events: none;
  transform: translateY(20px);
}

.btn-app-download.disabled-pill {
  white-space: nowrap;
  display: inline-block;
  padding: 0.35rem 0.75rem;
  font-size: 0.8rem;
  line-height: 1.2;
}

.footer-app-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}
"""

if "/* Part E Fixes:" not in css:
    css += "\n" + css_additions
    with open(css_path, "w", encoding="utf-8") as f:
        f.write(css)
    print("Updated main.css")

# 5. Update assets/js/main.js to hide WhatsApp button when footer is visible
js_path = "public_html/assets/js/main.js"
with open(js_path, "r", encoding="utf-8") as f:
    js = f.read()

whatsapp_js = """
  // Hide floating WhatsApp button when footer enters viewport to avoid obscuring links
  const waBtn = document.querySelector('.floating-whatsapp');
  const footerEl = document.querySelector('.site-footer');
  if (waBtn && footerEl && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          waBtn.classList.add('is-hidden');
        } else {
          waBtn.classList.remove('is-hidden');
        }
      });
    }, { threshold: 0.1 });
    observer.observe(footerEl);
  }
"""

if "Hide floating WhatsApp button when footer enters viewport" not in js:
    # Insert right before the last closing DOMContentLoaded or end
    if "document.addEventListener('DOMContentLoaded'" in js:
        target = "});"
        idx = js.rfind(target)
        if idx != -1:
            js = js[:idx] + whatsapp_js + "\n" + js[idx:]
        else:
            js += "\n" + whatsapp_js
    else:
        js += "\n" + whatsapp_js
    with open(js_path, "w", encoding="utf-8") as f:
        f.write(js)
    print("Updated main.js")

print("Part E modifications complete.")
