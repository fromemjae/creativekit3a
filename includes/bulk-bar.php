<?php
/**
 * includes/bulk-bar.php — the checklist for a table of products or quote requests (assets/js/bulk-actions.js)
 *
 *   ck_bulk_bar($cfg)        the bar over the table: "Select all", the count, the action list and Apply
 *   ck_bulk_all($form)       the box in the table's head that ticks every row shown
 *   ck_bulk_check($form, $id, $label)   a row's box
 *
 * The row boxes sit in the table but belong to the bar's form (the form="" attribute), so one POST carries
 * ids[] and bulk_action to the action handler's "bulk" case (actions/product-actions.php, actions/quote-actions.php).
 * $cfg: id, action (URL), noun ('product' / 'quote request'), options ([group label => [value => label]]),
 *       delete (true: a red "Delete selected" button of its own, for admins; it asks first, in a dialog listing the rows).
 */

if (!function_exists('ck_bulk_bar')) {
    function ck_bulk_bar(array $cfg): void {
        $id = $cfg['id']; ?>
        <form class="bulk-bar" id="<?= e($id) ?>" action="<?= e($cfg['action']) ?>" method="POST" data-bulk
              data-noun="<?= e($cfg['noun']) ?>" data-danger="delete">
          <input type="hidden" name="action" value="bulk">
          <?= csrf_field() ?>
          <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '') ?>">
          <label class="bulk-bar__all"><input type="checkbox" data-bulk-all="<?= e($id) ?>"> Select all</label>
          <span class="bulk-bar__count" data-bulk-count aria-live="polite">None selected</span>
          <label class="sr-only" for="<?= e($id) ?>-action">Action for the ticked <?= e($cfg['noun']) ?>s</label>
          <select class="bulk-bar__action" id="<?= e($id) ?>-action" name="bulk_action" data-bulk-action>
            <option value="">Choose an action…</option>
            <?php foreach ($cfg['options'] as $group => $opts): ?>
              <optgroup label="<?= e($group) ?>">
                <?php foreach ($opts as $val => $label): ?>
                  <option value="<?= e((string)$val) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="bulk-bar__apply" data-bulk-apply disabled>Apply</button>
          <button type="button" class="bulk-bar__clear" data-bulk-clear hidden>Clear</button>
          <?php if (!empty($cfg['delete'])): ?>
            <button type="button" class="bulk-bar__delete" data-bulk-delete disabled><i class="fas fa-trash-alt" aria-hidden="true"></i> <span>Delete selected</span></button>
          <?php endif; ?>
        </form>
    <?php }

    function ck_bulk_all(string $form): void { ?>
        <input type="checkbox" class="bulk-check-all" data-bulk-all="<?= e($form) ?>" aria-label="Select every row shown">
    <?php }

    function ck_bulk_check(string $form, int $id, string $label): void { ?>
        <input type="checkbox" class="bulk-check" name="ids[]" value="<?= $id ?>" form="<?= e($form) ?>" aria-label="Select <?= e($label) ?>">
    <?php }
}
