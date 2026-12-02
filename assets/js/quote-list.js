/**
 * assets/js/quote-list.js — the quote list (the storefront's cart)
 *
 * Shoppers add products or variants with any [data-quote-add] button, keep browsing, tick the items they want
 * priced, then send one quote request. The list lives in this browser (localStorage, key ck_quote_list);
 * nothing is sent until the quote form (includes/quote-modal.php) is sent.
 *
 * The quote form, however it is opened (the header's Request a quote, the hero, the close, or the list's own
 * button), shows the ticked items at the top of its Product step, with a box to leave them out; when they are in,
 * quote-modal.js puts their lines (QuoteList.formLines()) above the customer's own words in "details", and the
 * quantity range and category are picked for them. "Quote just this one" (openQuoteFor) opens the form for that
 * one product with the list left out. After a successful send (the ck:quote-sent event) the sent items leave the list.
 *
 * Markup it reads:
 *   [data-quote-add]  data-product-id, data-variant-id (optional), data-name, data-variant (optional),
 *                     data-img, data-price — adds that item (or opens the list when it is already on it)
 *   [data-quote-open] opens the list
 *   .cart-count       the count in the header (the number of items on the list)
 */
(function () {
  'use strict';

  const KEY  = 'ck_quote_list';
  const BASE = window.BASE_URL || '';
  const MIN  = Math.max(1, parseInt(window.CK_MIN_QTY, 10) || 10);   // the shop's minimum per item (system setting)
  const esc  = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ── storage ─────────────────────────────────────────────── */
  let items = [];
  try { const v = JSON.parse(localStorage.getItem(KEY) || '[]'); items = Array.isArray(v) ? v : []; } catch (e) { items = []; }
  items.forEach((i) => { if (i.sel === undefined) i.sel = true; i.qty = Math.max(MIN, parseInt(i.qty, 10) || MIN); });
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify(items)); } catch (e) { /* private mode: the list lasts this page */ } };
  const keyOf = (d) => (d.variantId ? 'v' + d.variantId : 'p' + d.productId);
  const has = (key) => items.some((i) => i.key === key);
  const chosen = () => items.filter((i) => i.sel);
  const pieces = (list) => list.reduce((n, i) => n + (parseInt(i.qty, 10) || 0), 0);
  const plural = (n, one, many) => n + ' ' + (n === 1 ? one : many);

  /* ── the panel (built once) ───────────────────────────────── */
  let root, panel, list, foot, countEl, lastFocus;

  function build() {
    if (root) return;
    root = document.createElement('div');
    root.className = 'ck-ql';
    root.hidden = true;
    root.innerHTML = `
      <div class="ck-ql__shade" data-ql-close></div>
      <aside class="ck-ql__panel" role="dialog" aria-modal="true" aria-labelledby="ck-ql-title">
        <header class="ck-ql__head">
          <h2 id="ck-ql-title">Your quote list <span class="ck-ql__count" id="ck-ql-count">0</span></h2>
          <button type="button" class="ck-ql__x" data-ql-close aria-label="Close the quote list">
            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
          </button>
        </header>
        <div class="ck-ql__all" id="ck-ql-all" hidden></div>
        <ul class="ck-ql__list" id="ck-ql-list"></ul>
        <footer class="ck-ql__foot" id="ck-ql-foot"></footer>
      </aside>`;
    document.body.appendChild(root);
    panel   = root.querySelector('.ck-ql__panel');
    list    = root.querySelector('#ck-ql-list');
    foot    = root.querySelector('#ck-ql-foot');
    countEl = root.querySelector('#ck-ql-count');

    root.addEventListener('click', (e) => {
      if (e.target.closest('[data-ql-close]')) return close();
      const row = e.target.closest('[data-key]');
      const key = row && row.dataset.key;
      if (e.target.closest('[data-ql-remove]')) return remove(key);
      if (e.target.closest('[data-ql-minus]')) return step(key, -1);
      if (e.target.closest('[data-ql-plus]')) return step(key, +1);
      if (e.target.closest('[data-ql-request]')) return requestQuote();
      if (e.target.closest('[data-ql-clear]')) { items = []; save(); render(); }
    });
    root.addEventListener('change', (e) => {
      const tick = e.target.closest('.ck-ql__tick input');
      if (tick) {
        const it = items.find((i) => i.key === tick.closest('[data-key]').dataset.key);
        if (it) { it.sel = tick.checked; save(); render(); root.querySelector(`[data-key="${CSS.escape(it.key)}"] .ck-ql__tick input`)?.focus(); }
        return;
      }
      if (e.target.id === 'ck-ql-all-box') { items.forEach((i) => { i.sel = e.target.checked; }); save(); render(); root.querySelector('#ck-ql-all-box')?.focus(); return; }
      const input = e.target.closest('.ck-ql__qty input');
      if (!input) return;
      const it = items.find((i) => i.key === input.closest('[data-key]').dataset.key);
      if (it) { it.qty = Math.max(MIN, parseInt(input.value, 10) || MIN); save(); render(); }
    });
    root.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') close();
      if (e.key !== 'Tab') return;
      const f = [...panel.querySelectorAll('button, a[href], input')].filter((el) => !el.disabled && el.offsetParent);
      if (!f.length) return;
      if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[f.length - 1].focus(); }
      else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
    });
  }

  function render() {
    // the header count: the number of items on the list
    document.querySelectorAll('.cart-count').forEach((el) => { el.textContent = items.length; el.dataset.count = items.length; });
    document.querySelectorAll('.ck-cart').forEach((el) => el.setAttribute('aria-label', `Quote list, ${plural(items.length, 'item', 'items')}`));
    // every add button says whether its item is on the list
    document.querySelectorAll('[data-quote-add]').forEach(syncButton);
    renderForm();
    if (!root) return;

    countEl.textContent = items.length;
    const allBox = root.querySelector('#ck-ql-all');
    if (!items.length) {
      allBox.hidden = true;
      list.innerHTML = `
        <li class="ck-ql__empty">
          <p class="ck-ql__empty-h">Nothing on your list yet</p>
          <p>Add the products you are considering with <strong>Add to quote list</strong>, then ask for one quote for all of them.</p>
          <a class="btn btn--secondary" href="${esc(BASE)}/category-page.php">Browse the catalogue</a>
        </li>`;
      foot.innerHTML = '';
      foot.hidden = true;
      return;
    }
    const sel = chosen();
    // "Select all": ticks or clears every item at once
    allBox.hidden = items.length < 2;
    allBox.innerHTML = `<label class="ck-ql__allrow"><input type="checkbox" id="ck-ql-all-box"${sel.length === items.length ? ' checked' : ''}> Select all <span>${sel.length} of ${items.length} ticked</span></label>`;
    const ab = allBox.querySelector('input');
    if (ab) ab.indeterminate = sel.length > 0 && sel.length < items.length;

    list.innerHTML = items.map((i) => `
      <li class="ck-ql__item${i.sel ? '' : ' is-off'}" data-key="${esc(i.key)}">
        <label class="ck-ql__tick"><input type="checkbox"${i.sel ? ' checked' : ''}><span class="sr-only">Include ${esc(i.name)} in the quote</span></label>
        <span class="ck-ql__img"><img src="${esc(i.img)}" alt="" width="72" height="72" loading="lazy"></span>
        <span class="ck-ql__what">
          <span class="ck-ql__name">${esc(i.name)}</span>
          ${i.variant ? `<span class="ck-ql__variant">${esc(i.variant)}</span>` : ''}
          ${i.price ? `<span class="ck-ql__price">${esc(i.price)}</span>` : ''}
        </span>
        <span class="ck-ql__qty">
          <button type="button" data-ql-minus aria-label="One fewer ${esc(i.name)}"${i.qty <= MIN ? ' disabled' : ''}>−</button>
          <label><span class="sr-only">Pieces of ${esc(i.name)}</span><input type="number" inputmode="numeric" min="${MIN}" step="1" value="${esc(i.qty)}"></label>
          <button type="button" data-ql-plus aria-label="One more ${esc(i.name)}">+</button>
          <span class="ck-ql__pcs" aria-hidden="true">pcs</span>
        </span>
        <button type="button" class="ck-ql__remove" data-ql-remove aria-label="Remove ${esc(i.name)} from the list">Remove</button>
      </li>`).join('');
    foot.hidden = false;
    foot.innerHTML = `
      <p class="ck-ql__sum"><span>${plural(sel.length, 'item', 'items')} ticked</span><span>${pieces(sel).toLocaleString('en-PH')} pieces</span></p>
      <button type="button" class="btn btn--primary ck-ql__go" data-ql-request${sel.length ? '' : ' disabled'}>${sel.length ? `Request a quote for ${sel.length === 1 ? 'this item' : 'these ' + sel.length + ' items'}` : 'Tick an item to request a quote'}</button>
      <div class="ck-ql__row">
        <button type="button" class="ck-ql__text" data-ql-close>Keep browsing</button>
        <button type="button" class="ck-ql__text" data-ql-clear>Clear the list</button>
      </div>
      <p class="ck-ql__note">At least ${MIN} pieces of each item. Nothing is sent until you send the quote form; we reply within 24 hours.</p>`;
  }

  function syncButton(btn) {
    const key = keyOf({ productId: btn.dataset.productId, variantId: btn.dataset.variantId });
    const on = has(key);
    btn.classList.toggle('is-added', on);
    const name = on ? `${btn.dataset.name} is on your quote list: open the list` : `Add ${btn.dataset.name} to your quote list`;
    btn.setAttribute('aria-label', name);
    btn.title = on ? 'On your quote list' : 'Add to quote list';
    const label = btn.querySelector('.ck-add__label');
    if (label) label.textContent = on ? 'On your quote list' : 'Add to quote list';
  }

  /* ── the quote form: the ticked items at the top of its Product step ── */
  let include = true;          // the list goes into this request (false after "Quote just this one")
  let sentFromList = false;

  function renderForm() {
    const box = document.getElementById('qm-cart');
    if (!box) return;
    const sel = chosen();
    if (!sel.length) { box.hidden = true; box.innerHTML = ''; return; }
    box.hidden = false;
    box.innerHTML = `
      <div class="qm-cart__head">
        <label class="qm-cart__use"><input type="checkbox" id="qm-cart-use"${include ? ' checked' : ''}> Include my quote list (${plural(sel.length, 'item', 'items')}, ${pieces(sel).toLocaleString('en-PH')} pcs)</label>
        <button type="button" class="qm-cart__edit" data-quote-open>Edit the list</button>
      </div>
      <ul class="qm-cart__items${include ? '' : ' is-off'}">
        ${sel.map((i) => `<li><span>${esc(i.name)}${i.variant ? ` <em>${esc(i.variant)}</em>` : ''}</span><strong>${esc(i.qty)} pcs</strong></li>`).join('')}
      </ul>`;
    box.querySelector('#qm-cart-use').addEventListener('change', (e) => { include = e.target.checked; renderForm(); if (include) preset(); });
  }

  /** Pick the form's category, product and quantity range from the ticked items (only fields still empty) */
  function preset(force) {
    const sel = chosen();
    if (!sel.length) return;
    const cat = document.getElementById('qm-product-type');
    const prodInput = document.getElementById('qm-product');
    const first = sel.find((i) => i.productId);
    if (first && cat && (force || !cat.value)) {
      const prod = (window.QM_PRODUCTS || []).find((p) => String(p.id) === String(first.productId));
      const opt = prod && cat.querySelector(`option[data-cat-id="${prod.cat}"]`);
      if (opt) { cat.value = opt.value; if (prodInput) prodInput.value = String(first.productId); }
    }
    const total = pieces(sel);
    const range = total >= 1000 ? '1000+' : total >= 500 ? '500-999' : total >= 300 ? '300-499' : total >= 100 ? '100-299' : total >= 50 ? '50-99' : '10-49';
    const qty = document.getElementById('qm-quantity');
    if (qty && (force || !qty.value) && qty.querySelector(`option[value="${range}"]`)) qty.value = range;
  }

  // every opening of the quote form shows the list; "Quote just this one" (openQuoteFor) leaves it out
  let single = false;
  const origOpen = window.openModal;
  window.openModal = function (id) {
    if (id === 'quote-modal') {
      include = !single && chosen().length > 0;
      single = false;
      renderForm();
      if (include) preset(false);
    }
    return origOpen.apply(this, arguments);
  };
  const origFor = window.openQuoteFor;
  if (typeof origFor === 'function') {
    window.openQuoteFor = function () { single = true; return origFor.apply(this, arguments); };
  }

  /* ── actions ─────────────────────────────────────────────── */
  function add(d) {
    const key = keyOf(d);
    if (!has(key)) {
      items.push({
        key, productId: d.productId || '', variantId: d.variantId || '',
        name: d.name || 'Product', variant: d.variant || '', img: d.img || '', price: d.price || '', qty: MIN, sel: true,
      });
      save();
    }
    render();
    document.querySelectorAll('.ck-cart').forEach((c) => { c.classList.remove('is-bumped'); void c.offsetWidth; c.classList.add('is-bumped'); });
    notice(d.name);
  }
  function remove(key) { items = items.filter((i) => i.key !== key); save(); render(); }
  function step(key, dir) {
    const it = items.find((i) => i.key === key);
    if (!it) return;
    it.qty = Math.max(MIN, (parseInt(it.qty, 10) || MIN) + dir);   // one piece at a time
    save(); render();
    root.querySelector(`[data-key="${CSS.escape(key)}"] [data-ql-${dir > 0 ? 'plus' : 'minus'}]`)?.focus();
  }

  function open() {
    build(); render();
    lastFocus = document.activeElement;
    document.querySelectorAll('.ck-acct[open]').forEach((d) => d.removeAttribute('open'));
    root.hidden = false;
    requestAnimationFrame(() => root.classList.add('is-open'));
    document.body.style.overflow = 'hidden';
    root.querySelector('.ck-ql__x').focus();
  }
  function close() {
    if (!root || root.hidden) return;
    root.classList.remove('is-open');
    // the quote form may be open under the list ("Edit the list"): keep the page locked for it
    if (!document.querySelector('.lm-modal.open')) document.body.style.overflow = '';
    setTimeout(() => { root.hidden = true; }, 220);
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  }

  /** Close the list and open the quote form with the ticked items in it */
  function requestQuote() {
    if (!chosen().length) return;
    close();
    single = false;
    window.openModal('quote-modal');
    preset(true);
  }

  /** The ticked items as lines for the request's details (read by quote-modal.js when it sends) */
  function formLines() {
    const sel = chosen();
    if (!include || !sel.length) { sentFromList = false; return ''; }
    sentFromList = true;
    return `Items from my quote list:\n${sel.map((i) => `• ${i.name}${i.variant ? ' (' + i.variant + ')' : ''}: ${i.qty} pcs`).join('\n')}\n\n`;
  }

  /* a short notice under the header after an add, with a way into the list */
  let noticeEl, noticeTimer;
  function notice(name) {
    if (!noticeEl) {
      noticeEl = document.createElement('div');
      noticeEl.className = 'ck-ql-notice';
      noticeEl.setAttribute('role', 'status');
      document.body.appendChild(noticeEl);
      noticeEl.addEventListener('click', (e) => { if (e.target.closest('[data-quote-open]')) { hideNotice(); open(); } });
    }
    noticeEl.innerHTML = `<span class="ck-ql-notice__tick" aria-hidden="true">✓</span>
      <span><strong>${esc(name)}</strong> is on your quote list</span>
      <button type="button" data-quote-open>View list (${items.length})</button>`;
    noticeEl.classList.add('is-on');
    clearTimeout(noticeTimer);
    noticeTimer = setTimeout(hideNotice, 4500);
  }
  function hideNotice() { noticeEl && noticeEl.classList.remove('is-on'); }

  /* ── wiring ──────────────────────────────────────────────── */
  document.addEventListener('click', (e) => {
    const addBtn = e.target.closest('[data-quote-add]');
    if (addBtn) {
      e.preventDefault(); e.stopPropagation();
      const d = addBtn.dataset;
      if (has(keyOf({ productId: d.productId, variantId: d.variantId }))) return open();
      return add({ productId: d.productId, variantId: d.variantId, name: d.name, variant: d.variant, img: d.img, price: d.price });
    }
    if (e.target.closest('[data-quote-open]')) { e.preventDefault(); open(); return; }
    // the account menu closes when the click lands outside it
    document.querySelectorAll('.ck-acct[open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); });
  }, true);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('.ck-acct[open]').forEach((d) => { d.removeAttribute('open'); d.querySelector('summary').focus(); });
  });
  // a request sent with the list in it takes the sent (ticked) items off the list
  document.addEventListener('ck:quote-sent', () => {
    if (sentFromList) { items = items.filter((i) => !i.sel); save(); render(); }
    sentFromList = false;
  });
  // another tab changed the list
  window.addEventListener('storage', (e) => { if (e.key === KEY) { try { items = JSON.parse(e.newValue || '[]') || []; } catch (er) { items = []; } render(); } });
  // cards drawn later by a page script (category and product pages) get their state too
  new MutationObserver(() => document.querySelectorAll('[data-quote-add]:not([aria-label])').forEach(syncButton))
    .observe(document.body, { childList: true, subtree: true });

  window.QuoteList = { add, open, close, formLines, items: () => items.slice() };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', render); else render();
})();
