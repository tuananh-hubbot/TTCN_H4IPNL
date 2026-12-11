<?php
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$msg = '';
$error = '';

// Xử lý xóa lịch chiếu
if (isset($_GET['delete'])) {
    $deleteId = (int)$_GET['delete'];

    if ($deleteId > 0) {
        try {
            // Kiểm tra xem suất chiếu có đơn đặt vé nào không
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE showtime_id = ?");
            $stmtCheck->execute([$deleteId]);
            $bookingCount = (int)$stmtCheck->fetchColumn();

            if ($bookingCount > 0) {
                $error = "Không thể xóa suất chiếu #$deleteId vì đã có $bookingCount đơn đặt vé liên quan.";
            } else {
                $stmtDel = $pdo->prepare("DELETE FROM showtimes WHERE id = ?");
                $stmtDel->execute([$deleteId]);

                if ($stmtDel->rowCount() > 0) {
                    header('Location: showtimes.php?deleted=1');
                    exit;
                } else {
                    $error = "Không tìm thấy suất chiếu cần xóa.";
                }
            }
        } catch (PDOException $e) {
            $error = "Lỗi khi xóa suất chiếu: " . htmlspecialchars($e->getMessage());
        }
    }
}

if (isset($_GET['deleted'])) {
    $msg = 'Đã xóa lịch chiếu thành công!';
}

// Xử lý tạo suất chiếu mới
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $movie_id = (int)($_POST['movie_id'] ?? 0);
    $room_id = (int)($_POST['room_id'] ?? 0);
    $show_date = $_POST['show_date'] ?? date('Y-m-d');
    $start_time = $_POST['start_time'] ?? '18:00';
    $base_price = (float)($_POST['base_price'] ?? 80000);

    if ($movie_id > 0 && $room_id > 0 && $base_price > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO showtimes (movie_id, room_id, show_date, start_time, base_price)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$movie_id, $room_id, $show_date, $start_time, $base_price]);
        $msg = 'Đã tạo suất chiếu mới!';
    } else {
        $error = 'Vui lòng nhập đầy đủ thông tin suất chiếu hợp lệ.';
    }
}

$movies = $pdo->query("SELECT id, title FROM movies ORDER BY title ASC")->fetchAll();
$rooms = $pdo->query("SELECT id, name FROM rooms ORDER BY name ASC")->fetchAll();
$showtimes = $pdo->query("
    SELECT s.*, m.title AS movie_title, r.name AS room_name
    FROM showtimes s
    JOIN movies m ON s.movie_id = m.id
    JOIN rooms r ON s.room_id = r.id
    ORDER BY s.show_date DESC, s.start_time DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin - Quản lý Suất chiếu</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .admin-wrap { max-width: 960px; margin: 32px auto; background: #1f2937; color: #f9fafb; padding: 24px; border-radius: 12px; }
        .nav-admin { display: flex; gap: 16px; margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid #374151; }
        .nav-admin a { color: #93c5fd; text-decoration: none; font-weight: bold; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .form-group { margin-bottom: 12px; }
        label { display: block; margin-bottom: 4px; font-size: 13px; color: #d1d5db; }
        input, select { width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #4b5563; background: #111827; color: #fff; }
        .btn-add { padding: 10px 18px; background: #16a34a; color: #fff; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; font-size: 14px; }
        th, td { padding: 10px; border-bottom: 1px solid #374151; text-align: left; }
        .del-link { color: #f87171; text-decoration: none; font-weight: bold; }
        .del-link:hover { text-decoration: underline; }
        .alert-ok { background: #14532d; border: 1px solid #22c55e; color: #dcfce7; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
        .alert-err { background: #7f1d1d; border: 1px solid #ef4444; color: #fee2e2; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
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
        <a href="../index.php">Xem trang khách</a>
    </div>

    <h2>Quản lý Suất chiếu</h2>
    <?php if ($msg !== ''): ?><div class="alert-ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="POST">
        <div class="grid-2">
            <div class="form-group">
                <label>Chọn phim</label>
                <select name="movie_id" required>
                    <?php foreach ($movies as $m): ?>
                        <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Chọn phòng chiếu</label>
                <select name="room_id" required>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= (int)$r['id'] ?>"><?= htmlspecialchars($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Ngày chiếu</label>
                <input type="date" name="show_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="form-group">
                <label>Giờ bắt đầu</label>
                <input type="time" name="start_time" value="19:30" required>
            </div>
            <div class="form-group">
                <label>Giá vé gốc (VNĐ)</label>
                <input type="number" name="base_price" step="1000" min="10000" value="85000" required>
            </div>
        </div>
        <button type="submit" class="btn-add">+ Tạo suất chiếu</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Phim</th>
                <th>Phòng</th>
                <th>Ngày</th>
                <th>Giờ chiếu</th>
                <th>Giá gốc</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($showtimes as $s): ?>
                <tr>
                    <td><?= (int)$s['id'] ?></td>
                    <td><?= htmlspecialchars($s['movie_title']) ?></td>
                    <td><?= htmlspecialchars($s['room_name']) ?></td>
                    <td><?= htmlspecialchars($s['show_date']) ?></td>
                    <td><?= htmlspecialchars(substr($s['start_time'], 0, 5)) ?></td>
                    <td><?= number_format($s['base_price'], 0, ',', '.') ?> đ</td>
                    <td>
                        <a href="showtimes.php?delete=<?= (int)$s['id'] ?>"
                           class="del-link"
                           onclick="return confirm('Bạn có chắc muốn xóa lịch chiếu này không?')">
                            Xóa
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>
