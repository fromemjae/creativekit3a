<?php
/**
 * actions/product-actions.php — Product CRUD Handler (POST)
 * Demonstrates:
 *   - $_POST handling
 *   - switch statement for action routing
 *   - if-else conditional validation
 *   - Arithmetic, comparison, and logical operators
 *   - Role-Based Access Control (Admin vs Staff)
 *   - Prepared PDO statements (INSERT, UPDATE, DELETE)
 *   - Server-side validation and sanitization
 *   - Activity logging
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/guard.php';
require_once __DIR__ . '/../includes/variant-lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

$action = $_POST['action'] ?? '';

if (!$pdo) {
    set_flash('danger', 'Database connection not available.');
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

// Every form that posts here must come from this site (CSRF token, config/db.php)
if (!csrf_valid()) {
    set_flash('danger', 'That form had expired. Please try again.');
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}

// -------------------------------------------------------------
// Action Routing using switch statement (Required PHP Construct)
// -------------------------------------------------------------
switch ($action) {

    // =========================================================
    // 1. CREATE PRODUCT
    // =========================================================
    case 'create':
        $name        = trim($_POST['name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $sku         = trim($_POST['sku'] ?? '');
        $price_min   = (float)($_POST['price_min'] ?? 0.0);
        $specs       = trim($_POST['specs'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $badge       = trim($_POST['badge'] ?? '');
        $status      = in_array($_POST['status'] ?? '', ['active', 'draft', 'archived']) ? $_POST['status'] : 'active';
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $image       = trim($_POST['image'] ?? '');
        if (empty($image)) {
            $image = '/assets/images/placeholder.png';
        }

        // Generate URL slug using regex
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

        // Server-Side Validation (Dual Validation: Server Side)
        $errors = [];
        if (empty($name) || strlen($name) < 3) {
            $errors[] = 'Product name must be at least 3 characters.';
        }
        if ($category_id <= 0) {
            $errors[] = 'Please select a valid product category.';
        }
        if ($price_min <= 0.0) {
            $errors[] = 'Base price must be greater than zero.';
        } elseif ($price_min > 1000000) {
            $errors[] = 'Base price must be ₱1,000,000 or less.';
        }
        if (empty($sku)) {
            // Auto-generate SKU if omitted
            $sku = 'PRD-' . strtoupper(substr(md5(uniqid()), 0, 6));
        }

        // Check for duplicate SKU using prepared statement
        $check_sku = $pdo->prepare('SELECT id FROM products WHERE sku = :sku LIMIT 1');
        $check_sku->execute([':sku' => $sku]);
        if ($check_sku->fetch()) {
            $errors[] = "The SKU '{$sku}' is already in use by another product.";
        }

        // The category must be a category (a subcategory) inside a section (a main category)
        $cat_row = null;
        if ($category_id > 0) {
            $cs = $pdo->prepare('SELECT c.id, mc.slug AS section_slug FROM categories AS c JOIN categories AS mc ON mc.id = c.parent_id WHERE c.id = :id');
            $cs->execute([':id' => $category_id]);
            $cat_row = $cs->fetch();
            if (!$cat_row) $errors[] = 'Pick a section, then a category inside it.';
        }

        // Product photo upload (optional; replaces the library selection when provided)
        $prod_upload = $_FILES['image_file'] ?? null;
        [$prod_ext, $prod_img_errors] = ck_variant_upload_check($prod_upload, 'Product image: ');
        $errors = array_merge($errors, $prod_img_errors);

        // The variants typed in with the product (step 4): every filled row is checked now, empty rows are skipped
        $new_variants = [];
        $vfiles = $_FILES['variant_photo'] ?? null;
        foreach ((array)($_POST['variants'] ?? []) as $i => $vin) {
            if (!is_array($vin)) continue;
            $vup = ($vfiles && isset($vfiles['error'][$i])) ? [
                'name' => $vfiles['name'][$i], 'type' => $vfiles['type'][$i], 'tmp_name' => $vfiles['tmp_name'][$i],
                'error' => $vfiles['error'][$i], 'size' => $vfiles['size'][$i],
            ] : null;
            if (ck_variant_is_blank($vin, $vup)) continue;
            $n = count($new_variants) + 1;
            [$vd, $verr] = ck_variant_clean($vin, "Variant {$n}: ");
            [$vext, $uerr] = ck_variant_upload_check($vup, "Variant {$n}: ");
            $errors = array_merge($errors, $verr, $uerr);
            $new_variants[] = ['data' => $vd, 'upload' => $vup, 'ext' => $vext];
        }

        // If validation fails, redirect back with form data preserved in session
        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data']   = $_POST;
            header('Location: ' . BASE_URL . '/admin/product-form.php');
            exit;
        }

        $pdo->beginTransaction();
        try {
        if ($prod_ext !== '') {
            $stored_prod = ck_variant_store_upload($prod_upload, $prod_ext, (string)$cat_row['section_slug'], $slug, $slug);
            if ($stored_prod === null) throw new RuntimeException('Could not save the uploaded product photo.');
            $image = $stored_prod;
        }

        // Insert new product using prepared statement (INSERT requirement)
        $insert_sql = 'INSERT INTO products 
            (category_id, name, slug, sku, description, specs, price_min, image, badge, status, is_featured, created_by)
            VALUES 
            (:category_id, :name, :slug, :sku, :description, :specs, :price_min, :image, :badge, :status, :is_featured, :created_by)';

        $stmt = $pdo->prepare($insert_sql);
        $stmt->execute([
            ':category_id' => $category_id,
            ':name'        => $name,
            ':slug'        => $slug,
            ':sku'         => $sku,
            ':description' => $description,
            ':specs'       => $specs,
            ':price_min'   => $price_min,
            ':image'       => $image,
            ':badge'       => $badge,
            ':status'      => $status,
            ':is_featured' => $is_featured,
            ':created_by'  => $current_user_id,
        ]);

        $new_id = (int)$pdo->lastInsertId();

        // its variants, each photo saved in the product's folder
        foreach ($new_variants as $nv) {
            $vd = $nv['data'];
            if ($nv['ext'] !== '') {
                $stored = ck_variant_store_upload($nv['upload'], $nv['ext'], (string)$cat_row['section_slug'], $slug, $vd['name']);
                if ($stored === null) throw new RuntimeException("Could not save the photo of the variant '{$vd['name']}'.");
                $vd['image'] = $stored;
            }
            if ($vd['image'] === '') $vd['image'] = $image;   // no photo of its own: the product's picture
            ck_variant_insert($pdo, $new_id, $vd);
        }

        // Audit log entry
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :act, :type, :eid, :details, :ip)');
        $log->execute([
            ':uid'     => $current_user_id,
            ':act'     => 'create_product',
            ':type'    => 'product',
            ':eid'     => $new_id,
            ':details' => "Created product '{$name}' (SKU: {$sku}) with price ₱" . number_format($price_min, 2)
                          . ($new_variants ? ' and ' . count($new_variants) . ' variant' . (count($new_variants) === 1 ? '' : 's') : ''),
            ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
        $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            // only this file's own messages are shown; a database error is logged, never printed
            if ($ex instanceof PDOException || !($ex instanceof RuntimeException)) error_log('product create failed: ' . $ex->getMessage());
            $_SESSION['form_errors'] = [($ex instanceof RuntimeException && !($ex instanceof PDOException)) ? $ex->getMessage() : 'The product could not be saved. Please check the fields and try again.'];
            $_SESSION['form_data']   = $_POST;
            header('Location: ' . BASE_URL . '/admin/product-form.php');
            exit;
        }

        $vcount = count($new_variants);
        set_flash('success', "Product '{$name}' was created" . ($vcount ? " with {$vcount} variant" . ($vcount === 1 ? '' : 's') : '') . '.');
        header('Location: ' . BASE_URL . '/admin/products.php');
        exit;

    // =========================================================
    // 2. UPDATE PRODUCT
    // =========================================================
    case 'update':
        $id          = (int)($_POST['id'] ?? 0);
        $name        = trim($_POST['name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $sku         = trim($_POST['sku'] ?? '');
        $price_min   = (float)($_POST['price_min'] ?? 0.0);
        $specs       = trim($_POST['specs'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $badge       = trim($_POST['badge'] ?? '');
        $status      = in_array($_POST['status'] ?? '', ['active', 'draft', 'archived']) ? $_POST['status'] : 'active';
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $image       = trim($_POST['image'] ?? '');
        if (empty($image)) {
            $image = '/assets/images/placeholder.png';
        }

        if ($id <= 0) {
            set_flash('danger', 'Invalid product ID.');
            header('Location: ' . BASE_URL . '/admin/products.php');
            exit;
        }
        $exists = $pdo->prepare('SELECT id, image FROM products WHERE id = :id');
        $exists->execute([':id' => $id]);
        $current_prod = $exists->fetch();
        if (!$current_prod) {
            set_flash('warning', 'That product no longer exists, so nothing was saved.');
            header('Location: ' . BASE_URL . '/admin/products.php');
            exit;
        }

        // Server-Side Validation
        $errors = [];
        if (empty($name) || strlen($name) < 3) {
            $errors[] = 'Product name must be at least 3 characters.';
        }
        if ($category_id <= 0) {
            $errors[] = 'Please select a valid product category.';
        }
        if ($price_min <= 0.0) {
            $errors[] = 'Base price must be greater than zero.';
        } elseif ($price_min > 1000000) {
            $errors[] = 'Base price must be ₱1,000,000 or less.';
        }

        // Check for duplicate SKU on OTHER products
        $check_sku = $pdo->prepare('SELECT id FROM products WHERE sku = :sku AND id != :id LIMIT 1');
        $check_sku->execute([':sku' => $sku, ':id' => $id]);
        if ($check_sku->fetch()) {
            $errors[] = "The SKU '{$sku}' is already in use by another product.";
        }

        // The category must be a subcategory inside a section (needed for upload path and validation)
        $cat_row = null;
        if ($category_id > 0) {
            $cs = $pdo->prepare('SELECT c.id, mc.slug AS section_slug FROM categories AS c JOIN categories AS mc ON mc.id = c.parent_id WHERE c.id = :id');
            $cs->execute([':id' => $category_id]);
            $cat_row = $cs->fetch();
            if (!$cat_row) $errors[] = 'Pick a section, then a category inside it.';
        }

        // Product photo upload (optional; replaces the library selection when provided)
        $prod_upload = $_FILES['image_file'] ?? null;
        [$prod_ext, $prod_img_errors] = ck_variant_upload_check($prod_upload, 'Product image: ');
        $errors = array_merge($errors, $prod_img_errors);

        if (!empty($errors)) {
            $_SESSION['form_errors'] = $errors;
            $_SESSION['form_data']   = $_POST;
            header("Location: " . BASE_URL . "/admin/product-form.php?id={$id}");
            exit;
        }

        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
        if ($prod_ext !== '') {
            $stored_prod = ck_variant_store_upload($prod_upload, $prod_ext, (string)$cat_row['section_slug'], $slug, $slug, (string)$current_prod['image']);
            if ($stored_prod === null) {
                $_SESSION['form_errors'] = ['Could not save the uploaded product photo.'];
                $_SESSION['form_data']   = $_POST;
                header("Location: " . BASE_URL . "/admin/product-form.php?id={$id}");
                exit;
            }
            $image = $stored_prod;
        }

        // Update product using prepared statement (UPDATE requirement)
        $update_sql = 'UPDATE products SET 
            category_id = :category_id,
            name        = :name,
            slug        = :slug,
            sku         = :sku,
            description = :description,
            specs       = :specs,
            price_min   = :price_min,
            image       = :image,
            badge       = :badge,
            status      = :status,
            is_featured = :is_featured
            WHERE id = :id';

        $stmt = $pdo->prepare($update_sql);
        $stmt->execute([
            ':category_id' => $category_id,
            ':name'        => $name,
            ':slug'        => $slug,
            ':sku'         => $sku,
            ':description' => $description,
            ':specs'       => $specs,
            ':price_min'   => $price_min,
            ':image'       => $image,
            ':badge'       => $badge,
            ':status'      => $status,
            ':is_featured' => $is_featured,
            ':id'          => $id,
        ]);

        // Audit log
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :act, :type, :eid, :details, :ip)');
        $log->execute([
            ':uid'     => $current_user_id,
            ':act'     => 'update_product',
            ':type'    => 'product',
            ':eid'     => $id,
            ':details' => "Updated product #{$id} ({$name})",
            ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);

        set_flash('success', "Product '{$name}' was updated successfully.");
        header('Location: ' . BASE_URL . '/admin/products.php');
        exit;

    // =========================================================
    // 3. DELETE PRODUCT (Role-Restricted: Admin Only)
    // =========================================================
    case 'delete':
        $id = (int)($_POST['id'] ?? 0);

        // RBAC: Only Admin can delete products
        if ($current_user_role !== 'admin') {
            set_flash('danger', 'Unauthorized action. Only administrators can delete records.');
            header('Location: ' . BASE_URL . '/admin/products.php');
            exit;
        }

        if ($id <= 0) {
            set_flash('danger', 'Invalid product ID.');
            header('Location: ' . BASE_URL . '/admin/products.php');
            exit;
        }

        // Fetch name for user feedback and logging
        $fetch = $pdo->prepare('SELECT name, sku FROM products WHERE id = :id');
        $fetch->execute([':id' => $id]);
        $prod = $fetch->fetch();

        if (!$prod) {
            set_flash('warning', 'Product was not found or already deleted.');
            header('Location: ' . BASE_URL . '/admin/products.php');
            exit;
        }

        // Delete using prepared statement (DELETE requirement)
        $del = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $del->execute([':id' => $id]);

        // Audit log
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :act, :type, :eid, :details, :ip)');
        $log->execute([
            ':uid'     => $current_user_id,
            ':act'     => 'delete_product',
            ':type'    => 'product',
            ':eid'     => $id,
            ':details' => "Deleted product #{$id} ('{$prod['name']}', SKU: {$prod['sku']})",
            ':ip'      => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);

        set_flash('success', "Product '{$prod['name']}' was permanently deleted.");
        header('Location: ' . BASE_URL . '/admin/products.php');
        exit;

    // =========================================================
    // 4. BULK ACTIONS (the checklist on the product tables): status, homepage, delete (admin only)
    // =========================================================
    case 'bulk':
        $back = safe_return_to($_POST['return_to'] ?? '');
        if ($back === BASE_URL . '/') $back = BASE_URL . '/admin/products.php';
        $ids  = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? [])), fn($i) => $i > 0)));
        $do   = $_POST['bulk_action'] ?? '';
        $acts = ['active' => 'set to Active', 'draft' => 'set to Draft', 'archived' => 'archived',
                 'feature' => 'featured on the homepage', 'unfeature' => 'taken off the homepage', 'delete' => 'deleted'];

        if (!$ids) { set_flash('warning', 'Tick at least one product first.'); header('Location: ' . $back); exit; }
        if (!isset($acts[$do])) { set_flash('danger', 'Choose an action for the ticked products.'); header('Location: ' . $back); exit; }
        if ($do === 'delete' && $current_user_role !== 'admin') {
            set_flash('danger', 'Only administrators can delete products.'); header('Location: ' . $back); exit;
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $names = $pdo->prepare("SELECT id, name FROM products WHERE id IN ($in)");
        $names->execute($ids);
        $found = $names->fetchAll(PDO::FETCH_KEY_PAIR);
        $ids = array_map('intval', array_keys($found));
        if (!$ids) { set_flash('warning', 'Those products no longer exist.'); header('Location: ' . $back); exit; }
        $in = implode(',', array_fill(0, count($ids), '?'));

        $pdo->beginTransaction();
        if ($do === 'delete') {
            $pdo->prepare("DELETE FROM products WHERE id IN ($in)")->execute($ids);   // variants go with them (ON DELETE CASCADE)
        } elseif ($do === 'feature' || $do === 'unfeature') {
            $pdo->prepare("UPDATE products SET is_featured = ? WHERE id IN ($in)")->execute(array_merge([$do === 'feature' ? 1 : 0], $ids));
        } else {
            $pdo->prepare("UPDATE products SET status = ? WHERE id IN ($in)")->execute(array_merge([$do], $ids));
        }
        $log = $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (:uid, :act, :type, :eid, :details, :ip)');
        foreach ($found as $pid => $pname) {
            $log->execute([':uid' => $current_user_id, ':act' => $do === 'delete' ? 'delete_product' : 'bulk_update_product', ':type' => 'product',
                           ':eid' => $pid, ':details' => "Product #{$pid} ('{$pname}') {$acts[$do]} (bulk action)", ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
        }
        $pdo->commit();

        $n = count($ids);
        set_flash('success', $n . ' product' . ($n === 1 ? ' was ' : 's were ') . $acts[$do] . '.');
        header('Location: ' . $back);
        exit;

    // =========================================================
    // DEFAULT: UNKNOWN ACTION
    // =========================================================
    default:
        set_flash('danger', 'Invalid action requested.');
        header('Location: ' . BASE_URL . '/admin/products.php');
        exit;
}
