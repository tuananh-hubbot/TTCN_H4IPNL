<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$totalMovies = (int)$pdo->query("SELECT COUNT(*) FROM movies")->fetchColumn();
$totalShowtimes = (int)$pdo->query("SELECT COUNT(*) FROM showtimes")->fetchColumn();
$totalBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn();
$totalRevenue = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status = 'confirmed'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Tổng quan</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-wrap { max-width: 960px; margin: 32px auto; background: #1f2937; padding: 24px; border-radius: 12px; }
        .nav-admin { display: flex; gap: 16px; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #374151; }
        .nav-admin a { color: #93c5fd; text-decoration: none; font-weight: bold; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-top: 16px; }
        .stat-card { background: #111827; padding: 18px; border-radius: 8px; border: 1px solid #374151; }
        .stat-num { font-size: 24px; font-weight: bold; color: #4ade80; margin-top: 6px; }
        .body-text{color: #fff}
    </style>
</head>
<body class="body-text">
<div class="admin-wrap">
    <div class="nav-admin">
        <a href="dashboard.php">Tổng quan</a>
        <a href="movies.php">Quản lý Phim</a>
        <a href="showtimes.php">Quản lý Suất chiếu</a>
        <a href="bookings.php">Quản lý vé</a>
        <a href="../staff/pending_payments.php">Đối soát thanh toán</a>
        <a href="../index.php">Xem trang khách</a>
    </div>

    <h2>Bảng điều khiển Quản trị</h2>
    <div class="stats">
        <div class="stat-card"><div>Tổng số phim</div><div class="stat-num"><?= $totalMovies ?></div></div>
        <div class="stat-card"><div>Tổng suất chiếu</div><div class="stat-num"><?= $totalShowtimes ?></div></div>
        <div class="stat-card"><div>Đơn đặt vé</div><div class="stat-num"><?= $totalBookings ?></div></div>
        <div class="stat-card"><div>Doanh thu</div><div class="stat-num"><?= number_format($totalRevenue, 0, ',', '.') ?> đ</div></div>
    </div>
</div>
</body>
</html>
