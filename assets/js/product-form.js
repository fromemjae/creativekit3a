/**
 * ============================================================
 * assets/js/product-form.js — Dedicated JavaScript for Product Form
 * Paired with: /admin/product-form.php
 * Demonstrates:
 *   - 'submit' event: Client-side validation blocking invalid submissions
 *   - 'change' event: Dependent category selection auto-suggesting SKU & specs
 *   - 'change' event: Real-time image preview switcher
 *   - 'click' event: SKU auto-generator
 *   - 'input' event: Real-time error clearing
 * ============================================================
 */

'use strict';

document.addEventListener('DOMContentLoaded', () => {

  const productForm     = document.getElementById('product-form');
  const nameInput       = document.getElementById('prod-name');
  const catSelect       = document.getElementById('prod-category');
  const skuInput        = document.getElementById('prod-sku');
  const priceInput      = document.getElementById('prod-price');
  const specsInput      = document.getElementById('prod-specs');
  const imageSelect     = document.getElementById('prod-image');
  const imageFileInput  = document.getElementById('prod-image-file');
  const livePreviewImg  = document.getElementById('img-live-preview');
  const genSkuBtn       = document.getElementById('btn-gen-sku');
  const saveBtn         = document.getElementById('btn-save-product');

  const clientErrorBox  = document.getElementById('client-form-error');
  const clientErrorList = document.getElementById('client-error-list');

  // SKU prefix & spec suggestions come from the categories table
  // (sku_prefix / default_specs, inherited from the parent category),
  // printed by admin/product-form.php as data-prefix / data-spec.
  function categoryHelper(option) {
    if (!option) return null;
    const prefix = option.getAttribute('data-prefix') || '';
    const spec   = option.getAttribute('data-spec') || '';
    return prefix || spec ? { prefix, spec } : null;
  }


  // ============================================================
  // 1. Dependent Category Handler (Event 3: 'change')
  //    Suggests SKU prefix and spec details dynamically.
  // ============================================================
  if (catSelect) {
    catSelect.addEventListener('change', function () {
      const selectedOption = this.options[this.selectedIndex];
      const helper = categoryHelper(selectedOption);

      if (helper) {

        // Suggest SKU if empty or default
        if (helper.prefix && skuInput && (!skuInput.value || skuInput.value.startsWith('PRD-'))) {
          const rand = Math.floor(100 + Math.random() * 900);
          skuInput.value = `${helper.prefix}-${rand}`;
          skuInput.classList.remove('is-invalid');
        }

        // Suggest specs if empty
        if (helper.spec && specsInput && !specsInput.value.trim()) {
          specsInput.value = helper.spec;
        }
      }
    });
  }

  // ============================================================
  // 2. Real-Time Image Preview Switcher (Event 3: 'change')
  // ============================================================
  const updateProductPreviewFromSelect = () => {
    if (!imageSelect || !livePreviewImg) return;
    const selectedPath = imageSelect.value;
    if (selectedPath) {
      livePreviewImg.style.opacity = '0';
      setTimeout(() => {
        livePreviewImg.src = selectedPath.charAt(0) === '/' && selectedPath.charAt(1) !== '/'
          ? (window.BASE_URL || '') + selectedPath
          : selectedPath;
        livePreviewImg.style.opacity = '1';
      }, 150);
    }
  };

  if (imageSelect && livePreviewImg) {
    imageSelect.addEventListener('change', () => {
      if (imageFileInput) {
        imageFileInput.value = '';
        imageFileInput.classList.remove('is-invalid');
        const err = document.getElementById('image-file-error');
        if (err) err.textContent = '';
      }
      updateProductPreviewFromSelect();
    });
  }

  if (imageFileInput && livePreviewImg) {
    imageFileInput.addEventListener('change', function () {
      const file = this.files && this.files[0];
      const err  = document.getElementById('image-file-error');
      this.classList.remove('is-invalid');
      if (err) err.textContent = '';

      if (!file) {
        updateProductPreviewFromSelect();
        return;
      }

      const okTypes = ['image/png', 'image/jpeg', 'image/webp'];
      if (!okTypes.includes(file.type)) {
        this.classList.add('is-invalid');
        if (err) err.textContent = 'The photo must be a PNG, JPG or WebP image.';
        this.value = '';
        updateProductPreviewFromSelect();
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        this.classList.add('is-invalid');
        if (err) err.textContent = 'The photo must be 5 MB or smaller.';
        this.value = '';
        updateProductPreviewFromSelect();
        return;
      }

      livePreviewImg.src = URL.createObjectURL(file);
      livePreviewImg.style.opacity = '1';
    });
  }

  // ============================================================
  // 3. Random SKU Generator (Event 1: 'click')
  // ============================================================
  if (genSkuBtn && skuInput) {
    genSkuBtn.addEventListener('click', () => {
      const selectedOption = catSelect ? catSelect.options[catSelect.selectedIndex] : null;
      const helper = categoryHelper(selectedOption);
      const prefix = (helper && helper.prefix) ? helper.prefix : 'CK3A';
      const rand = Math.floor(1000 + Math.random() * 9000);

      skuInput.value = `${prefix}-${rand}`;
      skuInput.classList.remove('is-invalid');

      // Visual flash
      skuInput.style.borderColor = 'var(--orange-primary)';
      setTimeout(() => skuInput.style.borderColor = '', 400);
    });
  }

  // ============================================================
  // 4. Input Error Clearing (Event 4: 'input')
  // ============================================================
  [nameInput, catSelect, skuInput, priceInput].forEach((input) => {
    if (input) {
      input.addEventListener('input', () => {
        input.classList.remove('is-invalid');
        const errSpan = document.getElementById(input.id.replace('prod-', '') + '-error');
        if (errSpan) errSpan.textContent = '';
      });
    }
  });

  // ============================================================
  // 5. Client-Side Form Validation (Event 2: 'submit')
  //    REQUIRED: Blocks submission, validates inputs, shows feedback.
  // ============================================================
  if (productForm) {
    productForm.addEventListener('submit', (e) => {
      let isValid = true;
      const errorList = [];

      // Reset error styles
      document.querySelectorAll('.field-error').forEach(span => span.textContent = '');
      document.querySelectorAll('.form-control').forEach(ctrl => ctrl.classList.remove('is-invalid'));
      if (clientErrorBox) clientErrorBox.style.display = 'none';

      // 1. Name validation (>= 3 chars)
      const nameVal = nameInput ? nameInput.value.trim() : '';
      if (!nameVal || nameVal.length < 3) {
        isValid = false;
        if (nameInput) nameInput.classList.add('is-invalid');
        const err = document.getElementById('name-error');
        if (err) err.textContent = 'Product name must be at least 3 characters.';
        errorList.push('Product name is required (minimum 3 characters).');
      }

      // 2. Category validation
      const catVal = catSelect ? catSelect.value : '';
      if (!catVal || catVal === '0') {
        isValid = false;
        if (catSelect) catSelect.classList.add('is-invalid');
        const err = document.getElementById('category-error');
        if (err) err.textContent = 'Please choose a category.';
        errorList.push('Pick a section, then a category inside it.');
      }

      // 3. SKU validation
      const skuVal = skuInput ? skuInput.value.trim() : '';
      const skuRegex = /^[A-Za-z0-9-_]{3,30}$/;
      if (!skuVal) {
        isValid = false;
        if (skuInput) skuInput.classList.add('is-invalid');
        const err = document.getElementById('sku-error');
        if (err) err.textContent = 'Product SKU code is required.';
        errorList.push('SKU code cannot be blank.');
      } else if (!skuRegex.test(skuVal)) {
        isValid = false;
        if (skuInput) skuInput.classList.add('is-invalid');
        const err = document.getElementById('sku-error');
        if (err) err.textContent = 'SKU may only contain letters, numbers, and dashes.';
        errorList.push('SKU format is invalid (letters, numbers, dashes only).');
      }

      // 4. Price validation (numeric, > 0)
      const priceVal = priceInput ? parseFloat(priceInput.value) : 0;
      if (isNaN(priceVal) || priceVal <= 0) {
        isValid = false;
        if (priceInput) priceInput.classList.add('is-invalid');
        const err = document.getElementById('price-error');
        if (err) err.textContent = 'Price must be a valid number greater than ₱0.00.';
        errorList.push('Base unit price must be greater than zero.');
      } else if (priceVal > 1000000) {
        isValid = false;
        if (priceInput) priceInput.classList.add('is-invalid');
        const err = document.getElementById('price-error');
        if (err) err.textContent = 'Price must be ₱1,000,000 or less.';
        errorList.push('Base unit price must be ₱1,000,000 or less.');
      }

      // If invalid, block form submission and show feedback
      if (!isValid) {
        e.preventDefault();

        if (clientErrorBox && clientErrorList) {
          clientErrorList.innerHTML = `
            <strong><i class="fas fa-exclamation-triangle"></i> Cannot Save Product:</strong>
            <ul style="margin-top:6px; padding-left:18px;">
              ${errorList.map(item => `<li>${item}</li>`).join('')}
            </ul>
          `;
          clientErrorBox.style.display = 'block';
          clientErrorBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        return false;
      }

      // If valid, show loading on submit button
      if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving to Database...';
      }
    });
  }

});

