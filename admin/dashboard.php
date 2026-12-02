<?php
/**
 * admin/dashboard.php — Role-Based Administrative Dashboard
 * Protected route: requires authentication.
 * Look: the super admin console's components (assets/css/super-admin.css): a navy overview with live
 * counts, jump links, then sections for the quote pipeline, recent requests, the catalogue and activity.
 *   - JS: /assets/js/dashboard.js (the activity filter)
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/guard.php';
require_once __DIR__ . '/../includes/bulk-bar.php';
require_once __DIR__ . '/../config/quotes.php';   // quote_quantity_label(): "50–99", "1,000+"

$page_title    = 'Dashboard | CreativeKit3A';
$extra_css     = ['/assets/css/admin.css', '/assets/css/super-admin.css', '/assets/css/bulk-actions.css'];   // the super admin console's components
$admin_heading = 'Dashboard';
$extra_js      = ['/assets/js/dashboard.js', '/assets/js/bulk-actions.js'];
$console_head  = true;   // includes/head.php: Mona Sans, page metas and the entrance line, as on the console

$flash = get_flash();

// -------------------------------------------------------------
// Live Database Queries for Dashboard Metrics
// -------------------------------------------------------------
$total_products    = 0;
$active_products   = 0;
$total_quotes      = 0;
$new_quotes        = 0;
$total_categories  = 0;
$total_staff       = 0;
$assigned_to_me    = 0;
$recent_quotes     = [];
$recent_activities = [];
$pipeline          = [];   // status => ['count' => n, 'units' => n]
$pipeline_units    = 0;

if ($pdo) {
    // 1. Total products count
    $stmt = $pdo->query('SELECT COUNT(*) FROM products');
    $total_products = (int)$stmt->fetchColumn();

    // 2. Active products count
    $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'");
    $active_products = (int)$stmt->fetchColumn();

    // 3. Total quotes count
    $stmt = $pdo->query('SELECT COUNT(*) FROM quote_requests');
    $total_quotes = (int)$stmt->fetchColumn();

    // 4. New / unreviewed quotes count
    $stmt = $pdo->query("SELECT COUNT(*) FROM quote_requests WHERE status = 'new'");
    $new_quotes = (int)$stmt->fetchColumn();

    // 5. Total top-level categories
    $stmt = $pdo->query('SELECT COUNT(*) FROM categories WHERE parent_id IS NULL');
    $total_categories = (int)$stmt->fetchColumn();

    // 6. Total active staff members
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'staff' AND is_active = 1");
    $total_staff = (int)$stmt->fetchColumn();

    // 7. Quotes assigned specifically to current staff member
    if (!$is_admin) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM quote_requests WHERE assigned_to = :uid');
        $stmt->execute([':uid' => $current_user_id]);
        $assigned_to_me = (int)$stmt->fetchColumn();
    }

    // 8. Recent Quote Requests (with product name join)
    $stmt = $pdo->query('SELECT q.*, p.name AS product_name 
                         FROM quote_requests AS q 
                         LEFT JOIN products AS p ON q.product_id = p.id 
                         ORDER BY q.created_at DESC 
                         LIMIT 5');
    $recent_quotes = $stmt->fetchAll();

    // 9. Recent Activity Log (demonstrating CONCAT and LEFT JOIN)
    $stmt = $pdo->query("SELECT a.*, 
                                CONCAT(u.first_name, ' ', u.last_name) AS user_full_name,
                                u.role AS user_role
                         FROM activity_log AS a 
                         LEFT JOIN users AS u ON a.user_id = u.id 
                         ORDER BY a.created_at DESC 
                         LIMIT 8");
    $recent_activities = $stmt->fetchAll();

    // 10. Quote pipeline: requests and units per workflow status (GROUP BY)
    foreach (['new', 'reviewing', 'quoted', 'accepted', 'declined'] as $st) {
        $pipeline[$st] = ['count' => 0, 'units' => 0];
    }
    $stmt = $pdo->query('SELECT status, COUNT(*) AS cnt, COALESCE(SUM(quantity), 0) AS units
                         FROM quote_requests
                         GROUP BY status');
    foreach ($stmt->fetchAll() as $row) {
        $pipeline[$row['status']] = ['count' => (int)$row['cnt'], 'units' => (int)$row['units']];
        $pipeline_units += (int)$row['units'];
    }

    // 11. Catalogue: variants and how many have their own photo
    $catalog = $pdo->query("SELECT COUNT(*) AS variants,
                                   SUM(image LIKE '/assets/images/products/%') AS photos
                            FROM product_variants")->fetch();
}
$catalog       = $catalog ?? ['variants' => 0, 'photos' => 0];
$need_photos   = (int)$catalog['variants'] - (int)$catalog['photos'];
$accepted_pct  = $total_quotes ? round(100 * ($pipeline['accepted']['count'] ?? 0) / $total_quotes) : 0;
$status_labels = ['new' => 'New', 'reviewing' => 'Reviewing', 'quoted' => 'Quoted', 'accepted' => 'Accepted', 'declined' => 'Declined'];
$status_class  = ['new' => 'sa-state--warn', 'reviewing' => 'sa-role--staff', 'quoted' => 'sa-role--staff', 'accepted' => 'sa-state--on', 'declined' => 'sa-state--off'];
$when = fn($t) => date('M j, g:i a', strtotime($t));
$pipeline_max = max(1, ...array_column($pipeline, 'count'));

include __DIR__ . '/../includes/head.php';
?>
<body class="admin-body">
<?php include __DIR__ . '/../includes/admin-layout.php'; ?>

<!-- Staff dashboard, in the super admin console's look: navy overview, jump links, sections of cards -->
<main class="sa" id="sa-main">

  <?php if ($flash): ?>
    <div class="sa-flash sa-flash--<?= e($flash['type']) ?>" role="status">
      <i class="fas <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-info' ?>" aria-hidden="true"></i>
      <span><?= e($flash['message']) ?></span>
    </div>
  <?php endif; ?>

  <!-- 1. Overview -->
  <section class="sa-hero" data-enter aria-labelledby="dash-title">
    <div class="wrap">
    <div class="sa-hero__text">
      <p class="sa-eyebrow"><?= $is_admin ? 'Admin dashboard' : 'Staff dashboard' ?> · <?= date('l, F j') ?></p>
      <h1 id="dash-title">Quote requests, products and the day's activity at a glance</h1>
      <p class="sa-lead">Welcome back, <?= e($current_user_name) ?>. <?= $new_quotes ?> new quote request<?= $new_quotes === 1 ? '' : 's' ?> <?= $new_quotes === 1 ? 'is' : 'are' ?> waiting<?= $is_admin ? '' : ', ' . $assigned_to_me . ' assigned to you' ?>, and <?= $active_products ?> products are live in the shop.</p>
      <div class="sa-hero__actions">
        <a class="sa-btn sa-btn--primary" href="<?= BASE_URL ?>/admin/quotes.php?status=new">Review new requests</a>
        <a class="sa-btn sa-btn--ghost" href="<?= BASE_URL ?>/admin/product-form.php">Add a product</a>
      </div>
    </div>
    <ul class="sa-stats" aria-label="Live counts">
      <li class="sa-stat sa-stat--orange">
        <span class="sa-stat__label"><i class="fas fa-inbox" aria-hidden="true"></i> New requests</span>
        <strong class="sa-stat__value"><?= $new_quotes ?></strong>
        <span class="sa-stat__note">waiting for a first reply</span>
      </li>
      <li class="sa-stat">
        <span class="sa-stat__label"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i> Quote requests</span>
        <strong class="sa-stat__value"><?= $total_quotes ?></strong>
        <span class="sa-stat__note"><?= number_format($pipeline_units) ?> pieces at least</span>
      </li>
      <li class="sa-stat">
        <span class="sa-stat__label"><i class="fas fa-box-open" aria-hidden="true"></i> Products</span>
        <strong class="sa-stat__value"><?= $active_products ?><small>/<?= $total_products ?></small></strong>
        <span class="sa-stat__note">live in the shop</span>
      </li>
      <li class="sa-stat">
        <span class="sa-stat__label"><i class="fas fa-layer-group" aria-hidden="true"></i> Variants</span>
        <strong class="sa-stat__value"><?= (int)$catalog['variants'] ?></strong>
        <span class="sa-stat__note"><?= $need_photos ?> still need a photo</span>
      </li>
      <li class="sa-stat">
        <span class="sa-stat__label"><i class="fas fa-<?= $is_admin ? 'users' : 'user-check' ?>" aria-hidden="true"></i> <?= $is_admin ? 'Active staff' : 'Assigned to you' ?></span>
        <strong class="sa-stat__value"><?= $is_admin ? $total_staff : $assigned_to_me ?></strong>
        <span class="sa-stat__note"><?= $is_admin ? 'sales accounts' : 'quote requests' ?></span>
      </li>
      <li class="sa-stat sa-stat--navy">
        <span class="sa-stat__label"><i class="fas fa-circle-check" aria-hidden="true"></i> Accepted</span>
        <strong class="sa-stat__value sa-stat__value--word"><?= $accepted_pct ?>%</strong>
        <span class="sa-stat__note">of all requests</span>
      </li>
    </ul>
    </div>
  </section>

  <nav class="sa-jump" aria-label="Dashboard sections">
    <a href="#pipeline"><i class="fas fa-chart-simple" aria-hidden="true"></i> Pipeline <span><?= $total_quotes ?></span></a>
    <a href="#recent"><i class="fas fa-file-lines" aria-hidden="true"></i> Recent requests</a>
    <a href="#activity"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i> Activity</a>
    <?php if ($is_admin): ?><a href="<?= BASE_URL ?>/admin/super-admin.php"><i class="fas fa-user-shield" aria-hidden="true"></i> Super admin</a><?php endif; ?>
  </nav>

  <!-- 2. Quote pipeline -->
  <section class="sa-section" id="pipeline" aria-labelledby="pipeline-h">
    <div class="wrap">
    <div class="sa-section__head">
      <div>
        <h2 id="pipeline-h">Quote pipeline</h2>
        <p class="sa-sub">Every quote request by where it is in the workflow. Select a stage to open those requests.</p>
      </div>
      <a class="sa-btn sa-btn--ghost" href="<?= BASE_URL ?>/admin/reports.php"><i class="fas fa-chart-bar" aria-hidden="true"></i> Open the reports</a>
    </div>
    <ul class="dash-pipeline">
      <?php foreach ($pipeline as $st => $row): ?>
        <li>
          <a class="dash-stage" href="<?= BASE_URL ?>/admin/quotes.php?status=<?= urlencode($st) ?>">
            <span class="dash-stage__top"><span class="sa-state <?= $status_class[$st] ?>"><?= $status_labels[$st] ?></span><strong><?= $row['count'] ?></strong></span>
            <span class="dash-stage__bar" aria-hidden="true"><span style="width: <?= round(100 * $row['count'] / $pipeline_max) ?>%"></span></span>
            <span class="dash-stage__note"><?= number_format($row['units']) ?> pieces</span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
    </div>
  </section>

  <!-- 3. Recent quote requests -->
  <section class="sa-section" id="recent" aria-labelledby="recent-h">
    <div class="wrap">
    <div class="sa-section__head">
      <div>
        <h2 id="recent-h">Recent quote requests</h2>
        <p class="sa-sub">The five newest requests from the storefront's quote form.</p>
      </div>
      <a class="sa-btn sa-btn--primary" href="<?= BASE_URL ?>/admin/quotes.php"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i> All requests (<?= $total_quotes ?>)</a>
    </div>
    <?php if ($recent_quotes): ?>
      <div class="sa-card sa-cat-gaps">
        <?php // the checklist: tick requests, then set their status, assign them or delete them (the last two for admins)
        $bulk_opts = ['Set the status' => ['status:new' => 'New', 'status:reviewing' => 'Reviewing', 'status:quoted' => 'Quoted', 'status:accepted' => 'Accepted', 'status:declined' => 'Declined']];
        if ($is_admin && $pdo) {
            $assign = ['assign:none' => 'Unassigned'];
            foreach ($pdo->query("SELECT id, CONCAT(first_name, ' ', last_name) AS n, role FROM users WHERE is_active = 1 AND role IN ('admin','staff') ORDER BY role, first_name") as $sm) {
                $assign['assign:' . (int)$sm['id']] = $sm['n'] . ' (' . ucfirst($sm['role']) . ')';
            }
            $bulk_opts['Assign to'] = $assign;
        }
        ck_bulk_bar(['id' => 'bulk-recent', 'action' => BASE_URL . '/actions/quote-actions.php', 'noun' => 'quote request', 'options' => $bulk_opts, 'delete' => $is_admin]); ?>
        <table class="sa-cat-table">
          <caption class="sa-visually-hidden">Recent quote requests</caption>
          <thead><tr><th scope="col" class="col-check"><?php ck_bulk_all('bulk-recent'); ?></th><th scope="col">Customer</th><th scope="col">Item</th><th scope="col">Pieces</th><th scope="col">Status</th><th scope="col">Received</th><th scope="col"><span class="sa-visually-hidden">Open</span></th></tr></thead>
          <tbody>
            <?php foreach ($recent_quotes as $q): ?>
              <tr>
                <td class="col-check"><?php ck_bulk_check('bulk-recent', (int)$q['id'], 'quote #' . $q['id'] . ' from ' . $q['customer_name']); ?></td>
                <th scope="row"><span class="dash-who"><?= e($q['customer_name']) ?><small><?= e($q['company'] ?: 'No company') ?></small></span></th>
                <td><?= e($q['product_name'] ?: ($q['product_type'] ?: 'Mixed items')) ?></td>
                <td><?= e(quote_quantity_label((int)$q['quantity'], $q['quantity_range'] ?? null)) ?></td>
                <td><span class="sa-state <?= $status_class[$q['status']] ?? 'sa-state--off' ?>"><?= $status_labels[$q['status']] ?? e(ucfirst($q['status'])) ?></span></td>
                <td><?= e(date('M j, Y', strtotime($q['created_at']))) ?></td>
                <td><a class="sa-btn sa-btn--ghost sa-btn--small" href="<?= BASE_URL ?>/admin/quotes.php?id=<?= (int)$q['id'] ?>">Open</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="sa-card sa-log-empty">No quote request has come in yet. New requests from the storefront appear here.</p>
    <?php endif; ?>
    </div>
  </section>

  <!-- 4. Activity -->
  <section class="sa-section" id="activity" aria-labelledby="activity-h">
    <div class="wrap">
    <div class="sa-section__head">
      <div>
        <h2 id="activity-h">Activity</h2>
        <p class="sa-sub">The latest sign-ins, product changes and quote updates across the system.</p>
      </div>
      <label class="sa-search dash-filter" for="activity-filter">
        <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
        <span class="sa-visually-hidden">Filter the activity</span>
        <input type="search" id="activity-filter" placeholder="Filter the activity" autocomplete="off">
      </label>
    </div>
    <?php if ($recent_activities): ?>
      <ol class="sa-log">
        <?php foreach ($recent_activities as $act): ?>
          <li class="activity-item" data-search="<?= e(strtolower($act['details'] . ' ' . ($act['user_full_name'] ?? 'System') . ' ' . $act['action'])) ?>">
            <span class="sa-log__icon" aria-hidden="true"><i class="fas <?= str_contains($act['action'], 'login') ? 'fa-right-to-bracket' : (str_contains($act['action'], 'quote') ? 'fa-file-pen' : (str_contains($act['action'], 'product') || str_contains($act['action'], 'variant') ? 'fa-box' : 'fa-circle-info')) ?>"></i></span>
            <span class="sa-log__text"><strong><?= e($act['details']) ?></strong><small><?= e($act['user_full_name'] ?: 'System') ?> · <?= e($when($act['created_at'])) ?></small></span>
          </li>
        <?php endforeach; ?>
      </ol>
      <p class="sa-card sa-log-empty" id="activity-no-match" style="display:none">No activity matches that filter.</p>
    <?php else: ?>
      <p class="sa-card sa-log-empty">No activity yet.</p>
    <?php endif; ?>
    </div>
  </section>
</main>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
