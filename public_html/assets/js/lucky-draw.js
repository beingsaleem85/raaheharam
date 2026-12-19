/**
 * Marvelous Travel Services — Lucky Draw Registration Script
 * Client validation, canvas image auto-compression (>1MB), preview, and AJAX submission.
 */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('lucky-draw-form');
  if (!form) return;

  const fileInput = document.getElementById('payment_screenshot');
  const submitBtn = form.querySelector('button[type="submit"]');
  const successBox = document.getElementById('lucky-draw-success');
  const errorBox = document.getElementById('lucky-draw-error');

  let processedFile = null;

  // 1. File Upload Processing & Canvas Compression
  if (fileInput) {
    // Inject preview container after file input
    const previewContainer = document.createElement('div');
    previewContainer.id = 'slip-preview-container';
    previewContainer.style.marginTop = '0.75rem';
    previewContainer.style.display = 'none';
    fileInput.parentNode.insertBefore(previewContainer, fileInput.nextSibling);

    // File names come from the user's disk and must never be injected as raw HTML.
    const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    fileInput.addEventListener('change', async (e) => {
      const file = e.target.files[0];
      if (!file) {
        processedFile = null;
        previewContainer.style.display = 'none';
        previewContainer.innerHTML = '';
        return;
      }

      clearAlerts();

      // Case A: PDF files
      if (file.type === 'application/pdf') {
        if (file.size > 1048576) {
          showError('PDF file exceeds 1 MB limit. Please compress your PDF or upload a JPEG/PNG screenshot.');
          fileInput.value = '';
          processedFile = null;
          previewContainer.style.display = 'none';
          return;
        }
        processedFile = file;
        previewContainer.style.display = 'block';
        previewContainer.innerHTML = `<div style="padding: 0.5rem; background: #F1F5F9; border-radius: 6px; font-size: 0.9rem;"><strong>Selected PDF:</strong> ${escapeHtml(file.name)} (${(file.size / 1024).toFixed(1)} KB)</div>`;
        return;
      }

      // Case B: Image files (PNG, JPG)
      if (file.type.startsWith('image/')) {
        // If image is larger than 1MB (1,048,576 bytes), auto-compress using Canvas
        if (file.size > 1048576) {
          previewContainer.style.display = 'block';
          previewContainer.innerHTML = `<div style="font-size: 0.85rem; color: #0284C7;">Compressing image to meet 1 MB limit...</div>`;
          try {
            const compressedBlob = await compressImage(file, 1600, 1600, 0.82);
            processedFile = new File([compressedBlob], file.name.replace(/\.[^/.]+$/, "") + ".jpg", {
              type: 'image/jpeg',
              lastModified: Date.now()
            });
            renderImagePreview(processedFile, previewContainer, true, file.size, processedFile.size);
          } catch (err) {
            console.error('Compression error:', err);
            processedFile = file; // Fallback to original
            renderImagePreview(processedFile, previewContainer, false, file.size);
          }
        } else {
          processedFile = file;
          renderImagePreview(processedFile, previewContainer, false, file.size);
        }
      } else {
        showError('Unsupported file format. Please upload a PNG, JPG, or PDF file.');
        fileInput.value = '';
        processedFile = null;
        previewContainer.style.display = 'none';
      }
    });
  }

  function renderImagePreview(file, container, wasCompressed, origSize, newSize) {
    const reader = new FileReader();
    reader.onload = (e) => {
      container.style.display = 'block';
      let infoText = `Selected: ${escapeHtml(file.name)} (${(file.size / 1024).toFixed(1)} KB)`;
      if (wasCompressed) {
        infoText = `Auto-compressed: ${(origSize / (1024 * 1024)).toFixed(2)} MB &rarr; ${(newSize / 1024).toFixed(1)} KB (Ready for upload)`;
      }
      container.innerHTML = `
        <div style="display: flex; align-items: center; gap: 1rem; background: #F8FAFC; border: 1px solid #CBD5E1; padding: 0.75rem; border-radius: 8px;">
          <img src="${e.target.result}" alt="Payment slip preview" style="max-height: 80px; max-width: 80px; border-radius: 4px; object-fit: cover; border: 1px solid #E2E8F0;">
          <div>
            <div style="font-size: 0.85rem; font-weight: 600; color: #0F172A;">Payment Proof Slip</div>
            <div style="font-size: 0.8rem; color: #64748B;">${infoText}</div>
          </div>
        </div>
      `;
    };
    reader.readAsDataURL(file);
  }

  function compressImage(file, maxWidth, maxHeight, quality) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onload = (event) => {
        const img = new Image();
        img.onload = () => {
          let width = img.width;
          let height = img.height;

          if (width > height) {
            if (width > maxWidth) {
              height = Math.round((height * maxWidth) / width);
              width = maxWidth;
            }
          } else {
            if (height > maxHeight) {
              width = Math.round((width * maxHeight) / height);
              height = maxHeight;
            }
          }

          const canvas = document.createElement('canvas');
          canvas.width = width;
          canvas.height = height;
          const ctx = canvas.getContext('2d');
          ctx.drawImage(img, 0, 0, width, height);

          canvas.toBlob(
            (blob) => {
              if (blob) resolve(blob);
              else reject(new Error('Canvas blob generation failed'));
            },
            'image/jpeg',
            quality
          );
        };
        img.onerror = reject;
        img.src = event.target.result;
      };
      reader.onerror = reject;
      reader.readAsDataURL(file);
    });
  }

  function clearAlerts() {
    if (successBox) {
      successBox.style.display = 'none';
      successBox.innerHTML = '';
    }
    if (errorBox) {
      errorBox.style.display = 'none';
      errorBox.innerHTML = '';
    }
    form.querySelectorAll('.field-error').forEach(el => {
      el.textContent = '';
      el.style.display = 'none';
    });
    form.querySelectorAll('.has-error').forEach(el => el.classList.remove('has-error'));
  }

  function showError(msg, fieldErrors = {}) {
    if (errorBox) {
      errorBox.textContent = msg;
      errorBox.style.display = 'block';
      errorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
    for (const [field, text] of Object.entries(fieldErrors)) {
      const input = form.querySelector(`[name="${field}"]`);
      if (input) {
        input.classList.add('has-error');
        const errDiv = input.parentNode.querySelector('.field-error');
        if (errDiv) {
          errDiv.textContent = text;
          errDiv.style.display = 'block';
        }
      }
    }
  }

  function showSuccess(entryCode, msg) {
    if (successBox) {
      successBox.innerHTML = `
        <div style="font-size: 1.15rem; font-weight: 700; margin-bottom: 0.5rem; color: #065F46;">
          &#10004; Lucky Draw Entry Confirmed!
        </div>
        <div style="margin-bottom: 0.75rem;">
          Your official tracking entry code is:
          <span style="display: inline-block; background: #061D2F; color: #F59E0B; font-size: 1.25rem; font-weight: 700; padding: 0.25rem 0.75rem; border-radius: 6px; letter-spacing: 0.05em; margin-left: 0.35rem;">
            ${entryCode}
          </span>
        </div>
        <p style="margin: 0; font-size: 0.95rem; color: #064E3B;">${msg}</p>
      `;
      successBox.style.display = 'block';
      successBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  }

  // 2. Form Submission Handler
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    clearAlerts();

    const fullName = form.querySelector('[name="full_name"]')?.value.trim() || '';
    const phone = form.querySelector('[name="phone"]')?.value.trim() || '';
    const email = form.querySelector('[name="email"]')?.value.trim() || '';
    const cnic = form.querySelector('[name="cnic_or_passport"]')?.value.trim() || '';
    const address = form.querySelector('[name="mailing_address"]')?.value.trim() || '';

    // Client Pre-validation
    const clientErrors = {};
    if (!fullName || fullName.length < 3 || !/^[a-zA-Z\s\.]+$/.test(fullName)) {
      clientErrors.full_name = 'Full name must be at least 3 characters and contain only letters.';
    }
    if (!phone || !/^(03\d{9}|\+923\d{9})$/.test(phone.replace(/\s+/g, ''))) {
      clientErrors.phone = 'Please provide a valid Pakistani mobile number (03XXXXXXXXX).';
    }
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      clientErrors.email = 'Please provide a valid email address.';
    }
    if (!cnic || !/^([0-9]{5}-?[0-9]{7}-?[0-9]|[A-Za-z0-9]{6,9})$/.test(cnic)) {
      clientErrors.cnic_or_passport = 'Please provide a valid 13-digit CNIC or Passport number.';
    }
    if (!address || address.length < 10) {
      clientErrors.mailing_address = 'Mailing address must be at least 10 characters long.';
    }

    const fileToUpload = processedFile || fileInput?.files[0];
    if (!fileToUpload) {
      clientErrors.payment_screenshot = 'Please select your payment deposit slip.';
    }

    if (Object.keys(clientErrors).length > 0) {
      showError('Please correct the highlighted fields below.', clientErrors);
      return;
    }

    // Build FormData
    const formData = new FormData(form);
    if (processedFile) {
      formData.set('payment_screenshot', processedFile, processedFile.name);
    }

    const originalBtnHtml = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = 'Submitting Entry & Uploading Slip...';

    try {
      const actionUrl = form.getAttribute('action') || '/api/v1/lucky-draw/submit';
      const resp = await fetch(actionUrl, {
        method: 'POST',
        body: formData,
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        }
      });

      const data = await resp.json();

      if (resp.ok && data.success) {
        showSuccess(data.entry_code, data.message || 'Your entry has been received.');
        form.reset();
        processedFile = null;
        const preview = document.getElementById('slip-preview-container');
        if (preview) {
          preview.style.display = 'none';
          preview.innerHTML = '';
        }
        if (data.new_csrf_token) {
          const csrfInput = form.querySelector('[name="csrf_token"]');
          if (csrfInput) csrfInput.value = data.new_csrf_token;
        }
      } else {
        showError(data.message || 'Registration could not be completed.', data.errors || {});
        if (data.new_csrf_token) {
          const csrfInput = form.querySelector('[name="csrf_token"]');
          if (csrfInput) csrfInput.value = data.new_csrf_token;
        }
      }
    } catch (err) {
      showError('Network error connecting to verification server. Please check your internet connection.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.innerHTML = originalBtnHtml;
    }
  });
});
