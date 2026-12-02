<?php
/**
 * includes/navbar.php — The storefront header (CreativeKit3A design system, nav-mega).
 *
 * Two fixed rows. The bar: the logo, the product search (the widest thing in it), the account (Sign in,
 * or the person's initials and first name opening Dashboard / My quote list / Log out), the quote list and
 * Request a quote, with How it works, About and Contact us after the logo; under 1440px the search folds to its
 * round button and opens over the words when pressed. The quote list is a cart icon with its count. The navy row
 * under it: every main category with its hover menu; a click opens the category's page. On a phone
 * /assets/kit/system.js turns the bar into a sheet: Categories (one fold per category), How it works, About and
 * Contact us, with the search, account, quote list and Request a quote at its foot. The category panel is built from the categories, products and product_variants
 * tables through config/db.php, nothing is hardcoded. (includes/topbar.php prints nothing.)
 *
 * Optional variable:
 *   $active_nav (string) — main-category slug of the page (marks the Categories word)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$active_nav   = $active_nav ?? '';
$is_logged_in = isset($_SESSION['user_id']);
$user_name    = $_SESSION['user_name'] ?? '';
$user_role    = $_SESSION['user_role'] ?? '';
$is_staff     = in_array($user_role, ['admin', 'staff'], true);
$search_value = trim($_GET['q'] ?? $_GET['s'] ?? '');

// -------------------------------------------------------------
// Menu data: main category → subcategory columns → product links (the old home menu's
// shape), plus each category's product list and count for the footer and the home chips
// -------------------------------------------------------------
$mega_menu = [];
$nav_pdo = function_exists('get_db') ? get_db() : null;
if ($nav_pdo) {
    try {
        $rows = $nav_pdo->query(
            "SELECT mc.slug AS cat_slug, mc.name AS cat_name,
                    sc.slug AS sub_slug, sc.name AS sub_name,
                    p.name  AS product_name, p.slug AS product_slug,
                    COUNT(v.id) AS variant_count
             FROM categories AS mc
             INNER JOIN categories AS sc ON sc.parent_id = mc.id AND sc.is_active = 1
             LEFT JOIN products AS p ON p.category_id = sc.id AND p.status = 'active'
             LEFT JOIN product_variants AS v ON v.product_id = p.id
             WHERE mc.parent_id IS NULL AND mc.is_active = 1
             GROUP BY mc.id, mc.slug, mc.name, mc.sort_order, sc.id, sc.slug, sc.name, sc.sort_order, p.id, p.name, p.slug
             ORDER BY mc.sort_order ASC, sc.sort_order ASC, p.name ASC"
        )->fetchAll();
        foreach ($rows as $r) {
            $cat = &$mega_menu[$r['cat_slug']];
            $cat['name']  = $r['cat_name'];
            $cat['links'] = $cat['links'] ?? [];
            $cat['count'] = $cat['count'] ?? 0;
            $cat['cols'][$r['sub_slug']]['name']  = $r['sub_name'];
            $cat['cols'][$r['sub_slug']]['links'] = $cat['cols'][$r['sub_slug']]['links'] ?? [];
            if ($r['product_slug']) {
                $cat['count']++;
                $link = [
                    'name' => $r['product_name'],
                    'url'  => product_url($r['cat_slug'], $r['sub_slug'], $r['product_slug'], (int)$r['variant_count']),
                ];
                $cat['links'][] = $link;
                $cat['cols'][$r['sub_slug']]['links'][] = $link;
            }
            unset($cat);
        }
    } catch (PDOException $e) {
        $mega_menu = [];
    }
}
$chev = '<svg class="chev" viewBox="0 0 12 12" aria-hidden="true"><path d="M3 4.5l3 3 3-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$cat_href = fn(string $c, string $sub = '') => BASE_URL . '/category-page.php?cat=' . urlencode($c) . ($sub !== '' ? '&subcat=' . urlencode($sub) : '');
?>
<?php
// the signed-in person as the header shows them: initials, first name, role
$acct_first    = $user_name !== '' ? explode(' ', trim($user_name))[0] : '';
$acct_initials = '';
foreach (array_slice(preg_split('/\s+/', trim($user_name)), 0, 2) as $part) { $acct_initials .= mb_strtoupper(mb_substr($part, 0, 1)); }
$acct_role     = ['admin' => 'Administrator', 'staff' => 'Staff'][$user_role] ?? 'Customer';
?>
<header class="nav" id="site-nav">
  <div class="wrap nav__bar">
    <a class="skip-link" href="#top">Skip to content</a>
    <a class="nav__logo ck-logo" href="<?= BASE_URL ?>/" aria-label="CreativeKit3A home">
      <img src="<?= BASE_URL ?>/assets/images/logo.png" alt="" width="28" height="28">
      <span class="ck-logo__name">CreativeKit3A</span>
    </a>

    <!-- the words: How it works, About, Contact us in the bar; on a phone the sheet adds Categories (one fold per category) -->
    <nav class="nav__links" aria-label="Main">
      <div class="nav__item ck-catalogue">
        <a class="nav__link" href="<?= BASE_URL ?>/category-page.php"<?= $active_nav ? ' aria-current="page"' : '' ?>>Categories</a>
        <div class="nav__menu ck-sheet-cats">
          <div class="wrap">
            <?php foreach ($mega_menu as $cat_slug => $cat): ?>
              <details class="ck-fold"<?= $active_nav === $cat_slug ? ' open' : '' ?>>
                <summary><?= htmlspecialchars($cat['name']) ?><span><?= (int)$cat['count'] ?></span></summary>
                <a href="<?= htmlspecialchars($cat_href($cat_slug)) ?>">All <?= htmlspecialchars($cat['name']) ?></a>
                <?php foreach ($cat['cols'] ?? [] as $sub_slug => $col): ?>
                  <a href="<?= htmlspecialchars($cat_href($cat_slug, $sub_slug)) ?>"><?= htmlspecialchars($col['name']) ?></a>
                <?php endforeach; ?>
              </details>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="nav__item"><a class="nav__link" href="<?= BASE_URL ?>/#how">How it works</a></div>
      <div class="nav__item"><a class="nav__link" href="<?= BASE_URL ?>/#about">About</a></div>
      <div class="nav__item"><a class="nav__link" href="<?= BASE_URL ?>/#contact-heading">Contact us</a></div>
    </nav>


    <div class="nav__actions">
      <!-- Search (submits to the catalog: SQL LIKE across products) -->
      <form class="navbar-search ck-search" role="search" action="<?= BASE_URL ?>/category-page.php" method="get">
        <label class="ck-search__label" for="navbar-search-input">Search</label>
        <input type="search" name="q" placeholder="Mugs, bags, pens…" id="navbar-search-input" value="<?= htmlspecialchars($search_value) ?>" autocomplete="off">
        <button class="ck-search__go" type="submit" aria-label="Search the catalogue">
          <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="8.5" cy="8.5" r="5.75" fill="none" stroke="currentColor" stroke-width="2"/><path d="M13 13l4.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </button>
      </form>

      <div class="navbar-user-area ck-account">
        <?php if ($is_logged_in): ?>
          <details class="ck-acct">
            <summary class="ck-acct__btn" aria-label="Account: <?= htmlspecialchars($user_name) ?> (<?= $acct_role ?>)">
              <span class="ck-acct__avatar<?= $is_staff ? ' is-staff' : '' ?>" aria-hidden="true"><?= htmlspecialchars($acct_initials) ?></span>
              <span class="ck-acct__who">
                <span class="ck-acct__name"><?= htmlspecialchars($acct_first) ?></span>
                <span class="ck-acct__role"><?= $acct_role ?></span>
              </span>
              <?= $chev ?>
            </summary>
            <div class="ck-acct__menu">
              <p class="ck-acct__full"><?= htmlspecialchars($user_name) ?><span><?= $is_staff ? 'Signed in as ' . strtolower($acct_role) : 'Signed in' ?></span></p>
              <?php if ($is_staff): ?>
                <a class="ck-acct__item" href="<?= BASE_URL ?>/admin/dashboard.php"><i class="fas fa-chart-line" aria-hidden="true"></i> Dashboard</a>
              <?php endif; ?>
              <button class="ck-acct__item" type="button" data-quote-open><i class="fas fa-clipboard-list" aria-hidden="true"></i> My quote list</button>
              <a class="ck-acct__item" href="<?= BASE_URL ?>/auth/logout.php"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i> Log out</a>
            </div>
          </details>
        <?php else: ?>
          <button class="ck-signin" type="button" onclick="openModal('login-modal')">
            <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="7" r="3.5" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M3.5 17c.8-3.2 3.4-5 6.5-5s5.7 1.8 6.5 5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
            Sign in
          </button>
          <button class="ck-sheet-register" type="button" onclick="openModal('register-modal')">Create an account</button>
        <?php endif; ?>
      </div>

      <button class="navbar-cart ck-cart" type="button" data-quote-open aria-label="Quote list, 0 items" title="Quote list">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 3.5h2.6l2.3 11.2a1.6 1.6 0 0 0 1.6 1.3h8.7a1.6 1.6 0 0 0 1.6-1.2l1.6-6.9H6.2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="9.5" cy="19.6" r="1.5" fill="currentColor"/><circle cx="17.3" cy="19.6" r="1.5" fill="currentColor"/></svg>
        <span class="ck-cart__label">Quote list</span>
        <span class="cart-count" data-count="0" aria-hidden="true">0</span>
      </button>

      <a class="btn btn--primary btn-chat" href="<?= BASE_URL ?>/#contact-heading" onclick="openModal('quote-modal'); return false;">Request a quote</a>
    </div>

    <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menu">
      <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M2 5h14M2 13h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
    </button>
  </div>

  <!-- The navy row: every main category; on hover its subcategories in columns with their products under them,
       a click opens the category's page (from the database) -->
  <div class="wrap mega-menu-bar">
    <ul class="mega-menu-nav" aria-label="Categories">
      <?php foreach ($mega_menu as $cat_slug => $cat):
        $cols = $cat['cols'] ?? [];
        $n    = count($cols); ?>
        <li class="mega-menu-item<?= $active_nav === $cat_slug ? ' active-cat' : '' ?>">
          <a class="mega-menu-link" href="<?= htmlspecialchars($cat_href($cat_slug)) ?>"<?= $active_nav === $cat_slug ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($cat['name']) ?> <?= $chev ?></a>
          <div class="mega-dropdown">
            <div class="wrap mega-dropdown__in">
              <div class="mega-dropdown__cols" style="--mega-cols: <?= $n <= 4 ? max(1, $n) : (int)ceil($n / 2) ?>;">
                <?php foreach ($cols as $sub_slug => $col): ?>
                  <div class="mega-dropdown-col">
                    <a class="mega-dropdown-col__head" href="<?= htmlspecialchars($cat_href($cat_slug, $sub_slug)) ?>"><?= htmlspecialchars($col['name']) ?></a>
                    <?php foreach (array_slice($col['links'], 0, 5) as $link): ?>
                      <a href="<?= htmlspecialchars(url($link['url'])) ?>"><?= htmlspecialchars($link['name']) ?></a>
                    <?php endforeach; ?>
                    <?php if (count($col['links']) > 5): ?>
                      <a class="mega-dropdown-col__more" href="<?= htmlspecialchars($cat_href($cat_slug, $sub_slug)) ?>">All <?= count($col['links']) ?> products</a>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
              <a class="mega-dropdown__all" href="<?= htmlspecialchars($cat_href($cat_slug)) ?>">
                <span class="mega-dropdown__count"><?= (int)$cat['count'] ?> products</span>
                <span class="mega-dropdown__name">See all <?= htmlspecialchars($cat['name']) ?></span>
                <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </a>
            </div>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</header>
<main id="top">
