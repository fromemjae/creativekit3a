<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    if (function_exists('set_flash')) {
        set_flash('warning', 'Please sign in to access this page.');
    }
    header('Location: ' . BASE_URL . '/admin/login.php?msg=please_login');
    exit;
}

$guard_pdo = function_exists('get_db') ? get_db() : null;
if ($guard_pdo) {
    $gs = $guard_pdo->prepare("SELECT u.role, u.is_active, u.first_name, u.last_name, u.email, COALESCE(o.status, 'active') AS org_status
                                FROM users AS u LEFT JOIN organizations AS o ON o.id = u.organization_id
                                WHERE u.id = :id LIMIT 1");
    $gs->execute([':id' => (int)$_SESSION['user_id']]);
    $guard_user = $gs->fetch();
    $session_hours = function_exists('setting') ? max(1, (int)setting('session_hours')) : 8;
    $expired = isset($_SESSION['login_at']) && (time() - (int)$_SESSION['login_at']) > $session_hours * 3600;
    if (!$guard_user || !(int)$guard_user['is_active'] || $guard_user['org_status'] === 'suspended' || $expired) {
        $_SESSION = [];
        session_regenerate_id(true);
        if (function_exists('set_flash')) {
            set_flash('warning', $expired ? 'Your session ended. Please sign in again.' : 'This account is no longer active. Please contact an administrator.');
        }
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
    $_SESSION['user_role']  = $guard_user['role'];
    $_SESSION['user_name']  = $guard_user['first_name'] . ' ' . $guard_user['last_name'];
    $_SESSION['user_email'] = $guard_user['email'];
}

if (!in_array($_SESSION['user_role'] ?? '', ['admin', 'staff'], true)) {
    if (function_exists('set_flash')) {
        set_flash('warning', 'The staff portal is for CreativeKit3A staff only.');
    }
    header('Location: ' . BASE_URL . '/');
    exit;
}

if (isset($required_role)) {
    $user_role = $_SESSION['user_role'] ?? 'staff';
    
    $has_access = ($user_role === 'admin') || ($user_role === $required_role);
    
    if (!$has_access) {
        if (function_exists('set_flash')) {
            set_flash('danger', 'Access denied. You do not have permission to view that resource.');
        }
        header('Location: ' . BASE_URL . '/admin/dashboard.php?msg=access_denied');
        exit;
    }
}

$current_user_id    = $_SESSION['user_id'];
$current_user_role  = $_SESSION['user_role'] ?? 'staff';
$current_user_name  = $_SESSION['user_name'] ?? 'User';
$current_user_email = $_SESSION['user_email'] ?? '';
$is_admin           = ($current_user_role === 'admin');

