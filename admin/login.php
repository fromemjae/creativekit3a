<?php
/**
 * admin/login.php — Staff & Administrator Authentication Portal
 * Dedicated Assets:
 *   - CSS: /assets/css/login.css
 *   - JS:  /assets/js/login.js
 */

require_once __DIR__ . '/../config/db.php';

// If already logged in, redirect straight to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$page_title = 'Staff & Admin Login | CreativeKit 3A';
$extra_css  = ['/assets/css/login.css'];
$extra_js   = ['/assets/js/login.js'];

// Retrieve and clear flash errors from session
$login_errors = $_SESSION['login_errors'] ?? [];
$login_email  = $_SESSION['login_email'] ?? '';
$login_as     = $_SESSION['login_as'] ?? 'staff';   // this page starts on Admin; a failed attempt keeps the choice
unset($_SESSION['login_errors'], $_SESSION['login_email'], $_SESSION['login_as']);
require_once __DIR__ . '/../includes/login-role.php';

$flash = get_flash();

include __DIR__ . '/../includes/head.php';
?>
<body>
<?php
include __DIR__ . '/../includes/topbar.php';
include __DIR__ . '/../includes/navbar.php';
?>

<main class="login-wrapper">
  <div class="container login-container">

    <!-- Flash message if redirected with status -->
    <?php if ($flash): ?>
      <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="alert">
        <span><i class="fas fa-info-circle"></i> <?= htmlspecialchars($flash['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Close">&times;</button>
      </div>
    <?php endif; ?>

    <div class="login-grid">

      <!-- Login Card -->
      <div class="login-card">
        <div class="login-header">
          <div class="login-badge">
            <i class="fas fa-shield-alt"></i> Secure Staff Portal
          </div>
          <h1>Welcome Back</h1>
          <p>Sign in to manage products, quote requests, and summary reports.</p>
        </div>

        <!-- Server-side validation errors -->
        <?php if (!empty($login_errors)): ?>
          <div class="alert alert-danger" id="server-error-box" role="alert">
            <div>
              <i class="fas fa-exclamation-triangle"></i>
              <strong>Please check your credentials:</strong>
              <ul style="margin-top:6px; padding-left:18px;">
                <?php foreach ($login_errors as $err): ?>
                  <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <button type="button" class="alert-close" aria-label="Close">&times;</button>
          </div>
        <?php endif; ?>

        <!-- Client-side dynamic error box (populated via JS submit event) -->
        <div class="alert alert-danger" id="client-error-box" style="display:none;" role="alert">
          <div id="client-error-msg"></div>
        </div>

        <!-- Login Form -->
        <form action="<?= BASE_URL ?>/auth/login.php" method="POST" id="login-form" novalidate>
          <?= csrf_field() ?>
          <?php ck_login_role($login_as); ?>
          <div class="form-group">
            <label for="email">
              <i class="fas fa-envelope"></i> Email Address
            </label>
            <input 
              type="email" 
              name="email" 
              id="email" 
              class="form-control" 
              placeholder="name@company.com"
              value="<?= htmlspecialchars($login_email) ?>" 
              required 
              autocomplete="email"
              autofocus
            >
            <span class="field-error" id="email-error"></span>
          </div>

          <div class="form-group">
            <div style="display:flex; justify-content:space-between; align-items:center;">
              <label for="password">
                <i class="fas fa-lock"></i> Password
              </label>
              <button type="button" class="btn-toggle-pw" id="toggle-password" aria-label="Toggle password visibility">
                <i class="fas fa-eye" id="toggle-pw-icon"></i> <span id="toggle-pw-text">Show</span>
              </button>
            </div>
            <input 
              type="password" 
              name="password" 
              id="password" 
              class="form-control" 
              placeholder="Enter your password"
              required 
              autocomplete="current-password"
            >
            <span class="field-error" id="password-error"></span>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-lg" id="btn-submit-login">
            <i class="fas fa-sign-in-alt"></i> <span data-role-only="staff"<?= $login_as === 'staff' ? '' : ' hidden' ?>>Sign In to Portal</span><span data-role-only="customer"<?= $login_as === 'staff' ? ' hidden' : '' ?>>Sign In</span>
          </button>
        </form>

        <div class="login-footer">
          <a href="<?= BASE_URL ?>/index.php"><i class="fas fa-arrow-left"></i> Return to CreativeKit 3A Storefront</a>
        </div>
      </div>

    </div>
  </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
