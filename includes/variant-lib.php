<?php
/**
 * includes/variant-lib.php — one set of rules for a product's variants, used by
 *   actions/variant-actions.php  (add / edit one variant on an existing product)
 *   actions/product-actions.php  (the variants typed in while creating a product)
 *
 * A variant: its name, its type ("Single Port"), price, specs, a description of 70 words or fewer, a badge,
 * and a photo from the library (/assets/images/...) or an upload, saved as
 * assets/images/products/<category>/<product>/<variant>.<ext>.
 */

if (!function_exists('ck_slugify')) {
    function ck_slugify(string $s): string {
        return trim(preg_replace('/-+/', '-', preg_replace('/[^a-z0-9]+/', '-', strtolower(str_replace('&', ' and ', $s)))), '-');
    }
}

/** Read and check one variant's fields. Returns [$data, $errors]; $prefix names the variant in messages. */
function ck_variant_clean(array $in, string $prefix = ''): array {
    $d = [
        'label'       => trim((string)($in['variant_label'] ?? '')),
        'name'        => trim((string)($in['name'] ?? '')),
        'specs'       => trim((string)($in['specs'] ?? '')),
        'description' => trim(preg_replace('/\s+/', ' ', (string)($in['description'] ?? ''))),
        'price'       => (float)($in['price'] ?? 0),
        'badge'       => trim((string)($in['badge'] ?? '')),
        'image'       => trim((string)($in['image'] ?? '')),
    ];
    $e = [];
    if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 200) $e[] = $prefix . 'Give the variant a name (2 to 200 characters).';
    if ($d['label'] === '' || mb_strlen($d['label']) > 100)       $e[] = $prefix . 'Give the variant a type, such as "Single Port" (up to 100 characters).';
    if ($d['price'] <= 0)                                          $e[] = $prefix . 'The price must be more than ₱0.';
    elseif ($d['price'] > 1000000)                                 $e[] = $prefix . 'The price must be ₱1,000,000 or less.';
    if (mb_strlen($d['specs']) > 255)                              $e[] = $prefix . 'Keep the specs under 255 characters.';
    $words = $d['description'] === '' ? 0 : count(preg_split('/\s+/', $d['description']));
    if ($words > 70 || mb_strlen($d['description']) > 500)         $e[] = $prefix . "Keep the description to 70 words or fewer (it has {$words}).";
    if (mb_strlen($d['badge']) > 50)                               $e[] = $prefix . 'Keep the badge under 50 characters.';
    if ($d['image'] !== '' && (str_contains($d['image'], '..') || !preg_match('#^/assets/images/[A-Za-z0-9/_.-]+\.(png|jpe?g|webp)$#i', $d['image']))) {
        $e[] = $prefix . 'Pick a photo from the list.';
    }
    return [$d, $e];
}

/** True when a variant row was left empty (the create form's spare rows) */
function ck_variant_is_blank(array $in, ?array $upload): bool {
    foreach (['name', 'variant_label', 'price', 'specs', 'description'] as $k) {
        if (trim((string)($in[$k] ?? '')) !== '') return false;
    }
    return !$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE;
}

/** Check an uploaded variant photo. Returns [$ext or '', $errors]; ['', []] when nothing was uploaded. */
function ck_variant_upload_check(?array $upload, string $prefix = ''): array {
    if (!$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return ['', []];
    $types = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];
    $info  = $upload['error'] === UPLOAD_ERR_OK ? @getimagesize($upload['tmp_name']) : false;
    if (!$info || !isset($types[$info['mime']])) return ['', [$prefix . 'The photo must be a PNG, JPG or WebP image.']];
    if ($upload['size'] > 5 * 1024 * 1024)        return ['', [$prefix . 'The photo must be 5 MB or smaller.']];
    return [$types[$info['mime']], []];
}

/**
 * Save an uploaded variant photo in the product's folder without overwriting another variant's photo.
 * Returns the site path (/assets/images/products/...) or null when it could not be saved.
 */
function ck_variant_store_upload(array $upload, string $ext, string $cat_slug, string $product_slug, string $variant_name, string $keep_if = ''): ?string {
    $dir_rel = '/assets/images/products/' . ($cat_slug ?: 'other') . '/' . $product_slug;
    $dir_abs = dirname(__DIR__) . $dir_rel;
    if (!is_dir($dir_abs)) {
        if (!mkdir($dir_abs, 0777, true)) return null;
        @chmod($dir_abs, 0777);   // local XAMPP: the web server and your own account can both manage the folder
    }
    $base = ck_slugify($variant_name) ?: 'variant';
    $file = $base . '.' . $ext;
    for ($n = 2; is_file($dir_abs . '/' . $file) && $keep_if !== $dir_rel . '/' . $file; $n++) {
        $file = $base . '-' . $n . '.' . $ext;
    }
    if (!move_uploaded_file($upload['tmp_name'], $dir_abs . '/' . $file)) return null;
    ck_product_image_normalize($dir_abs . '/' . $file, $ext);
    @chmod($dir_abs . '/' . $file, 0666);
    return $dir_rel . '/' . $file;
}

