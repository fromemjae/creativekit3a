<?php


if (!defined('BASE_URL')) {
    $ck_app_root = realpath(__DIR__ . '/..');
    $ck_doc_root = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $ck_base     = '';

    if ($ck_app_root && $ck_doc_root && strpos($ck_app_root, $ck_doc_root) === 0) {
        $ck_base = str_replace('\\', '/', substr($ck_app_root, strlen($ck_doc_root)));
        $ck_base = rtrim($ck_base, '/');
        if ($ck_base !== '' && $ck_base[0] !== '/') {
            $ck_base = '/' . $ck_base;
        }
    }

    define('BASE_URL', $ck_base);
    unset($ck_app_root, $ck_doc_root, $ck_base);
}

if (!function_exists('product_url')) {
    
    function product_url(string $cat_slug, string $sub_slug, string $product_slug, int $variant_count): string {
        if ($variant_count > 0) {
            return '/product/car-charger-adapters.php?' . http_build_query([
                'cat' => $cat_slug, 'subcat' => $sub_slug, 'item' => $product_slug,
            ]);
        }
        return '/category-page.php?cat=' . urlencode($cat_slug);
    }
}

if (!function_exists('safe_return_to')) {
    /**
     * Validate a "return to" URL from a form: only same-site paths under
     * BASE_URL are allowed (prevents open redirects). Falls back to the homepage.
     */
    function safe_return_to(?string $target): string {
        $target = (string)$target;
        $prefix = BASE_URL . '/';
        if ($target !== '' && strpos($target, $prefix) === 0 && strpos($target, '//') === false
            && !preg_match('/[\r\n]/', $target) && strpos($target, '/auth/') === false) {
            return $target;
        }
        return $prefix;
    }
}

if (!function_exists('asset')) {
    /**
     * URL for a local CSS/JS file with a cache-busting version
     * (?v=<file modified time>). Every edit changes the URL, so browsers
     * always load the current file instead of a stale cached copy.
     */
    function asset(string $path): string {
        $file = realpath(__DIR__ . '/..' . $path);
        $v = $file ? filemtime($file) : null;
        return url($path) . ($v ? (strpos($path, '?') === false ? '?v=' : '&v=') . $v : '');
    }
}

if (!function_exists('url')) {
    /**
     * Prefix a root-relative path with BASE_URL.
     * External URLs (https://…, //cdn…), anchors and empty strings are returned unchanged.
     */
    function url(?string $path): string {
        $path = (string)$path;
        if ($path === '' || $path[0] !== '/' || (isset($path[1]) && $path[1] === '/')) {
            return $path;
        }
        return BASE_URL . $path;
    }
}