/* ---------- Variants: photo previews and the 70-word description limit (delegated: rows can be added later) */
document.addEventListener('DOMContentLoaded', () => {
  const base = window.BASE_URL || '';
  document.addEventListener('change', (e) => {
    const el = e.target.closest('.variant-form [data-preview], .pf-variant-row [data-preview]');
    if (!el) return;
    const img = document.getElementById(el.dataset.preview);
    if (!img) return;
    if (el.type === 'file') {
      const f = el.files && el.files[0];
      if (f) img.src = URL.createObjectURL(f);
    } else if (el.value) {
      img.src = (/^https?:/.test(el.value) ? '' : base) + el.value;
    } else {
      img.src = document.getElementById('img-live-preview')?.src || img.src;   // "Use the product's photo"
    }
  });

  const countWords = (s) => (s.trim() ? s.trim().split(/\s+/).length : 0);
  const bindWords = (ta) => {
    if (ta.dataset.wordsBound) return;
    ta.dataset.wordsBound = '1';
    const max = Number(ta.dataset.maxWords);
    const note = document.querySelector(`[data-word-count-for="${ta.id}"]`);
    const update = () => {
      const n = countWords(ta.value);
      if (note) note.textContent = `(${n} of ${max} words)`;
      ta.setCustomValidity(n > max ? `Keep the description to ${max} words or fewer.` : '');
      note?.classList.toggle('is-over', n > max);
    };
    ta.addEventListener('input', update);
    update();
  };
  document.querySelectorAll('textarea[data-max-words]').forEach(bindWords);

  /* ---------- Step 1 → 2: the category list shows only the chosen section's categories */
  const section = document.getElementById('prod-section');
  const cat = document.getElementById('prod-category');
  if (section && cat) {
    const filter = (keepChoice) => {
      const sid = section.value;
      [...cat.options].forEach((o) => {
        if (!o.value) { o.textContent = sid ? 'Select a category' : 'Pick a section first'; return; }
        const show = sid && o.dataset.section === sid;
        o.hidden = !show; o.disabled = !show;
      });
      if (!keepChoice || (cat.selectedOptions[0] && cat.selectedOptions[0].disabled)) cat.value = '';
      cat.disabled = !sid;
    };
    section.addEventListener('change', () => { filter(false); if (section.value) cat.focus(); });
    filter(true);
  }

  /* ---------- Step 4 (adding a product): add and remove variant rows */
  const rows = document.getElementById('pf-variant-rows');
  const tpl = document.getElementById('pf-variant-row-tpl');
  const addBtn = document.getElementById('btn-add-variant-row');
  if (rows && tpl && addBtn) {
    let next = rows.querySelectorAll('.pf-variant-row').length;
    const renumber = () => rows.querySelectorAll('.pf-variant-row').forEach((r, i) => {
      r.querySelector('.pf-variant-row__n').textContent = i + 1;
    });
    addBtn.addEventListener('click', () => {
      const html = tpl.innerHTML.replace(/__I__/g, String(next++));
      rows.insertAdjacentHTML('beforeend', html);
      const row = rows.lastElementChild;
      row.querySelectorAll('textarea[data-max-words]').forEach(bindWords);
      renumber();
      row.querySelector('input[type="text"]')?.focus();
    });
    rows.addEventListener('click', (e) => {
      const rm = e.target.closest('.pf-variant-row__remove');
      if (!rm) return;
      const row = rm.closest('.pf-variant-row');
      if (rows.querySelectorAll('.pf-variant-row').length === 1) {
        // the last row empties instead of going
        row.querySelectorAll('input:not([type=file]), textarea').forEach((f) => { f.value = ''; });
        row.querySelectorAll('input[type=file]').forEach((f) => { f.value = ''; });
        row.querySelectorAll('select').forEach((f) => { f.selectedIndex = 0; f.dispatchEvent(new Event('change', { bubbles: true })); });
      } else {
        row.remove();
        renumber();
      }
      addBtn.focus();
    });
  }
});
