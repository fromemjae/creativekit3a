/**
 * assets/js/bulk-actions.js — the checklist on the product and quote tables (includes/bulk-bar.php)
 *
 * Every form[data-bulk] owns the row boxes that name it (input.bulk-check[form=id]). "Select all" ticks the rows
 * that are shown (a search or filter may hide some); the bar counts the ticked rows and highlights them.
 *   - Apply runs the chosen action (status, homepage, assign) on the ticked rows.
 *   - "Delete selected" (admins) deletes the ticked rows in one go, after a dialog that lists them.
 * Rows hidden by a filter are unticked before sending, so only what is on screen is changed.
 */
(function () {
  'use strict';

  const shown = (el) => {
    const row = el.closest('tr, li, .bulk-row') || el;
    return row.offsetParent !== null && !row.hidden && getComputedStyle(row).display !== 'none';
  };
  const nameOf = (box) => (box.getAttribute('aria-label') || '').replace(/^Select /, '');
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* one dialog for every table: "Delete 3 products?", the names, Cancel / Delete */
  let dialog;
  function askDelete(names, noun) {
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.className = 'bulk-dialog';
      dialog.setAttribute('aria-labelledby', 'bulk-dialog-title');
      document.body.appendChild(dialog);
    }
    const n = names.length;
    const shownNames = names.slice(0, 6);
    dialog.innerHTML = `
      <form method="dialog" class="bulk-dialog__card">
        <div class="bulk-dialog__icon" aria-hidden="true"><i class="fas fa-trash-alt"></i></div>
        <h2 id="bulk-dialog-title">Delete ${n} ${noun}${n === 1 ? '' : 's'}?</h2>
        <ul class="bulk-dialog__list">
          ${shownNames.map((x) => `<li>${esc(x)}</li>`).join('')}
          ${n > shownNames.length ? `<li class="bulk-dialog__more">and ${n - shownNames.length} more</li>` : ''}
        </ul>
        <p class="bulk-dialog__warn">This cannot be undone.${noun === 'product' ? ' Their variants are deleted with them.' : ''}</p>
        <div class="bulk-dialog__actions">
          <button value="cancel" class="bulk-dialog__cancel" autofocus>Cancel</button>
          <button value="delete" class="bulk-dialog__ok"><i class="fas fa-trash-alt" aria-hidden="true"></i> Delete ${n === 1 ? 'it' : 'all ' + n}</button>
        </div>
      </form>`;
    return new Promise((resolve) => {
      dialog.addEventListener('close', () => resolve(dialog.returnValue === 'delete'), { once: true });
      dialog.returnValue = '';
      dialog.showModal();
    });
  }

  document.querySelectorAll('form[data-bulk]').forEach((form) => {
    const id = form.id;
    const noun = form.dataset.noun || 'item';
    const action = form.querySelector('[data-bulk-action]');
    const apply = form.querySelector('[data-bulk-apply]');
    const clear = form.querySelector('[data-bulk-clear]');
    const del = form.querySelector('[data-bulk-delete]');
    const count = form.querySelector('[data-bulk-count]');
    const boxes = () => [...document.querySelectorAll(`input.bulk-check[form="${CSS.escape(id)}"]`)];
    const alls = () => [...document.querySelectorAll(`[data-bulk-all="${CSS.escape(id)}"]`)];
    const ticked = () => boxes().filter((b) => b.checked && shown(b));

    const update = () => {
      const visible = boxes().filter(shown);
      const n = ticked().length;
      boxes().forEach((b) => (b.closest('tr, li, .bulk-row') || b).classList.toggle('is-selected', b.checked && shown(b)));
      count.textContent = n ? `${n} ${noun}${n === 1 ? '' : 's'} selected` : 'None selected';
      form.classList.toggle('has-selection', n > 0);
      alls().forEach((a) => {
        a.checked = visible.length > 0 && n === visible.length;
        a.indeterminate = n > 0 && n < visible.length;
      });
      apply.disabled = !(n && action.value);
      if (clear) clear.hidden = !n;
      if (del) {
        del.disabled = !n;
        del.querySelector('span').textContent = n ? `Delete ${n} selected` : 'Delete selected';
      }
    };

    document.addEventListener('change', (e) => {
      const t = e.target;
      if (t.matches(`[data-bulk-all="${CSS.escape(id)}"]`)) {
        boxes().forEach((b) => { if (shown(b)) b.checked = t.checked; });
        update();
      } else if (t.matches(`input.bulk-check[form="${CSS.escape(id)}"]`) || t === action) {
        update();
      }
    });
    clear?.addEventListener('click', () => { boxes().forEach((b) => { b.checked = false; }); update(); });

    // a filter or search that hides rows changes what "all" means: recount when the table changes
    const table = boxes()[0]?.closest('table, ul, .bulk-list');
    if (table) new MutationObserver(update).observe(table, { attributes: true, subtree: true, attributeFilter: ['style', 'hidden'] });
    document.addEventListener('input', () => setTimeout(update, 0));

    const onlyShown = () => boxes().forEach((b) => { if (!shown(b)) b.checked = false; });

    // Apply: the chosen action on the ticked rows
    form.addEventListener('submit', (e) => {
      onlyShown();
      if (!ticked().length || !action.value) { e.preventDefault(); update(); return; }
      apply.disabled = true;
      apply.textContent = 'Applying…';
    });

    // Delete selected: ask in the dialog, then send bulk_action=delete for the ticked rows
    del?.addEventListener('click', async () => {
      onlyShown();
      const rows = ticked();
      if (!rows.length) return update();
      const ok = await askDelete(rows.map(nameOf), noun);
      if (!ok) { del.focus(); return; }
      action.disabled = true;                       // the dropdown's choice is not sent
      const hidden = document.createElement('input');
      hidden.type = 'hidden'; hidden.name = 'bulk_action'; hidden.value = 'delete';
      form.appendChild(hidden);
      del.disabled = true;
      del.querySelector('span').textContent = 'Deleting…';
      HTMLFormElement.prototype.submit.call(form);
    });

    update();
  });
})();
