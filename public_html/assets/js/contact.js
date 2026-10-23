/**
 * Marvelous Travel Services — Contact Form Script
 * Client validation, AJAX submission, loading states, and user feedback
 */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('contact-form');
  if (!form) return;

  const submitBtn = document.getElementById('btn-submit-contact');
  const successBox = document.getElementById('contact-success-msg');
  const errorBox = document.getElementById('contact-error-msg');

  function clearAlerts() {
    if (successBox) {
      successBox.style.display = 'none';
      successBox.textContent = '';
    }
    if (errorBox) {
      errorBox.style.display = 'none';
      errorBox.textContent = '';
    }
    form.querySelectorAll('.field-error-text').forEach(el => el.remove());
    form.querySelectorAll('.has-error').forEach(el => el.classList.remove('has-error'));
  }

  function showError(msg, fieldErrors = {}) {
    if (errorBox) {
      errorBox.textContent = msg;
      errorBox.style.display = 'block';
      errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    for (const [field, errorText] of Object.entries(fieldErrors)) {
      const input = form.querySelector(`[name="${field}"]`);
      if (input) {
        input.classList.add('has-error');
        const errSpan = document.createElement('span');
        errSpan.className = 'field-error-text';
        errSpan.textContent = errorText;
        input.parentNode.appendChild(errSpan);
      }
    }
  }

  function showSuccess(msg) {
    if (successBox) {
      successBox.textContent = msg;
      successBox.style.display = 'block';
      successBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearAlerts();

    const fullName = form.querySelector('[name="full_name"]')?.value.trim() || '';
    const email = form.querySelector('[name="email"]')?.value.trim() || '';
    const phone = form.querySelector('[name="phone"]')?.value.trim() || '';
    const message = form.querySelector('[name="message"]')?.value.trim() || '';

    // Client-side pre-validation
    const clientErrors = {};
    if (!fullName || fullName.length < 3) {
      clientErrors.full_name = 'Full name must be at least 3 characters.';
    }
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      clientErrors.email = 'Please provide a valid email address.';
    }
    if (phone && !/^(03\d{9}|\+923\d{9})$/.test(phone.replace(/\s+/g, ''))) {
      clientErrors.phone = 'Please provide a valid Pakistani mobile number.';
    }
    if (!message || message.length < 10) {
      clientErrors.message = 'Message must be at least 10 characters long.';
    }

    if (Object.keys(clientErrors).length > 0) {
      showError('Please check the required fields below.', clientErrors);
      return;
    }

    // Submit via AJAX
    const originalBtnText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = 'Sending Inquiry...';

    try {
      const formData = new FormData(form);
      const actionUrl = form.getAttribute('action') || '/api/v1/contact/submit';

      const resp = await fetch(actionUrl, {
        method: 'POST',
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        }
      });

      const data = await resp.json();

      if (resp.ok && data.success) {
        showSuccess(data.message || 'Inquiry submitted successfully.');
        form.reset();
        // Update CSRF token for any subsequent submission
        if (data.new_csrf_token) {
          const csrfInput = form.querySelector('[name="csrf_token"]');
          if (csrfInput) csrfInput.value = data.new_csrf_token;
        }
      } else {
        showError(data.message || 'An error occurred while submitting your inquiry.', data.errors || {});
        if (data.new_csrf_token) {
          const csrfInput = form.querySelector('[name="csrf_token"]');
          if (csrfInput) csrfInput.value = data.new_csrf_token;
        }
      }
    } catch (err) {
      showError('Unable to connect to server. Please check your internet connection and try again.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalBtnText;
    }
  });
});
