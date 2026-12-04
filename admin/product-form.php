<?php
/**
 * admin/product-form.php — Product Create & Edit Form
 * Dual Validation: Client-side JS + Server-side PHP with prepared statements.
 * Dedicated Assets:
 *   - CSS: /assets/css/product-form.css
 *   - JS:  /assets/js/product-form.js
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/guard.php';

$page_id = (int)($_GET['id'] ?? 0);
$is_edit = ($page_id > 0);

$page_title = $is_edit ? 'Edit Product | CreativeKit 3A' : 'Add New Product | CreativeKit 3A';
$extra_css  = ['/assets/css/admin.css', '/assets/css/product-form.css'];
$admin_heading = 'Product Editor';
$extra_js   = ['/assets/js/product-form.js'];

$flash = get_flash();
$form_errors = $_SESSION['form_errors'] ?? [];
$form_data   = $_SESSION['form_data'] ?? [];
unset($_SESSION['form_errors'], $_SESSION['form_data']);

// Product defaults
$product = [
    'id'          => 0,
    'category_id' => 1,
    'name'        => '',
    'sku'         => '',
    'price_min'   => '0.00',
    'specs'       => '',
    'description' => '',
    'image'       => '/assets/images/placeholder.png',
    'badge'       => '',
    'status'      => 'active',
    'is_featured' => 0,
];

// If edit mode, load existing product from database
if ($is_edit && $pdo) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $page_id]);
    $existing = $stmt->fetch();
    if ($existing) {
        $product = $existing;
    } else {
        set_flash('danger', 'Product not found.');
        header('Location: ' . BASE_URL . '/admin/products.php');
        exit;
    }
}

// Override with session flash data if validation failed
if (!empty($form_data)) {
    $product = array_merge($product, $form_data);
}

// Fetch all categories
$categories = [];
if ($pdo) {
    // Main categories with their subcategories grouped underneath (self LEFT JOIN)
    $stmt = $pdo->query('SELECT c.id, c.parent_id, c.name, c.slug, pc.slug AS parent_slug,
                                COALESCE(c.sku_prefix, pc.sku_prefix)       AS sku_prefix,
                                COALESCE(c.default_specs, pc.default_specs) AS default_specs
                         FROM categories AS c
                         LEFT JOIN categories AS pc ON c.parent_id = pc.id
                         ORDER BY COALESCE(pc.sort_order, c.sort_order), c.parent_id IS NOT NULL, c.sort_order, c.name');
    $categories = $stmt->fetchAll();
}

// Product photos already used by products / variants in the database
// (UNION of both tables, labelled with the product name) — nothing hardcoded.
$sample_images = [];
$badge_options = [];
if ($pdo) {
    $img_rows = $pdo->query(
        "SELECT image, MIN(label) AS label FROM (
             SELECT p.image AS image, p.name AS label FROM products AS p WHERE p.image IS NOT NULL AND p.image <> ''
             UNION ALL
             SELECT v.image, CONCAT(pp.name, ' – ', v.name)
             FROM product_variants AS v
             INNER JOIN products AS pp ON v.product_id = pp.id
             WHERE v.image IS NOT NULL AND v.image <> ''
         ) AS imgs
         GROUP BY image
         ORDER BY label ASC"
    )->fetchAll();
    // the placeholder first, under its own name (not the first product that happens to use it)
    $sample_images['/assets/images/placeholder.png'] = 'No photo yet (placeholder)';
    foreach ($img_rows as $r) {
        if ($r['image'] === '/assets/images/placeholder.png') continue;
        $sample_images[$r['image']] = $r['label'];
    }

    // Promotional badges currently in use (products + variants)
    $badge_options = $pdo->query(
        "SELECT badge FROM products WHERE badge IS NOT NULL AND badge <> ''
         UNION
         SELECT badge FROM product_variants WHERE badge IS NOT NULL AND badge <> ''
         ORDER BY badge ASC"
    )->fetchAll(PDO::FETCH_COLUMN);
}
// This product's variants (edit mode), shown and managed in the Variants section below the form
$variants = [];
$variant_labels = [];
if ($is_edit && $pdo) {
    $vs = $pdo->prepare('SELECT id, variant_label, name, specs, description, price, image, badge
                         FROM product_variants WHERE product_id = :id
                         ORDER BY type_order, sort_order, id');
    $vs->execute([':id' => $page_id]);
    $variants = $vs->fetchAll();
    $variant_labels = array_values(array_unique(array_filter(array_column($variants, 'variant_label'))));
    if (empty($_SESSION['variant_csrf'])) $_SESSION['variant_csrf'] = bin2hex(random_bytes(16));
}
$has_own_photo = fn(?string $img): bool => str_starts_with((string)$img, '/assets/images/products/');

// Step 1 and 2: the sections (main categories) and the categories inside each (subcategories)
$sections = array_values(array_filter($categories, fn($c) => !$c['parent_id']));
$subcats  = array_values(array_filter($categories, fn($c) => (bool)$c['parent_id']));
$current_section = 0;
foreach ($subcats as $c) {
    if ((int)$c['id'] === (int)$product['category_id']) { $current_section = (int)$c['parent_id']; break; }
}
if (!$is_edit && empty($form_data)) $product['category_id'] = 0;   // a new product starts with nothing picked
if (!empty($form_data['section_id'])) $current_section = (int)$form_data['section_id'];

// Step 4 when adding: the variant rows (kept after a failed save), and the types already used in the catalogue
$new_variant_rows = (!$is_edit && !empty($form_data['variants']) && is_array($form_data['variants']))
    ? array_values(array_filter($form_data['variants'], 'is_array')) : [[]];
if (!$is_edit && $pdo) {
    $variant_labels = $pdo->query("SELECT DISTINCT variant_label FROM product_variants WHERE variant_label <> '' ORDER BY variant_label")->fetchAll(PDO::FETCH_COLUMN);
}

// Keep the product's current values selectable even if no other row uses them
if (!empty($product['image']) && !isset($sample_images[$product['image']])) {
    $sample_images = [$product['image'] => 'Current image'] + $sample_images;
}
if (!empty($product['badge']) && !in_array($product['badge'], $badge_options, true)) {
    $badge_options[] = $product['badge'];
}

// one variant's fields (its own form on an existing product, a row of the create form)
?>
<?php
$variant_fields = function (array $v, string $idp, string $arr = '') use (&$variant_labels, $sample_images, $badge_options) {
        // field names: plain ("name") in a variant's own form; variants[i][name] and variant_photo[i] in the create form's rows
        $n = fn(string $f): string => $arr === '' ? $f : $arr . '[' . $f . ']';
        $file = $arr === '' ? 'image_file' : 'variant_photo[' . preg_replace('/\D+/', '', substr($arr, 8)) . ']';
        if ($arr !== '' && str_contains($arr, '__I__')) $file = 'variant_photo[__I__]';
        $req = $arr === '' ? ' required' : ''; ?>
        <div class="form-row-2">
          <div class="form-group">
            <label for="<?= $idp ?>-name">Variant name <span class="required">*</span></label>
            <input type="text" id="<?= $idp ?>-name" name="<?= $n('name') ?>" class="form-control" maxlength="200"<?= $req ?>
                   placeholder="e.g. Single USB-C Car Charger" value="<?= htmlspecialchars($v['name'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="<?= $idp ?>-label">Variant type <span class="required">*</span>
              <span class="helper-text">(the filter tab it sits under)</span></label>
            <input type="text" id="<?= $idp ?>-label" name="<?= $n('variant_label') ?>" class="form-control" maxlength="100"<?= $req ?>
                   list="variant-label-options" placeholder="e.g. Single Port" value="<?= htmlspecialchars($v['variant_label'] ?? '') ?>">
          </div>
        </div>
        <div class="form-row-2">
          <div class="form-group">
            <label for="<?= $idp ?>-price">Price from (PHP) <span class="required">*</span></label>
            <div class="price-input-wrap">
              <span class="currency-prefix">₱</span>
              <input type="number" step="0.01" min="0.01" max="1000000" id="<?= $idp ?>-price" name="<?= $n('price') ?>" class="form-control"<?= $req ?>
                     value="<?= htmlspecialchars($v['price'] ?? '') ?>">
            </div>
          </div>
          <div class="form-group">
            <label for="<?= $idp ?>-badge">Badge</label>
            <select id="<?= $idp ?>-badge" name="<?= $n('badge') ?>" class="form-control">
              <option value="">None</option>
              <?php foreach ($badge_options as $b): ?>
                <option value="<?= htmlspecialchars($b) ?>" <?= (($v['badge'] ?? '') === $b) ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label for="<?= $idp ?>-specs">Specs <span class="helper-text">(short highlights, e.g. 5V / 3A • USB-C)</span></label>
          <input type="text" id="<?= $idp ?>-specs" name="<?= $n('specs') ?>" class="form-control" maxlength="255" value="<?= htmlspecialchars($v['specs'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="<?= $idp ?>-desc">Short description <span class="helper-text" data-word-count-for="<?= $idp ?>-desc">(70 words max)</span></label>
          <textarea id="<?= $idp ?>-desc" name="<?= $n('description') ?>" rows="3" class="form-control" maxlength="500" data-max-words="70"><?= htmlspecialchars($v['description'] ?? '') ?></textarea>
        </div>
        <div class="form-row-2">
          <div class="form-group">
            <label for="<?= $idp ?>-image">Photo from the library</label>
            <select id="<?= $idp ?>-image" name="<?= $n('image') ?>" class="form-control" data-preview="<?= $idp ?>-preview">
              <?php if ($arr !== ''): ?><option value="">Use the product's photo</option><?php endif; ?>
              <?php if (!empty($v['image']) && !isset($sample_images[$v['image']])): ?>
                <option value="<?= htmlspecialchars($v['image']) ?>" selected>Current photo</option>
              <?php endif; ?>
              <?php foreach ($sample_images as $path => $label): ?>
                <option value="<?= htmlspecialchars($path) ?>" <?= (($v['image'] ?? '') === $path) ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="<?= $idp ?>-file">Or upload a new photo <span class="helper-text">(PNG with a transparent background is best; 5 MB max)</span></label>
            <input type="file" id="<?= $idp ?>-file" name="<?= $file ?>" class="form-control" accept="image/png,image/jpeg,image/webp" data-preview="<?= $idp ?>-preview">
          </div>
        </div>
    <?php };
    ?>
<?php
include __DIR__ . '/../includes/head.php';
?>
<body class="admin-body">
<?php include __DIR__ . '/../includes/admin-layout.php'; ?>

<main class="form-page-wrapper">
  <div class="container form-container">

    <!-- Flash message -->
    <?php if ($flash): ?>
      <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="alert">
        <span><i class="fas fa-info-circle"></i> <?= htmlspecialchars($flash['message']) ?></span>
        <button type="button" class="alert-close" aria-label="Close">&times;</button>
      </div>
    <?php endif; ?>

    <!-- Breadcrumbs -->
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
      <a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a>
      <span>/</span>
      <a href="<?= BASE_URL ?>/admin/products.php">Products</a>
      <span>/</span>
      <span class="current"><?= $is_edit ? 'Edit Product' : 'Add New Product' ?></span>
    </nav>

    <!-- Header -->
    <div class="form-header">
      <div>
        <h1><?= $is_edit ? 'Edit Promotional Product' : 'Create New Promotional Product' ?></h1>
        <p><?= $is_edit ? 'Update merchandise specifications, pricing, and catalog visibility.' : 'Fill in the required information to add an item to the corporate catalog.' ?></p>
      </div>
      <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i> Back to Products
      </a>
    </div>

    <!-- Server Validation Error Box -->
    <?php if (!empty($form_errors)): ?>
      <div class="alert alert-danger" role="alert">
        <div>
          <strong><i class="fas fa-exclamation-triangle"></i> Validation Failed:</strong>
          <ul style="margin-top:6px; padding-left:18px;">
            <?php foreach ($form_errors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <button type="button" class="alert-close" aria-label="Close">&times;</button>
      </div>
    <?php endif; ?>

    <!-- Client-side Error Box (triggered via JS submit event) -->
    <div class="alert alert-danger" id="client-form-error" style="display:none;" role="alert">
      <div id="client-error-list"></div>
    </div>

    <!-- The Product CRUD Form -->
    <form action="<?= BASE_URL ?>/actions/product-actions.php" method="POST" id="product-form" class="product-form-card" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="<?= $is_edit ? 'update' : 'create' ?>">
      <?php if ($is_edit): ?>
        <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
      <?php endif; ?>

      <!-- STEP 1 and 2: the section, then the category inside it (the category list follows the section) -->
      <div class="pf-step">
        <h2 class="pf-step__title"><span class="pf-step__num">1</span> Section <span class="pf-step__and">and</span> <span class="pf-step__num">2</span> Category</h2>
        <div class="form-row-2">
          <div class="form-group">
            <label for="prod-section">Section <span class="required">*</span> <span class="helper-text">(the main group, e.g. Drinkware)</span></label>
            <select name="section_id" id="prod-section" class="form-control" required>
              <option value="">Select a section</option>
              <?php foreach ($sections as $sec): ?>
                <option value="<?= (int)$sec['id'] ?>" <?= $current_section === (int)$sec['id'] ? 'selected' : '' ?>><?= htmlspecialchars($sec['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="field-error" id="section-error"></span>
          </div>
          <div class="form-group">
            <label for="prod-category">
              Category <span class="required">*</span>
              <span class="info-tag" data-tooltip="Picking a category suggests the SKU prefix and specs"><i class="fas fa-magic"></i> Auto-Helper</span>
            </label>
            <select name="category_id" id="prod-category" class="form-control" required>
              <option value=""><?= $current_section ? 'Select a category' : 'Pick a section first' ?></option>
              <?php foreach ($subcats as $cat): ?>
                <option
                  value="<?= (int)$cat['id'] ?>"
                  data-section="<?= (int)$cat['parent_id'] ?>"
                  data-slug="<?= htmlspecialchars($cat['slug']) ?>"
                  data-prefix="<?= htmlspecialchars($cat['sku_prefix'] ?? '') ?>"
                  data-spec="<?= htmlspecialchars($cat['default_specs'] ?? '') ?>"
                  <?= ((int)$product['category_id'] === (int)$cat['id']) ? 'selected' : '' ?>
                  <?= ($current_section && (int)$cat['parent_id'] !== $current_section) ? 'hidden disabled' : '' ?>
                ><?= htmlspecialchars($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="field-error" id="category-error"></span>
          </div>
        </div>
      </div>

      <!-- STEP 3: the product -->
      <h2 class="pf-step__title pf-step__title--bare"><span class="pf-step__num">3</span> Product</h2>
      <div class="form-sections-grid">

        <!-- Left Column: Core Fields -->
        <div class="form-section-main">

          <!-- Product Name -->
          <div class="form-group">
            <label for="prod-name">
              Product Name <span class="required">*</span>
            </label>
            <input 
              type="text" 
              name="name" 
              id="prod-name" 
              class="form-control" 
              placeholder="e.g. Bamboo Fiber Insulated Tumbler 500ml"
              value="<?= htmlspecialchars($product['name']) ?>" 
              required
            >
            <span class="field-error" id="name-error"></span>
          </div>

          <!-- SKU (the category above suggests its prefix) -->
          <div>
            <!-- SKU Code -->
            <div class="form-group">
              <label for="prod-sku">
                SKU / Product Code <span class="required">*</span>
              </label>
              <div class="sku-input-wrap">
                <input 
                  type="text" 
                  name="sku" 
                  id="prod-sku" 
                  class="form-control" 
                  placeholder="e.g. DRK-BT-001" 
                  value="<?= htmlspecialchars($product['sku']) ?>"
                  required
                >
                <button type="button" class="btn btn-secondary btn-sm" id="btn-gen-sku" data-tooltip="Generate random unique SKU" aria-label="Generate a SKU">
                  <i class="fas fa-sync-alt"></i>
                </button>
              </div>
              <span class="field-error" id="sku-error"></span>
            </div>
          </div>

          <!-- Base Price & Badge -->
          <div class="form-row-2">
            <div class="form-group">
              <label for="prod-price">
                Base Unit Price (PHP) <span class="required">*</span>
              </label>
              <div class="price-input-wrap">
                <span class="currency-prefix">₱</span>
                <input 
                  type="number" 
                  step="0.01" 
                  min="0.01" 
                  max="1000000" 
                  name="price_min" 
                  id="prod-price" 
                  class="form-control" 
                  placeholder="0.00" 
                  value="<?= htmlspecialchars($product['price_min']) ?>"
                  required
                >
              </div>
              <span class="field-error" id="price-error"></span>
            </div>

            <div class="form-group">
              <label for="prod-badge">
                Promotional Badge
              </label>
              <select name="badge" id="prod-badge" class="form-control">
                <option value="" <?= empty($product['badge']) ? 'selected' : '' ?>>None</option>
                <?php foreach ($badge_options as $b): ?>
                  <option value="<?= htmlspecialchars($b) ?>" <?= ($product['badge'] === $b) ? 'selected' : '' ?>><?= htmlspecialchars($b) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <!-- Specifications Summary -->
          <div class="form-group">
            <label for="prod-specs">
              Key Specifications / Dimensions
              <span class="helper-text">(Short highlights shown on catalog cards)</span>
            </label>
            <input 
              type="text" 
              name="specs" 
              id="prod-specs" 
              class="form-control" 
              placeholder="e.g. 500ml • Stainless Interior • Leak-Proof Lid"
              value="<?= htmlspecialchars($product['specs']) ?>"
            >
          </div>

          <!-- Detailed Description -->
          <div class="form-group">
            <label for="prod-desc">Detailed Description</label>
            <textarea 
              name="description" 
              id="prod-desc" 
              rows="4" 
              class="form-control" 
              placeholder="Provide a comprehensive marketing description, material details, and personalization options..."
            ><?= htmlspecialchars($product['description']) ?></textarea>
          </div>

        </div>

        <!-- Right Column: Settings & Image Selector -->
        <div class="form-section-side">

          <!-- Status & Visibility Card -->
          <div class="side-panel-card">
            <h4><i class="fas fa-sliders-h"></i> Publishing Settings</h4>

            <div class="form-group" style="margin-top:12px;">
              <label for="prod-status">Catalog Status</label>
              <select name="status" id="prod-status" class="form-control">
                <option value="active"   <?= ($product['status'] === 'active')   ? 'selected' : '' ?>>Active (Visible in Catalog)</option>
                <option value="draft"    <?= ($product['status'] === 'draft')    ? 'selected' : '' ?>>Draft (Hidden)</option>
                <option value="archived" <?= ($product['status'] === 'archived') ? 'selected' : '' ?>>Archived</option>
              </select>
            </div>

            <div class="form-group checkbox-group">
              <label class="custom-checkbox">
                <input type="checkbox" name="is_featured" value="1" <?= $product['is_featured'] ? 'checked' : '' ?>>
                <span class="checkbox-mark"></span>
                <span>Feature on Homepage Showcase</span>
              </label>
            </div>
          </div>

          <!-- Product Image Selector Card -->
          <div class="side-panel-card">
            <h4><i class="fas fa-image"></i> Product Image</h4>
            
            <div class="image-preview-wrap">
              <img src="<?= htmlspecialchars(url($product['image'] ?: '/assets/images/placeholder.png')) ?>" alt="Preview" id="img-live-preview">
            </div>

            <div class="form-group" style="margin-top:14px;">
              <label for="prod-image">Select Existing Photo</label>
              <select name="image" id="prod-image" class="form-control">
                <?php foreach ($sample_images as $path => $name): ?>
                  <option value="<?= htmlspecialchars($path) ?>" <?= ($product['image'] === $path) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($name) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group" style="margin-top:12px;">
              <label for="prod-image-file">Or Upload a New Photo <span class="helper-text">(PNG with a transparent background is best; 5 MB max)</span></label>
              <input type="file" name="image_file" id="prod-image-file" class="form-control" accept="image/png,image/jpeg,image/webp">
              <span class="field-error" id="image-file-error"></span>
            </div>
          </div>

        </div>

      </div>

      <?php if (!$is_edit): ?>
      <!-- STEP 4: the variants, saved with the product (actions/product-actions.php); empty rows are skipped -->
      <div class="pf-step pf-variants" id="variants">
        <div class="pf-variants__head">
          <h2 class="pf-step__title"><span class="pf-step__num">4</span> Variants <span class="helper-text">(optional: the sizes, models or colours a customer picks from)</span></h2>
          <button type="button" class="btn btn-secondary" id="btn-add-variant-row"><i class="fas fa-plus"></i> Add another variant</button>
        </div>
        <datalist id="variant-label-options">
          <?php foreach ($variant_labels as $l): ?><option value="<?= htmlspecialchars($l) ?>"></option><?php endforeach; ?>
        </datalist>
        <div class="pf-variant-rows" id="pf-variant-rows">
          <?php foreach ($new_variant_rows as $i => $vrow): ?>
            <fieldset class="pf-variant-row" data-index="<?= (int)$i ?>">
              <legend>Variant <span class="pf-variant-row__n"><?= $i + 1 ?></span></legend>
              <button type="button" class="pf-variant-row__remove" aria-label="Remove this variant">Remove</button>
              <div class="variant-new__grid">
                <img class="variant-thumb variant-thumb--lg" id="vrow<?= (int)$i ?>-preview" src="<?= htmlspecialchars(url(($vrow['image'] ?? '') ?: ($product['image'] ?: '/assets/images/placeholder.png'))) ?>" alt="" width="120" height="120">
                <div><?php $variant_fields($vrow, 'vrow' . (int)$i, 'variants[' . (int)$i . ']'); ?></div>
              </div>
            </fieldset>
          <?php endforeach; ?>
        </div>
        <template id="pf-variant-row-tpl">
          <fieldset class="pf-variant-row" data-index="__I__">
            <legend>Variant <span class="pf-variant-row__n"></span></legend>
            <button type="button" class="pf-variant-row__remove" aria-label="Remove this variant">Remove</button>
            <div class="variant-new__grid">
              <img class="variant-thumb variant-thumb--lg" id="vrow__I__-preview" src="<?= htmlspecialchars(url($product['image'] ?: '/assets/images/placeholder.png')) ?>" alt="" width="120" height="120">
              <div><?php $variant_fields([], 'vrow__I__', 'variants[__I__]'); ?></div>
            </div>
          </fieldset>
        </template>
      </div>
      <?php endif; ?>

      <!-- Form Action Buttons -->
      <div class="form-footer-actions">
        <a href="<?= BASE_URL ?>/admin/products.php" class="btn btn-secondary">
          Cancel
        </a>
        <button type="submit" class="btn btn-primary btn-lg" id="btn-save-product">
          <i class="fas fa-save"></i> <?= $is_edit ? 'Update Product' : 'Create Product' ?>
        </button>
      </div>

    </form>

    <?php if ($is_edit): ?>

    <!-- VARIANTS: the filter tabs and cards on the product page -->
    <section class="product-form-card variants-card" id="variants" aria-labelledby="variants-title">
      <div class="variants-head">
        <div>
          <h2 id="variants-title"><span class="pf-step__num">4</span> Variants</h2>
          <p><?= count($variants) ?> variant<?= count($variants) === 1 ? '' : 's' ?>, shown on the product page under their type.
            <?php $missing = count(array_filter($variants, fn($v) => !$has_own_photo($v['image']))); if ($missing): ?>
              <strong class="variants-missing"><?= $missing ?> still use<?= $missing === 1 ? 's' : '' ?> the product's general picture.</strong>
            <?php endif; ?></p>
        </div>
        <a class="btn btn-secondary" href="#variant-new">Add a variant</a>
      </div>

      <datalist id="variant-label-options">
        <?php foreach ($variant_labels as $l): ?><option value="<?= htmlspecialchars($l) ?>"></option><?php endforeach; ?>
      </datalist>

      <?php if (!$variants): ?>
        <p class="variants-empty">No variants yet. Add the first one below; the product page shows it straight away.</p>
      <?php endif; ?>

      <ul class="variant-list">
        <?php foreach ($variants as $v): $idp = 'v' . (int)$v['id']; ?>
          <li class="variant-row">
            <img class="variant-thumb" id="<?= $idp ?>-preview" src="<?= htmlspecialchars(url($v['image'] ?: '/assets/images/placeholder.png')) ?>" alt="" width="72" height="72" loading="lazy">
            <div class="variant-info">
              <p class="variant-type"><?= htmlspecialchars($v['variant_label'] ?? '') ?></p>
              <p class="variant-name"><?= htmlspecialchars($v['name']) ?>
                <?php if ($v['badge']): ?><span class="prod-inline-badge"><?= htmlspecialchars($v['badge']) ?></span><?php endif; ?></p>
              <p class="variant-meta">₱<?= number_format((float)$v['price'], 2) ?><?= $v['specs'] ? ' • ' . htmlspecialchars($v['specs']) : '' ?></p>
              <?php if ($v['description']): ?><p class="variant-desc"><?= htmlspecialchars($v['description']) ?></p><?php endif; ?>
              <?php if (!$has_own_photo($v['image'])): ?><p class="variant-flag">Needs its own photo</p><?php endif; ?>
            </div>
            <div class="variant-actions">
              <details class="variant-edit">
                <summary class="btn btn-secondary btn-sm">Edit</summary>
                <form action="<?= BASE_URL ?>/actions/variant-actions.php" method="POST" enctype="multipart/form-data" class="variant-form">
                  <input type="hidden" name="action" value="save_variant">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['variant_csrf']) ?>">
                  <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                  <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                  <?php $variant_fields($v, $idp); ?>
                  <button type="submit" class="btn btn-primary">Save the variant</button>
                </form>
              </details>
              <?php if ($current_user_role === 'admin'): ?>
                <form action="<?= BASE_URL ?>/actions/variant-actions.php" method="POST"
                      onsubmit="return confirm('Remove the variant <?= htmlspecialchars(addslashes($v['name'])) ?>? It disappears from the product page.');">
                  <input type="hidden" name="action" value="delete_variant">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['variant_csrf']) ?>">
                  <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                  <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                  <button type="submit" class="btn btn-secondary btn-sm variant-remove">Remove</button>
                </form>
              <?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>

      <div class="variant-new" id="variant-new">
        <h3>Add a variant</h3>
        <form action="<?= BASE_URL ?>/actions/variant-actions.php" method="POST" enctype="multipart/form-data" class="variant-form">
          <input type="hidden" name="action" value="save_variant">
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['variant_csrf']) ?>">
          <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
          <input type="hidden" name="id" value="0">
          <div class="variant-new__grid">
            <img class="variant-thumb variant-thumb--lg" id="vnew-preview" src="<?= htmlspecialchars(url($product['image'] ?: '/assets/images/placeholder.png')) ?>" alt="" width="120" height="120">
            <div><?php $variant_fields(['image' => $product['image']], 'vnew'); ?></div>
          </div>
          <button type="submit" class="btn btn-primary">Add the variant</button>
        </form>
      </div>
    </section>
    <?php endif; ?>

  </div>
</main>

<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
