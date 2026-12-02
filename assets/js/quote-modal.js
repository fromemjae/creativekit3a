/* ============================================================
   quote-modal.js
   Logic for the "Request a Quote" multi-step modal.

   Load AFTER global.js (which defines openModal / closeModal).
   <script src="/quote-modal.js"></script>

   API endpoint:
     POST actions/quote-actions.php (action=submit)
     Body JSON: { name, company, email, phone, product_type,
                  quantity, budget, deadline, details,
                  customization[], source }
     Expected response: { success: true }
                     OR { success: false, message: 'Reason...' }
   ============================================================ */

(function () {
  'use strict';

  /* ── Helpers ───────────────────────────────────────────── */

  /** Show an error message in the given element id */
  function showErr(id, msg) {
    const el = document.getElementById(id);
    if (!el) return;
    el.textContent = '⚠️ ' + msg;
    el.hidden = false;
  }

  /** Hide an error/success message */
  function hideMsg(id) {
    const el = document.getElementById(id);
    if (el) el.hidden = true;
  }

  /** Returns trimmed value of an input/select by id */
  function val(id) {
    const el = document.getElementById(id);
    return el ? el.value.trim() : '';
  }

  /** Simple email format check */
  function isEmail(str) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(str);
  }

  /** Simple PH phone check (accepts +63... or 09...) */
  function isPhone(str) {
    return /^(\+63|0)[0-9]{9,10}$/.test(str.replace(/[\s\-]/g, ''));
  }


  /* ── Set min date to today + 3 days ────────────────────── */
  window.addEventListener('DOMContentLoaded', () => {
    const dateInput = document.getElementById('qm-deadline');
    if (dateInput) {
      const minDate = new Date();
      minDate.setDate(minDate.getDate() + 3);
      dateInput.min = minDate.toISOString().split('T')[0];
    }

    // Wire up the "Request a Quote" btn-chat button if it exists
    // and doesn't already have an onclick set in HTML
    document.querySelectorAll('.btn-chat').forEach(btn => {
      if (!btn.getAttribute('onclick')) {
        btn.addEventListener('click', () => openModal('quote-modal'));
      }
    });
  });


  /* ── Step management ────────────────────────────────────── */

  let currentStep = 1;
  const TOTAL_STEPS = 3;

  /** Advance to next step after validating the current one */
  window.qmNextStep = function (fromStep) {
    hideMsg('qm-err-' + fromStep);

    if (fromStep === 1) {
      const name  = val('qm-name');
      const email = val('qm-email');
      const phone = val('qm-phone');

      if (!name)          return showErr('qm-err-1', 'Please enter your full name.');
      if (!email)         return showErr('qm-err-1', 'Please enter your email address.');
      if (!isEmail(email)) return showErr('qm-err-1', 'Please enter a valid email address.');
      if (!phone)         return showErr('qm-err-1', 'Please enter your mobile number.');
      if (!isPhone(phone)) return showErr('qm-err-1', 'Please enter a valid PH mobile number (e.g. +63 917 000 0000).');
    }

    if (fromStep === 2) {
      const product  = val('qm-product-type');
      const quantity = val('qm-quantity');

      if (!product)  return showErr('qm-err-2', 'Please select a product category.');
      if (!quantity) return showErr('qm-err-2', 'Please select a quantity range.');
    }

    goToStep(fromStep + 1);
  };

  /** Go back to the previous step */
  window.qmPrevStep = function (fromStep) {
    goToStep(fromStep - 1);
  };

  /** Show the target step panel and update step dots */
  function goToStep(step) {
    // Hide all panels
    for (let i = 1; i <= TOTAL_STEPS; i++) {
      const panel = document.getElementById('qm-panel-' + i);
      if (panel) panel.hidden = (i !== step);
    }

    // Update step dots
    for (let i = 1; i <= TOTAL_STEPS; i++) {
      const dot = document.getElementById('qm-step-dot-' + i);
      if (!dot) continue;
      dot.classList.remove('active', 'done');
      if (i < step)  dot.classList.add('done');
      if (i === step) dot.classList.add('active');
    }

    // Update connector lines
    const lines = document.querySelectorAll('#quote-modal .qm-step-line');
    lines.forEach((line, idx) => {
      // Line at index 0 connects step 1→2, index 1 connects step 2→3
      line.classList.toggle('done', idx + 2 <= step);
    });

    currentStep = step;

    // Scroll modal to top on step change
    const modal = document.getElementById('quote-modal');
    if (modal) modal.scrollTop = 0;
  }


  /* ── Product link (hidden #qm-product, data from window.QM_PRODUCTS = products table) ── */

  const qmCategory = document.getElementById('qm-product-type');
  const qmProduct  = document.getElementById('qm-product');

  function fillProducts(catId, selectId) {
    if (qmProduct) qmProduct.value = selectId ? String(selectId) : '';
  }

  // Picking a different category manually clears any pre-selected product
  if (qmCategory) {
    qmCategory.addEventListener('change', function () { fillProducts(''); });
  }

  /**
   * Open the quote modal pre-filled for a product from the database.
   * Usage: openQuoteFor(productId)
   */
  window.openQuoteFor = function (productId) {
    const prod = (window.QM_PRODUCTS || []).find(p => String(p.id) === String(productId));
    if (prod && qmCategory) {
      const opt = qmCategory.querySelector('option[data-cat-id="' + prod.cat + '"]');
      if (opt) qmCategory.value = opt.value;
    }
    fillProducts(prod ? prod.cat : '', prod ? prod.id : '');
    if (typeof window.openModal === 'function') window.openModal('quote-modal');
  };

  /* ── Logo upload (optional): PNG, JPG, WEBP or PDF up to 5 MB; checked here, checked again by the server ── */

  const LOGO_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'application/pdf'];
  const logoInput  = document.getElementById('qm-logo');
  const logoFileEl = document.getElementById('qm-file');
  const logoName   = document.getElementById('qm-file-name');

  function clearLogo() {
    if (logoInput) logoInput.value = '';
    if (logoFileEl) logoFileEl.hidden = true;
  }
  if (logoInput) {
    logoInput.addEventListener('change', () => {
      hideMsg('qm-err-3');
      const f = logoInput.files && logoInput.files[0];
      if (!f) return clearLogo();
      if (!LOGO_TYPES.includes(f.type)) { clearLogo(); return showErr('qm-err-3', 'Your logo must be a PNG, JPG, WEBP or PDF file.'); }
      if (f.size > 5 * 1024 * 1024)     { clearLogo(); return showErr('qm-err-3', 'Your logo file must be 5 MB or smaller.'); }
      logoName.textContent = f.name + ' (' + (f.size < 1048576 ? Math.max(1, Math.round(f.size / 1024)) + ' KB' : (f.size / 1048576).toFixed(1) + ' MB') + ')';
      logoFileEl.hidden = false;
    });
    const drop = logoInput.closest('.qm-drop');
    ['dragenter', 'dragover'].forEach((t) => drop?.addEventListener(t, () => drop.classList.add('is-over')));
    ['dragleave', 'drop'].forEach((t) => drop?.addEventListener(t, () => drop.classList.remove('is-over')));
  }
  document.getElementById('qm-file-remove')?.addEventListener('click', clearLogo);


  /* ── Submit ─────────────────────────────────────────────── */

  window.submitQuote = async function () {
    hideMsg('qm-err-3');
    hideMsg('qm-success');

    const submitBtn = document.getElementById('qm-submit-btn');
    const backBtn   = document.getElementById('qm-back-btn-3');

    // Collect customization checkboxes
    const customization = [...document.querySelectorAll('input[name="qm-custom"]:checked')]
      .map(cb => cb.value);

    // Build payload
    const payload = {
      name:          val('qm-name'),
      company:       val('qm-company'),
      email:         val('qm-email'),
      phone:         val('qm-phone'),
      product_type:  val('qm-product-type'),
      quantity:      val('qm-quantity'),
      budget:        val('qm-budget'),
      deadline:      val('qm-deadline'),
      details:       val('qm-details'),
      customization: customization,
      source:        val('qm-source'),
    };

    // Disable buttons + show spinner
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.innerHTML = '<span class="lm-spinner"></span> Sending…';
    }
    if (backBtn) backBtn.disabled = true;

    // Prepare form data
    const formData = new FormData();
    formData.append('action', 'submit');
    formData.append('csrf_token', val('qm-csrf'));   // the form came from this site (actions/quote-actions.php checks it)
    formData.append('is_ajax', '1');
    formData.append('name', payload.name);
    formData.append('company', payload.company);
    formData.append('email', payload.email);
    formData.append('phone', payload.phone);
    formData.append('product_type', payload.product_type);
    formData.append('product_id', val('qm-product'));
    formData.append('quantity', payload.quantity);
    formData.append('budget', payload.budget);
    formData.append('deadline', payload.deadline);
    // the items from the quote list (quote-list.js), above what the customer wrote
    const listLines = (window.QuoteList && typeof window.QuoteList.formLines === 'function') ? window.QuoteList.formLines() : '';
    formData.append('details', listLines + payload.details);
    const logo = logoInput && logoInput.files && logoInput.files[0];
    if (logo) formData.append('logo', logo);

    try {
      const res = await fetch((window.BASE_URL || '') + '/actions/quote-actions.php', {
        method: 'POST',
        body: formData,
      });
      const data = await res.json();

      if (data.success) {
        // Show success panel
        const confirmEmail = document.getElementById('qm-confirm-email');
        if (confirmEmail) confirmEmail.textContent = payload.email;

        for (let i = 1; i <= TOTAL_STEPS; i++) {
          const p = document.getElementById('qm-panel-' + i);
          if (p) p.hidden = true;
        }

        const successPanel = document.getElementById('qm-panel-success');
        if (successPanel) successPanel.hidden = false;

        // tell the quote list (quote-list.js) the request went through, so it can empty itself
        document.dispatchEvent(new CustomEvent('ck:quote-sent'));

        // Hide step dots
        const stepsEl = document.querySelector('#quote-modal .qm-steps');
        if (stepsEl) stepsEl.style.display = 'none';

      } else {
        showErr('qm-err-3', data.message || (Array.isArray(data.errors) && data.errors.join(' ')) || 'Something went wrong. Please try again.');
      }

    } catch (err) {
      console.error('[QuoteModal] Submit error:', err);
      showErr('qm-err-3', 'Network error. Please check your connection and try again.');
    } finally {
      // Re-enable buttons
      if (submitBtn) {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Quote Request';
      }
      if (backBtn) backBtn.disabled = false;
    }
  };


  /* ── Reset modal state on close ─────────────────────────── */
  /**
   * Call this when the modal closes so the next open starts fresh.
   * Hook into closeModal by patching it after global.js loads.
   */
  const _originalClose = window.closeModal;
  window.closeModal = function (id) {
    _originalClose(id);
    if (id === 'quote-modal') {
      resetQuoteModal();
    }
  };

  function resetQuoteModal() {
    // Reset step
    goToStep(1);

    // Show steps bar again (in case success panel hid it)
    const stepsEl = document.querySelector('#quote-modal .qm-steps');
    if (stepsEl) stepsEl.style.display = '';

    // Hide success panel
    const successPanel = document.getElementById('qm-panel-success');
    if (successPanel) successPanel.hidden = true;

    // Show panel 1
    const p1 = document.getElementById('qm-panel-1');
    if (p1) p1.hidden = false;

    // Clear all inputs
    ['qm-name','qm-company','qm-email','qm-phone',
     'qm-details','qm-deadline'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.value = '';
    });

    clearLogo();

    ['qm-product-type','qm-quantity','qm-budget','qm-source'].forEach(id => {
      const el = document.getElementById(id);
      if (el) el.selectedIndex = 0;
    });
    fillProducts('');

    document.querySelectorAll('input[name="qm-custom"]').forEach(cb => {
      cb.checked = false;
    });

    // Hide all messages
    ['qm-err-1','qm-err-2','qm-err-3','qm-success'].forEach(hideMsg);

    // Reset submit button
    const submitBtn = document.getElementById('qm-submit-btn');
    if (submitBtn) {
      submitBtn.disabled = false;
      submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Quote Request';
    }
  }

})();