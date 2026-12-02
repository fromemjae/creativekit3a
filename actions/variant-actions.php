<?php
/**
 * actions/variant-actions.php — add, edit and remove a product's variants (POST, from admin/product-form.php)
 *   save_variant   : insert (id = 0) or update one variant; photo from the library or an upload
 *   delete_variant : remove one variant (admins only, like deleting a product)
 * Uploaded photos are saved as assets/images/products/<category>/<product>/<variant>.<ext>,
 * the same structure as the processed catalogue photos.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../auth/guard.php';
require_once __DIR__ . '/../includes/variant-lib.php';

$product_id = (int)($_POST['product_id'] ?? 0);
$back = BASE_URL . '/admin/product-form.php?id=' . $product_id . '#variants';

function variant_fail(string $msg, string $back): void {
    set_flash('danger', $msg);
    header('Location: ' . $back);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$pdo || $product_id <= 0) {
    header('Location: ' . BASE_URL . '/admin/products.php');
    exit;
}
if (!hash_equals($_SESSION['variant_csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    variant_fail('The form expired. Please try again.', $back);
}

// the product and its category, for the photo folder
$pstmt = $pdo->prepare('SELECT p.id, p.name, p.slug, mc.slug AS cat_slug
                        FROM products AS p
                        JOIN categories AS sc ON sc.id = p.category_id
                        LEFT JOIN categories AS mc ON mc.id = sc.parent_id
                        WHERE p.id = :id');
$pstmt->execute([':id' => $product_id]);
$product = $pstmt->fetch();
if (!$product) variant_fail('Product not found.', BASE_URL . '/admin/products.php');

$log = function (string $act, int $vid, string $details) use ($pdo, $current_user_id) {
    $pdo->prepare('INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, ip_address)
                   VALUES (:u, :a, "variant", :e, :d, :ip)')
        ->execute([':u' => $current_user_id, ':a' => $act, ':e' => $vid, ':d' => $details, ':ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1']);
};

switch ($_POST['action'] ?? '') {

    case 'save_variant':
        $id = (int)($_POST['id'] ?? 0);
        [$d, $errors] = ck_variant_clean($_POST);

        // an uploaded photo replaces the library choice
        $upload = $_FILES['image_file'] ?? null;
        [$ext, $upload_errors] = ck_variant_upload_check($upload);
        $errors = array_merge($errors, $upload_errors);

        $current = null;
        if ($id > 0) {
            $own = $pdo->prepare('SELECT id, image FROM product_variants WHERE id = :id AND product_id = :pid');
            $own->execute([':id' => $id, ':pid' => $product_id]);
            $current = $own->fetch();
            if (!$current) $errors[] = 'That variant no longer exists.';
        }
        if ($errors) variant_fail(implode(' ', $errors), $back);

        if ($ext !== '') {
            $stored = ck_variant_store_upload($upload, $ext, (string)$product['cat_slug'], $product['slug'], $d['name'], $id > 0 ? (string)$current['image'] : '');
            if ($stored === null) variant_fail('Could not save the photo.', $back);
            $d['image'] = $stored;
        }
        if ($d['image'] === '') $d['image'] = $current['image'] ?? '/assets/images/placeholder.png';

        if ($id > 0) {
            [$key, $type_order] = ck_variant_type($pdo, $product_id, $d['label']);
            $pdo->prepare('UPDATE product_variants SET variant_type = :key, variant_label = :label, type_order = :to, name = :name,
                             specs = :specs, description = :desc, price = :price, image = :img, badge = :badge
                           WHERE id = :id AND product_id = :pid')
                ->execute([':pid' => $product_id, ':key' => $key, ':label' => $d['label'], ':to' => $type_order, ':name' => $d['name'],
                           ':specs' => $d['specs'] ?: null, ':desc' => $d['description'] ?: null, ':price' => $d['price'],
                           ':img' => $d['image'], ':badge' => $d['badge'] ?: null, ':id' => $id]);
            $log('update_variant', $id, "Updated variant '{$d['name']}' of {$product['name']}");
            set_flash('success', "Saved the variant '{$d['name']}'.");
        } else {
            $id = ck_variant_insert($pdo, $product_id, $d);
            $log('create_variant', $id, "Added variant '{$d['name']}' to {$product['name']}");
            set_flash('success', "Added the variant '{$d['name']}'.");
        }
        header('Location: ' . $back);
        exit;

    case 'delete_variant':
        if ($current_user_role !== 'admin') variant_fail('Only administrators can remove variants.', $back);
        $id = (int)($_POST['id'] ?? 0);
        $v = $pdo->prepare('SELECT name FROM product_variants WHERE id = :id AND product_id = :pid');
        $v->execute([':id' => $id, ':pid' => $product_id]);
        $name = $v->fetchColumn();
        if ($name === false) variant_fail('That variant no longer exists.', $back);
        $pdo->prepare('DELETE FROM product_variants WHERE id = :id AND product_id = :pid')->execute([':id' => $id, ':pid' => $product_id]);
        $log('delete_variant', $id, "Removed variant '{$name}' from {$product['name']}");
        set_flash('success', "Removed the variant '{$name}'. Its photo file was kept.");
        header('Location: ' . $back);
        exit;

    default:
        variant_fail('Unknown action.', $back);
}
