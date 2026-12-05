<?php
require_once __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$title     = $title     ?? $page_title ?? 'CreativeKit3A | Corporate Giveaways Philippines';
$meta_desc = $meta_desc ?? 'Corporate giveaways printed, engraved or embroidered with your logo, from 10 pieces. CreativeKit3A, Tondo, Manila.';
$extra_css = $extra_css ?? [];

$script_path   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$is_storefront = $is_storefront ?? !(str_contains($script_path, '/admin/') && basename($script_path) !== 'login.php');
?>
<!DOCTYPE html>
<?php if ($is_storefront): ?>
<html lang="en" data-type="product" data-radius="soft" data-buttons="solid" data-motion>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= htmlspecialchars($title) ?></title>
  <meta name="description" content="<?= htmlspecialchars($meta_desc) ?>">
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?= htmlspecialchars($title) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($meta_desc) ?>">
  <meta property="og:image" content="<?= htmlspecialchars(url('/share.jpg')) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="<?= htmlspecialchars(url('/assets/images/logo.png')) ?>" type="image/png">
  <meta name="theme-color" content="#ffffff">
  <meta name="site-kind" content="other">
  <meta name="page-type" content="product">

  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/vendor/fonts/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/vendor/fontawesome/css/all.min.css')) ?>">

  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/kit/system.css')) ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/kit/ui/cards.css')) ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/kit/motion/motion.css')) ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/kit/layout/layout.css')) ?>">
  <style>
  :root {
    --p-bg: #ffffff; --p-surface: #fff1e6; --p-ink: #1f2b4d; --p-muted: #5f6984;
    --p-accent: #ff6b00; --p-accent-ink: #111111; --p-action: #ff6b00; --p-action-ink: #111111;
    --p-inv-bg: #1f2b4d; --p-inv-surface: #2c3859; --p-inv-ink: #ffffff; --p-inv-muted: #a2a8b8;
    --p-inv-accent: #ff6b00; --p-inv-accent-ink: #111111; --p-inv-action: #ff6b00; --p-inv-action-ink: #111111;
    --font-display: "Mona Sans", system-ui, sans-serif;
    --font-text: "Mona Sans", system-ui, sans-serif;
    --display-weight: 400;
    --display-tracking: -0.03em;
    --display-tracking-xl: -0.04em;
    --display-stretch: 104%;
    --ly-scale: 0.96;
  }
  </style>
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/css/storefront.css')) ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/css/quote-modal.css')) ?>">
  <?php foreach ($extra_css as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset($css)) ?>">
  <?php endforeach; ?>

  <script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
  <?php if (!empty($use_moment)): ?>
  <script>document.documentElement.classList.add('mo-js');setTimeout(()=>document.documentElement.classList.add('mo-safe'),2500)</script>
  <link rel="modulepreload" href="<?= htmlspecialchars(url('/assets/kit/moments/moments.js')) ?>">
  <link rel="modulepreload" href="<?= htmlspecialchars(url('/assets/kit/moments/lib.js')) ?>">
  <link rel="modulepreload" href="<?= htmlspecialchars(url('/assets/kit/moments/' . $use_moment . '/moment.js')) ?>">
  <?php endif; ?>
  <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<?php else: ?>
<html lang="en"<?= !empty($console_head) ? ' data-type="service"' : '' ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= htmlspecialchars($meta_desc) ?>">
  <title><?= htmlspecialchars($title) ?></title>
  <?php if (!empty($console_head)): ?>
  <meta name="robots" content="noindex">
  <meta name="site-kind" content="other">
  <meta name="page-type" content="service">
  <meta property="og:title" content="<?= htmlspecialchars($title) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($meta_desc) ?>">
  <meta property="og:image" content="<?= htmlspecialchars(url('/share.jpg')) ?>">
  <meta name="theme-color" content="#1f2b4d">
  <link rel="icon" href="<?= htmlspecialchars(url('/assets/images/logo.png')) ?>" type="image/png">
  <script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
  <?php endif; ?>

  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/vendor/fonts/fonts.css')) ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/vendor/fontawesome/css/all.min.css')) ?>">

  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/css/global.css')) ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/css/style.css')) ?>">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('/assets/css/quote-modal.css')) ?>">

  <?php foreach ($extra_css as $css): ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset($css)) ?>">
  <?php endforeach; ?>
  <script>window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<?php endif; ?>
