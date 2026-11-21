<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Xóa toàn bộ biến session
$_SESSION = [];

// Xóa cookie session trên trình duyệt nếu có
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Hủy session và quay về trang chủ
session_destroy();
header('Location: index.php?logged_out=1');
exit;