<?php
if (!function_exists('ck_login_role')) {
    function ck_login_role(string $selected = 'customer'): void {
        $selected = $selected === 'staff' ? 'staff' : 'customer'; ?>
        <fieldset class="lm-role" data-login-role>
          <legend class="lm-role__legend">Sign in as</legend>
          <div class="lm-role__opts">
            <label class="lm-role__opt">
              <input type="radio" name="login_as" value="customer"<?= $selected === 'customer' ? ' checked' : '' ?>>
              <span><i class="fas fa-user" aria-hidden="true"></i> User</span>
            </label>
            <label class="lm-role__opt">
              <input type="radio" name="login_as" value="staff"<?= $selected === 'staff' ? ' checked' : '' ?>>
              <span><i class="fas fa-user-shield" aria-hidden="true"></i> Admin</span>
            </label>
          </div>
          <p class="lm-role__hint" data-role-only="customer"<?= $selected === 'customer' ? '' : ' hidden' ?>>Request quotes and keep your details for next time.</p>
          <p class="lm-role__hint" data-role-only="staff"<?= $selected === 'staff' ? '' : ' hidden' ?>>For CreativeKit3A admins and staff. Opens the management portal.</p>
        </fieldset>
    <?php }
}