/**
 * Rescale a product photo in place to match the catalogue: an 800x800 square.
 * Transparent photos are trimmed to the product and centred with it filling 88% of the square,
 * like every supplied photo. Photos with a solid background are centre-cropped to a square.
 * Leaves the file untouched when GD cannot read it (WebP on this server). Returns true when rescaled.
 */
function ck_product_image_normalize(string $path, string $ext, int $size = 800, float $fill = 0.88): bool {
    if (!function_exists('imagecreatetruecolor')) return false;
    $src = null;
    if ($ext === 'png' && function_exists('imagecreatefrompng'))                       $src = @imagecreatefrompng($path);
    elseif ($ext === 'jpg' && function_exists('imagecreatefromjpeg'))                  $src = @imagecreatefromjpeg($path);
    elseif ($ext === 'webp' && function_exists('imagecreatefromwebp') && imagetypes() & IMG_WEBP) $src = @imagecreatefromwebp($path);
    if (!$src) return false;
    if (!imageistruecolor($src)) imagepalettetotruecolor($src);

    $w = imagesx($src); $h = imagesy($src);

    // Find the product's bounds from its alpha, on a small copy so large photos stay quick
    $scan = max(1, (int)ceil(max($w, $h) / 400));
    $sw = max(1, intdiv($w, $scan)); $sh = max(1, intdiv($h, $scan));
    $probe = imagecreatetruecolor($sw, $sh);
    imagealphablending($probe, false);
    imagesavealpha($probe, true);
    imagecopyresampled($probe, $src, 0, 0, 0, 0, $sw, $sh, $w, $h);
    $x0 = $sw; $y0 = $sh; $x1 = -1; $y1 = -1; $clear = 0;
    for ($y = 0; $y < $sh; $y++) {
        for ($x = 0; $x < $sw; $x++) {
            $a = (imagecolorat($probe, $x, $y) >> 24) & 0x7F;   // 0 opaque … 127 transparent
            if ($a > 120) { $clear++; continue; }
            if ($x < $x0) $x0 = $x; if ($x > $x1) $x1 = $x;
            if ($y < $y0) $y0 = $y; if ($y > $y1) $y1 = $y;
        }
    }
    imagedestroy($probe);
    if ($x1 < 0) { imagedestroy($src); return false; }   // fully transparent: nothing to fit

    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));

    if ($clear > 0.02 * $sw * $sh) {
        // Transparent background: trim to the product, then fit it at $fill of the square
        $cx = max(0, ($x0 - 1) * $scan);           $cy = max(0, ($y0 - 1) * $scan);
        $cw = min($w, ($x1 + 2) * $scan) - $cx;   $ch = min($h, ($y1 + 2) * $scan) - $cy;
        $k  = ($size * $fill) / max($cw, $ch);
        $dw = max(1, (int)round($cw * $k));       $dh = max(1, (int)round($ch * $k));
        imagecopyresampled($dst, $src, intdiv($size - $dw, 2), intdiv($size - $dh, 2), $cx, $cy, $dw, $dh, $cw, $ch);
    } else {
        // Solid background: centre-crop to a square so it fills the frame instead of shrinking to a strip
        $side = min($w, $h);
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);
    }
    imagedestroy($src);

    $ok = $ext === 'png'  ? imagepng($dst, $path, 9)
        : ($ext === 'jpg' ? imagejpeg($dst, $path, 88) : imagewebp($dst, $path, 88));
    imagedestroy($dst);
    return (bool)$ok;
}

/** The type's key and position: reused when the product already has that type, else the next one */
function ck_variant_type(PDO $pdo, int $product_id, string $label): array {
    $t = $pdo->prepare('SELECT variant_type, type_order FROM product_variants WHERE product_id = :pid AND variant_label = :l LIMIT 1');
    $t->execute([':pid' => $product_id, ':l' => $label]);
    if ($type = $t->fetch()) return [$type['variant_type'], (int)$type['type_order']];
    $m = $pdo->prepare('SELECT COALESCE(MAX(type_order), 0) + 1 FROM product_variants WHERE product_id = :pid');
    $m->execute([':pid' => $product_id]);
    return [ck_slugify($label) ?: 'type', (int)$m->fetchColumn()];
}

/** Insert a new variant (the image already chosen or stored). Returns its id. */
function ck_variant_insert(PDO $pdo, int $product_id, array $d): int {
    [$key, $type_order] = ck_variant_type($pdo, $product_id, $d['label']);
    $s = $pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM product_variants WHERE product_id = :pid');
    $s->execute([':pid' => $product_id]);
    $pdo->prepare('INSERT INTO product_variants (product_id, variant_type, variant_label, type_order, name, specs, description, price, image, badge, sort_order)
                   VALUES (:pid, :key, :label, :to, :name, :specs, :desc, :price, :img, :badge, :so)')
        ->execute([':pid' => $product_id, ':key' => $key, ':label' => $d['label'], ':to' => $type_order, ':name' => $d['name'],
                   ':specs' => $d['specs'] ?: null, ':desc' => $d['description'] ?: null, ':price' => $d['price'],
                   ':img' => $d['image'] ?: '/assets/images/placeholder.png', ':badge' => $d['badge'] ?: null,
                   ':so' => (int)$s->fetchColumn()]);
    return (int)$pdo->lastInsertId();
}
