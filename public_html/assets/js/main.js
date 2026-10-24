/**
 * Marvelous Travel Services — Core UI Script (Phase 2)
 * Mobile navigation drawer, Quick search finder, FAQ accordion, Copy-to-clipboard
 */
document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile Menu Drawer Toggle
  const mobileBtn = document.querySelector('.mobile-menu-btn');
  const mobileNav = document.querySelector('.nav-mobile');

  if (mobileBtn && mobileNav) {
    mobileBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      const isOpen = mobileNav.classList.toggle('open');
      mobileBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      mobileBtn.innerHTML = isOpen ? '&times;' : '&#9776;';
    });

    // Close mobile nav when clicking outside
    document.addEventListener('click', (e) => {
      if (mobileNav.classList.contains('open') && !mobileNav.contains(e.target) && !mobileBtn.contains(e.target)) {
        mobileNav.classList.remove('open');
        mobileBtn.setAttribute('aria-expanded', 'false');
        mobileBtn.innerHTML = '&#9776;';
      }
    });
  }

  // 2. Quick Search Finder Redirection Helper
  const quickSearchBtn = document.getElementById('btn-quick-search');
  if (quickSearchBtn) {
    quickSearchBtn.addEventListener('click', (e) => {
      e.preventDefault();
      const tierSelect = document.getElementById('search-tier');
      const durationSelect = document.getElementById('search-duration');
      
      let targetSlug = 'umrah-packages';
      if (tierSelect && tierSelect.value) {
        targetSlug = tierSelect.value;
      } else if (durationSelect && durationSelect.value) {
        targetSlug = durationSelect.value;
      }
      
      window.location.href = '/services/' + targetSlug;
    });
  }

  // 3. FAQ Accordion Single-Open Helper (optional UX enhancement)
  const faqItems = document.querySelectorAll('.faq-accordion-item');
  if (faqItems.length > 0) {
    faqItems.forEach(item => {
      item.addEventListener('toggle', () => {
        if (item.open) {
          faqItems.forEach(otherItem => {
            if (otherItem !== item && otherItem.open) {
              otherItem.removeAttribute('open');
            }
          });
        }
      });
    });
  }

  // 4. Copy-to-clipboard for Bank Details
  document.querySelectorAll('.btn-copy').forEach(button => {
    button.addEventListener('click', () => {
      const targetId = button.getAttribute('data-target');
      const targetElem = document.getElementById(targetId);
      if (targetElem) {
        const textToCopy = targetElem.innerText.trim();
        navigator.clipboard.writeText(textToCopy).then(() => {
          const originalText = button.innerText;
          button.innerText = 'Copied!';
          button.classList.add('copied');
          setTimeout(() => {
            button.innerText = originalText;
            button.classList.remove('copied');
          }, 2000);
        }).catch(err => {
          console.warn('Clipboard write failed:', err);
        });
      }
    });
  });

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

});
