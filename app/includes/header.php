<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentCity = $_GET['city'] ?? 'TP. Hồ Chí Minh';
$currentRole = strtolower((string)($_SESSION['role'] ?? ''));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'Cinema Booking') ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<style>
    .city-select {
            color: black;
}
</style>
<body>
<div class="site-wrapper">

    <!-- Top bar -->
    <div class="topbar">
        <?php if (isset($_SESSION['user_id'])): ?>
            <span>Xin chào, <strong><?= htmlspecialchars($_SESSION['full_name'] ?? 'Thành viên') ?></strong></span>
            <span>|</span>
            <a href="my_tickets.php">Vé của tôi</a>
            <?php if ($currentRole === 'admin'): ?>
                <span>|</span>
                <a href="admin/dashboard.php">Quản trị</a>
            <?php elseif ($currentRole === 'staff'): ?>
                <span>|</span>
                <a href="staff/index.php">Khu vực nhân viên</a>
            <?php endif; ?>
            <span>|</span>
            <a href="logout.php">Đăng xuất</a>
        <?php else: ?>
            <a href="login.php">Đăng Nhập</a>
            <span>|</span>
            <a href="register.php">Đăng Ký</a>
        <?php endif; ?>
    </div>

    <!-- Navbar -->
    <header class="navbar">
        <div class="nav-left">
            <a href="index.php" class="logo-pill">CINEMA</a>
            <form method="GET" action="index.php" style="margin:0;">
                <select name="city" class="city-select" onchange="this.form.submit()">
                    <?php foreach (['TP. Hồ Chí Minh', 'Hà Nội', 'Đà Nẵng', 'Cần Thơ'] as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $currentCity === $c ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <nav class="nav-menu">
            <a href="showtimes.php">LỊCH CHIẾU</a>
            <a href="showtimes.php">PHIM</a>
            <a href="index.php#events">RẠP</a>
            <a href="showtimes.php">GIÁ VÉ</a>
            <a href="index.php#events">TIN MỚI VÀ ƯU ĐÃI</a>
            <a href="index.php#footer">NHƯỢNG QUYỀN</a>
            <a href="my_tickets.php">THÀNH VIÊN</a>
        </nav>
    </header>