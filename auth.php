<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(array('httponly' => true, 'samesite' => 'Lax', 'secure' => $isSecure));
    session_start();
}

function app_csrf_token() {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function app_csrf_valid() {
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function app_escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect_by_role() {
    if (empty($_SESSION['user_id'])) return;
    if ($_SESSION['user_role'] === 'super_admin') {
        header('Location: admin.php');
    } else {
        header('Location: employee-dashboard.php');
    }
    exit;
}

function require_login() {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

function require_super_admin() {
    if (empty($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'super_admin') {
        header('Location: login.php');
        exit;
    }
}

function require_employee() {
    require_login();
    if (!in_array($_SESSION['user_role'], array('employee', 'department_manager'), true)) {
        header('Location: admin.php');
        exit;
    }
}

// Backward compatible wrappers for existing forms while pages migrate.
function require_admin() { require_super_admin(); }
function admin_csrf_token() { return app_csrf_token(); }
function admin_csrf_is_valid() { return app_csrf_valid(); }
function admin_escape($value) { return app_escape($value); }
